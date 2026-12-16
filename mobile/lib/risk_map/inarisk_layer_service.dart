import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'risk_map_geo.dart';
import 'risk_map_service.dart';

/// The spatial extent advertised by an InaRISK ImageServer, in its own CRS.
@immutable
class InaRiskExtent {
  const InaRiskExtent({
    required this.xmin,
    required this.ymin,
    required this.xmax,
    required this.ymax,
    required this.wkid,
  });

  final double xmin;
  final double ymin;
  final double xmax;
  final double ymax;
  final int? wkid;

  static InaRiskExtent? fromJson(Object? value) {
    if (value is! Map<String, dynamic>) {
      return null;
    }

    final xmin = value['xmin'];
    final ymin = value['ymin'];
    final xmax = value['xmax'];
    final ymax = value['ymax'];
    if (xmin is! num || ymin is! num || xmax is! num || ymax is! num) {
      return null;
    }

    final spatialReference = value['spatialReference'];
    final wkid = spatialReference is Map<String, dynamic>
        ? spatialReference['wkid']
        : null;

    return InaRiskExtent(
      xmin: xmin.toDouble(),
      ymin: ymin.toDouble(),
      xmax: xmax.toDouble(),
      ymax: ymax.toDouble(),
      wkid: wkid is num ? wkid.toInt() : null,
    );
  }
}

/// The subset of ImageServer metadata the map needs.
@immutable
class InaRiskMetadata {
  const InaRiskMetadata({required this.fullExtent});

  final InaRiskExtent? fullExtent;

  factory InaRiskMetadata.fromJson(Map<String, dynamic> json) =>
      InaRiskMetadata(fullExtent: InaRiskExtent.fromJson(json['fullExtent']));
}

/// A single legend row from the ImageServer legend operation.
@immutable
class InaRiskLegendEntry {
  const InaRiskLegendEntry({
    required this.label,
    required this.imageData,
    required this.contentType,
  });

  final String label;
  final String? imageData;
  final String? contentType;

  String? get dataUri {
    final data = imageData;
    final type = contentType;
    if (data == null || data.isEmpty || type == null || type.isEmpty) {
      return null;
    }

    return 'data:$type;base64,$data';
  }
}

/// Parsed and filtered legend rows for a layer.
@immutable
class InaRiskLegendData {
  const InaRiskLegendData({required this.entries});

  final List<InaRiskLegendEntry> entries;

  bool get isEmpty => entries.isEmpty;
}

/// A successful InaRISK fetch, noting whether the relay was needed.
@immutable
class InaRiskFetchOutcome<T> {
  const InaRiskFetchOutcome({required this.value, required this.usedRelay});

  final T value;
  final bool usedRelay;
}

class InaRiskLayerException implements Exception {
  const InaRiskLayerException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// Metadata/legend transport for InaRISK layers.
///
/// Mirrors the old WebView behaviour: query the official GIS BNPB endpoint
/// first, and fall back to the SIGAP relay when that fails. A successful relay
/// fallback is reported so the UI can tell the user the direct connection was
/// replaced, never silently.
class InaRiskLayerService {
  InaRiskLayerService({this.client});

  final http.Client? client;

  static final RegExp _rgbBand = RegExp(
    r'^(red|green|blue):\s*band[_\s-]*\d+$',
    caseSensitive: false,
  );
  static final RegExp _bareBand = RegExp(
    r'^band[_\s-]*\d+$',
    caseSensitive: false,
  );

  Future<InaRiskFetchOutcome<InaRiskMetadata>> metadata(
    RiskMapLayer layer, {
    bool refresh = false,
  }) async {
    final outcome = await _fetch(layer, 'metadata', refresh);

    return InaRiskFetchOutcome(
      value: InaRiskMetadata.fromJson(outcome.value),
      usedRelay: outcome.usedRelay,
    );
  }

  Future<InaRiskFetchOutcome<InaRiskLegendData>> legend(
    RiskMapLayer layer, {
    bool refresh = false,
  }) async {
    final outcome = await _fetch(layer, 'legend', refresh);

    return InaRiskFetchOutcome(
      value: parseLegend(outcome.value),
      usedRelay: outcome.usedRelay,
    );
  }

  /// Whether [bounds] lies entirely outside [metadata]'s extent.
  ///
  /// Returns `null` when the extent or CRS is unknown, matching the previous
  /// "coverage cannot be confirmed" state.
  static bool? isOutsideExtent(InaRiskMetadata metadata, LatLngBounds bounds) {
    final extent = metadata.fullExtent;
    if (extent == null || extent.wkid != 3395) {
      return null;
    }

    final southWest = RiskMapGeo.project3395(bounds.southWest);
    final northEast = RiskMapGeo.project3395(bounds.northEast);

    return northEast.x < extent.xmin ||
        southWest.x > extent.xmax ||
        northEast.y < extent.ymin ||
        southWest.y > extent.ymax;
  }

  @visibleForTesting
  static InaRiskLegendData parseLegend(Map<String, dynamic> json) {
    final layers = json['layers'];
    if (layers is! List) {
      return const InaRiskLegendData(entries: []);
    }

    final entries = <InaRiskLegendEntry>[];
    for (final layer in layers) {
      if (layer is! Map<String, dynamic>) {
        continue;
      }
      final legend = layer['legend'];
      if (legend is! List) {
        continue;
      }
      for (final rawEntry in legend) {
        if (rawEntry is! Map<String, dynamic>) {
          continue;
        }
        final label = rawEntry['label'] is String
            ? (rawEntry['label'] as String).trim()
            : '';
        final imageData = rawEntry['imageData'] is String
            ? rawEntry['imageData'] as String
            : null;
        final isRgbBand = _rgbBand.hasMatch(label) || _bareBand.hasMatch(label);
        if (isRgbBand || (imageData == null && label.isEmpty)) {
          continue;
        }
        entries.add(
          InaRiskLegendEntry(
            label: label,
            imageData: imageData,
            contentType: rawEntry['contentType'] is String
                ? rawEntry['contentType'] as String
                : null,
          ),
        );
      }
    }

    return InaRiskLegendData(entries: entries);
  }

  Future<({Map<String, dynamic> value, bool usedRelay})> _fetch(
    RiskMapLayer layer,
    String resource,
    bool refresh,
  ) async {
    final officialUrl = resource == 'legend'
        ? layer.legendUrl
        : layer.metadataUrl;
    final relayUrl = relayUri(layer.id, resource);

    final attempts = <({Uri uri, bool isRelay})>[
      (uri: _withRefresh(officialUrl, false), isRelay: false),
      (uri: _withRefresh(relayUrl, refresh), isRelay: true),
    ];

    Object? lastError;
    for (final attempt in attempts) {
      try {
        final value = await _getJson(attempt.uri);
        return (value: value, usedRelay: attempt.isRelay);
      } on InaRiskLayerException catch (error) {
        lastError = error;
      }
    }

    throw lastError is InaRiskLayerException
        ? lastError
        : const InaRiskLayerException('Layanan InaRISK tidak dapat dihubungi.');
  }

  Future<Map<String, dynamic>> _getJson(Uri uri) async {
    final http.Response response;
    try {
      response =
          await (client?.get(
                    uri,
                    headers: const {'Accept': 'application/json'},
                  ) ??
                  http.get(uri, headers: const {'Accept': 'application/json'}))
              .timeout(const Duration(seconds: 10));
    } on TimeoutException {
      throw const InaRiskLayerException('Layanan InaRISK tidak menjawab.');
    } catch (_) {
      throw const InaRiskLayerException(
        'Layanan InaRISK tidak dapat dihubungi.',
      );
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw InaRiskLayerException('HTTP ${response.statusCode}');
    }

    final Object? decoded;
    try {
      decoded = jsonDecode(response.body);
    } on FormatException {
      throw const InaRiskLayerException(
        'Respons layanan InaRISK tidak dapat dibaca.',
      );
    }

    if (decoded is! Map<String, dynamic>) {
      throw const InaRiskLayerException(
        'Respons layanan InaRISK tidak dikenali.',
      );
    }

    final error = decoded['error'];
    if (error is Map<String, dynamic> && error['message'] is String) {
      throw InaRiskLayerException(error['message'] as String);
    }

    return decoded;
  }

  static Uri _withRefresh(Uri uri, bool refresh) {
    if (!refresh) {
      return uri;
    }

    return uri.replace(
      queryParameters: {...uri.queryParameters, 'refresh': '1'},
    );
  }

  /// The relay URL that serves [resource] for [layerId].
  static Uri relayUri(String layerId, String resource) {
    final base = Uri.parse(ApiConfig.riskLayers);

    return base.replace(path: '${base.path}/$layerId/$resource');
  }

  /// The relay base URL used to request `exportImage` tiles for [layerId].
  static Uri relayTileBase(String layerId) {
    final base = Uri.parse(ApiConfig.riskLayers);

    return base.replace(path: '${base.path}/$layerId');
  }
}

/// Serves one InaRISK raster overlay tile by asking ArcGIS `exportImage` for
/// exactly the tile's EPSG:3857 bounds.
///
/// Extends [NetworkTileProvider] so tile loading, HTTP retry and the built-in
/// cache all behave like the basemap tiles.
class InaRiskImageTileProvider extends NetworkTileProvider {
  InaRiskImageTileProvider({
    required String baseUrl,
    super.httpClient,
    super.cachingProvider,
  }) : _baseUri = Uri.parse(baseUrl);

  final Uri _baseUri;

  @override
  String getTileUrl(TileCoordinates coordinates, TileLayer options) {
    final bounds = RiskMapGeo.tileBounds3857(
      coordinates.z,
      coordinates.x,
      coordinates.y,
    );

    return _baseUri
        .replace(
          path: '${_baseUri.path}/exportImage',
          queryParameters: {
            'bbox':
                '${_fmt(bounds.xmin)},${_fmt(bounds.ymin)},'
                '${_fmt(bounds.xmax)},${_fmt(bounds.ymax)}',
            'size': '256,256',
            'bboxSR': '3857',
            'imageSR': '3857',
            'format': 'png32',
            'transparent': 'true',
            'f': 'image',
          },
        )
        .toString();
  }

  static String _fmt(double value) => value.toStringAsFixed(2);
}
