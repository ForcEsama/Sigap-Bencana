import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/admin/admin_evacuation_service.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('status and occupancy use admin endpoints and bearer token', () async {
    final requests = <http.Request>[];
    final service = AdminEvacuationService(
      tokenProvider: () async => 'test-token',
      requestUuidProvider: () => '123e4567-e89b-42d3-a456-426614174000',
      client: MockClient((request) async {
        requests.add(request);
        return http.Response(jsonEncode({'message': 'ok', 'data': {}}), 200);
      }),
    );
    addTearDown(service.close);

    await service.updateStatus(8, status: 'inactive', reason: 'Perbaikan');
    await service.updateOccupancy(
      8,
      currentOccupancy: 12,
      reason: 'Pendataan lapangan',
    );

    expect(requests[0].method, 'PATCH');
    expect(
      requests[0].url.toString(),
      ApiConfig.evacuationOperationalStatus(8),
    );
    expect(requests[0].headers['Authorization'], 'Bearer test-token');
    expect(jsonDecode(requests[0].body), {
      'status': 'inactive',
      'reason': 'Perbaikan',
      'request_uuid': '123e4567-e89b-42d3-a456-426614174000',
    });
    expect(
      requests[1].url.toString(),
      ApiConfig.evacuationOperationalOccupancy(8),
    );
    expect(jsonDecode(requests[1].body), {
      'current_occupancy': 12,
      'reason': 'Pendataan lapangan',
      'request_uuid': '123e4567-e89b-42d3-a456-426614174000',
    });
  });

  test('history and admin inventory parse Laravel envelopes', () async {
    final service = AdminEvacuationService(
      tokenProvider: () async => 'test-token',
      client: MockClient((request) async {
        if (request.url.path.endsWith('/history')) {
          return http.Response(
            jsonEncode({
              'data': [
                {
                  'action_type': 'status_changed',
                  'reason': 'Pemeriksaan rutin',
                  'actor': 'Admin',
                  'occurred_at': '2026-11-21T10:00:00Z',
                  'before': {'status': 'active'},
                  'after': {'status': 'inactive'},
                },
              ],
              'links': {},
              'meta': {'total': 1},
            }),
            200,
          );
        }
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 8,
                'name': 'Gedung Evakuasi',
                'address': 'Kota Padang',
                'status': 'full',
                'capacity': 100,
                'current_occupancy': 100,
              },
            ],
          }),
          200,
        );
      }),
    );
    addTearDown(service.close);

    final posts = await service.fetchInventory(
      status: 'inactive',
      search: 'Gedung',
    );
    final history = await service.fetchHistory(8);

    expect(posts.single.name, 'Gedung Evakuasi');
    expect(posts.single.status, 'full');
    expect(history.single.actor, 'Admin');
    expect(history.single.before?['status'], 'active');
  });

  test(
    'unauthorized and forbidden responses are surfaced distinctly',
    () async {
      for (final (statusCode, expectedCode) in [(401, 401), (403, 403)]) {
        final service = AdminEvacuationService(
          tokenProvider: () async => 'test-token',
          client: MockClient((_) async => http.Response('{}', statusCode)),
        );
        await expectLater(
          service.fetchPubliclyAvailablePosts(),
          throwsA(
            isA<AdminEvacuationException>().having(
              (error) => error.statusCode,
              'statusCode',
              expectedCode,
            ),
          ),
        );
        service.close();
      }
    },
  );

  test('missing token prevents an operational request', () async {
    var requestSent = false;
    final service = AdminEvacuationService(
      tokenProvider: () async => null,
      client: MockClient((_) async {
        requestSent = true;
        return http.Response('{}', 200);
      }),
    );
    addTearDown(service.close);

    await expectLater(
      service.fetchPubliclyAvailablePosts(),
      throwsA(isA<AdminEvacuationException>()),
    );
    expect(requestSent, isFalse);
  });
}
