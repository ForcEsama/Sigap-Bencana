import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import '../theme/sigap_theme.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'sos_disaster_type_page.dart';

class SosActivationPage extends StatefulWidget {
  const SosActivationPage({super.key});

  @override
  State<SosActivationPage> createState() => _SosActivationPageState();
}

class _SosActivationPageState extends State<SosActivationPage>
    with TickerProviderStateMixin {
  late final AnimationController _holdController;
  late final AnimationController _pulseController;

  bool _isOpeningNextStep = false;
  bool _disablePulseAnimation = false;

  @override
  void initState() {
    super.initState();

    _holdController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 3),
    )..addStatusListener(_onHoldStatusChanged);

    _pulseController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 5200),
    )..repeat();
  }

  @override
  void dispose() {
    _holdController
      ..removeStatusListener(_onHoldStatusChanged)
      ..dispose();
    _pulseController.dispose();

    super.dispose();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _disablePulseAnimation = MediaQuery.of(context).disableAnimations;
    if (_disablePulseAnimation) {
      _pulseController.stop();
    } else if (!_isOpeningNextStep && !_pulseController.isAnimating) {
      _pulseController.repeat();
    }
  }

  void _onHoldStatusChanged(AnimationStatus status) {
    if (status != AnimationStatus.completed || _isOpeningNextStep) {
      return;
    }

    _isOpeningNextStep = true;
    _pulseController.stop();
    HapticFeedback.heavyImpact();

    Navigator.of(context)
        .push<void>(
          MaterialPageRoute<void>(builder: (_) => const SosDisasterTypePage()),
        )
        .then((_) {
          if (!mounted) return;

          _isOpeningNextStep = false;
          _holdController.reset();
          if (!_disablePulseAnimation) _pulseController.repeat();
        });
  }

  void _startHold() {
    if (_isOpeningNextStep) return;

    HapticFeedback.lightImpact();
    _holdController.forward(from: 0);
  }

  void _cancelHold() {
    if (_holdController.isAnimating) {
      _holdController.reverse();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF252525),
      body: Stack(
        fit: StackFit.expand,
        children: [
          // BACKGROUND IMAGE
          Positioned.fill(
            child: Image.asset(
              'assets/images/map_dummy1.png',
              fit: BoxFit.cover,
              errorBuilder: (context, error, stackTrace) {
                return const DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [Color(0xFF5D5960), Color(0xFF342D35)],
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                    ),
                  ),
                );
              },
            ),
          ),

          // ATMOSPHERIC OBSIDIAN-CRIMSON SCRIM + RADAR OVERLAY
          const Positioned.fill(
            child: DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  stops: [0.0, 0.45, 1.0],
                  colors: [
                    Color(0xE60F0A12),
                    Color(0xCC5E0314),
                    Color(0xF20D121C),
                  ],
                ),
              ),
            ),
          ),
          const Positioned.fill(
            child: IgnorePointer(
              child: RepaintBoundary(
                child: CustomPaint(
                  painter: SigapCivicRadarPainter(
                    centerYFactor: 0.50,
                    showSweep: true,
                  ),
                ),
              ),
            ),
          ),

          // MAIN CONTENT
          SafeArea(
            child: Stack(
              fit: StackFit.expand,
              children: [
                // HEADER COPY
                const Align(
                  alignment: Alignment.topCenter,
                  child: Padding(
                    padding: EdgeInsets.fromLTRB(24, 34, 24, 0),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          'Aktifkan Mode Darurat',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 25,
                            fontWeight: FontWeight.w700,
                            letterSpacing: -0.3,
                          ),
                        ),
                        SizedBox(height: 8),
                        Text(
                          'Tekan dan tahan selama\n3 detik untuk melanjutkan',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            color: Color(0xFFE5E7EB),
                            fontSize: 16.5,
                            height: 1.4,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),

                // CENTERED ENLARGED SOS HOLD BUTTON
                Center(
                  child: GestureDetector(
                    onTapDown: (_) => _startHold(),
                    onTapUp: (_) => _cancelHold(),
                    onTapCancel: _cancelHold,
                    child: AnimatedBuilder(
                      animation: Listenable.merge([
                        _pulseController,
                        _holdController,
                      ]),
                      builder: (context, child) {
                        final hold = _holdController.value;
                        final isHolding = hold > 0.005;
                        final holdEase = Curves.easeOutCubic.transform(hold);
                        final remainingSeconds = (3 - (hold * 3).floor()).clamp(
                          1,
                          3,
                        );

                        return SizedBox(
                          width: 300,
                          height: 300,
                          child: Stack(
                            alignment: Alignment.center,
                            children: [
                              Positioned.fill(
                                child: RepaintBoundary(
                                  child: CustomPaint(
                                    painter: _SosBeaconPainter(
                                      pulse: _pulseController.value,
                                      hold: hold,
                                    ),
                                  ),
                                ),
                              ),
                              Transform.scale(
                                scale: 1.0 - (0.06 * holdEase),
                                child: Container(
                                  width: 140,
                                  height: 140,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    gradient: const LinearGradient(
                                      begin: Alignment.topLeft,
                                      end: Alignment.bottomRight,
                                      colors: [
                                        SigapColors.sigapBright,
                                        SigapColors.sigapDark,
                                      ],
                                    ),
                                    border: Border.all(
                                      color: Colors.white,
                                      width: isHolding ? 3.5 : 3.0,
                                    ),
                                    boxShadow: [
                                      BoxShadow(
                                        color: SigapColors.sigapBright
                                            .withValues(
                                              alpha: 0.54 + (0.28 * holdEase),
                                            ),
                                        blurRadius: 24 + (14 * holdEase),
                                        spreadRadius: 2 + (3 * holdEase),
                                      ),
                                    ],
                                  ),
                                  alignment: Alignment.center,
                                  child: isHolding
                                      ? Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Text(
                                              '$remainingSeconds',
                                              style: const TextStyle(
                                                color: Colors.white,
                                                fontSize: 42,
                                                height: 1.02,
                                                fontWeight: FontWeight.w700,
                                                fontFeatures: [
                                                  FontFeature.tabularFigures(),
                                                ],
                                              ),
                                            ),
                                            const Text(
                                              'TAHAN',
                                              style: TextStyle(
                                                color: Color(0xFFFFDBE3),
                                                fontSize: 11,
                                                fontWeight: FontWeight.w700,
                                                letterSpacing: 1.2,
                                              ),
                                            ),
                                          ],
                                        )
                                      : const Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Text(
                                              'SOS',
                                              style: TextStyle(
                                                color: Colors.white,
                                                fontSize: 34,
                                                height: 1.05,
                                                fontWeight: FontWeight.w700,
                                                letterSpacing: 0.8,
                                              ),
                                            ),
                                            SizedBox(height: 2),
                                            Text(
                                              'DARURAT 112',
                                              style: TextStyle(
                                                color: Color(0xFFFFDBE3),
                                                fontSize: 10,
                                                fontWeight: FontWeight.w600,
                                                letterSpacing: 1.0,
                                              ),
                                            ),
                                          ],
                                        ),
                                ),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
                  ),
                ),

                // CANCEL BUTTON
                Align(
                  alignment: Alignment.bottomCenter,
                  child: Padding(
                    padding: const EdgeInsets.only(bottom: 20),
                    child: IconButton.filled(
                      onPressed: () => Navigator.of(context).pop(),
                      style: IconButton.styleFrom(
                        backgroundColor: Colors.white,
                        foregroundColor: Colors.black,
                        fixedSize: const Size(56, 56),
                      ),
                      icon: const Icon(Icons.close, size: 28),
                      tooltip: 'Batal',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SosBeaconPainter extends CustomPainter {
  const _SosBeaconPainter({required this.pulse, required this.hold});

  final double pulse;
  final double hold;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width * 0.5, size.height * 0.5);
    final maxRadius = size.width * 0.5;
    const coreRadius = 70.0;

    // Two lightweight expanding sonar ripples (zero extra widgets).
    for (int i = 0; i < 2; i++) {
      final wave = (pulse + i * 0.5) % 1.0;
      final radius = coreRadius + (maxRadius - coreRadius) * wave;
      final fade = (1.0 - wave).clamp(0.0, 1.0);
      final ripplePaint = Paint()
        ..color = Color.lerp(
          const Color(0xFFFF8999),
          Colors.white,
          hold,
        )!.withValues(alpha: (0.36 + 0.16 * hold) * fade)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.8 + (1.3 * fade);
      canvas.drawCircle(center, radius, ripplePaint);
    }

    // Soft crimson containment halo around the core.
    final haloRadius = 96.0 - (5.0 * hold);
    canvas.drawCircle(
      center,
      haloRadius,
      Paint()
        ..color = const Color(0xFFFF465A).withValues(alpha: 0.24 + 0.18 * hold),
    );

    // 12 precision Swiss compass ticks around the progress track.
    const gaugeRadius = 82.0;
    final tickPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.28 + 0.24 * hold)
      ..strokeWidth = 1.4
      ..strokeCap = StrokeCap.round;
    for (int i = 0; i < 12; i++) {
      final angle = -math.pi / 2 + (i * math.pi / 6);
      final inner = gaugeRadius + 8.5;
      final outer = gaugeRadius + (i % 3 == 0 ? 15.0 : 11.5);
      canvas.drawLine(
        Offset(
          center.dx + math.cos(angle) * inner,
          center.dy + math.sin(angle) * inner,
        ),
        Offset(
          center.dx + math.cos(angle) * outer,
          center.dy + math.sin(angle) * outer,
        ),
        tickPaint,
      );
    }

    // Track ring.
    canvas.drawCircle(
      center,
      gaugeRadius,
      Paint()
        ..color = Colors.white.withValues(alpha: 0.22)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 5.0,
    );

    // Active hold progress arc.
    if (hold > 0.002) {
      final progressPaint = Paint()
        ..color = Colors.white
        ..style = PaintingStyle.stroke
        ..strokeWidth = 5.5
        ..strokeCap = StrokeCap.round;
      canvas.drawArc(
        Rect.fromCircle(center: center, radius: gaugeRadius),
        -math.pi / 2,
        math.pi * 2 * hold,
        false,
        progressPaint,
      );

      // Inward-locking target arcs that tighten as hold approaches 1.0.
      final lockRadius = 122.0 - (26.0 * Curves.easeOutCubic.transform(hold));
      final lockPaint = Paint()
        ..color = Colors.white.withValues(alpha: 0.65 * hold)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.0
        ..strokeCap = StrokeCap.round;
      for (int q = 0; q < 4; q++) {
        final start = -math.pi / 4 + q * (math.pi / 2) - 0.18;
        canvas.drawArc(
          Rect.fromCircle(center: center, radius: lockRadius),
          start,
          0.36,
          false,
          lockPaint,
        );
      }
    }
  }

  @override
  bool shouldRepaint(covariant _SosBeaconPainter oldDelegate) =>
      oldDelegate.pulse != pulse || oldDelegate.hold != hold;
}
