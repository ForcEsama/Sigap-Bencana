import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/profile/location_service.dart';
import 'package:mobile/risk_map/location_analysis_service.dart';
import 'package:mobile/risk_map/risk_map_page.dart';
import 'package:mobile/risk_map/risk_map_service.dart';

void main() {
  testWidgets('does not request permission until the user taps location', (
    tester,
  ) async {
    final locationService = FakeLocationService(code: 'permissionDenied');
    await tester.pumpWidget(
      MaterialApp(
        home: RiskMapPage(
          riskMapService: catalogService(),
          locationService: locationService,
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 200)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(locationService.calls, 0);
    await tester.tap(find.byTooltip('Gunakan lokasi saya'));
    await tester.pumpAndSettle();

    expect(locationService.calls, 1);
    expect(find.textContaining('Izin lokasi tidak diberikan'), findsOneWidget);
    expect(locationService.savedLocationCalls, 0);
  });

  testWidgets('shows permanent permission denial guidance and retry', (
    tester,
  ) async {
    final locationService = FakeLocationService(
      code: 'permissionDeniedForever',
    );
    await tester.pumpWidget(
      MaterialApp(
        home: RiskMapPage(
          riskMapService: catalogService(),
          locationService: locationService,
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 200)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Gunakan lokasi saya'));
    await tester.pumpAndSettle();

    expect(find.textContaining('ditolak permanen'), findsOneWidget);
    expect(find.text('Coba lagi'), findsOneWidget);
  });

  testWidgets('shows a GPS-disabled message and allows retry', (tester) async {
    final locationService = FakeLocationService(code: 'locationDisabled');
    await tester.pumpWidget(
      MaterialApp(
        home: RiskMapPage(
          riskMapService: catalogService(),
          locationService: locationService,
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 200)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Gunakan lokasi saya'));
    await tester.pumpAndSettle();

    expect(find.textContaining('Aktifkan GPS'), findsOneWidget);
    expect(find.text('Coba lagi'), findsOneWidget);
  });

  testWidgets(
    'renders unavailable area and null IRBI without treating it as zero',
    (tester) async {
      final locationService = FakeLocationService();
      final analysisClient = MockClient(
        (_) async => http.Response(
          jsonEncode({
            'data': {
              'administrative_area': {'status': 'not_found'},
              'irbi': {
                'status': 'unavailable',
                'year': 2025,
                'multi_hazard': {'score': null, 'risk_class': null},
              },
              'warnings': {
                'status': 'unavailable',
                'reason': 'structured_affected_area_codes_unavailable',
                'unstructured_count': 1,
                'items': [],
              },
              'hazard_at_coordinate': {'status': 'not_available'},
            },
          }),
          200,
        ),
      );
      await tester.pumpWidget(
        MaterialApp(
          home: RiskMapPage(
            riskMapService: catalogService(),
            locationService: locationService,
            locationAnalysisService: LocationAnalysisService(
              client: analysisClient,
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byTooltip('Gunakan lokasi saya'));
      await tester.pumpAndSettle();

      expect(
        find.textContaining('bukan pernyataan bahwa lokasi aman'),
        findsOneWidget,
      );
      expect(
        find.textContaining('Data indeks IRBI 2025 tidak tersedia'),
        findsOneWidget,
      );
      expect(
        find.textContaining(
          'Peringatan aktif belum memiliki wilayah terstruktur',
        ),
        findsOneWidget,
      );
      expect(find.textContaining('0.00'), findsNothing);
      expect(locationService.savedLocationCalls, 0);
    },
  );

  testWidgets('shows matched warning with urgency, area and source', (
    tester,
  ) async {
    final locationService = FakeLocationService();
    final analysisClient = MockClient(
      (_) async => http.Response(
        jsonEncode({
          'data': {
            'administrative_area': {
              'status': 'matched',
              'district': {'name': 'KOTA PADANG'},
              'province': {'name': 'SUMATERA BARAT'},
            },
            'irbi': {
              'status': 'unavailable',
              'year': 2025,
              'multi_hazard': {'score': null, 'risk_class': null},
            },
            'warnings': {
              'status': 'available',
              'unstructured_count': 0,
              'items': [
                {
                  'title': 'Peringatan hujan lebat',
                  'disaster_type': 'cuaca',
                  'urgency': 'Immediate',
                  'starts_at': '2026-11-17T09:00:00+07:00',
                  'expires_at': '2026-11-17T11:00:00+07:00',
                  'source': 'BMKG',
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
      ),
    );
    await tester.pumpWidget(
      MaterialApp(
        home: RiskMapPage(
          riskMapService: catalogService(),
          locationService: locationService,
          locationAnalysisService: LocationAnalysisService(
            client: analysisClient,
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Gunakan lokasi saya'));
    await tester.pumpAndSettle();

    expect(find.text('Peringatan hujan lebat'), findsOneWidget);
    expect(find.textContaining('Urgensi: Immediate'), findsOneWidget);
    expect(find.textContaining('KOTA PADANG, SUMATERA BARAT'), findsOneWidget);
    expect(find.textContaining('Sumber: BMKG'), findsOneWidget);
  });
}

RiskMapService catalogService() {
  return RiskMapService(
    client: MockClient(
      (_) async => http.Response(
        jsonEncode({
          'data': [
            {
              'id': 'banjir',
              'name': 'layer_risiko_banjir',
              'label': 'Banjir',
              'disaster_type': 'banjir',
              'classification': 'risk',
              'classification_label': 'Peta risiko',
              'service_url': 'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir/ImageServer',
              'service_type': 'ImageServer',
              'metadata_url': 'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir/ImageServer?f=json',
              'legend_url': 'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir/ImageServer/legend?f=json',
              'legend_fallback': 'Legenda tidak tersedia',
              'source': 'InaRISK / BNPB',
              'catalog_url':
                  'https://gis.bnpb.go.id/server/rest/services/inarisk',
              'data_date': null,
            },
          ],
          'meta': {'default_layer': 'banjir'},
        }),
        200,
      ),
    ),
  );
}

class FakeLocationService extends LocationService {
  FakeLocationService({this.code});

  final String? code;
  int calls = 0;
  int savedLocationCalls = 0;

  @override
  Future<CurrentLocation> getCurrentLocation() async {
    calls++;
    if (code != null) {
      throw LocationServiceException('Lokasi tidak dapat diambil.', code: code);
    }
    return CurrentLocation(
      latitude: -0.95,
      longitude: 100.35,
      accuracyMeters: 10,
      capturedAt: DateTime.utc(2026),
    );
  }

  @override
  Future<void> saveLastDetectedLocation(CurrentLocation location) async {
    savedLocationCalls++;
  }
}
