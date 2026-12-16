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
  const EvacuationSheetView.details(this.post)
    : kind = EvacuationSheetViewKind.details,
      route = null;

  const EvacuationSheetView.route(this.post, this.route)
    : kind = EvacuationSheetViewKind.route;

  final EvacuationSheetViewKind kind;
  final EvacuationPost post;
  final EvacuationRoute? route;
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

  void showDetails(EvacuationPost post) {
    selectedMapPost = post;
    sheetView = EvacuationSheetView.details(post);
    _notify();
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
    if (sheetView == null) return;
    sheetView = null;
    _notify();
  }

  void clearRoute() {
    activeRoute = null;
    sheetView = null;
    _notify();
  }

  // Routing -----------------------------------------------------------------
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

    EvacuationRoute? route;
    String? failureMessage;
    try {
      final result = await service.fetchDirections(
        post.recordId!,
        latitude: location.latitude,
        longitude: location.longitude,
      );
      if (result['status'] == 'available') {
        route = EvacuationRoute.fromApi(post, result);
        if (route == null) {
          failureMessage = 'Geometri rute belum tersedia dari penyedia rute.';
        }
      } else {
        failureMessage =
            result['message']?.toString() ?? 'Rute jalan belum dapat dimuat.';
      }
    } on EvacuationServiceException catch (exception) {
      failureMessage = exception.message;
    }

    if (_disposed) return;

    if (route == null) {
      if (failureMessage != null) onFeedback?.call(failureMessage);
      await openExternalNavigation(post, location);
      return;
    }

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
        padding: const EdgeInsets.all(32),
        maxZoom: 14,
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
