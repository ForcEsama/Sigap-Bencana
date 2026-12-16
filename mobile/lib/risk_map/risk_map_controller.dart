import 'dart:async';

import 'package:flutter/scheduler.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import '../profile/location_service.dart';
import 'inarisk_layer_service.dart';
import 'irbi_map_service.dart';
import 'risk_map_models.dart';
import 'risk_map_service.dart';
import 'risk_map_style.dart';

/// A saved camera position, used to restore each study when switching modes.
@immutable
class _SavedView {
  const _SavedView(this.center, this.zoom);

  final LatLng center;
  final double zoom;
}

/// Owns all state and network orchestration for the native risk map.
///
/// This replaces the JavaScript state machine that used to live inside the
/// WebView. The widget layer only renders [RiskMapController] state and calls
/// the intent methods below; all transport, caching, status messaging and
/// fallback handling stay in one place.
class RiskMapController extends ChangeNotifier {
  RiskMapController({
    required this.catalogService,
    required this.irbiService,
    required this.inaRiskService,
  });

  final RiskMapService catalogService;
  final IrbiMapService irbiService;
  final InaRiskLayerService inaRiskService;

  /// The map controller is owned here so view restore/coverage logic can live
  /// with the rest of the state. It is attached by the [FlutterMap] widget.
  final MapController mapController = MapController();

  /// Called at most once per failure so the page can raise its snackbar.
  VoidCallback? onInaRiskLoadFailed;

  // Catalog -----------------------------------------------------------------
  List<RiskMapLayer> layers = const [];
  String defaultLayerId = 'bahaya_banjir';
  bool catalogLoaded = false;
  bool catalogFailed = false;

  // Lifecycle / chrome ------------------------------------------------------
  bool mapReady = false;
  RiskMapMode mode = RiskMapMode.irbi;
  RiskMapBasemap basemap = RiskMapBasemap.osm;
  bool sheetOpen = false;
  CurrentLocation? userLocation;

  /// Centers the map onto the user's detected GPS location and renders the blue
  /// location dot directly on the map, matching the web risk map experience.
  void showUserLocation(CurrentLocation location) {
    userLocation = location;
    if (mapReady) {
      mapController.move(LatLng(location.latitude, location.longitude), 11.5);
    }
    if (!_disposed) {
      notifyListeners();
    }
  }

  // Status ------------------------------------------------------------------
  String statusText = 'Memuat data peta...';
  RiskStatusKind statusKind = RiskStatusKind.info;

  // Legend ------------------------------------------------------------------
  RiskLegendKind legendKind = RiskLegendKind.irbiSummary;
  String legendTitle = 'Ringkasan Risiko';
  List<InaRiskLegendEntry> legendEntries = const [];
  String legendFallback = '';
  String legendNote = '';
  bool legendLoading = false;

  // IRBI --------------------------------------------------------------------
  String irbiYear = '2025';
  IrbiDistrictData? irbiData;
  String? irbiIndex;
  List<Polygon<IrbiFeature>> irbiPolygons = const [];
  Map<String, int> irbiCounts = const {
    'tinggi': 0,
    'sedang': 0,
    'rendah': 0,
    'unavailable': 0,
  };
  final LayerHitNotifier<IrbiFeature> irbiHitNotifier = ValueNotifier(null);

  int _irbiRequestVersion = 0;
  bool _irbiInitialBoundsApplied = false;

  // InaRISK ----------------------------------------------------------------
  String inaRiskStudyType = 'bahaya';
  String? inaRiskLayerId;
  InaRiskTileSource inaRiskTileSource = InaRiskTileSource.none;
  String inaRiskLayerTitle = '';
  String inaRiskLayerDate = '';
  bool inaRiskRetryVisible = false;
  int inaRiskSourceEpoch = 0;

  InaRiskMetadata? _activeMetadata;
  bool? _inaRiskOutsideExtent;
  bool _inaRiskLayerLoaded = false;
  bool _inaRiskFailurePending = false;
  bool _inaRiskFailureNotified = false;
  int _inaRiskRequestVersion = 0;

  // Saved views -------------------------------------------------------------
  _SavedView? _irbiView;
  _SavedView? _inaRiskView;

  bool _disposed = false;

  // Public getters ----------------------------------------------------------
  bool get catalogAvailable =>
      catalogLoaded && !catalogFailed && layers.isNotEmpty;

  RiskMapLayer? get activeInaRiskLayer => _layerById(inaRiskLayerId);

  /// Relay/direct base URL used to request `exportImage` tiles for the current
  /// layer, or `null` while no raster is mounted.
  String? get inaRiskTileBaseUrl {
    final layer = activeInaRiskLayer;
    if (layer == null || inaRiskTileSource == InaRiskTileSource.none) {
      return null;
    }

    final base = inaRiskTileSource == InaRiskTileSource.relay
        ? InaRiskLayerService.relayTileBase(layer.id)
        : layer.serviceUrl;

    return base.toString();
  }

  List<IrbiDisasterType> get irbiDisasterTypes =>
      irbiData?.meta.disasterTypes ?? const [];

  List<IrbiDisasterType> get irbiUnavailableTypes =>
      irbiData?.meta.unavailableDisasterTypes ?? const [];

  List<RiskMapLayer> get inaRiskLayersForStudy => layers
      .where((layer) => layer.classification == inaRiskStudyType)
      .toList(growable: false);

  String get irbiTitle => 'IRBI Kabupaten/Kota $irbiYear';

  // Lifecycle ---------------------------------------------------------------
  void initialize() {
    _applyIrbiLegend();
    _rebuildIrbiCounts();
    unawaited(loadCatalog());
    unawaited(loadIrbiDistricts());
    notifyListeners();
  }

  void onMapReady() {
    if (mapReady) return;
    mapReady = true;
    if (mode == RiskMapMode.irbi) {
      _applyInitialIrbiView();
    } else if (_activeMetadata != null) {
      // The selected layer was prepared before the first frame. Re-evaluate
      // coverage now that the camera has a real size.
      _updateCoverageStatus();
    }
    notifyListeners();
  }

  // Catalog -----------------------------------------------------------------
  Future<void> loadCatalog() async {
    try {
      final catalog = await catalogService.fetchCatalog();
      layers = catalog.layers;
      defaultLayerId = catalog.defaultLayerId;
      catalogLoaded = true;
      catalogFailed = false;
    } on RiskMapServiceException {
      catalogFailed = true;
    }

    _applyCatalogState();
    notifyListeners();
  }

  void _applyCatalogState() {
    if (!catalogAvailable) {
      if (mode == RiskMapMode.inaRisk) {
        _applyInaRiskCatalogUnavailable();
      }
      return;
    }

    // Ensure the selected study/layer still exist in the incoming catalog.
    final filtered = inaRiskLayersForStudy;
    if (filtered.isEmpty) {
      inaRiskStudyType = layers.first.classification;
    }

    final selected = activeInaRiskLayer;
    final preferred = _layerById(defaultLayerId);
    final nextLayer =
        selected ??
        (preferred?.classification == inaRiskStudyType ? preferred : null) ??
        (inaRiskLayersForStudy.isNotEmpty ? inaRiskLayersForStudy.first : null);

    if (nextLayer != null) {
      inaRiskStudyType = nextLayer.classification;
      inaRiskLayerId = nextLayer.id;
      if (mode == RiskMapMode.inaRisk) {
        selectInaRiskLayer(nextLayer.id);
        return;
      }
    }

    if (mode == RiskMapMode.inaRisk) {
      _notifyInaRiskFailureOnce();
    }
  }

  void _applyInaRiskCatalogLoading() {
    legendKind = RiskLegendKind.raster;
    legendTitle = 'Legenda resmi — InaRISK';
    legendNote = 'Sumber: InaRISK / BNPB. Keterangan mengikuti legenda resmi layer yang dipilih.';
    legendEntries = const [];
    legendFallback = 'Memuat daftar layer InaRISK…';
    legendLoading = true;
    inaRiskRetryVisible = false;
    statusText = 'Memuat daftar layer InaRISK…';
    statusKind = RiskStatusKind.info;
  }

  void _applyInaRiskCatalogUnavailable() {
    legendKind = RiskLegendKind.raster;
    legendTitle = 'Legenda resmi — InaRISK';
    legendNote =
        'Sumber: InaRISK / BNPB. OpenStreetMap tetap tersedia selama gangguan.';
    legendEntries = const [];
    legendFallback = 'Daftar layer InaRISK belum dapat dimuat.';
    legendLoading = false;
    inaRiskRetryVisible = true;
    statusText = 'Layer raster InaRISK belum tersedia. IRBI administratif tetap dapat dicoba.';
    statusKind = RiskStatusKind.error;
    _notifyInaRiskFailureOnce();
  }

  // Mode / basemap / sheet --------------------------------------------------
  void selectMode(RiskMapMode next) {
    if (next == mode) return;
    _saveCurrentView(mode);
    mode = next;

    if (next == RiskMapMode.irbi) {
      _inaRiskRequestVersion++;
      _activeMetadata = null;
      inaRiskTileSource = InaRiskTileSource.none;
      inaRiskRetryVisible = false;
      inaRiskSourceEpoch++;

      _applyIrbiLegend();
      _rebuildIrbiPolygons();
      _rebuildIrbiCounts();

      if (irbiData != null) {
        _setIrbiSummaryStatus(irbiData!);
        if (!_restoreView(_irbiView)) {
          _applyInitialIrbiView();
        }
      } else {
        unawaited(loadIrbiDistricts());
      }
    } else {
      if (!_restoreView(_inaRiskView)) {
        _resetView();
      }

      if (catalogAvailable) {
        final preferred = activeInaRiskLayer;
        final forStudy = inaRiskLayersForStudy;
        final target =
            preferred ??
            (forStudy.isNotEmpty ? forStudy.first : null) ??
            _layerById(defaultLayerId);
        if (target != null) {
          inaRiskStudyType = target.classification;
          selectInaRiskLayer(target.id);
        }
      } else if (catalogFailed || catalogLoaded) {
        _applyInaRiskCatalogUnavailable();
      } else {
        _applyInaRiskCatalogLoading();
      }
    }

    notifyListeners();
  }

  void selectBasemap(RiskMapBasemap next) {
    if (next == basemap) return;
    basemap = next;
    notifyListeners();
  }

  void openSheet() {
    if (_disposed || sheetOpen) return;
    sheetOpen = true;
    notifyListeners();
  }

  void closeSheet() {
    if (_disposed || !sheetOpen) return;
    sheetOpen = false;
    notifyListeners();
  }

  // IRBI --------------------------------------------------------------------
  Future<void> loadIrbiDistricts() async {
    final year = irbiYear;
    final version = ++_irbiRequestVersion;
    final cached = irbiService.readCache(year);
    final showsStatus = mode == RiskMapMode.irbi;

    if (cached != null) {
      _applyIrbiData(cached.data, fromCache: true);
      if (cached.isFresh) {
        if (showsStatus) {
          statusText = 'Data IRBI $year tersimpan di perangkat.';
          statusKind = RiskStatusKind.success;
        }
        notifyListeners();
        return;
      }
      if (showsStatus) {
        statusText = 'Memuat pembaruan IRBI $year…';
        statusKind = RiskStatusKind.info;
      }
      notifyListeners();
    } else {
      if (showsStatus) {
        statusText = 'Memuat indeks IRBI $year dan batas kabupaten/kota…';
        statusKind = RiskStatusKind.info;
      }
      notifyListeners();
    }

    try {
      final data = await irbiService.fetch(year);
      if (version != _irbiRequestVersion) return;
      _applyIrbiData(data, fromCache: false);
      notifyListeners();
    } on IrbiMapException catch (error) {
      if (version != _irbiRequestVersion) return;
      if (cached != null) {
        if (showsStatus) {
          statusText =
              'Menampilkan data IRBI $year tersimpan. Pembaruan gagal: ${error.message}';
          statusKind = RiskStatusKind.success;
        }
      } else if (showsStatus) {
        statusText = error.message;
        statusKind = RiskStatusKind.error;
      }
      notifyListeners();
    }
  }

  void selectIrbiYear(String year) {
    if (year == irbiYear) return;
    irbiYear = year;
    irbiData = null;
    irbiIndex = null;
    irbiPolygons = const [];
    _rebuildIrbiCounts();
    _applyIrbiLegend();
    notifyListeners();
    unawaited(loadIrbiDistricts());
  }

  void selectIrbiIndex(String index) {
    if (index == irbiIndex) return;
    irbiIndex = index;
    _rebuildIrbiPolygons();
    _rebuildIrbiCounts();
    notifyListeners();
  }

  void _applyIrbiData(IrbiDistrictData data, {required bool fromCache}) {
    irbiData = data;
    final types = data.meta.disasterTypes;
    irbiIndex = types.isNotEmpty ? types.first.key : null;
    _rebuildIrbiPolygons();
    _rebuildIrbiCounts();

    if (mode == RiskMapMode.irbi) {
      _applyIrbiLegend();
      _applyInitialIrbiView();
      _setIrbiSummaryStatus(data, fromCache: fromCache);
    }
  }

  /// Restores the summary line for the current IRBI dataset.
  ///
  /// It is `success`, so the floating panel hides it — exactly like the old
  /// `#source-status.success` rule. It is still restored when returning from
  /// InaRISK so a stale InaRISK error cannot linger over IRBI data.
  void _setIrbiSummaryStatus(IrbiDistrictData data, {bool fromCache = false}) {
    final freshness = data.sourceIsStale
        ? ' Menampilkan salinan terakhir yang tersimpan.'
        : data.isLocalSnapshot
        ? ' Menggunakan snapshot resmi lokal IRBI ${data.meta.year}.'
        : '';
    statusText =
        'Skor ${data.meta.scoreRecords}, poligon kabupaten/kota '
        '${data.meta.boundaryRecords}, cocok ${data.meta.matchedRecords}. '
        '${data.meta.boundariesWithoutScore} batas tanpa skor, '
        '${data.meta.scoresWithoutBoundary} skor tanpa batas; '
        '${data.meta.boundaryRecordsSkipped} rekaman non-kabupaten/kota '
        'dilewati.$freshness${fromCache ? ' Tersimpan di perangkat.' : ''}';
    statusKind = RiskStatusKind.success;
  }

  void _rebuildIrbiPolygons() {
    final data = irbiData;
    final index = irbiIndex;
    if (data == null || index == null) {
      irbiPolygons = const [];
      return;
    }

    final year = int.tryParse(irbiYear) ?? data.meta.year;
    final polygons = <Polygon<IrbiFeature>>[];
    for (final feature in data.features) {
      final score = feature.scoreFor(year, index);
      final hasScore = score != null && score.hasScore;
      final fillColor = hasScore
          ? _riskColor(score.riskClass)
          : RiskMapStyle.riskUnavailable;
      final opacity = hasScore ? 0.78 : 0.42;

      for (final part in feature.polygons) {
        polygons.add(
          Polygon<IrbiFeature>(
            points: part.outer,
            holePointsList: part.holes.isEmpty ? null : part.holes,
            color: fillColor.withValues(alpha: opacity),
            borderColor: const Color(0xFF4B5563),
            borderStrokeWidth: 0.65,
            hitValue: feature,
          ),
        );
      }
    }

    irbiPolygons = polygons;
  }

  void _rebuildIrbiCounts() {
    final data = irbiData;
    final index = irbiIndex;
    final counts = <String, int>{
      'tinggi': 0,
      'sedang': 0,
      'rendah': 0,
      'unavailable': 0,
    };

    if (data != null && index != null) {
      final year = int.tryParse(irbiYear) ?? data.meta.year;
      for (final feature in data.features) {
        final score = feature.scoreFor(year, index);
        final riskClass = score != null && score.score != null
            ? score.riskClass
            : null;
        if (riskClass != null && counts.containsKey(riskClass)) {
          counts[riskClass] = counts[riskClass]! + 1;
        } else {
          counts['unavailable'] = counts['unavailable']! + 1;
        }
      }
    }

    irbiCounts = counts;
  }

  void _applyIrbiLegend() {
    legendKind = RiskLegendKind.irbiSummary;
    legendTitle = 'Ringkasan Risiko';
    legendEntries = const [];
    legendLoading = false;
    legendFallback = '';
    legendNote =
        'Jumlah dihitung dari wilayah administratif dan tahun data yang dipilih. '
        'Warna abu-abu berarti nilai risiko tidak tersedia pada tabel IRBI '
        '$irbiYear.';
  }

  Color _riskColor(String? riskClass) => switch (riskClass) {
    'rendah' => RiskMapStyle.riskLow,
    'sedang' => RiskMapStyle.riskMedium,
    'tinggi' => RiskMapStyle.riskHigh,
    _ => RiskMapStyle.riskUnavailable,
  };

  void _applyInitialIrbiView() {
    final data = irbiData;
    if (_irbiInitialBoundsApplied || data == null || !mapReady) return;
    mapController.fitCamera(
      CameraFit.bounds(
        bounds: data.bounds,
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 30),
      ),
    );
    _irbiInitialBoundsApplied = true;
    _irbiView = _currentView();
  }

  // InaRISK ----------------------------------------------------------------
  void selectInaRiskLayer(String layerId, {bool refresh = false}) {
    final layer = _layerById(layerId);
    if (layer == null) return;

    final version = ++_inaRiskRequestVersion;
    inaRiskLayerId = layerId;
    _inaRiskFailureNotified = false;
    _inaRiskFailurePending = false;
    inaRiskRetryVisible = false;
    inaRiskTileSource = InaRiskTileSource.none;
    inaRiskSourceEpoch++;
    _activeMetadata = null;
    _inaRiskOutsideExtent = null;
    _inaRiskLayerLoaded = false;

    legendKind = RiskLegendKind.raster;
    legendTitle = 'Legenda resmi — ${layer.label}';
    legendNote =
        'Sumber: ${layer.source}. Keterangan mengikuti legenda resmi layer yang dipilih.';
    legendEntries = const [];
    legendFallback = layer.legendFallback;
    legendLoading = true;

    inaRiskLayerTitle =
        'Peta ${layer.classificationLabel} ${layer.label} — InaRISK';
    inaRiskLayerDate = layer.dataDate != null
        ? 'Tanggal data: ${layer.dataDate}'
        : 'Tanggal data tidak dicantumkan pada metadata REST yang diverifikasi.';

    statusText = 'Memeriksa metadata dan cakupan ${layer.label}…';
    statusKind = RiskStatusKind.info;
    notifyListeners();

    unawaited(_loadMetadata(layer, version, refresh));
  }

  Future<void> _loadMetadata(
    RiskMapLayer layer,
    int version,
    bool refresh,
  ) async {
    final InaRiskFetchOutcome<InaRiskMetadata> outcome;
    try {
      outcome = await inaRiskService.metadata(layer, refresh: refresh);
    } catch (_) {
      if (version != _inaRiskRequestVersion) return;
      _failInaRiskLayer(layer, resetLegend: true);
      return;
    }

    if (version != _inaRiskRequestVersion) return;
    _activeMetadata = outcome.value;

    final outside = mapReady
        ? InaRiskLayerService.isOutsideExtent(
            outcome.value,
            mapController.camera.visibleBounds,
          )
        : null;

    if (outside == true) {
      statusText =
          'Layer ${layer.label} tidak mencakup area peta saat ini. Geser peta ke area layanan untuk melihat data.';
      statusKind = RiskStatusKind.error;
      unawaited(_loadLegend(layer, version, refresh));
      notifyListeners();
      return;
    }

    _inaRiskOutsideExtent = outside;
    _inaRiskLayerLoaded = false;
    // Raster loading always starts with the official service, even when only
    // the metadata needed the relay. A direct tile failure is what proves the
    // raster endpoint itself is unreachable, and that is reported explicitly.
    inaRiskTileSource = InaRiskTileSource.direct;
    inaRiskSourceEpoch++;

    statusText =
        'Memuat peta ${layer.classificationLabel.toLowerCase()} ${layer.label}…';
    statusKind = RiskStatusKind.info;
    unawaited(_loadLegend(layer, version, refresh));
    notifyListeners();
  }

  Future<void> _loadLegend(
    RiskMapLayer layer,
    int version,
    bool refresh,
  ) async {
    try {
      final outcome = await inaRiskService.legend(layer, refresh: refresh);
      if (version != _inaRiskRequestVersion) return;
      legendEntries = outcome.value.entries;
      legendLoading = false;
      notifyListeners();
    } catch (_) {
      if (version != _inaRiskRequestVersion) return;
      legendEntries = const [];
      legendLoading = false;
      notifyListeners();
    }
  }

  /// Reports a successful raster tile for [source].
  ///
  /// Called from the tile builder. Stale callbacks (from a layer that has since
  /// been replaced) are ignored so a direct→relay switch is never masked.
  void onInaRiskTileLoaded(InaRiskTileSource source, TileImage tile) {
    if (source != inaRiskTileSource || _inaRiskLayerLoaded) return;
    if (tile.loadError == true || tile.loadFinishedAt == null) return;

    _inaRiskLayerLoaded = true;
    _scheduleStatusUpdate(() {
      final layer = activeInaRiskLayer;
      if (layer == null || source != inaRiskTileSource) return;
      statusText = _inaRiskOutsideExtent == null
          ? 'Layer ${layer.label} dimuat. Cakupan area tidak dapat dipastikan dari metadata layanan.'
          : 'Area peta berada dalam cakupan layer. Area tanpa data pada raster dapat tampil kosong.';
      statusKind = RiskStatusKind.info;
    });
  }

  /// Reports a failed raster tile for [source].
  void onInaRiskTileError(InaRiskTileSource source) {
    if (mode != RiskMapMode.inaRisk) return;
    if (source != inaRiskTileSource) return;
    if (_inaRiskFailurePending) return;
    final layer = activeInaRiskLayer;
    if (layer == null) return;

    if (source == InaRiskTileSource.direct) {
      inaRiskTileSource = InaRiskTileSource.relay;
      inaRiskSourceEpoch++;
      _inaRiskLayerLoaded = false;
      statusText =
          'Koneksi langsung ke layer InaRISK gagal. Mencoba jalur relay SIGAP…';
      statusKind = RiskStatusKind.info;
      _scheduleStatusUpdate(() {});
      return;
    }

    _failInaRiskLayer(layer, defer: true);
  }

  void _failInaRiskLayer(
    RiskMapLayer layer, {
    bool resetLegend = false,
    bool defer = false,
  }) {
    if (_inaRiskFailurePending) return;
    _inaRiskFailurePending = true;
    final version = _inaRiskRequestVersion;

    void apply() {
      if (_disposed || version != _inaRiskRequestVersion) return;
      statusText =
          'Server GIS InaRISK/BNPB sedang gangguan. Layer ${layer.label} belum dapat dimuat saat ini; OpenStreetMap tetap tersedia.';
      statusKind = RiskStatusKind.error;
      inaRiskTileSource = InaRiskTileSource.none;
      inaRiskSourceEpoch++;
      inaRiskRetryVisible = true;
      if (resetLegend) {
        legendKind = RiskLegendKind.raster;
        legendTitle = 'Legenda resmi — ${layer.label}';
        legendEntries = const [];
        legendFallback = layer.legendFallback;
        legendLoading = false;
      }
      notifyListeners();
      _notifyInaRiskFailureOnce();
    }

    if (defer) {
      _scheduleStatusUpdate(apply);
    } else {
      apply();
    }
  }

  void retryInaRisk() {
    if (mode != RiskMapMode.inaRisk) return;
    if (!catalogAvailable) {
      _inaRiskFailureNotified = false;
      _applyInaRiskCatalogLoading();
      notifyListeners();
      unawaited(loadCatalog());
      return;
    }
    final layer = activeInaRiskLayer ?? _layerById(defaultLayerId);
    if (layer == null) return;
    selectInaRiskLayer(layer.id, refresh: true);
  }

  void selectStudyType(String studyType) {
    if (studyType == inaRiskStudyType) return;
    inaRiskStudyType = studyType;
    final filtered = inaRiskLayersForStudy;
    if (filtered.isNotEmpty) {
      inaRiskLayerId = filtered.first.id;
      if (mode == RiskMapMode.inaRisk) {
        selectInaRiskLayer(filtered.first.id);
        return;
      }
    }
    notifyListeners();
  }

  void _notifyInaRiskFailureOnce() {
    if (_inaRiskFailureNotified) return;
    _inaRiskFailureNotified = true;
    onInaRiskLoadFailed?.call();
  }

  // Camera events -----------------------------------------------------------
  void onMapEvent(MapEvent event) {
    if (event is MapEventMoveEnd ||
        event is MapEventFlingAnimationEnd ||
        event is MapEventDoubleTapZoomEnd) {
      _updateCoverageStatus();
    }
  }

  void _updateCoverageStatus() {
    if (mode != RiskMapMode.inaRisk || _activeMetadata == null || !mapReady) {
      return;
    }
    final layer = activeInaRiskLayer;
    if (layer == null) return;

    final outside = InaRiskLayerService.isOutsideExtent(
      _activeMetadata!,
      mapController.camera.visibleBounds,
    );
    _inaRiskOutsideExtent = outside;
    if (outside == true) {
      statusText =
          'Layer ${layer.label} tidak mencakup area peta saat ini. Geser peta ke area layanan.';
      statusKind = RiskStatusKind.error;
      notifyListeners();
    } else if (outside == false) {
      statusText =
          'Area peta berada dalam cakupan layer ${layer.label}. Area tanpa data raster dapat tampil kosong.';
      statusKind = RiskStatusKind.info;
      notifyListeners();
    }
  }

  // View helpers ------------------------------------------------------------
  void _saveCurrentView(RiskMapMode forMode) {
    if (!mapReady) return;
    if (forMode == RiskMapMode.irbi && !_irbiInitialBoundsApplied) return;
    final view = _currentView();
    if (forMode == RiskMapMode.irbi) {
      _irbiView = view;
    } else {
      _inaRiskView = view;
    }
  }

  _SavedView _currentView() {
    final camera = mapController.camera;
    return _SavedView(camera.center, camera.zoom);
  }

  bool _restoreView(_SavedView? view) {
    if (view == null || !mapReady) return false;
    mapController.move(view.center, view.zoom);
    return true;
  }

  void _resetView() {
    if (!mapReady) return;
    mapController.move(const LatLng(-2, 118), 4);
  }

  RiskMapLayer? _layerById(String? id) {
    if (id == null) return null;
    for (final layer in layers) {
      if (layer.id == id) return layer;
    }
    return null;
  }

  void _scheduleStatusUpdate(VoidCallback update) {
    SchedulerBinding.instance.addPostFrameCallback((_) {
      if (_disposed) return;
      update();
      notifyListeners();
    });
    // `addPostFrameCallback` does not itself request a frame. If the caller is
    // not already inside a build (for example a tile error between frames), the
    // update would wait for unrelated repaints. Schedule one explicitly.
    SchedulerBinding.instance.scheduleFrame();
  }

  @override
  void dispose() {
    _disposed = true;
    onInaRiskLoadFailed = null;
    irbiHitNotifier.dispose();
    mapController.dispose();
    super.dispose();
  }
}
