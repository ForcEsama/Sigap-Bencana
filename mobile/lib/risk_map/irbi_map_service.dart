import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_map/flutter_map.dart' show LatLngBounds;
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';

import '../config/api_config.dart';

/// One risk score from an IRBI district table, e.g. `multi_bahaya`.
@immutable
class IrbiScore {
  const IrbiScore({
    required this.label,
    required this.score,
    required this.riskClass,
  });

  final String label;
  final double? score;
  final String? riskClass;

  bool get hasScore => score != null && riskClass != null;

  factory IrbiScore.fromJson(Map<String, dynamic> json) {
    final score = json['score'];

    return IrbiScore(
      label: json['label'] is String ? json['label'] as String : '',
      score: score is num ? score.toDouble() : null,
      riskClass: json['risk_class'] is String
          ? json['risk_class'] as String
          : null,
    );
  }
}

/// Scores for a single IRBI year, keyed by disaster type (or `multi_bahaya`).
@immutable
class IrbiYearData {
  const IrbiYearData({required this.year, required this.scores});

  final int year;
  final Map<String, IrbiScore> scores;

  factory IrbiYearData.fromJson(int fallbackYear, Map<String, dynamic> json) {
    final rawScores = json['scores'];
    final scores = <String, IrbiScore>{};

    if (rawScores is Map<String, dynamic>) {
      rawScores.forEach((key, value) {
        if (value is Map<String, dynamic>) {
          scores[key] = IrbiScore.fromJson(value);
        }
      });
    }

    return IrbiYearData(
      year: json['year'] is num ? (json['year'] as num).toInt() : fallbackYear,
      scores: scores,
    );
  }
}

/// A single polygon part (outer ring plus holes) of a district boundary.
@immutable
class IrbiPolygonPart {
  const IrbiPolygonPart({required this.outer, required this.holes});

  final List<LatLng> outer;
  final List<List<LatLng>> holes;
}

/// A district with its boundary polygons and IRBI scores.
@immutable
class IrbiFeature {
  const IrbiFeature({
    required this.districtCode,
    required this.districtName,
    required this.provinceName,
    required this.polygons,
    required this.years,
  });

  final String districtCode;
  final String districtName;
  final String provinceName;
  final List<IrbiPolygonPart> polygons;
  final Map<int, IrbiYearData> years;

  IrbiYearData? yearData(int year) => years[year];

  IrbiScore? scoreFor(int year, String indexKey) =>
      years[year]?.scores[indexKey];
}

/// A disaster type listed in the IRBI metadata.
@immutable
class IrbiDisasterType {
  const IrbiDisasterType({required this.key, required this.label});

  final String key;
  final String label;

  factory IrbiDisasterType.fromJson(Map<String, dynamic> json) =>
      IrbiDisasterType(
        key: json['key'] is String ? json['key'] as String : '',
        label: json['label'] is String ? json['label'] as String : '',
      );
}

/// The `meta` block that accompanies an IRBI district FeatureCollection.
@immutable
class IrbiMeta {
  const IrbiMeta({
    required this.year,
    required this.disasterTypes,
    required this.unavailableDisasterTypes,
    required this.scoreRecords,
    required this.boundaryRecords,
    required this.boundaryRecordsSkipped,
    required this.matchedRecords,
    required this.boundariesWithoutScore,
    required this.scoresWithoutBoundary,
    required this.boundarySourceStatus,
    required this.scoreSourceStatus,
  });

  final int year;
  final List<IrbiDisasterType> disasterTypes;
  final List<IrbiDisasterType> unavailableDisasterTypes;
  final int scoreRecords;
  final int boundaryRecords;
  final int boundaryRecordsSkipped;
  final int matchedRecords;
  final int boundariesWithoutScore;
  final int scoresWithoutBoundary;
  final String? boundarySourceStatus;
  final String? scoreSourceStatus;

  factory IrbiMeta.fromJson(Map<String, dynamic> json, int fallbackYear) {
    List<IrbiDisasterType> types(Object? value) => value is List
        ? value
              .whereType<Map<String, dynamic>>()
              .map(IrbiDisasterType.fromJson)
              .where((type) => type.key.isNotEmpty)
              .toList(growable: false)
        : const [];

    int count(Object? value) => value is num ? value.toInt() : 0;

    return IrbiMeta(
      year: json['year'] is num ? (json['year'] as num).toInt() : fallbackYear,
      disasterTypes: types(json['disaster_types']),
      unavailableDisasterTypes: types(json['unavailable_disaster_types']),
      scoreRecords: count(json['score_records']),
      boundaryRecords: count(json['boundary_records']),
      boundaryRecordsSkipped: count(json['boundary_records_skipped']),
      matchedRecords: count(json['matched_records']),
      boundariesWithoutScore: count(json['boundaries_without_score']),
      scoresWithoutBoundary: count(json['scores_without_boundary']),
      boundarySourceStatus: json['boundary_source_status'] is String
          ? json['boundary_source_status'] as String
          : null,
      scoreSourceStatus: json['score_source_status'] is String
          ? json['score_source_status'] as String
          : null,
    );
  }
}

/// A parsed IRBI district FeatureCollection for one year.
@immutable
class IrbiDistrictData {
  const IrbiDistrictData({
    required this.status,
    required this.meta,
    required this.features,
    required this.bounds,
    this.fromCache = false,
  });

  final String status;
  final IrbiMeta meta;
  final List<IrbiFeature> features;
  final LatLngBounds bounds;
  final bool fromCache;

  bool get sourceIsStale =>
      status == 'stale' ||
      meta.boundarySourceStatus == 'stale' ||
      meta.scoreSourceStatus == 'stale';

  bool get isLocalSnapshot =>
      meta.boundarySourceStatus == 'snapshot' &&
      meta.scoreSourceStatus == 'snapshot';

  IrbiDistrictData copyWith({bool? fromCache}) => IrbiDistrictData(
    status: status,
    meta: meta,
    features: features,
    bounds: bounds,
    fromCache: fromCache ?? this.fromCache,
  );
}

/// The outcome of reading the in-memory IRBI cache for a year.
@immutable
class CachedIrbiData {
  const CachedIrbiData({required this.data, required this.isFresh});

  final IrbiDistrictData data;
  final bool isFresh;
}

class IrbiMapException implements Exception {
  const IrbiMapException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// Loads the IRBI district FeatureCollection and keeps a short-lived cache.
///
/// The previous WebView cached the raw payload in `localStorage`. The native
/// map keeps the parsed result for the current session instead: it saves the
/// same re-download when switching modes/years without adding a storage
/// dependency.
class IrbiMapService {
  IrbiMapService({this.client, this.endpoint});

  final http.Client? client;
  final String? endpoint;

  static const Duration cacheTtl = Duration(minutes: 15);
  static final Map<String, _IrbiCacheEntry> _cache = {};

  String get _url => endpoint ?? ApiConfig.irbiDistrictMap;

  /// Returns the cached payload for [year], if any, plus whether it is fresh.
  CachedIrbiData? readCache(String year) {
    final entry = _cache[year];
    if (entry == null) {
      return null;
    }

    final isFresh = DateTime.now().difference(entry.savedAt) < cacheTtl;

    return CachedIrbiData(
      data: entry.data.copyWith(fromCache: true),
      isFresh: isFresh,
    );
  }

  /// Fetches and parses the IRBI districts for [year], updating the cache.
  Future<IrbiDistrictData> fetch(String year) async {
    final uri = Uri.parse(_url).replace(queryParameters: {'year': year});

    final http.Response response;
    try {
      response =
          await (client?.get(
                    uri,
                    headers: const {
                      'Accept': 'application/geo+json, application/json',
                    },
                  ) ??
                  http.get(
                    uri,
                    headers: const {
                      'Accept': 'application/geo+json, application/json',
                    },
                  ))
              .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const IrbiMapException(
        'Data IRBI gagal dimuat karena koneksi habis waktu. Periksa koneksi lalu coba lagi.',
      );
    } catch (_) {
      throw const IrbiMapException(
        'Data IRBI gagal dimuat. Periksa koneksi lalu coba lagi.',
      );
    }

    final Object? decoded;
    try {
      decoded = jsonDecode(response.body);
    } on FormatException {
      throw const IrbiMapException('Format data IRBI tidak valid.');
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message =
          decoded is Map<String, dynamic> && decoded['message'] is String
          ? decoded['message'] as String
          : 'Data IRBI tidak dapat dimuat (HTTP ${response.statusCode}).';
      throw IrbiMapException(message);
    }

    final data = parse(year, decoded);
    _cache[year] = _IrbiCacheEntry(data: data, savedAt: DateTime.now());

    return data;
  }

  /// Parses a decoded IRBI FeatureCollection payload.
  @visibleForTesting
  static IrbiDistrictData parse(String year, Object? decoded) {
    if (decoded is! Map<String, dynamic> ||
        decoded['type'] != 'FeatureCollection' ||
        decoded['features'] is! List ||
        decoded['meta'] is! Map<String, dynamic>) {
      throw const IrbiMapException('Format data IRBI tidak valid.');
    }

    final fallbackYear = int.tryParse(year) ?? 2025;
    final meta = IrbiMeta.fromJson(
      decoded['meta'] as Map<String, dynamic>,
      fallbackYear,
    );

    final features = <IrbiFeature>[];
    final allPoints = <LatLng>[];

    for (final rawFeature in decoded['features'] as List) {
      if (rawFeature is! Map<String, dynamic>) {
        continue;
      }
      final properties = rawFeature['properties'];
      final geometry = rawFeature['geometry'];
      if (properties is! Map<String, dynamic> ||
          geometry is! Map<String, dynamic>) {
        continue;
      }

      final polygons = _parseGeometry(geometry);
      if (polygons.isEmpty) {
        continue;
      }

      for (final polygon in polygons) {
        allPoints.addAll(polygon.outer);
      }

      features.add(
        IrbiFeature(
          districtCode: properties['district_code'] is String
              ? properties['district_code'] as String
              : '',
          districtName: properties['district_name'] is String
              ? properties['district_name'] as String
              : '',
          provinceName: properties['province_name'] is String
              ? properties['province_name'] as String
              : '',
          polygons: polygons,
          years: _parseYears(properties),
        ),
      );
    }

    return IrbiDistrictData(
      status: decoded['status'] is String
          ? decoded['status'] as String
          : 'available',
      meta: meta,
      features: features,
      bounds: allPoints.isEmpty
          ? LatLngBounds(const LatLng(-11.5, 94.0), const LatLng(6.5, 141.5))
          : LatLngBounds.fromPoints(allPoints),
    );
  }

  static Map<int, IrbiYearData> _parseYears(Map<String, dynamic> properties) {
    final years = <int, IrbiYearData>{};

    properties.forEach((key, value) {
      final match = RegExp(r'^irbi_(\d{4})$').firstMatch(key);
      if (match == null || value is! Map<String, dynamic>) {
        return;
      }
      final year = int.tryParse(match.group(1)!);
      if (year == null) {
        return;
      }
      years[year] = IrbiYearData.fromJson(year, value);
    });

    return years;
  }

  static List<IrbiPolygonPart> _parseGeometry(Map<String, dynamic> geometry) {
    final type = geometry['type'];
    final coordinates = geometry['coordinates'];
    if (coordinates is! List) {
      return const [];
    }

    if (type == 'Polygon') {
      final part = _parsePolygon(coordinates);
      return part == null ? const [] : [part];
    }

    if (type == 'MultiPolygon') {
      final parts = <IrbiPolygonPart>[];
      for (final polygon in coordinates) {
        if (polygon is! List) {
          continue;
        }
        final part = _parsePolygon(polygon);
        if (part != null) {
          parts.add(part);
        }
      }
      return parts;
    }

    return const [];
  }

  static IrbiPolygonPart? _parsePolygon(List<dynamic> rings) {
    if (rings.isEmpty) {
      return null;
    }

    final outer = _parseRing(rings.first);
    if (outer.length < 3) {
      return null;
    }

    final holes = <List<LatLng>>[];
    for (final ring in rings.skip(1)) {
      final parsed = _parseRing(ring);
      if (parsed.length >= 3) {
        holes.add(parsed);
      }
    }

    return IrbiPolygonPart(outer: outer, holes: holes);
  }

  static List<LatLng> _parseRing(Object? ring) {
    if (ring is! List) {
      return const [];
    }

    final points = <LatLng>[];
    for (final raw in ring) {
      if (raw is List && raw.length >= 2) {
        final longitude = raw[0];
        final latitude = raw[1];
        if (longitude is num && latitude is num) {
          points.add(LatLng(latitude.toDouble(), longitude.toDouble()));
        }
      }
    }

    return points;
  }

  @visibleForTesting
  static void clearCache() => _cache.clear();
}

class _IrbiCacheEntry {
  const _IrbiCacheEntry({required this.data, required this.savedAt});

  final IrbiDistrictData data;
  final DateTime savedAt;
}
