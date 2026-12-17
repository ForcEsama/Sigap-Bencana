import 'dart:async';

import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../inarisk_layer_service.dart';
import '../irbi_map_service.dart';
import '../risk_map_controller.dart';
import '../risk_map_models.dart';
import '../risk_map_style.dart';

/// The native map surface: raster basemap, IRBI polygons, InaRISK raster
/// overlay, and the IRBI district popup.
///
/// It renders [RiskMapController.state] and forwards tile/pointer events back
/// to the controller. Chrome (top bar, legends, sheets) is layered separately by
/// [RiskMapPage] so it can sit above this surface.
class RiskMapMapView extends StatefulWidget {
  const RiskMapMapView({required this.controller, super.key});

  final RiskMapController controller;

  @override
  State<RiskMapMapView> createState() => _RiskMapMapViewState();
}

class _RiskMapMapViewState extends State<RiskMapMapView> {
  static const double _iranOpacity = 0.7;

  late final NetworkTileProvider _basemapTiles = NetworkTileProvider();

  InaRiskImageTileProvider? _inaRiskTiles;
  int? _inaRiskTilesEpoch;
  String? _inaRiskTilesBase;

  // District popup state.
  IrbiFeature? _popupFeature;
  LatLng? _popupCoordinate;
  Offset? _pointerDown;
  String? _popupIndex;
  String? _popupYear;
  StreamSubscription<MapEvent>? _mapEventSubscription;

  @override
  void initState() {
    super.initState();
    _subscribeMapEvents();
  }

  @override
  void didUpdateWidget(RiskMapMapView oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      unawaited(_mapEventSubscription?.cancel());
      _subscribeMapEvents();
    }
  }

  void _subscribeMapEvents() {
    _mapEventSubscription = widget.controller.mapController.mapEventStream
        .listen((_) {
          if (_popupFeature != null &&
              widget.controller.mode == RiskMapMode.irbi &&
              mounted) {
            setState(() {});
          }
        });
  }

  @override
  Widget build(BuildContext context) {
    final controller = widget.controller;
    final basemap = controller.basemap;
    final inaRiskTiles = _resolveInaRiskTiles(controller);
    final inaRiskSource = controller.inaRiskTileSource;
    final showPopup =
        controller.mode == RiskMapMode.irbi &&
        _popupFeature != null &&
        _popupCoordinate != null &&
        _popupIndex == controller.irbiIndex &&
        _popupYear == controller.irbiYear;
    final popupAnchor = showPopup && controller.mapReady
        ? controller.mapController.camera.latLngToScreenOffset(
            _popupCoordinate!,
          )
        : null;

    return Stack(
      children: [
        Listener(
          behavior: HitTestBehavior.translucent,
          onPointerDown: (event) => _pointerDown = event.localPosition,
          onPointerUp: (event) => _handlePointerUp(event.localPosition),
          child: FlutterMap(
            mapController: controller.mapController,
            options: MapOptions(
              initialCenter: const LatLng(-2, 118),
              initialZoom: 4,
              minZoom: 3,
              maxZoom: 19,
              backgroundColor: RiskMapStyle.mapBackground,
              interactionOptions: const InteractionOptions(
                flags: InteractiveFlag.all & ~InteractiveFlag.rotate,
              ),
              onMapReady: controller.onMapReady,
              onMapEvent: controller.onMapEvent,
            ),
            children: [
              TileLayer(
                key: const ValueKey('basemap'),
                urlTemplate: basemap == RiskMapBasemap.satellite
                    ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
                    : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                maxNativeZoom: 19,
                tileProvider: _basemapTiles,
                userAgentPackageName: 'com.example.mobile',
              ),
              if (controller.mode == RiskMapMode.irbi &&
                  controller.irbiPolygons.isNotEmpty)
                PolygonLayer<IrbiFeature>(
                  key: ValueKey(
                    'irbi-${controller.irbiYear}-${controller.irbiIndex}',
                  ),
                  polygons: controller.irbiPolygons,
                  hitNotifier: controller.irbiHitNotifier,
                ),
              if (controller.mode == RiskMapMode.inaRisk &&
                  inaRiskTiles != null &&
                  controller.inaRiskTileSource != InaRiskTileSource.none)
                Opacity(
                  opacity: _iranOpacity,
                  child: TileLayer(
                    key: ValueKey('inarisk-$_inaRiskTilesEpoch'),
                    urlTemplate: 'about:blank',
                    maxNativeZoom: 19,
                    minNativeZoom: 3,
                    tileProvider: inaRiskTiles,
                    errorTileCallback: (tile, error, stackTrace) =>
                        controller.onInaRiskTileError(inaRiskSource),
                    tileBuilder: (context, tileWidget, tile) {
                      controller.onInaRiskTileLoaded(inaRiskSource, tile);
                      return tileWidget;
                    },
                  ),
                ),
              if (controller.userLocation case final userLoc?) ...[
                CircleLayer(
                  circles: [
                    CircleMarker(
                      point: LatLng(userLoc.latitude, userLoc.longitude),
                      radius: userLoc.accuracyMeters < 20
                          ? 20
                          : userLoc.accuracyMeters,
                      useRadiusInMeter: true,
                      color: const Color(0xFF1686E8).withValues(alpha: 0.14),
                      borderColor: const Color(0xFF1686E8).withValues(alpha: 0.6),
                      borderStrokeWidth: 1,
                    ),
                  ],
                ),
                MarkerLayer(
                  markers: [
                    Marker(
                      key: const ValueKey('risk-map-user-location'),
                      point: LatLng(userLoc.latitude, userLoc.longitude),
                      width: 34,
                      height: 34,
                      child: Semantics(
                        label: 'Lokasi Anda',
                        child: Center(
                          child: Container(
                            width: 18,
                            height: 18,
                            decoration: BoxDecoration(
                              color: const Color(0xFF1686E8),
                              shape: BoxShape.circle,
                              border: Border.all(color: Colors.white, width: 3),
                              boxShadow: [
                                BoxShadow(
                                  color: const Color(
                                    0xFF1686E8,
                                  ).withValues(alpha: 0.28),
                                  blurRadius: 0,
                                  spreadRadius: 7,
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
              Padding(
                padding: const EdgeInsets.only(top: 120, right: 16),
                child: SimpleAttributionLayer.singleLink(
                  alignment: Alignment.topRight,
                  text: basemap == RiskMapBasemap.satellite
                      ? 'Tiles © Esri'
                      : '© OpenStreetMap contributors',
                  backgroundColor: Colors.white.withValues(alpha: 0.82),
                  onTap: () => _openAttribution(
                    basemap == RiskMapBasemap.satellite
                        ? 'https://www.esri.com/en-us/legal/terms/full-master-agreement'
                        : 'https://www.openstreetmap.org/copyright',
                  ),
                ),
              ),
            ],
          ),
        ),
        if (showPopup && popupAnchor != null)
          _DistrictPopup(
            feature: _popupFeature!,
            year: controller.irbiYear,
            index: controller.irbiIndex,
            anchor: popupAnchor,
            viewport: controller.mapController.camera.nonRotatedSize,
            onClose: () => setState(() {
              _popupFeature = null;
              _popupCoordinate = null;
            }),
          ),
      ],
    );
  }

  void _openAttribution(String url) {
    final uri = Uri.parse(url);
    unawaited(launchUrl(uri, mode: LaunchMode.externalApplication));
  }

  InaRiskImageTileProvider? _resolveInaRiskTiles(RiskMapController controller) {
    if (controller.mode != RiskMapMode.inaRisk ||
        controller.inaRiskTileSource == InaRiskTileSource.none) {
      _inaRiskTiles = null;
      _inaRiskTilesEpoch = null;
      _inaRiskTilesBase = null;
      return null;
    }

    final baseUrl = controller.inaRiskTileBaseUrl;
    if (baseUrl == null) {
      _inaRiskTiles = null;
      _inaRiskTilesEpoch = null;
      _inaRiskTilesBase = null;
      return null;
    }

    final epoch = controller.inaRiskSourceEpoch;
    if (_inaRiskTiles == null ||
        _inaRiskTilesEpoch != epoch ||
        _inaRiskTilesBase != baseUrl) {
      _inaRiskTiles = InaRiskImageTileProvider(
        baseUrl: baseUrl,
        cachingProvider: const DisabledMapCachingProvider(),
      );
      _inaRiskTilesEpoch = epoch;
      _inaRiskTilesBase = baseUrl;
    }

    return _inaRiskTiles;
  }

  void _handlePointerUp(Offset position) {
    final down = _pointerDown;
    _pointerDown = null;

    // Ignore taps that were actually drags or taps outside IRBI mode.
    if (widget.controller.mode != RiskMapMode.irbi) return;
    if (down != null && (position - down).distance > 10) {
      return;
    }

    final notifier = widget.controller.irbiHitNotifier.value;
    final hit = notifier?.hitValues.isNotEmpty == true
        ? notifier!.hitValues.first
        : null;

    setState(() {
      if (hit == null) {
        _popupFeature = null;
        _popupCoordinate = null;
        return;
      }
      _popupFeature = hit;
      _popupCoordinate =
          notifier?.coordinate ??
          widget.controller.mapController.camera.screenOffsetToLatLng(position);
      _popupIndex = widget.controller.irbiIndex;
      _popupYear = widget.controller.irbiYear;
    });
  }

  @override
  void dispose() {
    unawaited(_mapEventSubscription?.cancel());
    // Basemap provider is disposed by its TileLayer. Replaced InaRISK providers
    // are disposed by the tile layer that owned them when its key changed.
    super.dispose();
  }
}

/// A port of the previous Leaflet IRBI popup.
class _DistrictPopup extends StatelessWidget {
  const _DistrictPopup({
    required this.feature,
    required this.year,
    required this.index,
    required this.anchor,
    required this.viewport,
    required this.onClose,
  });

  final IrbiFeature feature;
  final String year;
  final String? index;
  final Offset anchor;
  final Size viewport;
  final VoidCallback onClose;

  @override
  Widget build(BuildContext context) {
    final bounds = viewport.width > 0 && viewport.height > 0
        ? viewport
        : MediaQuery.sizeOf(context);
    const width = 290.0;
    final maxLeft = (bounds.width - width - 8).clamp(8.0, double.infinity);
    final left = (anchor.dx - width / 2).clamp(8.0, maxLeft);
    final top = (anchor.dy + 16).clamp(
      8.0,
      (bounds.height - 260).clamp(8.0, double.infinity),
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
          constraints: const BoxConstraints(maxHeight: 260),
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(12),
            child: _content(),
          ),
        ),
      ),
    );
  }

  Widget _content() {
    final yearInt = int.tryParse(year);
    final yearData = yearInt == null ? null : feature.yearData(yearInt);
    final scores = yearData?.scores ?? const <String, IrbiScore>{};

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    feature.districtName,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  Text(
                    feature.provinceName,
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: Color(0xFF666666),
                    ),
                  ),
                ],
              ),
            ),
            InkWell(
              onTap: onClose,
              borderRadius: BorderRadius.circular(12),
              child: const Padding(
                padding: EdgeInsets.all(2),
                child: Icon(Icons.close, size: 18, color: Color(0xFF666666)),
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        ..._scoreRows(scores, yearData != null),
        const SizedBox(height: 6),
        Text(
          'Tahun data: $year\nSumber: InaRISK / BNPB',
          style: const TextStyle(fontSize: 10, color: Color(0xFF666666)),
        ),
      ],
    );
  }

  List<Widget> _scoreRows(Map<String, IrbiScore> scores, bool hasYearData) {
    if (!hasYearData) {
      return [
        Text(
          'Data indeks IRBI $year tidak tersedia untuk wilayah ini.',
          style: const TextStyle(fontSize: 12),
        ),
      ];
    }

    if (index == 'multi_bahaya') {
      final rows = <Widget>[];
      final aggregate = scores['multi_bahaya'];
      if (aggregate != null && aggregate.score != null) {
        rows.add(
          _richLine(
            'IRBI Multi-Bahaya: ',
            _formatScore(aggregate.score!),
            _riskLabel(aggregate.riskClass),
          ),
        );
      }

      final threats = scores.entries
          .where((entry) => entry.key != 'multi_bahaya')
          .where((entry) => entry.value.score != null)
          .toList(growable: false);
      if (threats.isNotEmpty) {
        rows.add(const SizedBox(height: 4));
        rows.add(
          Text(
            'Skor risiko per ancaman pada tabel IRBI $year',
            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
          ),
        );
        for (final entry in threats) {
          rows.add(
            Text(
              '• ${entry.value.label}: ${_formatScore(entry.value.score!)} '
              '(${_riskLabel(entry.value.riskClass)})',
              style: const TextStyle(fontSize: 11.5),
            ),
          );
        }
      }
      return rows;
    }

    final selected = index == null ? null : scores[index];
    if (selected != null && selected.score != null) {
      return [
        Text.rich(
          TextSpan(
            style: const TextStyle(fontSize: 12),
            children: [
              TextSpan(
                text: 'Skor risiko ${selected.label} pada tabel IRBI $year: ',
              ),
              TextSpan(
                text: _formatScore(selected.score!),
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              TextSpan(text: ' (${_riskLabel(selected.riskClass)})'),
            ],
          ),
        ),
      ];
    }

    return [
      Text(
        'Nilai risiko jenis bencana ini belum tersedia pada tabel IRBI $year '
        'untuk wilayah ini.',
        style: const TextStyle(fontSize: 12),
      ),
    ];
  }

  Widget _richLine(String prefix, String score, String riskClass) => Text.rich(
    TextSpan(
      style: const TextStyle(fontSize: 12),
      children: [
        TextSpan(text: prefix),
        TextSpan(
          text: score,
          style: const TextStyle(fontWeight: FontWeight.w700),
        ),
        TextSpan(text: ' ($riskClass)'),
      ],
    ),
  );

  static String _riskLabel(String? riskClass) => switch (riskClass) {
    'rendah' => 'Rendah',
    'sedang' => 'Sedang',
    'tinggi' => 'Tinggi',
    _ => 'Tidak diketahui',
  };

  /// Formats a score like the previous `id-ID` maximum-two-decimals output.
  static String _formatScore(double value) {
    var text = value.toStringAsFixed(2);
    text = text.replaceFirst(RegExp(r'0+$'), '');
    text = text.replaceFirst(RegExp(r'\.$'), '');
    return text.replaceAll('.', ',');
  }
}
