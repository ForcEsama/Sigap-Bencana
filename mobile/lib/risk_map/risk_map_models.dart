/// The two map studies shown by the native risk map.
enum RiskMapMode {
  irbi('irbi'),
  inaRisk('inarisk');

  const RiskMapMode(this.id);

  final String id;
}

/// The available raster basemaps.
enum RiskMapBasemap {
  osm('default'),
  satellite('satellite');

  const RiskMapBasemap(this.id);

  final String id;
}

/// Which endpoint currently serves the InaRISK raster overlay.
///
/// The map asks the official GIS BNPB service first and only switches to the
/// SIGAP relay when the direct raster fails. The current source is kept in state
/// so the UI can report a relay fallback instead of hiding it.
enum InaRiskTileSource { none, direct, relay }

/// The kind of value the floating legend panel is showing.
enum RiskLegendKind { raster, irbiSummary }

/// How the status line under the legend should be rendered.
///
/// A `success` status is deliberately hidden, matching the previous in-map UI
/// which only surfaced loading progress and errors.
enum RiskStatusKind { info, error, success }
