import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/evacuation/evacuation_controller.dart';
import 'package:mobile/evacuation/evacuation_route.dart';
import 'package:mobile/evacuation/evacuation_service.dart';
import 'package:mobile/profile/location_service.dart';
import 'package:mobile/risk_map/location_analysis_service.dart';

const _placesResponse = {
  'data': [
    {
      'id': 1,
      'name': 'Gedung A',
      'address': 'Padang',
      'latitude': -0.9,
      'longitude': 100.35,
      'has_valid_coordinates': true,
      'status': 'available',
    },
    {
      'id': 2,
      'name': 'Gedung B',
      'address': 'Padang',
      'latitude': -0.91,
      'longitude': 100.36,
      'has_valid_coordinates': true,
      'status': 'full',
    },
    {
      'id': 3,
      'name': 'Gedung C',
      'address': 'Bukittinggi',
      'latitude': -0.3,
      'longitude': 100.37,
      'has_valid_coordinates': true,
      'status': 'almost_full',
    },
    {
      'id': 4,
      'name': 'Kandidat TEA A1',
      'is_planning_candidate': true,
      'has_candidate_coordinates': true,
      'address': 'Padang',
      'latitude': -0.92,
      'longitude': 100.34,
      'status': 'inactive',
    },
  ],
};

const _nearbyResponse = {
  'data': [
    {
      'id': 2,
      'name': 'Gedung B',
      'address': 'Padang',
      'latitude': -0.91,
      'longitude': 100.36,
      'has_valid_coordinates': true,
      'status': 'full',
      'distance_km': 1.2,
    },
  ],
  'meta': {'radius_km': 5},
};

const _directionsResponse = {
  'status': 'available',
  'distance_km': 2.5,
  'duration_minutes': 7,
  'provider': 'OSRM',
  'geometry': [
    [-0.9, 100.35],
    [-0.905, 100.355],
  ],
};

EvacuationService _service({Map<String, dynamic>? directionsResponse}) {
  return EvacuationService(
    client: MockClient((request) async {
      if (request.url.path.endsWith('/nearby')) {
        return http.Response(
          jsonEncode(_nearbyResponse),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/directions')) {
        return http.Response(
          jsonEncode(directionsResponse ?? _directionsResponse),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      return http.Response(
        jsonEncode(_placesResponse),
        200,
        headers: {'content-type': 'application/json'},
      );
    }),
  );
}

EvacuationController _controller({
  EvacuationService? service,
  LocationService? locationService,
  void Function(String message)? onFeedback,
}) {
  final controller = EvacuationController(
    service: service ?? _service(),
    locationService: locationService ?? _FakeLocationService(),
    locationAnalysisService: LocationAnalysisService(
      client: MockClient((_) async => http.Response('{}', 500)),
    ),
  );
  controller.onFeedback = onFeedback;
  addTearDown(controller.dispose);
  return controller;
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('loads places and filters by search, area and status', () async {
    final controller = _controller();

    await controller.loadPlaces();

    expect(controller.posts, hasLength(4));
    expect(controller.hasPlanningCandidates, isTrue);
    expect(controller.visiblePosts, hasLength(4));
    expect(controller.areas, ['Bukittinggi', 'Padang']);
    expect(controller.statuses, [
      'almost_full',
      'available',
      'full',
      'inactive',
    ]);

    controller.updateSearch('bukit');
    expect(controller.visiblePosts.single.name, 'Gedung C');

    // A filtered-out selection must not keep a popup floating over the map.
    controller.selectMapPost(controller.posts.first);
    controller.updateSearch('B');
    controller.updateSearch('bukit');
    expect(controller.selectedMapPost, isNull);

    controller.updateSearch('');
    controller.selectAreaFilter('Padang');
    expect(controller.visiblePosts, hasLength(3));

    controller.selectStatusFilter('available');
    expect(controller.visiblePosts.single.name, 'Gedung A');

    controller.clearFilters();
    expect(controller.visiblePosts, hasLength(4));
    expect(controller.mapPosts, hasLength(4));
  });

  test(
    'detecting a location loads the nearby radius and moves the camera',
    () async {
      final controller = _controller();

      await controller.loadPlaces();
      await controller.detectLocation();

      expect(controller.hasLocation, isTrue);
      expect(controller.isNearbyMode, isTrue);
      expect(controller.nearbyRadiusKm, 5);
      expect(controller.radiusKm, 5);
      expect(controller.visiblePosts.single.name, 'Gedung B');
      expect(controller.visiblePosts.single.distanceKm, 1.2);
      expect(controller.cameraRequest?.bounds, isNotNull);
      expect(controller.cameraRevision, greaterThan(0));
      expect(controller.isDetectingLocation, isFalse);
    },
  );

  test('planning candidates cannot be routed', () async {
    String? feedback;
    final controller = _controller(onFeedback: (message) => feedback = message);

    await controller.loadPlaces();
    await controller.detectLocation();

    final candidate = controller.posts.firstWhere(
      (post) => post.isPlanningCandidate,
    );
    await controller.openDirections(candidate);

    expect(controller.activeRoute, isNull);
    expect(feedback, contains('belum diverifikasi'));
  });

  test('verified place needs a detected location before routing', () async {
    String? feedback;
    final controller = _controller(onFeedback: (message) => feedback = message);

    await controller.loadPlaces();

    await controller.openDirections(controller.posts.first);

    expect(controller.activeRoute, isNull);
    expect(
      feedback,
      'Aktifkan lokasi saya terlebih dahulu untuk menghitung rute.',
    );
  });

  test('routes a verified place and exposes the active route sheet', () async {
    final controller = _controller();

    await controller.loadPlaces();
    await controller.detectLocation();
    await controller.openDirections(controller.posts.first);

    expect(controller.activeRoute, isNotNull);
    expect(controller.activeRoute!.distanceKm, 2.5);
    expect(controller.activeRoute!.durationMinutes, 7);
    expect(controller.activeRoute!.provider, 'OSRM');
    expect(controller.activeRoute!.isRoadRoute, isTrue);
    expect(controller.sheetView?.route, isNotNull);
    expect(controller.cameraRequest?.bounds, isNotNull);
  });

  test(
    'keeps an honest straight-line fallback when directions are unavailable',
    () async {
      final feedback = <String>[];
      final controller = _controller(
        service: _service(
          directionsResponse: const {
            'status': 'unavailable',
            'message': 'Rute jalan belum tersedia. Jarak terdekat yang tersedia adalah garis lurus.',
          },
        ),
        onFeedback: feedback.add,
      );

      await controller.loadPlaces();
      await controller.detectLocation();
      await controller.openDirections(controller.nearbyPosts.first);

      final route = controller.activeRoute;
      expect(route, isNotNull);
      expect(route!.kind, EvacuationRouteKind.straightLine);
      expect(route.isRoadRoute, isFalse);
      expect(route.geometry, hasLength(2));
      expect(route.distanceKm, greaterThan(0));
      expect(
        controller.sheetView?.route?.kind,
        EvacuationRouteKind.straightLine,
      );
      expect(feedback, isEmpty);
    },
  );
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
