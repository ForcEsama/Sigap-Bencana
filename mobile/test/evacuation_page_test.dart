import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/evacuation/evacuation_page.dart';
import 'package:mobile/evacuation/evacuation_post.dart';
import 'package:mobile/evacuation/evacuation_service.dart';
import 'package:mobile/evacuation/widgets/evacuation_details_sheet.dart';
import 'package:mobile/evacuation/widgets/evacuation_list_sheet.dart';
import 'package:mobile/evacuation/widgets/evacuation_map_button.dart';
import 'package:mobile/evacuation/widgets/evacuation_route_sheet.dart';
import 'package:mobile/evacuation/widgets/evacuation_top_bar.dart';
import 'package:mobile/profile/location_service.dart';
import 'package:mobile/risk_map/location_analysis_service.dart';

void main() {
  testWidgets('detects a location, opens details and shows the road route', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(430, 932);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: EvacuationPage(
          service: _FakeEvacuationService(),
          locationService: _FakeLocationService(),
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 500)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    // Both verified posts start in the list.
    expect(find.text('Gedung A'), findsOneWidget);
    expect(find.text('Gedung B'), findsOneWidget);

    // Detect a location: the panel collapses first so the map is revealed,
    // then the nearby result loads underneath it.
    await tester.tap(find.text('Gunakan lokasi saya'));
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);
    expect(find.text('Perbarui lokasi saya'), findsOneWidget);

    final viewportHeight =
        tester.view.physicalSize.height / tester.view.devicePixelRatio;
    final collapsedHeight = tester
        .getSize(find.byType(EvacuationListSheet))
        .height;
    expect(
      collapsedHeight,
      closeTo(viewportHeight * 0.22, 2),
      reason: 'the location action collapses the panel before it runs',
    );

    // Bring the panel back up to reach the nearby result.
    await tester.drag(
      find.byKey(const Key('evacuationSheetHandle')),
      const Offset(0, -260),
    );
    await tester.pumpAndSettle();

    expect(find.text('Gedung B'), findsOneWidget);
    expect(find.text('Gedung A'), findsNothing);

    // Open details from the list card.
    final card = find.text('Gedung B');
    await tester.ensureVisible(card);
    await tester.pumpAndSettle();
    await tester.tap(card);
    await tester.pumpAndSettle();

    expect(find.text('Kembali ke daftar'), findsOneWidget);
    expect(find.text('Lihat rute / navigasi'), findsOneWidget);

    // The panel grows only as tall as needed to fit the details content.
    final detailsHeight = tester
        .getSize(find.byType(EvacuationDetailsSheet))
        .height;
    expect(
      detailsHeight,
      closeTo(viewportHeight * 0.60, 2),
      reason: 'the details panel should fit its content without filling the whole screen',
    );
    expect(
      find.byType(EvacuationLocationButton),
      findsOneWidget,
      reason: 'the floating location button stays above the content-fitted details sheet',
    );

    final directions = find.text('Lihat rute / navigasi');
    await tester.ensureVisible(directions);
    await tester.pumpAndSettle();
    await tester.tap(directions);
    await tester.pumpAndSettle();

    // The route sheet replaces the details sheet.
    expect(find.text('Rute jalan'), findsOneWidget);
    expect(find.text('2,5 km'), findsOneWidget);
    expect(find.text('7 menit'), findsOneWidget);
    expect(find.text('Buka navigasi'), findsOneWidget);

    final routeTop = tester.getTopLeft(find.byType(EvacuationRouteSheet)).dy;
    final routeHeight = tester
        .getSize(find.byType(EvacuationRouteSheet))
        .height;
    expect(routeHeight, closeTo(viewportHeight * 0.36, 2));
    expect(
      routeTop - tester.getBottomLeft(find.byType(EvacuationLocationButton)).dy,
      closeTo(12, 1.5),
    );
  });

  testWidgets(
    'labels the straight-line fallback honestly when routing is unavailable',
    (tester) async {
      tester.view.physicalSize = const Size(430, 932);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      await tester.pumpWidget(
        MaterialApp(
          home: EvacuationPage(
            service: _FakeEvacuationService(directionsAvailable: false),
            locationService: _FakeLocationService(),
            locationAnalysisService: LocationAnalysisService(
              client: MockClient((_) async => http.Response('{}', 500)),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.text('Gunakan lokasi saya'));
      await tester.pumpAndSettle();

      await tester.drag(
        find.byKey(const Key('evacuationSheetHandle')),
        const Offset(0, -260),
      );
      await tester.pumpAndSettle();

      final card = find.text('Gedung B');
      await tester.ensureVisible(card);
      await tester.pumpAndSettle();
      await tester.tap(card);
      await tester.pumpAndSettle();

      final directions = find.text('Lihat rute / navigasi');
      await tester.ensureVisible(directions);
      await tester.pumpAndSettle();
      await tester.tap(directions);
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      expect(find.text('Perkiraan garis lurus'), findsOneWidget);
      expect(find.text('Rute jalan'), findsNothing);
      expect(find.text('Jarak garis lurus'), findsOneWidget);
      expect(find.textContaining('bukan rute jalan'), findsOneWidget);
      expect(find.text('Buka navigasi'), findsOneWidget);
    },
  );

  testWidgets('holds its layout and tap targets on a narrow phone', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 568);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: EvacuationPage(
          service: _FakeEvacuationService(),
          locationService: _FakeLocationService(),
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 500)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);

    // The floating controls keep the 44 px minimum tap target.
    for (final tooltip in const [
      'Kembali',
      'Filter tempat evakuasi',
      'Muat ulang',
    ]) {
      expect(
        tester.getSize(find.byTooltip(tooltip)).height,
        greaterThanOrEqualTo(44),
        reason: '$tooltip should keep a 44 px tap target',
      );
    }

    // Detect a location: the panel collapses first, and the short screen still
    // fits its pinned header without overflowing.
    await tester.tap(find.text('Gunakan lokasi saya'));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    expect(find.text('Gedung B'), findsOneWidget);

    final collapsedHeight = tester
        .getSize(find.byType(EvacuationListSheet))
        .height;
    expect(
      collapsedHeight,
      greaterThanOrEqualTo(195),
      reason: 'the collapsed panel keeps room for its pinned header',
    );

    // The compact summary pill stays out of the map's way and opens details on tap.
    expect(find.byIcon(Icons.info_outline_rounded), findsOneWidget);
    await tester.tap(find.byIcon(Icons.info_outline_rounded));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    expect(find.text('Indeks IRBI'), findsOneWidget);
  });

  testWidgets('keeps the location action glued to the panel as it resizes', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(430, 932);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: EvacuationPage(
          service: _FakeEvacuationService(),
          locationService: _FakeLocationService(),
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 500)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Gunakan lokasi saya'));
    await tester.pumpAndSettle();

    // Distance from the button's bottom edge to the panel's top edge. Anchoring
    // the action above the sheet means this stays constant (the 12 px gap) no
    // matter where the sheet is.
    double gapToPanel() {
      final buttonBottom = tester
          .getBottomLeft(find.byType(EvacuationLocationButton))
          .dy;
      final panelTop = tester.getTopLeft(find.byType(EvacuationListSheet)).dy;
      return panelTop - buttonBottom;
    }

    expect(gapToPanel(), closeTo(12, 1.5));

    // The location action collapsed the panel, so the button is already at its
    // lowest anchored position.
    final collapsedBottom = tester
        .getBottomLeft(find.byType(EvacuationLocationButton))
        .dy;

    // Drag the panel up by its handle; the button must rise with it.
    await tester.drag(
      find.byKey(const Key('evacuationSheetHandle')),
      const Offset(0, -200),
    );
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);
    final expandedBottom = tester
        .getBottomLeft(find.byType(EvacuationLocationButton))
        .dy;
    expect(expandedBottom, lessThan(collapsedBottom - 150));
    expect(gapToPanel(), closeTo(12, 1.5));

    // Drag it back down; the button follows down and stays glued.
    await tester.drag(
      find.byKey(const Key('evacuationSheetHandle')),
      const Offset(0, 120),
    );
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);
    final shrunkBottom = tester
        .getBottomLeft(find.byType(EvacuationLocationButton))
        .dy;
    expect(shrunkBottom, greaterThan(expandedBottom + 80));
    expect(gapToPanel(), closeTo(12, 1.5));

    // Drag the panel up near the top bar; the button retracts cleanly instead
    // of overlapping the header, then reappears when pulled back down.
    await tester.drag(
      find.byKey(const Key('evacuationSheetHandle')),
      const Offset(0, -600),
    );
    await tester.pumpAndSettle();

    expect(find.byType(EvacuationLocationButton), findsNothing);

    await tester.drag(
      find.byKey(const Key('evacuationSheetHandle')),
      const Offset(0, 350),
    );
    await tester.pumpAndSettle();

    expect(find.byType(EvacuationLocationButton), findsOneWidget);
    expect(gapToPanel(), closeTo(12, 1.5));
  });

  testWidgets('tapping the map collapses the panel to its peek', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(430, 932);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: EvacuationPage(
          service: _FakeEvacuationService(),
          locationService: _FakeLocationService(),
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 500)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    final viewportHeight =
        tester.view.physicalSize.height / tester.view.devicePixelRatio;

    // The list opens at its browsing size.
    expect(
      tester.getSize(find.byType(EvacuationListSheet)).height,
      closeTo(viewportHeight * 0.42, 2),
    );

    // Tap the empty map between the header and the panel.
    await tester.tapAt(const Offset(215, 300));
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);
    expect(
      tester.getSize(find.byType(EvacuationListSheet)).height,
      closeTo(viewportHeight * 0.22, 2),
    );
    // The panel is collapsed, not dismissed.
    expect(find.byType(EvacuationListSheet), findsOneWidget);

    // Tapping again while already collapsed changes nothing.
    await tester.tapAt(const Offset(215, 300));
    await tester.pumpAndSettle();
    expect(
      tester.getSize(find.byType(EvacuationListSheet)).height,
      closeTo(viewportHeight * 0.22, 2),
    );
    // Drain the map's double-tap timer so the test ends cleanly.
    await tester.pump(const Duration(milliseconds: 300));
  });

  testWidgets('tapping the header card leaves the panel open', (tester) async {
    tester.view.physicalSize = const Size(430, 932);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: EvacuationPage(
          service: _FakeEvacuationService(),
          locationService: _FakeLocationService(),
          locationAnalysisService: LocationAnalysisService(
            client: MockClient((_) async => http.Response('{}', 500)),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    final viewportHeight =
        tester.view.physicalSize.height / tester.view.devicePixelRatio;
    final header = tester.getRect(find.byType(EvacuationTopBar));

    // Tap the card's own padding, away from its buttons: the header absorbs the
    // hit so the map underneath never treats it as a background tap.
    await tester.tapAt(header.topLeft + const Offset(4, 4));
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);
    expect(
      tester.getSize(find.byType(EvacuationListSheet)).height,
      closeTo(viewportHeight * 0.42, 2),
    );
    // Drain the map's double-tap timer so the test ends cleanly.
    await tester.pump(const Duration(milliseconds: 300));
  });
}

/// Static data: `flutter test` cannot reach the network or secure storage.
class _FakeEvacuationService extends EvacuationService {
  _FakeEvacuationService({this.directionsAvailable = true});

  final bool directionsAvailable;
  static const _gedungA = EvacuationPost(
    recordId: 1,
    name: 'Gedung A',
    address: 'Padang',
    status: 'available',
    latitude: -0.9,
    longitude: 100.35,
  );

  static const _gedungB = EvacuationPost(
    recordId: 2,
    name: 'Gedung B',
    address: 'Padang',
    status: 'full',
    latitude: -0.91,
    longitude: 100.36,
  );

  @override
  Future<EvacuationPlacesResult> fetchPlaces() async {
    return const EvacuationPlacesResult(
      posts: [_gedungA, _gedungB],
      isOffline: false,
    );
  }

  @override
  Future<NearbyEvacuationPlacesResult> fetchNearby({
    required double latitude,
    required double longitude,
    double radiusKm = 25,
  }) async {
    return const NearbyEvacuationPlacesResult(
      posts: [
        EvacuationPost(
          recordId: 2,
          name: 'Gedung B',
          address: 'Padang',
          status: 'full',
          latitude: -0.91,
          longitude: 100.36,
          distanceKm: 1.2,
        ),
      ],
      radiusKm: 5,
    );
  }

  @override
  Future<Map<String, dynamic>> fetchDirections(
    int postId, {
    required double latitude,
    required double longitude,
  }) async {
    if (!directionsAvailable) {
      return {
        'status': 'unavailable',
        'message': 'Rute jalan belum tersedia. Jarak terdekat yang tersedia adalah garis lurus.',
      };
    }
    return {
      'status': 'available',
      'distance_km': 2.5,
      'duration_minutes': 7,
      'provider': 'OSRM',
      'geometry': [
        [-0.9, 100.35],
        [-0.905, 100.355],
      ],
    };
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

  @override
  Future<void> saveLastDetectedLocation(CurrentLocation location) async {}
}
