import 'dart:async';

import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../profile/location_service.dart';
import '../evacuation_controller.dart';
import '../evacuation_post.dart';
import '../evacuation_route.dart';
import '../evacuation_style.dart';
import 'evacuation_markers.dart';

/// The native map surface: OpenStreetMap basemap, evacuation markers, the
/// current-location dot, accuracy/radius circles, and the active road route.
///
/// Tapping a pin highlights it directly on the map and opens its full details
/// in the bottom sheet (native mobile pattern without a crowded map popup).
class EvacuationMapView extends StatefulWidget {
  const EvacuationMapView({required this.controller, super.key});

  final EvacuationController controller;

  @override
  State<EvacuationMapView> createState() => _EvacuationMapViewState();
}

class _EvacuationMapViewState extends State<EvacuationMapView> {
  late final NetworkTileProvider _basemapTiles = NetworkTileProvider();

  int? _appliedCameraRevision;

  @override
  void didUpdateWidget(EvacuationMapView oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      _appliedCameraRevision = null;
    }
  }

  bool _isSelectedPost(EvacuationPost post, EvacuationPost? selected) {
    if (selected == null) return false;
    if (identical(post, selected)) return true;
    if (post.recordId != null && selected.recordId != null) {
      return post.recordId == selected.recordId;
    }
    if (post.locationCode != null && selected.locationCode != null) {
      return post.locationCode == selected.locationCode;
    }
    return post.name == selected.name;
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;
    final places = controller.mapPosts
        .where((post) => post.hasValidCoordinates)
        .toList(growable: false);
    final location = controller.currentLocation;
    final route = controller.activeRoute;
    final selected = controller.selectedMapPost ?? controller.sheetView?.post;

    // Camera requests are applied after layout: the map needs a real size
    // before `fitCamera`/`move` can compute a camera.
    WidgetsBinding.instance.addPostFrameCallback((_) => _applyPendingCamera());

    return FlutterMap(
      mapController: controller.mapController,
      options: MapOptions(
        initialCenter: const LatLng(-2, 118),
        initialZoom: 4,
        minZoom: 3,
        maxZoom: 19,
        backgroundColor: EvacuationStyle.mapBackground,
        interactionOptions: const InteractionOptions(
          flags: InteractiveFlag.all & ~InteractiveFlag.rotate,
        ),
        onMapReady: () {
          controller.onMapReady();
          WidgetsBinding.instance.addPostFrameCallback(
            (_) => _applyPendingCamera(),
          );
        },
        onTap: (_, _) => controller.selectMapPost(null),
      ),
      children: [
        TileLayer(
          key: const ValueKey('evacuation-basemap'),
          urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
          maxNativeZoom: 19,
          tileProvider: _basemapTiles,
          userAgentPackageName: 'com.example.mobile',
        ),
        if (location != null) _locationCircles(location),
        if (route != null) _routeLines(route),
        MarkerLayer(markers: _buildMarkers(places, selected)),
        if (location != null)
          MarkerLayer(
            markers: [
              Marker(
                point: LatLng(location.latitude, location.longitude),
                width: 34,
                height: 34,
                child: const CurrentLocationMarker(),
              ),
            ],
          ),
        Padding(
          padding: const EdgeInsets.only(top: 172, right: 16),
          child: SimpleAttributionLayer.singleLink(
            alignment: Alignment.topRight,
            text: '© OpenStreetMap contributors',
            backgroundColor: Colors.white.withValues(alpha: 0.82),
            onTap: () =>
                _openAttribution('https://www.openstreetmap.org/copyright'),
          ),
        ),
      ],
    );
  }

  Widget _locationCircles(CurrentLocation location) {
    final radiusMeters = widget.controller.radiusKm * 1000;
    final point = LatLng(location.latitude, location.longitude);

    return CircleLayer(
      circles: [
        if (location.accuracyMeters > 0)
          CircleMarker(
            point: point,
            radius: location.accuracyMeters < 10 ? 10 : location.accuracyMeters,
            useRadiusInMeter: true,
            color: EvacuationStyle.currentLocation.withValues(alpha: 0.12),
            borderColor: EvacuationStyle.currentLocation.withValues(alpha: 0.6),
            borderStrokeWidth: 1,
          ),
        if (radiusMeters > 0)
          CircleMarker(
            point: point,
            radius: radiusMeters,
            useRadiusInMeter: true,
            color: EvacuationStyle.accent.withValues(alpha: 0.05),
            borderColor: EvacuationStyle.accent.withValues(alpha: 0.8),
            borderStrokeWidth: 1.5,
          ),
      ],
    );
  }

  Widget _routeLines(EvacuationRoute route) {
    final isRoadRoute = route.isRoadRoute;
    final pattern = isRoadRoute
        ? const StrokePattern.solid()
        : StrokePattern.dashed(segments: const [10, 8]);
    return PolylineLayer(
      polylines: [
        Polyline(
          points: route.geometry,
          strokeWidth: isRoadRoute ? 9 : 7,
          color: Colors.white.withValues(alpha: 0.95),
          pattern: pattern,
        ),
        Polyline(
          points: route.geometry,
          strokeWidth: isRoadRoute ? 4.5 : 3.5,
          color: EvacuationStyle.accent,
          pattern: pattern,
        ),
      ],
    );
  }

  List<Marker> _buildMarkers(
    List<EvacuationPost> places,
    EvacuationPost? selected,
  ) {
    // Draw the selected marker last so it always appears above nearby pins.
    final ordered = [
      for (final post in places)
        if (!_isSelectedPost(post, selected)) post,
      for (final post in places)
        if (_isSelectedPost(post, selected)) post,
    ];

    return [
      for (final post in ordered)
        Marker(
          key: ValueKey(
            'evacuation-${post.locationCode ?? post.recordId ?? post.name}',
          ),
          point: LatLng(post.latitude!, post.longitude!),
          width: _isSelectedPost(post, selected) ? 56 : 44,
          height: _isSelectedPost(post, selected) ? 56 : 44,
          alignment: post.isPlanningCandidate
              ? Alignment.center
              : Alignment.topCenter,
          child: post.isPlanningCandidate
              ? EvacuationCandidateMarker(
                  isSelected: _isSelectedPost(post, selected),
                  onTap: () =>
                      widget.controller.showDetails(post, fromMap: true),
                )
              : EvacuationPostMarker(
                  isSelected: _isSelectedPost(post, selected),
                  onTap: () =>
                      widget.controller.showDetails(post, fromMap: true),
                ),
        ),
    ];
  }

  void _applyPendingCamera() {
    if (!mounted) return;
    final controller = widget.controller;
    if (!controller.mapReady) return;

    final request = controller.cameraRequest;
    if (request == null) return;
    if (_appliedCameraRevision == controller.cameraRevision) return;
    _appliedCameraRevision = controller.cameraRevision;

    if (request.point != null) {
      controller.mapController.move(request.point!, request.pointZoom!);
    } else if (request.bounds != null) {
      controller.mapController.fitCamera(
        CameraFit.bounds(
          bounds: request.bounds!,
          padding: request.padding,
          maxZoom: request.maxZoom,
        ),
      );
    }
  }

  void _openAttribution(String url) {
    unawaited(launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication));
  }
}
