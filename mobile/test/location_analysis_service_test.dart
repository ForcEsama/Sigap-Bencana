import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/profile/location_service.dart';
import 'package:mobile/risk_map/location_analysis_service.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  test(
    'posts coordinates to the Laravel endpoint and parses administrative IRBI',
    () async {
      final location = CurrentLocation(
        latitude: -0.95,
        longitude: 100.35,
        accuracyMeters: 8,
        capturedAt: DateTime.utc(2026),
      );
      Uri? requestedUri;
      Map<String, dynamic>? requestBody;
      String? method;
      final client = MockClient((request) async {
        requestedUri = request.url;
        requestBody = jsonDecode(request.body) as Map<String, dynamic>;
        method = request.method;
        return http.Response(
          jsonEncode({
            'data': {
              'administrative_area': {
                'status': 'matched',
                'district': {'name': 'KOTA PADANG'},
                'province': {'name': 'SUMATERA BARAT'},
              },
              'irbi': {
                'status': 'available',
                'year': 2025,
                'scope': 'district_administrative_index',
                'multi_hazard': {'score': 123.45, 'risk_class': 'sedang'},
              },
              'warnings': {
                'status': 'available',
                'reason': null,
                'unstructured_count': 0,
                'items': [
                  {
                    'title': 'Peringatan hujan lebat',
                    'disaster_type': 'cuaca',
                    'urgency': 'Immediate',
                    'starts_at': '2026-11-17T09:00:00+07:00',
                    'expires_at': '2026-11-17T11:00:00+07:00',
                    'source': 'BMKG',
                    'source_url': 'https://bmkg.go.id/peringatan',
                    'source_published_at': '2026-11-17T08:55:00+07:00',
                    'match_reason': 'exact_district_code_match',
                    'affected_districts': [
                      {
                        'code': '1371',
                        'name': 'KOTA PADANG',
                        'province': 'SUMATERA BARAT',
                      },
                    ],
                  },
                ],
              },
              'hazard_at_coordinate': {'status': 'not_available'},
            },
          }),
          200,
        );
      });

      final result = await LocationAnalysisService(client: client)
          .analyze(location);

      expect(method, 'POST');
      expect(requestedUri.toString(), ApiConfig.locationAnalysis);
      expect(requestBody, {
        'latitude': -0.95,
        'longitude': 100.35,
        'year': 2025,
      });
      expect(result.district, 'KOTA PADANG');
      expect(result.province, 'SUMATERA BARAT');
      expect(result.score, 123.45);
      expect(result.warningStatus, 'available');
      expect(result.warnings, hasLength(1));
      expect(result.warnings.single.title, 'Peringatan hujan lebat');
      expect(result.warnings.single.affectedDistricts, [
        'KOTA PADANG, SUMATERA BARAT',
      ]);
    },
  );

  test('keeps missing IRBI scores null and preserves unavailable statuses', () {
    final result = LocationAnalysisResult.fromResponse({
      'data': {
        'administrative_area': {'status': 'not_found'},
        'irbi': {
          'status': 'unavailable',
          'year': 2025,
          'multi_hazard': {'score': null, 'risk_class': null},
        },
        'warnings': {'status': 'unavailable', 'items': []},
      },
    });

    expect(result.administrativeStatus, 'not_found');
    expect(result.irbiStatus, 'unavailable');
    expect(result.score, isNull);
    expect(result.riskClass, isNull);
    expect(result.warningStatus, 'unavailable');
  });

  test('reports API errors without fabricating an empty result', () async {
    final client = MockClient((_) async => http.Response('{}', 429));
    final location = CurrentLocation(
      latitude: -0.95,
      longitude: 100.35,
      accuracyMeters: 8,
      capturedAt: DateTime.utc(2026),
    );

    await expectLater(
      LocationAnalysisService(client: client).analyze(location),
      throwsA(
        isA<LocationAnalysisException>().having(
          (error) => error.message,
          'message',
          contains('terlalu sering'),
        ),
      ),
    );
  });
}
