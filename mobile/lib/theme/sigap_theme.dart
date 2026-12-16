import 'package:material_ui/material_ui.dart';

/// Brand and Swiss Civic Utility design tokens shared with the approved Figma
/// design system (`SIGAP Civic Tokens`) and the Laravel web app.
class SigapColors {
  const SigapColors._();

  /// Primary brand red. Web: `--color-sigap`.
  static const Color sigap = Color(0xFFD2002F);

  /// Luminous crimson highlight for elevated SOS beacons and gradients.
  static const Color sigapBright = Color(0xFFF11D48);

  /// Deep crimson companion for warning hero gradients and high-contrast CTA text.
  static const Color sigapDark = Color(0xFF970019);

  /// Soft brand tint for canvases, chips, and active pills. Web: `--color-blush`.
  static const Color blush = Color(0xFFFFECED);

  /// Mid-stop blush for layered non-flat canvas gradients.
  static const Color blushSurface = Color(0xFFFFF5F6);

  /// Deeper bottom blush stop for subtle atmospheric depth.
  static const Color blushDeep = Color(0xFFFFE2E5);

  /// Warm blush hairline border for cards, dividers, and the floating dock.
  static const Color blushBorder = Color(0xFFEED2D6);

  /// Stronger blush accent line for active icon capsules and SOS halo rings.
  static const Color blushLine = Color(0xFFF4C2CA);

  /// Default high-contrast ink. Web: `--color-ink`.
  static const Color ink = Color(0xFF111827);

  /// Secondary body text color.
  static const Color slate = Color(0xFF4B5563);

  /// Muted metadata / timestamp color.
  static const Color muted = Color(0xFF6B7280);

  /// Crisp paper surface for elevated cards and sheets.
  static const Color paper = Color(0xFFFFFFFF);

  /// Semantic status colors (WCAG AA compliant).
  static const Color emerald = Color(0xFF059669);
  static const Color emeraldSoft = Color(0xFFDCFCE7);
  static const Color amber = Color(0xFFD97706);
  static const Color amberSoft = Color(0xFFFEF3C7);
  static const Color infoBlue = Color(0xFF1D4ED8);
  static const Color infoBlueSoft = Color(0xFFDBEAFE);

  /// Dark obsidian surface for Splash and SOS Sending radar screens.
  static const Color obsidian = Color(0xFF0F0A0E);

  /// Soft crimson-tinted card elevation shadow matching Figma.
  static const List<BoxShadow> cardShadows = [
    BoxShadow(
      color: Color(0x13970019),
      offset: Offset(0, 4),
      blurRadius: 14,
    ),
    BoxShadow(
      color: Color(0x0A111827),
      offset: Offset(0, 1),
      blurRadius: 2,
    ),
  ];

  /// Elevated shadow for hero alert banners and crimson CTAs.
  static const List<BoxShadow> crimsonShadows = [
    BoxShadow(
      color: Color(0x3D970019),
      offset: Offset(0, 8),
      blurRadius: 20,
      spreadRadius: -2,
    ),
  ];

  /// Floating Civic Dock elevation shadow.
  static const List<BoxShadow> dockShadows = [
    BoxShadow(
      color: Color(0x21970019),
      offset: Offset(0, 8),
      blurRadius: 24,
      spreadRadius: -2,
    ),
    BoxShadow(
      color: Color(0x0F111827),
      offset: Offset(0, 2),
      blurRadius: 6,
    ),
  ];
}

/// App-wide Swiss Civic Utility theme.
class SigapTheme {
  const SigapTheme._();

  static const String fontFamily = 'Poppins';

  static ThemeData get light {
    final base = Typography.material2021().black.apply(
      fontFamily: fontFamily,
      bodyColor: SigapColors.ink,
      displayColor: SigapColors.ink,
    );

    final colorScheme = ColorScheme.fromSeed(
      seedColor: SigapColors.sigap,
      primary: SigapColors.sigap,
      onPrimary: Colors.white,
      secondary: SigapColors.sigapDark,
      surface: SigapColors.paper,
      onSurface: SigapColors.ink,
    );

    return ThemeData(
      useMaterial3: true,
      fontFamily: fontFamily,
      scaffoldBackgroundColor: SigapColors.blush,
      colorScheme: colorScheme,
      dividerColor: SigapColors.blushBorder,
      appBarTheme: const AppBarTheme(
        backgroundColor: SigapColors.paper,
        foregroundColor: SigapColors.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        titleTextStyle: TextStyle(
          fontFamily: fontFamily,
          fontSize: 16,
          fontWeight: FontWeight.w700,
          color: SigapColors.ink,
          letterSpacing: -0.2,
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: SigapColors.sigap,
          foregroundColor: Colors.white,
          minimumSize: const Size(48, 48),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: const TextStyle(
            fontFamily: fontFamily,
            fontWeight: FontWeight.w600,
            fontSize: 14,
          ),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: SigapColors.sigap,
          foregroundColor: Colors.white,
          elevation: 0,
          minimumSize: const Size(48, 48),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: const TextStyle(
            fontFamily: fontFamily,
            fontWeight: FontWeight.w600,
            fontSize: 14,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: SigapColors.sigapDark,
          backgroundColor: SigapColors.paper,
          minimumSize: const Size(48, 48),
          side: const BorderSide(color: SigapColors.blushBorder, width: 1.2),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: const TextStyle(
            fontFamily: fontFamily,
            fontWeight: FontWeight.w600,
            fontSize: 14,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: SigapColors.paper,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 14,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: SigapColors.blushBorder),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: SigapColors.blushBorder),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: SigapColors.sigap, width: 1.6),
        ),
      ),
      textTheme: base.copyWith(
        displayLarge: base.displayLarge?.copyWith(
          fontWeight: FontWeight.w700,
          letterSpacing: -1.0,
        ),
        displayMedium: base.displayMedium?.copyWith(
          fontWeight: FontWeight.w700,
          letterSpacing: -0.5,
        ),
        displaySmall: base.displaySmall?.copyWith(
          fontWeight: FontWeight.w700,
          letterSpacing: -0.5,
        ),
        headlineLarge: base.headlineLarge?.copyWith(
          fontWeight: FontWeight.w700,
          letterSpacing: -0.4,
        ),
        headlineMedium: base.headlineMedium?.copyWith(
          fontWeight: FontWeight.w700,
          letterSpacing: -0.3,
        ),
        headlineSmall: base.headlineSmall?.copyWith(
          fontWeight: FontWeight.w600,
          letterSpacing: -0.2,
        ),
        titleLarge: base.titleLarge?.copyWith(
          fontWeight: FontWeight.w700,
          letterSpacing: -0.2,
        ),
        titleMedium: base.titleMedium?.copyWith(fontWeight: FontWeight.w600),
      ),
    );
  }
}
