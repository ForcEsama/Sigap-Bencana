import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/admin/admin_operations_service.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test(
    'fetches Laravel admin queue using Sanctum bearer authentication',
    () async {
      late http.Request sentRequest;
      final service = AdminOperationsService(
        tokenProvider: () async => 'admin-test-token',
        client: MockClient((request) async {
          sentRequest = request;
          return http.Response(
            jsonEncode({
              'data': {
                'reports': [
                  {
                    'id': 3,
                    'title': 'Laporan banjir',
                    'disaster_type': 'banjir',
                    'verification_status': 'verified',
                    'handling_status': 'unhandled',
                  },
                ],
                'sos': [],
                'field_officers': [],
              },
            }),
            200,
          );
        }),
      );
      addTearDown(service.close);

      final queue = await service.fetchQueue();

      expect(sentRequest.url.toString(), ApiConfig.adminQueue);
      expect(sentRequest.headers['Authorization'], 'Bearer admin-test-token');
      expect(queue.reports.single.title, 'Laporan banjir');
      expect(queue.sosRequests, isEmpty);
    },
  );

  test(
    'sends report handling changes only to the existing Laravel endpoint',
    () async {
      late http.Request sentRequest;
      final service = AdminOperationsService(
        tokenProvider: () async => 'admin-test-token',
        client: MockClient((request) async {
          sentRequest = request;
          return http.Response(jsonEncode({'message': 'ok', 'data': {}}), 200);
        }),
      );
      addTearDown(service.close);

      await service.updateReportHandling(
        14,
        status: 'resolved',
        notes: 'Penanganan selesai',
      );

      expect(sentRequest.method, 'PATCH');
      expect(sentRequest.url.toString(), ApiConfig.reportHandling(14));
      expect(sentRequest.headers['Authorization'], 'Bearer admin-test-token');
      expect(jsonDecode(sentRequest.body), {
        'status': 'resolved',
        'notes': 'Penanganan selesai',
      });
    },
  );

  test(
    'surfaces API 401 and 403 without hiding backend authorization',
    () async {
      for (final code in [401, 403]) {
        final service = AdminOperationsService(
          tokenProvider: () async => 'admin-test-token',
          client: MockClient((_) async => http.Response('{}', code)),
        );
        await expectLater(
          service.fetchQueue(),
          throwsA(
            isA<AdminOperationsException>().having(
              (error) => error.statusCode,
              'statusCode',
              code,
            ),
          ),
        );
        service.close();
      }
    },
  );
}
