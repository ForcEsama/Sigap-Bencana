import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../profile/location_service.dart';

class LocationAnalysisResult {
  const LocationAnalysisResult({
    required this.administrativeStatus,
    required this.irbiStatus,
    required this.warningStatus,
    required this.year,
    this.district,
    this.province,
    this.score,
    this.riskClass,
    this.warnings = const [],
    this.unstructuredWarningCount = 0,
    this.warningReason,
  });

  final String administrativeStatus;
  final String irbiStatus;
  final String warningStatus;
  final int? year;
  final String? district;
  final String? province;
  final double? score;
  final String? riskClass;
  final List<LocationWarning> warnings;
  final int unstructuredWarningCount;
  final String? warningReason;

  factory LocationAnalysisResult.fromResponse(Map<String, dynamic> response) {
    final data = response['data'];
    if (data is! Map<String, dynamic>) {
      throw const LocationAnalysisException(
        'Respons analisis lokasi dari server tidak dikenali.',
      );
    }

    final area = _asMap(data['administrative_area']);
    final district = _asMap(area['district']);
    final province = _asMap(area['province']);
    final irbi = _asMap(data['irbi']);
    final multiHazard = _asMap(irbi['multi_hazard']);
    final scoreValue = multiHazard['score'];
    final warnings = _asMap(data['warnings']);
    final warningItems = warnings['items'];

    return LocationAnalysisResult(
      administrativeStatus: _stringOr(area['status'], 'unavailable'),
      irbiStatus: _stringOr(irbi['status'], 'unavailable'),
      warningStatus: _stringOr(warnings['status'], 'unavailable'),
      year: irbi['year'] is num ? (irbi['year'] as num).toInt() : null,
      district: _nonEmptyString(district['name']),
      province: _nonEmptyString(province['name']),
      score: scoreValue is num ? scoreValue.toDouble() : null,
      riskClass: _nonEmptyString(multiHazard['risk_class']),
      warnings: warningItems is List
          ? warningItems
                .whereType<Map<String, dynamic>>()
                .map(LocationWarning.fromMap)
                .toList(growable: false)
          : const [],
      unstructuredWarningCount: warnings['unstructured_count'] is num
          ? (warnings['unstructured_count'] as num).toInt()
          : 0,
      warningReason: _nonEmptyString(warnings['reason']),
    );
  }

  static Map<String, dynamic> _asMap(Object? value) =>
      value is Map<String, dynamic> ? value : const {};

  static String _stringOr(Object? value, String fallback) =>
      value is String && value.isNotEmpty ? value : fallback;

  static String? _nonEmptyString(Object? value) =>
      value is String && value.trim().isNotEmpty ? value.trim() : null;
}

class LocationWarning {
  const LocationWarning({
    required this.title,
    this.disasterType,
    this.urgency,
    this.startsAt,
    this.expiresAt,
    this.source,
    this.sourceUrl,
    this.sourcePublishedAt,
    this.matchReason,
    this.affectedDistricts = const [],
  });

  final String title;
  final String? disasterType;
  final String? urgency;
  final String? startsAt;
  final String? expiresAt;
  final String? source;
  final String? sourceUrl;
  final String? sourcePublishedAt;
  final String? matchReason;
  final List<String> affectedDistricts;

  factory LocationWarning.fromMap(Map<String, dynamic> value) {
    final rawDistricts = value['affected_districts'];
    final districts = rawDistricts is List
        ? rawDistricts
              .whereType<Map<String, dynamic>>()
              .map((district) {
                final name = LocationAnalysisResult._nonEmptyString(
                  district['name'],
                );
                final province = LocationAnalysisResult._nonEmptyString(
                  district['province'],
                );
                final code = LocationAnalysisResult._nonEmptyString(
                  district['code'],
                );
                return [
                      name,
                      province,
                    ].whereType<String>().join(', ').isNotEmpty
                    ? [name, province].whereType<String>().join(', ')
                    : code;
              })
              .whereType<String>()
              .toList(growable: false)
        : const <String>[];

    return LocationWarning(
      title: LocationAnalysisResult._stringOr(
        value['title'],
        'Peringatan resmi',
      ),
      disasterType: LocationAnalysisResult._nonEmptyString(
        value['disaster_type'],
      ),
      urgency: LocationAnalysisResult._nonEmptyString(value['urgency']),
      startsAt: LocationAnalysisResult._nonEmptyString(value['starts_at']),
      expiresAt: LocationAnalysisResult._nonEmptyString(value['expires_at']),
      source: LocationAnalysisResult._nonEmptyString(value['source']),
      sourceUrl: LocationAnalysisResult._nonEmptyString(value['source_url']),
      sourcePublishedAt: LocationAnalysisResult._nonEmptyString(
        value['source_published_at'],
      ),
      matchReason: LocationAnalysisResult._nonEmptyString(
        value['match_reason'],
      ),
      affectedDistricts: districts,
    );
  }
}

class LocationAnalysisService {
  LocationAnalysisService({this.client});

  final http.Client? client;

  Future<LocationAnalysisResult> analyze(CurrentLocation location) async {
    final uri = Uri.parse(ApiConfig.locationAnalysis);
    try {
      final request = client != null
          ? client!.post(
              uri,
              headers: const {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
              },
              body: jsonEncode({
                'latitude': location.latitude,
                'longitude': location.longitude,
                'year': 2025,
              }),
            )
          : http.post(
              uri,
              headers: const {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
              },
              body: jsonEncode({
                'latitude': location.latitude,
                'longitude': location.longitude,
                'year': 2025,
              }),
            );
      final response = await request.timeout(const Duration(seconds: 15));
      if (response.statusCode != 200) {
        throw LocationAnalysisException(
          response.statusCode == 429
              ? 'Permintaan terlalu sering. Tunggu sebentar lalu coba lagi.'
              : 'Analisis lokasi gagal dimuat (HTTP ${response.statusCode}).',
        );
      }

      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic>) {
        throw const LocationAnalysisException(
          'Respons analisis lokasi dari server tidak dikenali.',
        );
      }
      return LocationAnalysisResult.fromResponse(decoded);
    } on TimeoutException {
      throw const LocationAnalysisException(
        'Koneksi analisis lokasi habis waktu. Periksa internet lalu coba lagi.',
      );
    } on FormatException {
      throw const LocationAnalysisException(
        'Respons analisis lokasi dari server tidak dapat dibaca.',
      );
    } on LocationAnalysisException {
      rethrow;
    } catch (_) {
      throw const LocationAnalysisException(
        'Server analisis lokasi tidak dapat dihubungi. Periksa koneksi lalu coba lagi.',
      );
    }
  }
}

class LocationAnalysisException implements Exception {
  const LocationAnalysisException(this.message);

  final String message;
}
