import 'package:latlong2/latlong.dart';

import 'evacuation_post.dart';

/// Whether the drawn line is a road route or a straight-line estimate.
enum EvacuationRouteKind { calculating, road, straightLine }

/// A route for a single evacuation post, either from a road-routing provider
/// or an honest straight-line estimate while/after that lookup fails.
///
/// The previous page parsed this inline in [EvacuationPage]; the model is kept
/// here so the controller and the route sheet share one typed representation.
class EvacuationRoute {
  const EvacuationRoute({
    required this.post,
    required this.distanceKm,
    required this.durationMinutes,
    required this.provider,
    required this.geometry,
    this.kind = EvacuationRouteKind.road,
  });

  final EvacuationPost post;
  final double distanceKm;
  final int durationMinutes;
  final String provider;
  final List<LatLng> geometry;
  final EvacuationRouteKind kind;

  bool get isRoadRoute => kind == EvacuationRouteKind.road;

  /// Builds a route from the raw `directions` payload, or returns `null` when
  /// the geometry cannot be drawn (fewer than two usable points).
  static EvacuationRoute? fromApi(
    EvacuationPost post,
    Map<String, dynamic> result,
  ) {
    final geometry = _parseGeometry(result['geometry']);
    if (geometry.length <= 1) return null;

    return EvacuationRoute(
      post: post,
      distanceKm: _number(result['distance_km']) ?? 0,
      durationMinutes: (result['duration_minutes'] as num?)?.toInt() ?? 0,
      provider: result['provider']?.toString() ?? 'Penyedia rute',
      geometry: List<LatLng>.unmodifiable(geometry),
      kind: EvacuationRouteKind.road,
    );
  }

  static double? _number(Object? value) => value is num
      ? value.toDouble()
      : double.tryParse(value?.toString() ?? '');

  static List<LatLng> _parseGeometry(Object? value) {
    if (value is! List) return const <LatLng>[];

    final points = <LatLng>[];
    for (final item in value) {
      if (item is! List || item.length < 2) continue;
      final latitude = _number(item[0]);
      final longitude = _number(item[1]);
      if (latitude == null || longitude == null) continue;
      points.add(LatLng(latitude, longitude));
    }
    return points;
  }
}
