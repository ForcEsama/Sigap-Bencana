import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import '../theme/sigap_theme.dart';

enum AppDestination { home, map, sos, notifications, profile }

class NoTransitionPageRoute<T> extends PageRouteBuilder<T> {
  NoTransitionPageRoute({required WidgetBuilder builder})
    : super(
        pageBuilder: (context, animation, secondaryAnimation) =>
            builder(context),
        transitionDuration: Duration.zero,
        reverseTransitionDuration: Duration.zero,
        transitionsBuilder: (context, animation, secondaryAnimation, child) =>
            child,
      );
}

/// Lightweight radial beacon expansion transition originating from the raised
/// circular SOS button at bottom-center. Zero asset overhead; respects
/// reduced-motion accessibility settings.
class SosBeaconRevealRoute<T> extends PageRouteBuilder<T> {
  SosBeaconRevealRoute({required WidgetBuilder builder})
    : super(
        opaque: false,
        pageBuilder: (context, animation, secondaryAnimation) =>
            builder(context),
        transitionDuration: const Duration(milliseconds: 360),
        reverseTransitionDuration: const Duration(milliseconds: 260),
        transitionsBuilder: (context, animation, secondaryAnimation, child) {
          if (MediaQuery.disableAnimationsOf(context)) {
            return child;
          }

          final bottomInset = MediaQuery.paddingOf(context).bottom;
          final originFromBottom = bottomInset + 56.0;
          final curved = CurvedAnimation(
            parent: animation,
            curve: Curves.easeOutCubic,
            reverseCurve: Curves.easeInCubic,
          );

          return AnimatedBuilder(
            animation: curved,
            child: child,
            builder: (context, builtChild) {
              final t = curved.value;
              if (t >= 0.999) {
                return builtChild!;
              }
              return Stack(
                fit: StackFit.expand,
                children: [
                  ClipPath(
                    clipper: _SosCircularRevealClipper(
                      progress: t,
                      originFromBottom: originFromBottom,
                    ),
                    child: builtChild,
                  ),
                  IgnorePointer(
                    child: RepaintBoundary(
                      child: CustomPaint(
                        painter: _SosShockwaveRingPainter(
                          progress: t,
                          originFromBottom: originFromBottom,
                        ),
                      ),
                    ),
                  ),
                ],
              );
            },
          );
        },
      );
}

class _SosCircularRevealClipper extends CustomClipper<Path> {
  const _SosCircularRevealClipper({
    required this.progress,
    required this.originFromBottom,
  });

  final double progress;
  final double originFromBottom;

  @override
  Path getClip(Size size) {
    final center = Offset(size.width * 0.5, size.height - originFromBottom);
    final maxRadius = math.sqrt(
      math.pow(size.width * 0.5, 2) + math.pow(size.height, 2),
    );
    final radius = 28.0 + (maxRadius - 28.0) * progress;
    return Path()..addOval(Rect.fromCircle(center: center, radius: radius));
  }

  @override
  bool shouldReclip(covariant _SosCircularRevealClipper oldClipper) =>
      oldClipper.progress != progress ||
      oldClipper.originFromBottom != originFromBottom;
}

class _SosShockwaveRingPainter extends CustomPainter {
  const _SosShockwaveRingPainter({
    required this.progress,
    required this.originFromBottom,
  });

  final double progress;
  final double originFromBottom;

  @override
  void paint(Canvas canvas, Size size) {
    if (progress <= 0.01 || progress >= 0.99) return;
    final center = Offset(size.width * 0.5, size.height - originFromBottom);
    final maxRadius = math.sqrt(
      math.pow(size.width * 0.5, 2) + math.pow(size.height, 2),
    );
    final radius = 28.0 + (maxRadius - 28.0) * progress;
    final alpha = (1.0 - progress).clamp(0.0, 1.0);

    final ringPaint = Paint()
      ..color = SigapColors.sigapBright.withValues(alpha: 0.72 * alpha)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 3.0 + (6.0 * (1.0 - progress));
    canvas.drawCircle(center, radius, ringPaint);

    final outerEchoRadius = radius + 18.0 * progress;
    final echoPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.45 * alpha)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5;
    canvas.drawCircle(center, outerEchoRadius, echoPaint);
  }

  @override
  bool shouldRepaint(covariant _SosShockwaveRingPainter oldDelegate) =>
      oldDelegate.progress != progress ||
      oldDelegate.originFromBottom != originFromBottom;
}

/// Truly floating Civic Dock with raised circular `SOS 112` beacon.
///
/// Designed to be placed in `Scaffold.bottomNavigationBar` with
/// `Scaffold(extendBody: true)` so scrolling content, cards, and maps render
/// naturally behind the dock with zero opaque rectangular cutout.
class AppBottomNavigation extends StatelessWidget {
  const AppBottomNavigation({
    required this.selected,
    required this.onSelect,
    this.hasUnreadNotifications = false,
    super.key,
  });

  final AppDestination selected;
  final ValueChanged<AppDestination> onSelect;
  final bool hasUnreadNotifications;

  static bool _isCompact(BuildContext context) =>
      MediaQuery.sizeOf(context).height < 500;

  /// Total vertical footprint of the floating dock + safe-area inset.
  static double overlayHeight(BuildContext context) {
    final compact = _isCompact(context);
    final bottomInset = MediaQuery.paddingOf(context).bottom;
    return (compact ? 68.0 : 88.0) + bottomInset;
  }

  /// Recommended bottom padding for scrollable lists so the last item can
  /// scroll completely clear of the floating dock and raised SOS button.
  static double scrollPadding(BuildContext context) =>
      overlayHeight(context) + 16.0;

  @override
  Widget build(BuildContext context) {
    final dark = SigapColors.isDark(context);
    final compact = _isCompact(context);
    final bottomInset = MediaQuery.paddingOf(context).bottom;
    final totalHeight = (compact ? 68.0 : 88.0) + bottomInset;
    final dockHeight = compact ? 54.0 : 62.0;
    final dockBottom = (compact ? 6.0 : 10.0) + bottomInset;
    final sosHaloSize = compact ? 56.0 : 66.0;
    final sosCoreSize = compact ? 48.0 : 56.0;

    return ColoredBox(
      color: Colors.transparent,
      child: SizedBox(
        height: totalHeight,
        child: Stack(
          clipBehavior: Clip.none,
          alignment: Alignment.bottomCenter,
          children: [
            // Floating Civic Dock (only this rounded card is styled)
            Positioned(
              left: 14,
              right: 14,
              bottom: dockBottom,
              height: dockHeight,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: dark
                        ? const [Color(0xF521181F), Color(0xF5161015)]
                        : const [Color(0xF2FFFFFF), Color(0xF2FFF6F7)],
                  ),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: dark
                        ? SigapColors.darkBorder
                        : SigapColors.blushBorder,
                  ),
                  boxShadow: dark
                      ? SigapColors.darkDockShadows
                      : SigapColors.dockShadows,
                ),
                child: Row(
                  children: [
                    _item(
                      context,
                      'Beranda',
                      Icons.home_outlined,
                      Icons.home_rounded,
                      AppDestination.home,
                      compact: compact,
                    ),
                    _item(
                      context,
                      'Peta',
                      Icons.map_outlined,
                      Icons.map_rounded,
                      AppDestination.map,
                      compact: compact,
                    ),
                    Expanded(
                      child: Align(
                        alignment: Alignment.bottomCenter,
                        child: Padding(
                          padding: EdgeInsets.only(bottom: compact ? 0 : 2),
                          child: Text(
                            'DARURAT',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 8,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 0.7,
                              color: SigapColors.accentOf(context),
                            ),
                          ),
                        ),
                      ),
                    ),
                    _item(
                      context,
                      'Notifikasi',
                      Icons.notifications_none_rounded,
                      Icons.notifications_rounded,
                      AppDestination.notifications,
                      showDot: hasUnreadNotifications,
                      compact: compact,
                    ),
                    _item(
                      context,
                      'Profil',
                      Icons.person_outline_rounded,
                      Icons.person_rounded,
                      AppDestination.profile,
                      compact: compact,
                    ),
                  ],
                ),
              ),
            ),

            // Raised Circular SOS 112 Beacon (protrudes halfway above dock)
            Positioned(
              bottom: dockBottom + dockHeight - (sosHaloSize * 0.56),
              child: _SosDockButton(
                haloSize: sosHaloSize,
                coreSize: sosCoreSize,
                compact: compact,
                onPressed: () => onSelect(AppDestination.sos),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _item(
    BuildContext context,
    String label,
    IconData icon,
    IconData activeIcon,
    AppDestination destination, {
    bool showDot = false,
    bool compact = false,
  }) {
    final dark = SigapColors.isDark(context);
    final isSelected = selected == destination;
    final activeColor = SigapColors.accentOf(context);
    final inactiveColor = SigapColors.mutedOf(context);

    return Expanded(
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: () => onSelect(destination),
          borderRadius: BorderRadius.circular(10),
          child: SizedBox(
            height: compact ? 46 : 54,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                if (isSelected && !compact)
                  Container(
                    width: 20,
                    height: 2.5,
                    margin: const EdgeInsets.only(bottom: 2),
                    decoration: BoxDecoration(
                      color: activeColor,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                Container(
                  width: 40,
                  height: compact ? 22 : 26,
                  decoration: isSelected
                      ? BoxDecoration(
                          color: SigapColors.tintOf(context),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: SigapColors.lineOf(context),
                          ),
                        )
                      : null,
                  alignment: Alignment.center,
                  child: Stack(
                    clipBehavior: Clip.none,
                    children: [
                      Icon(
                        isSelected ? activeIcon : icon,
                        size: compact ? 16 : 18,
                        color: isSelected ? activeColor : inactiveColor,
                      ),
                      if (showDot)
                        Positioned(
                          top: -1,
                          right: -2,
                          child: Container(
                            width: 7,
                            height: 7,
                            decoration: BoxDecoration(
                              color: SigapColors.sigap,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: dark
                                    ? SigapColors.darkSurface
                                    : Colors.white,
                                width: 1.3,
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 1),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: compact ? 9 : 10,
                    fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                    color: isSelected ? activeColor : inactiveColor,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _SosDockButton extends StatefulWidget {
  const _SosDockButton({
    required this.haloSize,
    required this.coreSize,
    required this.compact,
    required this.onPressed,
  });

  final double haloSize;
  final double coreSize;
  final bool compact;
  final VoidCallback onPressed;

  @override
  State<_SosDockButton> createState() => _SosDockButtonState();
}

class _SosDockButtonState extends State<_SosDockButton> {
  bool _pressed = false;

  void _setPressed(bool value) {
    if (_pressed == value) return;
    setState(() => _pressed = value);
  }

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: 'Tombol Darurat SOS 112',
      child: AnimatedScale(
        scale: _pressed ? 0.90 : 1.0,
        duration: const Duration(milliseconds: 95),
        curve: Curves.easeOutCubic,
        child: Material(
          color: Colors.transparent,
          shape: const CircleBorder(),
          child: InkWell(
            onTapDown: (_) {
              _setPressed(true);
              HapticFeedback.mediumImpact();
            },
            onTapUp: (_) => _setPressed(false),
            onTapCancel: () => _setPressed(false),
            onTap: widget.onPressed,
            customBorder: const CircleBorder(),
            child: Container(
              width: widget.haloSize,
              height: widget.haloSize,
              decoration: BoxDecoration(
                color: SigapColors.isDark(context)
                    ? SigapColors.darkSurfaceAlt
                    : SigapColors.blush,
                shape: BoxShape.circle,
                border: Border.all(
                  color: SigapColors.isDark(context)
                      ? SigapColors.darkLine
                      : Colors.white,
                  width: 3,
                ),
                boxShadow: const [
                  BoxShadow(
                    color: Color(0x52D2002F),
                    offset: Offset(0, 6),
                    blurRadius: 16,
                  ),
                ],
              ),
              alignment: Alignment.center,
              child: Container(
                width: widget.coreSize,
                height: widget.coreSize,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: const LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [SigapColors.sigapBright, SigapColors.sigapDark],
                  ),
                  border: Border.all(
                    color: const Color(0x59FFFFFF),
                    width: 1.5,
                  ),
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      'SOS',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: widget.compact ? 13 : 15,
                        height: 1.08,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    Text(
                      '112',
                      style: TextStyle(
                        color: const Color(0xFFFFDBE3),
                        fontSize: widget.compact ? 8 : 9,
                        height: 1.12,
                        fontWeight: FontWeight.w600,
                        letterSpacing: 0.6,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
