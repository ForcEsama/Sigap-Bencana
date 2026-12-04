import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';

class RiskMapLayer {
  const RiskMapLayer({
    required this.id,
    required this.name,
    required this.label,
    required this.disasterType,
    required this.classification,
    required this.classificationLabel,
    required this.serviceUrl,
    required this.serviceType,
    required this.metadataUrl,
    required this.legendUrl,
    required this.legendFallback,
    required this.source,
    required this.catalogUrl,
    this.dataDate,
  });

  final String id;
  final String name;
  final String label;
  final String disasterType;
  final String classification;
  final String classificationLabel;
  final Uri serviceUrl;
  final String serviceType;
  final Uri metadataUrl;
  final Uri legendUrl;
  final String legendFallback;
  final String source;
  final Uri catalogUrl;
  final String? dataDate;

  factory RiskMapLayer.fromJson(Map<String, dynamic> json) {
    final serviceUrl = _publicInaRiskUri(json['service_url']);
    final metadataUrl = _publicInaRiskUri(json['metadata_url']);
    final legendUrl = _publicInaRiskUri(json['legend_url']);
    final catalogUrl = _publicInaRiskUri(json['catalog_url']);
    final serviceType = json['service_type'];

    if (serviceType != 'ImageServer') {
      throw const RiskMapServiceException(
        'Jenis layanan peta dari server tidak didukung.',
      );
    }

    return RiskMapLayer(
      id: _requiredString(json, 'id'),
      name: _requiredString(json, 'name'),
      label: _requiredString(json, 'label'),
      disasterType: _requiredString(json, 'disaster_type'),
      classification: _requiredString(json, 'classification'),
      classificationLabel: _requiredString(json, 'classification_label'),
      serviceUrl: serviceUrl,
      serviceType: serviceType,
      metadataUrl: metadataUrl,
      legendUrl: legendUrl,
      legendFallback: _requiredString(json, 'legend_fallback'),
      source: _requiredString(json, 'source'),
      catalogUrl: catalogUrl,
      dataDate: json['data_date'] is String
          ? json['data_date'] as String
          : null,
    );
  }

  Map<String, Object?> toPlatformMap() => {
    'id': id,
    'name': name,
    'label': label,
    'disaster_type': disasterType,
    'classification': classification,
    'classification_label': classificationLabel,
    'service_url': serviceUrl.toString(),
    'service_type': serviceType,
    'metadata_url': metadataUrl.toString(),
    'legend_url': legendUrl.toString(),
    'legend_fallback': legendFallback,
    'source': source,
    'catalog_url': catalogUrl.toString(),
    'data_date': dataDate,
  };

  static String _requiredString(Map<String, dynamic> json, String key) {
    final value = json[key];
    if (value is! String || value.trim().isEmpty) {
      throw const RiskMapServiceException(
        'Konfigurasi layer peta dari server tidak lengkap.',
      );
    }

    return value.trim();
  }

  static Uri _publicInaRiskUri(Object? value) {
    if (value is! String) {
      throw const RiskMapServiceException(
        'Alamat layanan peta dari server tidak valid.',
      );
    }

    final uri = Uri.tryParse(value);
    if (uri == null ||
        uri.scheme != 'https' ||
        uri.host != 'gis.bnpb.go.id' ||
        uri.userInfo.isNotEmpty) {
      throw const RiskMapServiceException(
        'Alamat layanan peta dari server tidak diizinkan.',
      );
    }

    return uri;
  }
}

class RiskMapCatalog {
  const RiskMapCatalog({required this.layers, required this.defaultLayerId});

  final List<RiskMapLayer> layers;
  final String defaultLayerId;
}

class RiskMapService {
  RiskMapService({this.client});

  final http.Client? client;

  Future<RiskMapCatalog> fetchCatalog() async {
    try {
      final uri = Uri.parse(ApiConfig.riskLayers);
      final response =
          await (client?.get(
                    uri,
                    headers: const {'Accept': 'application/json'},
                  ) ??
                  http.get(uri, headers: const {'Accept': 'application/json'}))
              .timeout(const Duration(seconds: 10));

      if (response.statusCode != 200) {
        throw RiskMapServiceException(
          'Konfigurasi peta belum dapat dimuat (HTTP ${response.statusCode}).',
        );
      }

      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic> || decoded['data'] is! List) {
        throw const RiskMapServiceException(
          'Respons konfigurasi peta dari server tidak valid.',
        );
      }

      final layers = (decoded['data'] as List)
          .whereType<Map<String, dynamic>>()
          .map(RiskMapLayer.fromJson)
          .toList(growable: false);
      final layerIds = layers.map((layer) => layer.id).toSet();
      if (layers.isEmpty || layerIds.length != layers.length) {
        throw const RiskMapServiceException(
          'Katalog layer risiko kosong atau memiliki ID duplikat.',
        );
      }

      final meta = decoded['meta'];
      final requestedDefault = meta is Map<String, dynamic>
          ? meta['default_layer']
          : null;
      final defaultLayerId =
          requestedDefault is String && layerIds.contains(requestedDefault)
          ? requestedDefault
          : layers.first.id;

      return RiskMapCatalog(layers: layers, defaultLayerId: defaultLayerId);
    } on TimeoutException {
      throw const RiskMapServiceException(
        'Koneksi untuk memuat konfigurasi peta habis waktu.',
      );
    } on FormatException {
      throw const RiskMapServiceException(
        'Respons konfigurasi peta dari server tidak dapat dibaca.',
      );
    } on RiskMapServiceException {
      rethrow;
    } catch (_) {
      throw const RiskMapServiceException(
        'Server konfigurasi peta tidak dapat dihubungi.',
      );
    }
  }
}

class RiskMapServiceException implements Exception {
  const RiskMapServiceException(this.message);

  final String message;
}
