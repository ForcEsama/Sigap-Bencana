import 'dart:async';

import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../profile/location_service.dart';
import '../evacuation_controller.dart';
import '../evacuation_format.dart';
import '../evacuation_post.dart';
import '../evacuation_style.dart';
import 'evacuation_markers.dart';
import 'evacuation_thumbnail.dart';

/// The native map surface: OpenStreetMap basemap, evacuation markers, the
/// current-location dot, accuracy/radius circles, and the active road route.
///
/// It renders [EvacuationController] state and forwards map interactions back
/// to the controller. Chrome (top bar, sheets) is layered separately by
/// [EvacuationPage] so it can sit above this surface.
class EvacuationMapView extends StatefulWidget {
  const EvacuationMapView({required this.controller, super.key});

  final EvacuationController controller;

  @override
  State<EvacuationMapView> createState() => _EvacuationMapViewState();
}

class _EvacuationMapViewState extends State<EvacuationMapView> {
  late final NetworkTileProvider _basemapTiles = NetworkTileProvider();
  StreamSubscription<MapEvent>? _mapEventSubscription;

  int? _appliedCameraRevision;

  @override
  void initState() {
    super.initState();
    _subscribeMapEvents();
  }

  @override
  void didUpdateWidget(EvacuationMapView oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      unawaited(_mapEventSubscription?.cancel());
      _appliedCameraRevision = null;
      _subscribeMapEvents();
    }
  }

  void _subscribeMapEvents() {
    _mapEventSubscription = widget.controller.mapController.mapEventStream
        .listen((_) {
          if (widget.controller.selectedMapPost != null && mounted) {
            setState(() {});
          }
        });
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;
    final places = controller.mapPosts
        .where((post) => post.hasValidCoordinates)
        .toList(growable: false);
    final location = controller.currentLocation;
    final route = controller.activeRoute;
    final selected = controller.selectedMapPost;

    // Camera requests are applied after layout: the map needs a real size
    // before `fitCamera`/`move` can compute a camera.
    WidgetsBinding.instance.addPostFrameCallback((_) => _applyPendingCamera());

    final popupAnchor =
        selected != null && controller.mapReady && selected.hasValidCoordinates
        ? controller.mapController.camera.latLngToScreenOffset(
            LatLng(selected.latitude!, selected.longitude!),
          )
        : null;

    return Stack(
      children: [
        FlutterMap(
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
            if (route != null) _routeLines(route.geometry),
            MarkerLayer(markers: _buildMarkers(places)),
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
        ),
        if (selected != null && popupAnchor != null)
          _PostPopup(
            post: selected,
            anchor: popupAnchor,
            viewport: controller.mapReady
                ? controller.mapController.camera.nonRotatedSize
                : MediaQuery.sizeOf(context),
            onClose: () => controller.selectMapPost(null),
            onOpenDetails: () => controller.showDetails(selected),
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

  Widget _routeLines(List<LatLng> geometry) {
    return PolylineLayer(
      polylines: [
        Polyline(
          points: geometry,
          strokeWidth: 9,
          color: Colors.white.withValues(alpha: 0.95),
        ),
        Polyline(
          points: geometry,
          strokeWidth: 4.5,
          color: EvacuationStyle.accent,
        ),
      ],
    );
  }

  List<Marker> _buildMarkers(List<EvacuationPost> places) {
    return [
      for (final post in places)
        Marker(
          key: ValueKey(
            'evacuation-${post.locationCode ?? post.recordId ?? post.name}',
          ),
          point: LatLng(post.latitude!, post.longitude!),
          width: 44,
          height: 44,
          alignment: post.isPlanningCandidate
              ? Alignment.center
              : Alignment.topCenter,
          child: post.isPlanningCandidate
              ? EvacuationCandidateMarker(
                  onTap: () => widget.controller.selectMapPost(post),
                )
              : EvacuationPostMarker(
                  onTap: () => widget.controller.selectMapPost(post),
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

  @override
  void dispose() {
    unawaited(_mapEventSubscription?.cancel());
    // The basemap provider is disposed by the TileLayer that owns it.
    super.dispose();
  }
}

/// The anchored info card shown when a marker is tapped. It follows pan/zoom
/// because its anchor is recomputed from the post's [LatLng] every frame.
class _PostPopup extends StatelessWidget {
  const _PostPopup({
    required this.post,
    required this.anchor,
    required this.viewport,
    required this.onClose,
    required this.onOpenDetails,
  });

  final EvacuationPost post;
  final Offset anchor;
  final Size viewport;
  final VoidCallback onClose;
  final VoidCallback onOpenDetails;

  @override
  Widget build(BuildContext context) {
    final bounds = viewport.width > 0 && viewport.height > 0
        ? viewport
        : MediaQuery.sizeOf(context);
    const width = 264.0;
    final maxLeft = (bounds.width - width - 8).clamp(8.0, double.infinity);
    final left = (anchor.dx - width / 2).clamp(8.0, maxLeft);
    // Prefer above the pin, then clamp so the card always stays on screen.
    final top = (anchor.dy - 250).clamp(
      8.0,
      (bounds.height - 250).clamp(8.0, double.infinity),
    );

    return Positioned(
      left: left,
      top: top,
      width: width,
      child: Material(
        color: const Color(0xFFFDFDFD),
        elevation: 6,
        borderRadius: BorderRadius.circular(12),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxHeight: 240),
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(12),
            child: _content(),
          ),
        ),
      ),
    );
  }

  Widget _content() {
    final capacity = post.capacity;
    final recommendedCapacity = post.recommendedCapacity;
    final region = [
      post.districtName,
      post.provinceName,
    ].whereType<String>().join(', ');
    final contact = [
      post.contactPerson,
      post.contactPhone,
    ].whereType<String>().join(' · ');
    final source = post.sourceName == null
        ? null
        : 'Sumber: ${post.sourceName}'
              '${post.sourceDocument == null ? '' : ' · ${post.sourceDocument}'}'
              '${post.sourcePage == null ? '' : ' · hlm. ${post.sourcePage}'}';

    Widget line(String text) => Padding(
      padding: const EdgeInsets.only(top: 3),
      child: Text(
        text,
        style: const TextStyle(
          fontSize: 11.5,
          color: EvacuationStyle.mutedDark,
        ),
      ),
    );

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Text(
                post.isPlanningCandidate
                    ? '${post.locationCode ?? 'TEA'} / TEA'
                    : post.name,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: post.isPlanningCandidate
                      ? EvacuationStyle.planning
                      : Colors.black87,
                ),
              ),
            ),
            InkWell(
              onTap: onClose,
              borderRadius: BorderRadius.circular(12),
              child: const Padding(
                padding: EdgeInsets.all(2),
                child: Icon(
                  Icons.close,
                  size: 18,
                  color: EvacuationStyle.muted,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            EvacuationThumbnail(imagePath: post.imagePath, size: 56),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    post.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  if (post.address.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      post.address,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 11,
                        color: EvacuationStyle.mutedDark,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
        if (post.isPlanningCandidate && recommendedCapacity != null)
          line(
            'Daya tampung rekomendasi dokumen: '
            '${evacuationCapacity(recommendedCapacity)} jiwa',
          )
        else if (capacity != null)
          line('Kapasitas: ${evacuationCapacity(capacity)} orang'),
        if (region.isNotEmpty) line(region),
        if (post.facilities != null) line('Fasilitas: ${post.facilities}'),
        if (contact.isNotEmpty) line(contact),
        line('Status: ${post.statusLabel}'),
        if (source != null) line(source),
        const SizedBox(height: 6),
        Text(
          post.isPlanningCandidate
              ? 'Hanya untuk pemeriksaan visual; bukan panduan evakuasi.'
              : 'Informasi mengikuti data yang tercatat di server.',
          style: TextStyle(
            fontSize: 11,
            color: post.isPlanningCandidate
                ? const Color(0xFFB91C1C)
                : EvacuationStyle.mutedDark,
          ),
        ),
        const SizedBox(height: 8),
        Align(
          alignment: Alignment.centerRight,
          child: TextButton(
            onPressed: onOpenDetails,
            style: TextButton.styleFrom(
              minimumSize: const Size(0, 44),
              foregroundColor: EvacuationStyle.accent,
            ),
            child: const Text('Lihat detail', style: TextStyle(fontSize: 12.5)),
          ),
        ),
      ],
    );
  }
}
