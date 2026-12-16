import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';
import 'sigap_civic_widgets.dart';

/// Shared Swiss Civic photographic masthead for Login and Registration screens.
///
/// Uses `assets/images/home-hero1.png` beneath a layered obsidian-crimson
/// scrim, subtle cartographic grid, crisp `2px` crimson bottom hairline, and
/// high-contrast typography matching the Home hero & Splash language.
class AuthHero extends StatelessWidget {
  const AuthHero({
    super.key,
    required this.headline,
    required this.description,
    required this.onBack,
    this.eyebrow = 'SIGAP BENCANA · AKSES WARGA',
  });

  final String headline;
  final String description;
  final VoidCallback onBack;
  final String eyebrow;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final heroHeight = (constraints.maxWidth * 0.56)
            .clamp(210.0, 248.0)
            .toDouble();

        return Container(
          height: heroHeight,
          decoration: const BoxDecoration(
            border: Border(
              bottom: BorderSide(color: SigapColors.sigap, width: 2.5),
            ),
          ),
          clipBehavior: Clip.antiAlias,
          child: Stack(
            fit: StackFit.expand,
            children: [
              Image.asset(
                'assets/images/home-hero1.png',
                width: double.infinity,
                height: heroHeight,
                fit: BoxFit.cover,
                alignment: Alignment.center,
              ),
              const DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    stops: [0.0, 0.55, 1.0],
                    colors: [
                      Color(0xE60F0A12),
                      Color(0xCC6E0216),
                      Color(0xEB111827),
                    ],
                  ),
                ),
              ),
              const IgnorePointer(
                child: RepaintBoundary(
                  child: CustomPaint(
                    painter: SigapCivicRadarPainter(centerYFactor: 0.72),
                  ),
                ),
              ),
              Positioned(
                top: 12,
                left: 16,
                right: 16,
                child: Row(
                  children: [
                    Material(
                      color: const Color(0xEBFFFFFF),
                      borderRadius: BorderRadius.circular(10),
                      child: InkWell(
                        onTap: onBack,
                        borderRadius: BorderRadius.circular(10),
                        child: const SizedBox(
                          width: 44,
                          height: 44,
                          child: Icon(
                            Icons.arrow_back,
                            size: 20,
                            color: SigapColors.ink,
                          ),
                        ),
                      ),
                    ),
                    const Spacer(),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 6,
                      ),
                      decoration: BoxDecoration(
                        color: SigapColors.paper,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: SigapColors.blushBorder),
                      ),
                      child: Image.asset(
                        'assets/images/logo.png',
                        height: 24,
                        fit: BoxFit.contain,
                        errorBuilder: (_, _, _) => Image.asset(
                          'assets/images/SigapBencanaLogo1.png',
                          height: 24,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Positioned(
                left: 20,
                right: 20,
                bottom: 18,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: SigapColors.sigap,
                        borderRadius: BorderRadius.circular(4),
                      ),
                      child: Text(
                        eyebrow,
                        style: const TextStyle(
                          fontSize: 9.5,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.7,
                          color: Colors.white,
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      headline,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.w700,
                        letterSpacing: -0.3,
                        color: Colors.white,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      description,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xE6FFDFE4),
                        height: 1.4,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}
