import 'package:material_ui/material_ui.dart';

/// Shared photographic masthead for the login and registration screens.
class AuthHero extends StatelessWidget {
  const AuthHero({
    super.key,
    required this.headline,
    required this.description,
    required this.onBack,
  });

  final String headline;
  final String description;
  final VoidCallback onBack;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final heroHeight = (constraints.maxWidth * 0.62)
            .clamp(220.0, 268.0)
            .toDouble();

        return Stack(
          clipBehavior: Clip.antiAlias,
          children: [
            Image.asset(
              'assets/images/home-hero1.png',
              width: double.infinity,
              height: heroHeight,
              fit: BoxFit.cover,
              alignment: Alignment.center,
            ),
            const Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      Color(0x38000000),
                      Color(0x14000000),
                      Color(0xB3000000),
                    ],
                    stops: [0, 0.42, 1],
                  ),
                ),
              ),
            ),
            Positioned(
              top: 8,
              left: 12,
              right: 18,
              child: Row(
                children: [
                  Material(
                    color: Colors.white,
                    shape: const CircleBorder(),
                    child: IconButton(
                      onPressed: onBack,
                      icon: const Icon(Icons.arrow_back, size: 20),
                      color: const Color(0xFF241E20),
                      tooltip: 'Kembali',
                    ),
                  ),
                  const Spacer(),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Image.asset(
                      'assets/images/SigapBencanaLogo1.png',
                      height: 26,
                    ),
                  ),
                ],
              ),
            ),
            Positioned(
              left: 24,
              right: 24,
              bottom: 22,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    headline,
                    maxLines: 2,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w600,
                      color: Colors.white,
                      height: 1.2,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    description,
                    maxLines: 2,
                    style: const TextStyle(
                      fontSize: 12,
                      color: Colors.white70,
                      height: 1.4,
                    ),
                  ),
                ],
              ),
            ),
          ],
        );
      },
    );
  }
}
