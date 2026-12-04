import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/admin/admin_extended_service.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test(
    'admin API sends Sanctum bearer token and surfaces role denial',
    () async {
      http.Request? captured;
      final service = AdminExtendedService(
        tokenProvider: () async => 'test-token',
        client: MockClient((request) async {
          captured = request;
          return http.Response(jsonEncode({'message': 'Forbidden'}), 403);
        }),
      );
      addTearDown(service.close);

      await expectLater(
        service.get(ApiConfig.adminEvacuationCandidates),
        throwsA(
          isA<AdminExtendedException>().having(
            (error) => error.statusCode,
            'statusCode',
            403,
          ),
        ),
      );
      expect(captured?.headers['Authorization'], 'Bearer test-token');
    },
  );

  test('warning district changes use the shared admin API endpoints', () async {
    final requests = <http.Request>[];
    final service = AdminExtendedService(
      tokenProvider: () async => 'test-token',
      client: MockClient((request) async {
        requests.add(request);
        return http.Response('{"message":"ok","data":[]}', 200);
      }),
    );
    addTearDown(service.close);

    await service.post(ApiConfig.adminWarningDistricts(12), {
      'district_codes': ['1371'],
    });
    await service.delete(ApiConfig.adminWarningDistrict(12, '1371'));

    expect(requests.map((request) => request.method), ['POST', 'DELETE']);
    expect(
      requests.first.url.path,
      '/api/v1/operations/early-warnings/12/districts',
    );
    expect(jsonDecode(requests.first.body), {
      'district_codes': ['1371'],
    });
  });

  test(
    'existing candidate targets are limited to verified-provenance posts',
    () async {
      http.Request? captured;
      final service = AdminExtendedService(
        tokenProvider: () async => 'test-token',
        client: MockClient((request) async {
          captured = request;
          return http.Response(
            jsonEncode({
              'data': [
                {
                  'id': 9,
                  'name': 'Lokasi Terverifikasi',
                  'verified_provenance': [
                    {'verification_status': 'verified'},
                  ],
                },
                {
                  'id': 10,
                  'name': 'Lokasi Tanpa Provenance',
                  'verified_provenance': [],
                },
              ],
            }),
            200,
          );
        }),
      );
      addTearDown(service.close);

      final targets = await service.fetchVerifiedEvacuationTargets(
        search: 'Padang',
      );

      expect(captured?.url.path, '/api/v1/operations/evacuation-posts');
      expect(captured?.url.queryParameters, {
        'per_page': '100',
        'search': 'Padang',
      });
      expect(targets.map((post) => post['id']), [9]);
    },
  );
}
