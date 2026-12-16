import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';

/// Layered `bg-blush` vertical gradient + subtle crimson atmospheric glow +
/// lightweight `RepaintBoundary` Swiss cartographic graticule (`32px` grid &
/// `96px` crimson `+` coordinate ticks).
///
/// Mirrors the approved Figma background across all light screens with near-zero
/// frame cost (`shouldRepaint => false`).
class SigapCivicBackdrop extends StatelessWidget {
  const SigapCivicBackdrop({
    required this.child,
    this.showGraticule = true,
    super.key,
  });

  final Widget child;
  final bool showGraticule;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          stops: [0.0, 0.5, 1.0],
          colors: [
            SigapColors.blush,
            SigapColors.blushSurface,
            SigapColors.blushDeep,
          ],
        ),
      ),
      child: Stack(
        fit: StackFit.expand,
        children: [
          if (showGraticule)
            const Positioned.fill(
              child: IgnorePointer(
                child: RepaintBoundary(
                  child: CustomPaint(painter: _BlushGraticulePainter()),
                ),
              ),
            ),
          child,
        ],
      ),
    );
  }
}

class _BlushGraticulePainter extends CustomPainter {
  const _BlushGraticulePainter();

  @override
  void paint(Canvas canvas, Size size) {
    // Subtle top-right crimson radial atmosphere.
    final glowRect = Rect.fromCircle(
      center: Offset(size.width * 0.92, size.height * 0.08),
      radius: size.width * 0.72,
    );
    final glowPaint = Paint()
      ..shader = const RadialGradient(
        colors: [Color(0x16D2002F), Color(0x00D2002F)],
      ).createShader(glowRect);
    canvas.drawRect(Offset.zero & size, glowPaint);

    // 32px Swiss cartographic hairline grid.
    final gridPaint = Paint()
      ..color = const Color(0x10970019)
      ..strokeWidth = 0.75;

    for (double x = 32; x < size.width; x += 32) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), gridPaint);
    }
    for (double y = 32; y < size.height; y += 32) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), gridPaint);
    }

    // 96px precision crimson `+` coordinate ticks.
    final tickPaint = Paint()
      ..color = const Color(0x33D2002F)
      ..strokeWidth = 1.0;

    for (double x = 64; x < size.width; x += 96) {
      for (double y = 96; y < size.height; y += 96) {
        canvas.drawLine(Offset(x - 3, y), Offset(x + 3, y), tickPaint);
        canvas.drawLine(Offset(x, y - 3), Offset(x, y + 3), tickPaint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// Crisp elevated white Swiss Civic card matching the Figma design system.
class SigapCivicCard extends StatelessWidget {
  const SigapCivicCard({
    required this.child,
    this.padding = const EdgeInsets.all(14),
    this.borderRadius = 12,
    this.borderColor = SigapColors.blushBorder,
    this.borderWidth = 1,
    this.backgroundColor = SigapColors.paper,
    this.onTap,
    super.key,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final double borderRadius;
  final Color borderColor;
  final double borderWidth;
  final Color backgroundColor;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final radius = BorderRadius.circular(borderRadius);
    final box = Container(
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: radius,
        border: Border.all(color: borderColor, width: borderWidth),
        boxShadow: SigapColors.cardShadows,
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: radius,
        clipBehavior: Clip.antiAlias,
        child: onTap == null
            ? Padding(padding: padding, child: child)
            : InkWell(
                onTap: onTap,
                borderRadius: radius,
                child: Padding(padding: padding, child: child),
              ),
      ),
    );
    return box;
  }
}

/// Compact Swiss civic status pill (e.g. `SIAGA · BMKG`, `PRIORITAS 1 · LIVE`).
class SigapStatusBadge extends StatelessWidget {
  const SigapStatusBadge({
    required this.label,
    this.backgroundColor = SigapColors.blush,
    this.foregroundColor = SigapColors.sigapDark,
    this.borderColor,
    this.icon,
    super.key,
  });

  final String label;
  final Color backgroundColor;
  final Color foregroundColor;
  final Color? borderColor;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(6),
        border: borderColor == null ? null : Border.all(color: borderColor!),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 12, color: foregroundColor),
            const SizedBox(width: 5),
          ],
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              color: foregroundColor,
              fontSize: 10,
              fontWeight: FontWeight.w600,
              letterSpacing: 0.4,
            ),
          ),
        ],
      ),
    );
  }
}

/// Lightweight static `CustomPainter` for dark cartographic radar overlays
/// (Splash & SOS Sending). Zero animation overhead.
class SigapCivicRadarPainter extends CustomPainter {
  const SigapCivicRadarPainter({
    this.centerYFactor = 0.55,
    this.showSweep = false,
  });

  final double centerYFactor;
  final bool showSweep;

  @override
  void paint(Canvas canvas, Size size) {
    final gridPaint = Paint()
      ..color = const Color(0x0FFFFFFF)
      ..strokeWidth = 0.75;

    for (double x = 39; x < size.width; x += 39) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), gridPaint);
    }
    for (double y = 48; y < size.height; y += 48) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), gridPaint);
    }

    final center = Offset(size.width * 0.5, size.height * centerYFactor);

    if (showSweep) {
      final sweepPaint = Paint()..color = const Color(0x28E11D48);
      canvas.drawArc(
        Rect.fromCircle(center: center, radius: 132),
        -math.pi / 4,
        math.pi / 4,
        true,
        sweepPaint,
      );
    }

    final ringPaints = [
      (84.0, const Color(0x36FF8A9B)),
      (138.0, const Color(0x22FFFFFF)),
      (196.0, const Color(0x14FFFFFF)),
    ];
    for (final (radius, color) in ringPaints) {
      canvas.drawCircle(
        center,
        radius,
        Paint()
          ..color = color
          ..style = PaintingStyle.stroke
          ..strokeWidth = 1.0,
      );
    }

    // Center crosshair.
    final crossPaint = Paint()
      ..color = const Color(0x88FF8A9B)
      ..strokeWidth = 1.2;
    canvas.drawLine(
      Offset(center.dx - 8, center.dy),
      Offset(center.dx + 8, center.dy),
      crossPaint,
    );
    canvas.drawLine(
      Offset(center.dx, center.dy - 8),
      Offset(center.dx, center.dy + 8),
      crossPaint,
    );

    // Top corner registration brackets.
    final bracketPaint = Paint()
      ..color = const Color(0x59FFFFFF)
      ..strokeWidth = 1.5;
    const topY = 48.0;
    const padX = 16.0;
    const len = 12.0;
    canvas.drawLine(const Offset(padX, topY), const Offset(padX + len, topY), bracketPaint);
    canvas.drawLine(const Offset(padX, topY), const Offset(padX, topY + len), bracketPaint);
    canvas.drawLine(Offset(size.width - padX - len, topY), Offset(size.width - padX, topY), bracketPaint);
    canvas.drawLine(Offset(size.width - padX, topY), Offset(size.width - padX, topY + len), bracketPaint);
  }

  @override
  bool shouldRepaint(covariant SigapCivicRadarPainter oldDelegate) =>
      oldDelegate.centerYFactor != centerYFactor ||
      oldDelegate.showSweep != showSweep;
}
