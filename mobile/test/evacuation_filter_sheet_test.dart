import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/evacuation/evacuation_page.dart';
import 'package:mobile/evacuation/evacuation_post.dart';
import 'package:mobile/evacuation/evacuation_service.dart';
import 'package:mobile/evacuation/widgets/evacuation_filter_sheet.dart';
import 'package:mobile/profile/location_service.dart';
import 'package:mobile/risk_map/location_analysis_service.dart';

void main() {
  testWidgets('opens the filter sheet as a modal and dismisses it', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: EvacuationPage(
          service: _FakeEvacuationService(),
          locationService: _FakeLocationService(),
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 200)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byTooltip('Filter tempat evakuasi'));
    await tester.pumpAndSettle();

    expect(find.byType(EvacuationFilterSheet), findsOneWidget);
    expect(find.text('Wilayah'), findsOneWidget);
    expect(find.text('Status'), findsOneWidget);
    expect(find.text('Padang'), findsOneWidget);
    expect(find.text('Bukittinggi'), findsOneWidget);

    await tester.tap(find.bySemanticsLabel('Tutup filter'));
    await tester.pumpAndSettle();

    expect(find.byType(EvacuationFilterSheet), findsNothing);
  });
}

/// Returns static data so the widget test never touches secure storage or the
/// network (both are unavailable under `flutter test`).
class _FakeEvacuationService extends EvacuationService {
  @override
  Future<EvacuationPlacesResult> fetchPlaces() async {
    return const EvacuationPlacesResult(
      posts: [
        EvacuationPost(
          recordId: 1,
          name: 'Gedung A',
          address: 'Padang',
          status: 'available',
          latitude: -0.9,
          longitude: 100.35,
        ),
        EvacuationPost(
          recordId: 2,
          name: 'Gedung B',
          address: 'Bukittinggi',
          status: 'full',
          latitude: -0.3,
          longitude: 100.37,
        ),
      ],
      isOffline: false,
    );
  }

  @override
  void close() {}
}

class _FakeLocationService extends LocationService {
  @override
  Future<CurrentLocation> getCurrentLocation() async {
    return CurrentLocation(
      latitude: -0.9,
      longitude: 100.35,
      accuracyMeters: 8,
      capturedAt: DateTime.utc(2026),
    );
  }
}
