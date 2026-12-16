import 'dart:math' as math;

import 'package:latlong2/latlong.dart';

/// Projection helpers shared by the native risk map.
///
/// The InaRISK ImageServer metadata describes its coverage in EPSG:3395 (World
/// Mercator, metres), while ArcGIS `exportImage` requests are built from the
/// standard XYZ tile grid in EPSG:3857. Both conversions are pure and are kept
/// here so the map widgets and services do not carry projection math.
class RiskMapGeo {
  const RiskMapGeo._();

  /// WGS84 semi-major axis, used by EPSG:3395 and EPSG:3857.
  static const double _majorRadius = 6378137;

  /// WGS84 semi-minor axis, used by the ellipsoidal EPSG:3395 projection.
  static const double _minorRadius = 6356752.314245179;

  /// Half the EPSG:3857 extent, i.e. the map world width in metres.
  static const double _webMercatorOrigin = 20037508.342789244;

  /// Projects a coordinate to EPSG:3395 metres.
  ///
  /// Mirrors Leaflet's `L.Projection.Mercator` (the projection used by the
  /// previous WebView for the InaRISK coverage check).
  static ({double x, double y}) project3395(LatLng point) {
    const degreesToRadians = math.pi / 180;
    final eccentricity = math.sqrt(
      1 - math.pow(_minorRadius / _majorRadius, 2).toDouble(),
    );
    final latitude = point.latitude * degreesToRadians;
    final con = eccentricity * math.sin(latitude);
    final ts =
        math.tan(math.pi / 4 - latitude / 2) /
        math.pow((1 - con) / (1 + con), eccentricity / 2);
    final y = -_majorRadius * math.log(math.max(ts, 1e-10));

    return (x: point.longitude * degreesToRadians * _majorRadius, y: y);
  }

  /// The EPSG:3857 bounds of an XYZ tile, in metres.
  ///
  /// Used to ask ArcGIS `exportImage` for exactly the pixels of one map tile.
  static ({double xmin, double ymin, double xmax, double ymax}) tileBounds3857(
    int zoom,
    int x,
    int y,
  ) {
    final tileCount = 1 << zoom;
    final span = (_webMercatorOrigin * 2) / tileCount;
    final xmin = -_webMercatorOrigin + x * span;
    final ymax = _webMercatorOrigin - y * span;

    return (xmin: xmin, ymin: ymax - span, xmax: xmin + span, ymax: ymax);
  }
}
