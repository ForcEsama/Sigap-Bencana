import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/services.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import '../profile/location_service.dart';
import '../risk_map/location_analysis_service.dart';
import 'evacuation_post.dart';
import 'evacuation_route.dart';
import 'evacuation_service.dart';

/// A camera instruction produced by the controller and consumed once by the map.
///
/// Keeping the instruction in state (instead of calling the map directly from
/// the controller) means it survives the case where data arrives before the map
/// has finished its first layout.
@immutable
class EvacuationCameraRequest {
  const EvacuationCameraRequest.bounds({
    required LatLngBounds this.bounds,
    this.padding = const EdgeInsets.all(40),
    this.maxZoom = 14,
  }) : point = null,
       pointZoom = null;

  const EvacuationCameraRequest.point({
    required LatLng this.point,
    required double this.pointZoom,
  }) : bounds = null,
       padding = EdgeInsets.zero,
       maxZoom = 0;

  final LatLngBounds? bounds;
  final LatLng? point;
  final double? pointZoom;
  final EdgeInsets padding;
  final double maxZoom;
}

/// Which stack of the bottom sheet is visible.
enum EvacuationSheetViewKind { details, route }

/// The current bottom-sheet content: a post's details or an active route.
@immutable
class EvacuationSheetView {
  const EvacuationSheetView.details(this.post, {this.fromMap = false})
    : kind = EvacuationSheetViewKind.details,
      route = null;

  const EvacuationSheetView.route(this.post, this.route)
    : kind = EvacuationSheetViewKind.route,
      fromMap = false;

  final EvacuationSheetViewKind kind;
  final EvacuationPost post;
  final EvacuationRoute? route;
  final bool fromMap;
}

/// Owns all state and network orchestration for the native evacuation page.
///
/// This replaces the JavaScript state machine that used to live inside the
/// Android WebView. The widget layer renders the fields below and calls the
/// intent methods; transport, caching, nearby search, routing and camera
/// requests all stay in one place.
class EvacuationController extends ChangeNotifier {
  EvacuationController({
    required this.service,
    required this.locationService,
    required this.locationAnalysisService,
  });

  final EvacuationService service;
  final LocationService locationService;
  final LocationAnalysisService locationAnalysisService;

  /// Attached to the [FlutterMap] widget. Owned here so camera fits requested
  /// before the first layout can be applied as soon as the map is ready.
  final MapController mapController = MapController();

  /// Data --------------------------------------------------------------------
  List<EvacuationPost> posts = const [];
  List<EvacuationPost> nearbyPosts = const [];
  bool isLoading = true;
  bool isOffline = false;
  bool isNearbyMode = false;
  double radiusKm = 25;
  double? nearbyRadiusKm;

  /// Location ----------------------------------------------------------------
  CurrentLocation? currentLocation;
  LocationAnalysisResult? locationAnalysis;
  String? locationAnalysisError;
  bool isDetectingLocation = false;
  bool mapReady = false;

  /// Filters -----------------------------------------------------------------
  String search = '';
  String? areaFilter;
  String? statusFilter;
  String? error;

  /// Selection ---------------------------------------------------------------
  EvacuationRoute? activeRoute;
  EvacuationPost? selectedMapPost;
  EvacuationSheetView? sheetView;

  /// Camera ------------------------------------------------------------------
  int cameraRevision = 0;
  EvacuationCameraRequest? cameraRequest;

  /// Called with a human-readable message the page can surface in a snackbar.
  void Function(String message)? onFeedback;

  bool _disposed = false;
  int _nearbyVersion = 0;

  // Public getters ----------------------------------------------------------
  bool get hasLocation => currentLocation != null;

  bool get isLoadingPlaces => isLoading && posts.isEmpty;

  bool get hasPlanningCandidates =>
      posts.any((post) => post.isPlanningCandidate);

  List<EvacuationPost> get visiblePosts {
    final query = search.trim().toLowerCase();
    return (isNearbyMode ? nearbyPosts : posts)
        .where((post) {
          final matchesQuery =
              query.isEmpty ||
              post.name.toLowerCase().contains(query) ||
              post.address.toLowerCase().contains(query) ||
              (post.districtName?.toLowerCase().contains(query) ?? false) ||
              (post.provinceName?.toLowerCase().contains(query) ?? false);
          final matchesArea = areaFilter == null || post.address == areaFilter;
          final matchesStatus =
              statusFilter == null || post.status.toLowerCase() == statusFilter;
          return matchesQuery && matchesArea && matchesStatus;
        })
        .toList(growable: false);
  }

  /// Posts that can be drawn on the map, in the current filter scope.
  List<EvacuationPost> get mapPosts => visiblePosts;

  List<String> get areas =>
      posts
          .map((post) => post.address.trim())
          .where((address) => address.isNotEmpty)
          .toSet()
          .toList()
        ..sort();

  List<String> get statuses =>
      posts
          .map((post) => post.status.toLowerCase())
          .where((status) => status.isNotEmpty)
          .toSet()
          .toList()
        ..sort();

  // Lifecycle ---------------------------------------------------------------
  void initialize() {
    unawaited(loadPlaces());
  }

  Future<void> loadPlaces() async {
    isLoading = true;
    error = null;
    _notify();

    try {
      final result = await service.fetchPlaces();
      if (_disposed) return;

      posts = result.posts;
      nearbyPosts = const [];
      isNearbyMode = false;
      nearbyRadiusKm = null;
      isOffline = result.isOffline;
      isLoading = false;
      error = null;
      selectedMapPost = null;
      _requestPlacesCamera();
      _notify();
    } on EvacuationServiceException catch (exception) {
      if (_disposed) return;
      error = exception.message;
      isLoading = false;
      _notify();
    }
  }

  // Location ----------------------------------------------------------------
  Future<void> detectLocation() async {
    if (isDetectingLocation) return;
    isDetectingLocation = true;
    error = null;
    _notify();

    try {
      final location = await locationService.getCurrentLocation();
      LocationAnalysisResult? analysis;
      String? analysisError;
      try {
        analysis = await locationAnalysisService.analyze(location);
      } on LocationAnalysisException catch (exception) {
        analysisError = exception.message;
      }
      if (_disposed) return;

      currentLocation = location;
      locationAnalysis = analysis;
      locationAnalysisError = analysisError;
      _routeCache.clear();
      _pendingRouteRequests.clear();
      _notify();

      await loadNearby(location);
      try {
        await locationService.saveLastDetectedLocation(location);
      } on Exception {
        // Saving is a convenience for the home page; detection still succeeded.
      }
    } on LocationServiceException catch (exception) {
      if (_disposed) return;
      isDetectingLocation = false;
      onFeedback?.call(exception.message);
      _notify();
    } catch (_) {
      if (_disposed) return;
      isDetectingLocation = false;
      onFeedback?.call('Lokasi belum dapat dianalisis. Coba lagi.');
      _notify();
    }
  }

  Future<void> loadNearby(CurrentLocation location, {double? radiusKm}) async {
    final effectiveRadius = radiusKm ?? this.radiusKm;
    final version = ++_nearbyVersion;
    isDetectingLocation = true;
    error = null;
    _notify();

    try {
      final nearby = await service.fetchNearby(
        latitude: location.latitude,
        longitude: location.longitude,
        radiusKm: effectiveRadius,
      );
      if (_disposed || version != _nearbyVersion) return;

      this.radiusKm = nearby.radiusKm;
      nearbyPosts = nearby.posts;
      nearbyRadiusKm = nearby.radiusKm;
      isNearbyMode = true;
      isDetectingLocation = false;
      selectedMapPost = null;
      _requestRadiusCamera(location, nearby.radiusKm);
      _notify();

      if (nearby.posts.isEmpty) {
        onFeedback?.call(
          'Tidak ada titik evakuasi dalam radius ${nearby.radiusKm.toStringAsFixed(0)} km.',
        );
      }
    } on EvacuationServiceException catch (exception) {
      if (_disposed || version != _nearbyVersion) return;
      isDetectingLocation = false;
      onFeedback?.call(exception.message);
      _notify();
    }
  }

  Future<void> changeRadius(double radius) async {
    if (radiusKm == radius && isNearbyMode) return;
    radiusKm = radius;
    _notify();

    final location = currentLocation;
    if (location == null) return;
    await loadNearby(location, radiusKm: radius);
  }

  // Filters -----------------------------------------------------------------
  void updateSearch(String value) {
    if (search == value) return;
    search = value;
    _syncMapSelection();
    _notify();
  }

  void selectAreaFilter(String? area) {
    if (areaFilter == area) return;
    areaFilter = area;
    _syncMapSelection();
    _notify();
  }

  void selectStatusFilter(String? status) {
    if (statusFilter == status) return;
    statusFilter = status;
    _syncMapSelection();
    _notify();
  }

  void clearFilters() {
    areaFilter = null;
    statusFilter = null;
    _syncMapSelection();
    _notify();
  }

  /// Drops a map selection that the current filter hides, so a popup never
  /// floats over the map without its marker.
  void _syncMapSelection() {
    final selected = selectedMapPost;
    if (selected == null) return;
    if (!visiblePosts.any((post) => identical(post, selected))) {
      selectedMapPost = null;
    }
  }

  // Selection / sheet -------------------------------------------------------
  void selectMapPost(EvacuationPost? post) {
    if (selectedMapPost == post) return;
    selectedMapPost = post;
    _notify();
  }

  void showDetails(EvacuationPost post, {bool fromMap = false}) {
    selectedMapPost = post;
    sheetView = EvacuationSheetView.details(post, fromMap: fromMap);
    _notify();
    _prefetchDirections(post);
  }

  void showRoute(EvacuationRoute route) {
    sheetView = EvacuationSheetView.route(route.post, route);
    _notify();
  }

  void showActiveRoute() {
    final route = activeRoute;
    if (route == null) return;
    showRoute(route);
  }

  void backToDetails() {
    final post = sheetView?.post ?? activeRoute?.post;
    if (post == null) return;
    showDetails(post);
  }

  void closeSheet() {
    if (sheetView == null && selectedMapPost == null) return;
    sheetView = null;
    selectedMapPost = null;
    _notify();
  }

  void clearRoute() {
    activeRoute = null;
    sheetView = null;
    _notify();
  }

  // Routing -----------------------------------------------------------------
  final Map<String, EvacuationRoute> _routeCache = {};
  final Map<String, Future<Map<String, dynamic>>> _pendingRouteRequests = {};
  int _routeRequestVersion = 0;

  String _routeCacheKey(int postId, CurrentLocation location) =>
      '$postId|${location.latitude.toStringAsFixed(4)},${location.longitude.toStringAsFixed(4)}';

  Future<Map<String, dynamic>> _fetchDirectionsDeduped(
    int postId,
    CurrentLocation location,
  ) {
    final key = _routeCacheKey(postId, location);
    return _pendingRouteRequests.putIfAbsent(key, () async {
      try {
        return await service.fetchDirections(
          postId,
          latitude: location.latitude,
          longitude: location.longitude,
        );
      } finally {
        _pendingRouteRequests.remove(key);
      }
    });
  }

  void _prefetchDirections(EvacuationPost post) {
    final location = currentLocation;
    if (location == null ||
        !post.hasValidCoordinates ||
        post.isPlanningCandidate ||
        post.recordId == null) {
      return;
    }
    final key = _routeCacheKey(post.recordId!, location);
    if (_routeCache.containsKey(key) ||
        _pendingRouteRequests.containsKey(key)) {
      return;
    }

    unawaited(() async {
      try {
        final result = await _fetchDirectionsDeduped(post.recordId!, location);
        if (_disposed || result['status'] != 'available') return;
        final route = EvacuationRoute.fromApi(post, result);
        if (route != null) {
          _routeCache[key] = route;
        }
      } catch (_) {
        // Silent background prefetch; errors are handled if user taps directions.
      }
    }());
  }

  EvacuationRoute _instantPreviewRoute(
    EvacuationPost post,
    CurrentLocation location,
  ) {
    final start = LatLng(location.latitude, location.longitude);
    final end = LatLng(post.latitude!, post.longitude!);
    final km =
        post.distanceKm ??
        (const Distance().as(LengthUnit.Meter, start, end) / 1000.0);
    final estMinutes = math.max(1, (km / 30.0 * 60.0).round());
    return EvacuationRoute(
      post: post,
      distanceKm: km,
      durationMinutes: estMinutes,
      provider: 'Perkiraan garis lurus',
      geometry: [start, end],
      kind: EvacuationRouteKind.calculating,
    );
  }

  EvacuationRoute _straightLineFallbackRoute(EvacuationRoute preview) {
    return EvacuationRoute(
      post: preview.post,
      distanceKm: preview.distanceKm,
      durationMinutes: preview.durationMinutes,
      provider: 'Perkiraan garis lurus',
      geometry: preview.geometry,
      kind: EvacuationRouteKind.straightLine,
    );
  }

  Future<void> openDirections(EvacuationPost post) async {
    if (!post.hasValidCoordinates ||
        post.isPlanningCandidate ||
        post.recordId == null) {
      onFeedback?.call(
        'Lokasi perencanaan belum diverifikasi dan tidak dapat digunakan sebagai tujuan evakuasi.',
      );
      return;
    }

    final location = currentLocation;
    if (location == null) {
      onFeedback?.call(
        'Aktifkan lokasi saya terlebih dahulu untuk menghitung rute.',
      );
      return;
    }

    final key = _routeCacheKey(post.recordId!, location);
    final cached = _routeCache[key];
    if (cached != null) {
      activeRoute = cached;
      sheetView = EvacuationSheetView.route(post, cached);
      _requestRouteCamera(cached);
      _notify();
      return;
    }

    // Show instant preview route immediately so the button responds in 0 ms
    // while the real road route finishes loading in the background.
    final version = ++_routeRequestVersion;
    final preview = _instantPreviewRoute(post, location);
    activeRoute = preview;
    sheetView = EvacuationSheetView.route(post, preview);
    _requestRouteCamera(preview);
    _notify();

    EvacuationRoute? route;
    try {
      final result = await _fetchDirectionsDeduped(post.recordId!, location);
      if (result['status'] == 'available') {
        route = EvacuationRoute.fromApi(post, result);
      }
    } on EvacuationServiceException {
      route = null;
    }

    if (_disposed || version != _routeRequestVersion) return;

    if (route == null) {
      // Keep the straight-line preview and label it honestly instead of
      // surfacing a provider error or yanking the user into another app.
      final fallback = _straightLineFallbackRoute(preview);
      activeRoute = fallback;
      sheetView = EvacuationSheetView.route(post, fallback);
      _requestRouteCamera(fallback);
      _notify();
      return;
    }

    _routeCache[key] = route;
    activeRoute = route;
    sheetView = EvacuationSheetView.route(post, route);
    _requestRouteCamera(route);
    _notify();
  }

  Future<void> openExternalNavigation(
    EvacuationPost post,
    CurrentLocation location,
  ) async {
    if (!post.hasValidCoordinates) return;
    final uri = Uri.https('www.google.com', '/maps/dir/', {
      'api': '1',
      'origin': '${location.latitude},${location.longitude}',
      'destination': '${post.latitude},${post.longitude}',
    });

    try {
      await const MethodChannel('sigap/emergency-contacts')
          .invokeMethod<void>('openWebsite', {'url': uri.toString()});
    } on PlatformException {
      onFeedback?.call('Aplikasi navigasi eksternal tidak dapat dibuka.');
    } on MissingPluginException {
      onFeedback?.call('Aplikasi navigasi eksternal tidak dapat dibuka.');
    }
  }

  // Map lifecycle -----------------------------------------------------------
  void onMapReady() {
    if (mapReady) return;
    mapReady = true;
    _notify();
  }

  // Camera requests ---------------------------------------------------------
  void _requestPlacesCamera() {
    final points = <LatLng>[
      for (final post in posts)
        if (post.hasValidCoordinates) LatLng(post.latitude!, post.longitude!),
    ];

    if (points.length > 1) {
      _requestCamera(
        EvacuationCameraRequest.bounds(
          bounds: LatLngBounds.fromPoints(points),
          padding: const EdgeInsets.all(40),
          maxZoom: 14,
        ),
      );
    } else if (points.length == 1) {
      _requestCamera(
        EvacuationCameraRequest.point(point: points.single, pointZoom: 13),
      );
    }
  }

  void _requestRadiusCamera(CurrentLocation location, double radius) {
    const kmPerDegree = 111.32;
    final latitudeDelta = radius / kmPerDegree;
    final cosLatitude = math
        .cos(location.latitude * math.pi / 180)
        .abs()
        .clamp(0.01, 1.0);
    final longitudeDelta = radius / (kmPerDegree * cosLatitude);
    final bounds = LatLngBounds(
      LatLng(
        location.latitude - latitudeDelta,
        location.longitude - longitudeDelta,
      ),
      LatLng(
        location.latitude + latitudeDelta,
        location.longitude + longitudeDelta,
      ),
    );

    _requestCamera(
      EvacuationCameraRequest.bounds(
        bounds: bounds,
        padding: const EdgeInsets.all(28),
        maxZoom: 13,
      ),
    );
  }

  void _requestRouteCamera(EvacuationRoute route) {
    _requestCamera(
      EvacuationCameraRequest.bounds(
        bounds: LatLngBounds.fromPoints(route.geometry),
        padding: const EdgeInsets.fromLTRB(56, 175, 56, 300),
        maxZoom: 14.2,
      ),
    );
  }

  void _requestCamera(EvacuationCameraRequest request) {
    cameraRequest = request;
    cameraRevision++;
  }

  void _notify() {
    if (_disposed) return;
    notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    service.close();
    mapController.dispose();
    super.dispose();
  }
}
