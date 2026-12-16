import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Persistent app-wide light/dark theme controller (zero external packages).
class SigapThemeController {
  const SigapThemeController._();

  static const FlutterSecureStorage _storage = FlutterSecureStorage();
  static const String _storageKey = 'sigap_theme_mode';

  static final ValueNotifier<ThemeMode> mode = ValueNotifier<ThemeMode>(
    ThemeMode.light,
  );

  static Future<void> Function(bool dark, Offset? origin)? _transitionHandler;

  static bool get isDark => mode.value == ThemeMode.dark;

  static void registerTransitionHandler(
    Future<void> Function(bool dark, Offset? origin) handler,
  ) {
    _transitionHandler = handler;
  }

  static void clearTransitionHandler() {
    _transitionHandler = null;
  }

  static Future<void> loadSavedTheme() async {
    try {
      final saved = await _storage.read(key: _storageKey);
      mode.value = saved == 'dark' ? ThemeMode.dark : ThemeMode.light;
    } catch (_) {
      mode.value = ThemeMode.light;
    }
    applySystemOverlay();
  }

  static Future<void> applyThemeNow(bool dark) async {
    final next = dark ? ThemeMode.dark : ThemeMode.light;
    if (mode.value == next) return;
    mode.value = next;
    applySystemOverlay();
    try {
      await _storage.write(key: _storageKey, value: dark ? 'dark' : 'light');
    } catch (_) {
      // Ignore storage persistence errors so UI toggle stays instant.
    }
  }

  static Future<void> setDark(bool dark, {Offset? origin}) async {
    final next = dark ? ThemeMode.dark : ThemeMode.light;
    if (mode.value == next) return;
    final handler = _transitionHandler;
    if (handler != null) {
      await handler(dark, origin);
      return;
    }
    await applyThemeNow(dark);
  }

  static Future<void> toggle({Offset? origin}) =>
      setDark(!isDark, origin: origin);

  static void applySystemOverlay() {
    final dark = isDark;
    final bg = dark ? SigapColors.darkCanvas : SigapColors.blush;
    final iconBrightness = dark ? Brightness.light : Brightness.dark;
    SystemChrome.setSystemUIOverlayStyle(
      SystemUiOverlayStyle(
        statusBarColor: bg,
        statusBarIconBrightness: iconBrightness,
        systemNavigationBarColor: bg,
        systemNavigationBarIconBrightness: iconBrightness,
        systemNavigationBarDividerColor: bg,
      ),
    );
  }
}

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

  /// Dark mode obsidian-blush surfaces & high-contrast ink (matching web dark mode).
  static const Color darkCanvas = Color(0xFF0E0A0D);
  static const Color darkCanvasMid = Color(0xFF130E12);
  static const Color darkCanvasDeep = Color(0xFF181116);
  static const Color darkSurface = Color(0xFF1B151A);
  static const Color darkSurfaceAlt = Color(0xFF241B21);
  static const Color darkBorder = Color(0xFF34262E);
  static const Color darkLine = Color(0xFF52313F);
  static const Color darkInk = Color(0xFFF4F4F6);
  static const Color darkSlate = Color(0xFFC2C6D0);
  static const Color darkMuted = Color(0xFF9399A8);
  static const Color darkSigapAccent = Color(0xFFFF5C7A);

  /// Semantic status colors (WCAG AA compliant).
  static const Color emerald = Color(0xFF059669);
  static const Color emeraldSoft = Color(0xFFDCFCE7);
  static const Color emeraldDarkSoft = Color(0xFF0D2E24);
  static const Color amber = Color(0xFFD97706);
  static const Color amberSoft = Color(0xFFFEF3C7);
  static const Color amberDarkSoft = Color(0xFF33230A);
  static const Color infoBlue = Color(0xFF1D4ED8);
  static const Color infoBlueSoft = Color(0xFFDBEAFE);
  static const Color infoBlueDarkSoft = Color(0xFF122444);

  /// Dark obsidian surface for Splash and SOS Sending radar screens.
  static const Color obsidian = Color(0xFF0F0A0E);

  /// Context-aware adaptive color resolvers.
  static bool isDark(BuildContext context) =>
      Theme.of(context).brightness == Brightness.dark;

  static Color canvasOf(BuildContext context) =>
      isDark(context) ? darkCanvas : blush;

  static Color surfaceOf(BuildContext context) =>
      isDark(context) ? darkSurface : paper;

  static Color surfaceAltOf(BuildContext context) =>
      isDark(context) ? darkSurfaceAlt : blushSurface;

  static Color tintOf(BuildContext context) =>
      isDark(context) ? darkSurfaceAlt : blush;

  static Color borderOf(BuildContext context) =>
      isDark(context) ? darkBorder : blushBorder;

  static Color lineOf(BuildContext context) =>
      isDark(context) ? darkLine : blushLine;

  static Color inkOf(BuildContext context) =>
      isDark(context) ? darkInk : ink;

  static Color slateOf(BuildContext context) =>
      isDark(context) ? darkSlate : slate;

  static Color mutedOf(BuildContext context) =>
      isDark(context) ? darkMuted : muted;

  static Color accentOf(BuildContext context) =>
      isDark(context) ? darkSigapAccent : sigap;

  static Color accentDarkOf(BuildContext context) =>
      isDark(context) ? darkSigapAccent : sigapDark;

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

  /// Subtle dark elevation shadow for obsidian cards.
  static const List<BoxShadow> darkCardShadows = [
    BoxShadow(
      color: Color(0x52000000),
      offset: Offset(0, 4),
      blurRadius: 14,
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

  static const List<BoxShadow> darkDockShadows = [
    BoxShadow(
      color: Color(0x80000000),
      offset: Offset(0, 10),
      blurRadius: 26,
      spreadRadius: -2,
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

    final themedText = base.copyWith(
      displayLarge: base.displayLarge?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -1.0,
      ),
      displayMedium: base.displayMedium?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.5,
      ),
      displaySmall: base.displaySmall?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.5,
      ),
      headlineLarge: base.headlineLarge?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.4,
      ),
      headlineMedium: base.headlineMedium?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.3,
      ),
      headlineSmall: base.headlineSmall?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w600,
        letterSpacing: -0.2,
      ),
      titleLarge: base.titleLarge?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.2,
      ),
      titleMedium: base.titleMedium?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w600,
      ),
    );

    return ThemeData(
      useMaterial3: true,
      fontFamily: fontFamily,
      scaffoldBackgroundColor: SigapColors.blush,
      colorScheme: colorScheme,
      dividerColor: SigapColors.blushBorder,
      pageTransitionsTheme: const PageTransitionsTheme(
        builders: {
          TargetPlatform.android: _InstantPageTransitionsBuilder(),
          TargetPlatform.iOS: _InstantPageTransitionsBuilder(),
          TargetPlatform.windows: _InstantPageTransitionsBuilder(),
          TargetPlatform.macOS: _InstantPageTransitionsBuilder(),
          TargetPlatform.linux: _InstantPageTransitionsBuilder(),
        },
      ),
      textTheme: themedText,
      primaryTextTheme: themedText,
      snackBarTheme: const SnackBarThemeData(
        contentTextStyle: TextStyle(
          fontFamily: fontFamily,
          fontSize: 13,
          color: Colors.white,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          textStyle: const TextStyle(
            fontFamily: fontFamily,
            fontWeight: FontWeight.w600,
            fontSize: 13.5,
          ),
        ),
      ),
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
        labelStyle: const TextStyle(fontFamily: fontFamily),
        hintStyle: const TextStyle(fontFamily: fontFamily),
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
    );
  }

  static ThemeData get dark {
    final base = Typography.material2021().white.apply(
      fontFamily: fontFamily,
      bodyColor: SigapColors.darkInk,
      displayColor: SigapColors.darkInk,
    );

    final colorScheme = ColorScheme.fromSeed(
      brightness: Brightness.dark,
      seedColor: SigapColors.sigap,
      primary: SigapColors.sigapBright,
      onPrimary: Colors.white,
      secondary: SigapColors.darkSigapAccent,
      surface: SigapColors.darkSurface,
      onSurface: SigapColors.darkInk,
    );

    final themedText = base.copyWith(
      displayLarge: base.displayLarge?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -1.0,
      ),
      displayMedium: base.displayMedium?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.5,
      ),
      displaySmall: base.displaySmall?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.5,
      ),
      headlineLarge: base.headlineLarge?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.4,
      ),
      headlineMedium: base.headlineMedium?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.3,
      ),
      headlineSmall: base.headlineSmall?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w600,
        letterSpacing: -0.2,
      ),
      titleLarge: base.titleLarge?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.2,
      ),
      titleMedium: base.titleMedium?.copyWith(
        fontFamily: fontFamily,
        fontWeight: FontWeight.w600,
      ),
    );

    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      fontFamily: fontFamily,
      scaffoldBackgroundColor: SigapColors.darkCanvas,
      colorScheme: colorScheme,
      cardColor: SigapColors.darkSurface,
      dividerColor: SigapColors.darkBorder,
      dialogTheme: const DialogThemeData(
        backgroundColor: SigapColors.darkSurface,
        surfaceTintColor: Colors.transparent,
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: SigapColors.darkSurface,
        surfaceTintColor: Colors.transparent,
      ),
      pageTransitionsTheme: const PageTransitionsTheme(
        builders: {
          TargetPlatform.android: _InstantPageTransitionsBuilder(),
          TargetPlatform.iOS: _InstantPageTransitionsBuilder(),
          TargetPlatform.windows: _InstantPageTransitionsBuilder(),
          TargetPlatform.macOS: _InstantPageTransitionsBuilder(),
          TargetPlatform.linux: _InstantPageTransitionsBuilder(),
        },
      ),
      textTheme: themedText,
      primaryTextTheme: themedText,
      snackBarTheme: const SnackBarThemeData(
        backgroundColor: SigapColors.darkSurfaceAlt,
        contentTextStyle: TextStyle(
          fontFamily: fontFamily,
          fontSize: 13,
          color: SigapColors.darkInk,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: SigapColors.darkSigapAccent,
          textStyle: const TextStyle(
            fontFamily: fontFamily,
            fontWeight: FontWeight.w600,
            fontSize: 13.5,
          ),
        ),
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: SigapColors.darkSurface,
        foregroundColor: SigapColors.darkInk,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        titleTextStyle: TextStyle(
          fontFamily: fontFamily,
          fontSize: 16,
          fontWeight: FontWeight.w700,
          color: SigapColors.darkInk,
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
          foregroundColor: SigapColors.darkInk,
          backgroundColor: SigapColors.darkSurfaceAlt,
          minimumSize: const Size(48, 48),
          side: const BorderSide(color: SigapColors.darkBorder, width: 1.2),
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
        fillColor: SigapColors.darkSurfaceAlt,
        labelStyle: const TextStyle(
          fontFamily: fontFamily,
          color: SigapColors.darkSlate,
        ),
        hintStyle: const TextStyle(
          fontFamily: fontFamily,
          color: SigapColors.darkMuted,
        ),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 14,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: SigapColors.darkBorder),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: SigapColors.darkBorder),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(
            color: SigapColors.darkSigapAccent,
            width: 1.6,
          ),
        ),
      ),
    );
  }
}

/// Zero-lag page transition builder so standard page pushes and pops render
/// instantly on client devices (custom routes like `SosBeaconRevealRoute` still
/// keep their own animations).
class _InstantPageTransitionsBuilder extends PageTransitionsBuilder {
  const _InstantPageTransitionsBuilder();

  @override
  Widget buildTransitions<T>(
    PageRoute<T> route,
    BuildContext context,
    Animation<double> animation,
    Animation<double> secondaryAnimation,
    Widget child,
  ) {
    return child;
  }
}
