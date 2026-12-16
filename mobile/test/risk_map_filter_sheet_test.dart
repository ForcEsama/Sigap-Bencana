import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/profile/location_service.dart';
import 'package:mobile/risk_map/location_analysis_service.dart';
import 'package:mobile/risk_map/risk_map_page.dart';
import 'package:mobile/risk_map/risk_map_service.dart';
import 'package:mobile/risk_map/widgets/risk_map_filter_sheet.dart';

RiskMapService _catalogService() {
  return RiskMapService(
    client: MockClient((_) async {
      return http.Response('''{
        "status": "success",
        "data": {
          "disaster_types": [
            {"id": "banjir", "name": "Banjir", "icon": "waves"}
          ],
          "layers": [
            {
              "id": "banjir-bahaya",
              "disaster_type_id": "banjir",
              "classification": "bahaya",
              "title": "Peta Bahaya Banjir",
              "date": "2024",
              "source_layer": "inarisk:banjir_bahaya",
              "style": {}
            }
          ]
        }
      }''', 200);
    }),
  );
}

void main() {
  testWidgets(
    'presents settings sheet as a modal overlay and restores on dismiss',
    (tester) async {
      await tester.pumpWidget(
        MaterialApp(
          home: RiskMapPage(
            riskMapService: _catalogService(),
            locationService: FakeLocationService(code: 'permissionDenied'),
            locationAnalysisService: LocationAnalysisService(
              client: MockClient((_) async => http.Response('{}', 200)),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Tap top bar settings button
      await tester.tap(find.byTooltip('Pengaturan peta'));
      await tester.pumpAndSettle();

      // Modal sheet is visible with header and sections
      expect(find.byType(RiskMapFilterSheet), findsOneWidget);
      expect(find.text('Jenis peta'), findsOneWidget);
      expect(find.text('Default'), findsOneWidget);
      expect(find.text('Satelit'), findsOneWidget);

      // Close button dismisses the modal
      await tester.tap(find.bySemanticsLabel('Tutup pengaturan peta'));
      await tester.pumpAndSettle();

      expect(find.byType(RiskMapFilterSheet), findsNothing);
    },
  );
}

class FakeLocationService extends LocationService {
  FakeLocationService({this.code});

  final String? code;

  @override
  Future<CurrentLocation> getCurrentLocation() async {
    if (code != null) {
      throw LocationServiceException('Denied', code: code);
    }
    return CurrentLocation(
      latitude: -0.95,
      longitude: 100.35,
      accuracyMeters: 10,
      capturedAt: DateTime.utc(2026),
    );
  }
}
