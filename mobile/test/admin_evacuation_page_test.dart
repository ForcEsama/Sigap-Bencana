import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/admin/admin_evacuation_page.dart';
import 'package:mobile/admin/admin_evacuation_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('shows empty operational state from an empty API response', (
    tester,
  ) async {
    final service = AdminEvacuationService(
      tokenProvider: () async => 'test-token',
      client: MockClient(
        (_) async => http.Response(jsonEncode({'data': []}), 200),
      ),
    );
    addTearDown(service.close);

    await tester.pumpWidget(
      MaterialApp(home: AdminEvacuationPage(service: service)),
    );
    await tester.pumpAndSettle();

    expect(find.text('Operasional Evakuasi'), findsOneWidget);
    expect(
      find.text('Belum ada lokasi operasional yang tersedia untuk dikelola.'),
      findsOneWidget,
    );
    expect(
      find.textContaining('Inventaris admin mencakup seluruh lokasi'),
      findsOneWidget,
    );
  });

  testWidgets(
    'shows an operational post with status, occupancy, and controls',
    (tester) async {
      final service = AdminEvacuationService(
        tokenProvider: () async => 'test-token',
        client: MockClient(
          (_) async => http.Response(
            jsonEncode({
              'data': [
                {
                  'id': 8,
                  'name': 'Gedung Evakuasi',
                  'address': 'Kota Padang',
                  'status': 'available',
                  'capacity': 120,
                  'current_occupancy': 18,
                },
              ],
            }),
            200,
          ),
        ),
      );
      addTearDown(service.close);

      await tester.pumpWidget(
        MaterialApp(home: AdminEvacuationPage(service: service)),
      );
      await tester.pumpAndSettle();

      expect(find.text('Gedung Evakuasi'), findsOneWidget);
      expect(find.text('Penghuni: 18 / 120'), findsOneWidget);
      expect(find.text('Status'), findsOneWidget);
      expect(find.text('Riwayat'), findsOneWidget);
    },
  );
}
