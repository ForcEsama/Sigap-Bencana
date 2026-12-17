import 'dart:async';
import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../profile/location_service.dart';
import '../risk_map/location_analysis_service.dart';
import '../theme/sigap_theme.dart';
import 'evacuation_controller.dart';
import 'evacuation_service.dart';
import 'evacuation_style.dart';
import 'widgets/evacuation_details_sheet.dart';
import 'widgets/evacuation_filter_sheet.dart';
import 'widgets/evacuation_list_sheet.dart';
import 'widgets/evacuation_location_summary.dart';
import 'widgets/evacuation_map_button.dart';
import 'widgets/evacuation_map_view.dart';
import 'widgets/evacuation_route_sheet.dart';
import 'widgets/evacuation_surface.dart';
import 'widgets/evacuation_top_bar.dart';

/// The native evacuation-place page.
///
/// The full-bleed map is rendered with Flutter widgets while every floating
/// control and the bottom sheet are layered above it. All state, transport and
/// routing live in [EvacuationController].
class EvacuationPage extends StatefulWidget {
  const EvacuationPage({
    this.service,
    this.locationService,
    this.locationAnalysisService,
    super.key,
  });

  final EvacuationService? service;
  final LocationService? locationService;
  final LocationAnalysisService? locationAnalysisService;

  @override
  State<EvacuationPage> createState() => _EvacuationPageState();
}

class _EvacuationPageState extends State<EvacuationPage> {
  /// Height of the sheet while browsing the list.
  static const double _listSheetSize = 0.42;

  /// Content-fitting sheet height when a single place is inspected.
  static const double _detailsSheetSize = 0.60;

  /// Compact sheet height when a pin is tapped directly on the map, leaving the
  /// highlighted marker visible in the top half of the screen.
  static const double _mapDetailsSheetSize = 0.54;

  /// Compact sheet height while a road route is drawn on the map so the user
  /// sees the route clearly in the upper portion of the screen.
  static const double _routeSheetSize = 0.36;

  /// Smallest and largest share of the viewport the panel may occupy.
  static const double _minSheetSize = 0.22;
  static const double _maxSheetSize = 0.94;

  /// Pixel height the collapsed panel keeps so the pinned list header (handle,
  /// title and radius row) is never clipped or overflowed. On short screens the
  /// minimum grows past [_minSheetSize] instead of breaking the layout.
  static const double _minSheetExtent = 196;

  /// Shared duration for programmatic panel resizes, so list, details, route
  /// and the tap-to-collapse gesture all feel like the same movement.
  static const Duration _sheetResizeDuration = Duration(milliseconds: 260);

  late final EvacuationController _controller;
  final DraggableScrollableController _sheetController =
      DraggableScrollableController();

  /// The sheet view the panel was last sized for. Comparing identity (not just
  /// the post) means re-opening the same details re-expands a panel the user
  /// collapsed, while unrelated controller notifications never fight a drag.
  EvacuationSheetView? _lastSheetView;

  /// The collapsed fraction for the current viewport, kept in step with the
  /// layout so [_minimizeSheet] targets the same value the sheet is clamped to.
  double _collapsedSheetSize = _minSheetSize;

  @override
  void initState() {
    super.initState();
    _controller = EvacuationController(
      service: widget.service ?? EvacuationService(),
      locationService: widget.locationService ?? LocationService(),
      locationAnalysisService:
          widget.locationAnalysisService ?? LocationAnalysisService(),
    );
    _controller.onFeedback = _showFeedback;
    _controller.addListener(_onStateChanged);
    _controller.initialize();
  }

  void _onStateChanged() {
    if (!mounted) return;
    setState(() {});
    _syncSheetSize();
  }

  /// Resizes the sheet when the controller switches between the list, details
  /// and route stacks.
  ///
  /// It only reacts to a new [EvacuationSheetView] instance, so a manual drag
  /// or a tap-to-collapse is never undone by the next controller notification.
  void _syncSheetSize() {
    final view = _controller.sheetView;
    if (identical(view, _lastSheetView)) return;
    _lastSheetView = view;

    double detailsTarget() {
      final post = view!.post;
      if (view.fromMap) return _mapDetailsSheetSize;
      var extraSections = 0;
      if (post.isPlanningCandidate) extraSections++;
      if (post.description != null) extraSections++;
      if (post.facilities != null) extraSections++;
      if (post.manualReviewNote != null) extraSections++;
      if (post.sourceName != null ||
          post.sourceDocument != null ||
          post.sourceUrl != null) {
        extraSections++;
      }
      if (post.contactPerson != null || post.contactPhone != null) {
        extraSections++;
      }
      return (_detailsSheetSize + extraSections * 0.04).clamp(
        _detailsSheetSize,
        0.74,
      );
    }

    final target = view == null
        ? _listSheetSize
        : view.route != null
        ? _routeSheetSize
        : detailsTarget();

    // Wait for this frame to finish swapping the sheet's inner scrollable;
    // animating before rebuild gets disposed as the old scroll position detaches.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || !_sheetController.isAttached) return;
      _animateSheetTo(target);
    });
  }

  /// Animates the panel to [target] unless it is already there.
  void _animateSheetTo(double target) {
    if ((_sheetController.size - target).abs() < 0.001) return;
    unawaited(
      _sheetController.animateTo(
        target,
        duration: _sheetResizeDuration,
        curve: Curves.easeOutCubic,
      ),
    );
  }

  /// Smoothly collapses the panel to its minimum size, revealing the map.
  void _minimizeSheet() {
    if (!_sheetController.isAttached) return;
    if (_sheetController.size <= _collapsedSheetSize + 0.001) return;
    unawaited(
      _sheetController.animateTo(
        _collapsedSheetSize,
        duration: _sheetResizeDuration,
        curve: Curves.easeOutCubic,
      ),
    );
  }

  /// Collapses the panel and drops focus when the map background is tapped.
  void _handleBackgroundTap() {
    FocusManager.instance.primaryFocus?.unfocus();
    _minimizeSheet();
  }

  /// Collapses the panel and starts locating, so the fresh dot and radius are
  /// not hidden behind the sheet while detection runs.
  ///
  /// Both start together instead of chaining: the panel is out of the way long
  /// before a GPS fix arrives, and detection is never delayed by the animation.
  void _handleLocationAction() {
    if (_controller.isDetectingLocation) return;
    _handleBackgroundTap();
    unawaited(_controller.detectLocation());
  }

  /// Maximum finger travel that still counts as a tap on the map.
  static const double _mapTapSlop = 14;

  // Raw pointer tracking for an immediate map tap. `flutter_map` debounces its
  // own tap by the double-tap window (250 ms), which would make collapsing feel
  // laggy, so the page watches pointer up/down itself. It observes without
  // joining the gesture arena, so pan, pinch and marker taps keep working.
  int? _mapTapPointer;
  Offset? _mapTapOrigin;
  int _mapPointerCount = 0;

  /// The sheet content visible when the current map tap started. A tap that
  /// opens a place's sheet (the marker popup action) must not also collapse it.
  EvacuationSheetView? _mapTapSheetView;

  void _onMapPointerDown(PointerDownEvent event) {
    _mapPointerCount += 1;
    if (_mapPointerCount == 1) {
      _mapTapPointer = event.pointer;
      _mapTapOrigin = event.position;
      _mapTapSheetView = _controller.sheetView;
    } else {
      // A second finger means pan or pinch, never a collapse.
      _mapTapPointer = null;
      _mapTapOrigin = null;
      _mapTapSheetView = null;
    }
  }

  void _onMapPointerMove(PointerMoveEvent event) {
    final origin = _mapTapOrigin;
    if (event.pointer != _mapTapPointer || origin == null) return;
    if ((event.position - origin).distance > _mapTapSlop) {
      _mapTapPointer = null;
      _mapTapOrigin = null;
      _mapTapSheetView = null;
    }
  }

  void _onMapPointerUp(PointerUpEvent event) {
    _mapPointerCount = math.max(0, _mapPointerCount - 1);
    final isTap =
        event.pointer == _mapTapPointer &&
        _mapTapOrigin != null &&
        _mapPointerCount == 0;
    final viewAtTapDown = _mapTapSheetView;
    _mapTapPointer = null;
    _mapTapOrigin = null;
    _mapTapSheetView = null;
    if (!isTap) return;

    // Tap handlers inside the map (marker, popup) resolve after this raw
    // pointer event, in the same gesture-arena sweep. Deferring one microtask
    // lets the page see whether the tap changed the sheet before deciding.
    scheduleMicrotask(() {
      if (!mounted) return;
      if (!identical(_controller.sheetView, viewAtTapDown)) return;
      _handleBackgroundTap();
    });
  }

  void _onMapPointerCancel(PointerCancelEvent event) {
    _mapPointerCount = math.max(0, _mapPointerCount - 1);
    _mapTapPointer = null;
    _mapTapOrigin = null;
  }

  void _showFeedback(String message) {
    if (!mounted) return;
    final messenger = ScaffoldMessenger.of(context);
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          behavior: SnackBarBehavior.floating,
          margin: EdgeInsets.fromLTRB(
            16,
            0,
            16,
            MediaQuery.sizeOf(context).height * _listSheetSize + 16,
          ),
        ),
      );
  }

  Future<void> _openFilters() {
    return showEvacuationFilterSheet(context: context, controller: _controller);
  }

  Widget _dragHandle(BuildContext context) {
    return GestureDetector(
      key: const Key('evacuationSheetHandle'),
      behavior: HitTestBehavior.translucent,
      onVerticalDragUpdate: (details) {
        if (!_sheetController.isAttached) return;
        // The controller converts pixels against the sheet's own available
        // height, so the handle tracks the finger even when the body size
        // changes, and stays in step with the floating action.
        final next =
            _sheetController.size -
            _sheetController.pixelsToSize(details.delta.dy);
        _sheetController.jumpTo(next.clamp(_collapsedSheetSize, _maxSheetSize));
      },
      child: const SizedBox(
        height: 24,
        child: Center(
          child: SizedBox(
            width: 40,
            height: 4,
            child: DecoratedBox(
              decoration: BoxDecoration(
                color: EvacuationStyle.handle,
                borderRadius: BorderRadius.all(Radius.circular(99)),
              ),
            ),
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    _controller.removeListener(_onStateChanged);
    _controller.onFeedback = null;
    _controller.dispose();
    _sheetController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final mapReady = _controller.mapReady;

    return Theme(
      data: SigapTheme.light,
      child: Scaffold(
      backgroundColor: EvacuationStyle.mapBackground,
      body: LayoutBuilder(
        builder: (context, constraints) {
          // The body's height is the exact denominator the sheet uses for its
          // fractional size, so it is the only value that keeps the floating
          // action in lockstep with the sheet.
          final viewportHeight = constraints.maxHeight;

          // Keep the collapsed panel tall enough to show its pinned header on
          // any screen; on tall phones this stays at [_minSheetSize].
          final collapsedSize = viewportHeight > 0
              ? math.min(
                  _maxSheetSize,
                  math.max(_minSheetSize, _minSheetExtent / viewportHeight),
                )
              : _minSheetSize;
          final initialSize = math.min(
            _maxSheetSize,
            math.max(_listSheetSize, collapsedSize),
          );
          _collapsedSheetSize = collapsedSize;

          return Stack(
            children: [
              // The map stays full-bleed underneath the floating chrome. The
              // listener turns a tap (not a pan or pinch) on the exposed map
              // into an immediate collapse of the panel.
              Positioned.fill(
                child: Listener(
                  behavior: HitTestBehavior.translucent,
                  onPointerDown: _onMapPointerDown,
                  onPointerMove: _onMapPointerMove,
                  onPointerUp: _onMapPointerUp,
                  onPointerCancel: _onMapPointerCancel,
                  child: EvacuationMapView(controller: _controller),
                ),
              ),
              if (!mapReady)
                const Positioned.fill(
                  child: AbsorbPointer(child: _EvacuationMapSkeleton()),
                ),
              if (mapReady)
                Positioned.fill(
                  child: SafeArea(
                    bottom: false,
                    child: Column(
                      children: [
                        Padding(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                          // Keep taps on the header card from reaching the map,
                          // so reading the header never collapses the sheet.
                          // A raw listener absorbs hit tests without adding a
                          // pointless tap action for screen readers.
                          child: Listener(
                            behavior: HitTestBehavior.opaque,
                            child: EvacuationTopBar(
                              controller: _controller,
                              onOpenFilters: _openFilters,
                            ),
                          ),
                        ),
                        if (_controller.isOffline) const _OfflineBanner(),
                        // Rebuild the floating action whenever the panel moves,
                        // so the button stays glued to the sheet's top edge
                        // through drags and programmatic resizes.
                        Expanded(
                          child: ListenableBuilder(
                            listenable: _sheetController,
                            builder: (context, _) =>
                                _buildMapAction(context, viewportHeight),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              // The panel is a persistent, non-modal sheet: it is always in the
              // tree and only slides between its list, details and route sizes.
              DraggableScrollableSheet(
                controller: _sheetController,
                initialChildSize: initialSize,
                minChildSize: collapsedSize,
                maxChildSize: _maxSheetSize,
                builder: (context, scrollController) => ListenableBuilder(
                  listenable: _controller,
                  builder: (context, _) =>
                      _buildSheet(context, scrollController),
                ),
              ),
            ],
          );
        },
      ),
      ),
    );
  }

  /// The location summary and the labelled location action, floating just above
  /// the panel's current top edge.
  ///
  /// The panel height is read from [_sheetController] on every rebuild, so the
  /// block follows the sheet through drags and programmatic resizes instead of
  /// sitting at a fixed offset. It measures the free space under the header, so
  /// it can never collide with the top chrome or the sheet; when the panel grows
  /// tall enough to leave no room, the action retracts entirely.
  Widget _buildMapAction(BuildContext context, double viewportHeight) {
    // The sheet exposes its current fractional size; multiplying by the live
    // body height yields its exact pixel height in the same coordinate space as
    // this block, and stays correct across rotation where the sheet's cached
    // pixel metrics lag one frame. Before the first layout, fall back to the
    // initial list size, which is the same position.
    final sheetFraction = _sheetController.isAttached
        ? _sheetController.size
        : _listSheetSize;
    final sheetHeight = sheetFraction * viewportHeight;

    return LayoutBuilder(
      builder: (context, constraints) {
        const buttonHeight = 46.0;
        const gap = 12.0;
        final bottom = sheetHeight + gap;
        if (constraints.maxHeight <= bottom + buttonHeight) {
          return const SizedBox.expand();
        }

        final detecting = _controller.isDetectingLocation;
        final label = detecting
            ? 'Mencari lokasi...'
            : _controller.hasLocation
            ? 'Perbarui lokasi saya'
            : 'Gunakan lokasi saya';

        final showSummaryPill =
            _controller.sheetView == null && _controller.hasLocation;
        final compactPillOnly = constraints.maxWidth < 360;

        return Padding(
          padding: EdgeInsets.only(left: 16, right: 16, bottom: bottom),
          child: Align(
            alignment: Alignment.bottomRight,
            child: SizedBox(
              height: buttonHeight,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  if (showSummaryPill) ...[
                    Flexible(
                      child: Align(
                        alignment: Alignment.centerLeft,
                        child: EvacuationLocationSummary(
                          controller: _controller,
                          compact: compactPillOnly,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                  ],
                  Flexible(
                    child: EvacuationLocationButton(
                      label: label,
                      loading: detecting,
                      onPressed: detecting ? null : _handleLocationAction,
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildSheet(BuildContext context, ScrollController scrollController) {
    final view = _controller.sheetView;
    final dragHandle = _dragHandle(context);

    if (view != null && view.route != null) {
      final route = view.route!;
      final location = _controller.currentLocation;
      return EvacuationRouteSheet(
        route: route,
        dragHandle: dragHandle,
        scrollController: scrollController,
        onOpenNavigation: location == null
            ? null
            : () => unawaited(
                _controller.openExternalNavigation(route.post, location),
              ),
        onBack: _controller.backToDetails,
        onDismiss: _controller.closeSheet,
        onClear: _controller.clearRoute,
      );
    }

    if (view != null) {
      return EvacuationDetailsSheet(
        post: view.post,
        distanceKm: view.post.distanceKm,
        hasLocation: _controller.hasLocation,
        dragHandle: dragHandle,
        scrollController: scrollController,
        onBackToList: _controller.closeSheet,
        onDirections: () => unawaited(_controller.openDirections(view.post)),
      );
    }

    return EvacuationListSheet(
      controller: _controller,
      scrollController: scrollController,
      dragHandle: dragHandle,
    );
  }
}

/// The neutral offline notice shown below the header.
class _OfflineBanner extends StatelessWidget {
  const _OfflineBanner();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
      child: EvacuationSurface(
        radius: 12,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
        child: const Row(
          children: [
            Icon(
              Icons.cloud_off_rounded,
              size: 16,
              color: EvacuationStyle.mutedDark,
            ),
            SizedBox(width: 8),
            Expanded(
              child: Text(
                'Offline. Menampilkan data tempat evakuasi tersimpan.',
                style: TextStyle(
                  fontSize: 11,
                  color: EvacuationStyle.mutedDark,
                  height: 1.3,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Shown until the map has finished its first layout.
class _EvacuationMapSkeleton extends StatelessWidget {
  const _EvacuationMapSkeleton();

  @override
  Widget build(BuildContext context) {
    return ColoredBox(
      color: EvacuationStyle.mapBackground,
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(
              width: 28,
              height: 28,
              child: CircularProgressIndicator(
                strokeWidth: 2.6,
                color: EvacuationStyle.accent,
              ),
            ),
            const SizedBox(height: 14),
            const Text(
              'Menyiapkan peta...',
              style: TextStyle(
                fontSize: 13,
                color: EvacuationStyle.mutedDark,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
