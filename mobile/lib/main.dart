import 'dart:math' as math;
import 'dart:ui' as ui;

import 'package:material_ui/material_ui.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

import 'config/api_config.dart';
import 'config/server_config_dialog.dart';
import 'services/auth_service.dart';
import 'theme/sigap_theme.dart';
import 'widgets/sigap_civic_widgets.dart';
import 'register_page.dart';
import 'login_page.dart';
import 'profile/profile_page.dart';
import 'risk_map/risk_map_page.dart';
import 'services/role_home_page.dart';
import 'home_page.dart';
import 'profile/emergency_contact_directory_page.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await ApiConfig.loadSavedBaseUrl();
  ApiConfig.validate();
  await SigapThemeController.loadSavedTheme();

  runApp(const SigapBencanaApp());
}

Future<void> testApiConnection(BuildContext context) async {
  ScaffoldMessenger.of(context).showSnackBar(
    const SnackBar(content: Text('Menghubungkan ke server Laravel...')),
  );

  try {
    final response = await http
        .get(
          Uri.parse(ApiConfig.riskLayers),
          headers: const {
            'Accept': 'application/json',
            'ngrok-skip-browser-warning': 'true',
          },
        )
        .timeout(const Duration(seconds: 10));

    if (!context.mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          response.statusCode == 200
              ? 'Server Laravel berhasil dihubungi.'
              : 'Server merespons dengan HTTP ${response.statusCode}.',
        ),
        backgroundColor: response.statusCode == 200
            ? Colors.green
            : Colors.blueGrey,
      ),
    );
  } catch (_) {
    if (!context.mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: const Text(
          'Server tidak dapat dihubungi. Periksa alamat API dan koneksi jaringan.',
        ),
        backgroundColor: Colors.red,
        duration: const Duration(seconds: 5),
      ),
    );
  }
}

class SigapBencanaApp extends StatefulWidget {
  const SigapBencanaApp({super.key});

  @override
  State<SigapBencanaApp> createState() => _SigapBencanaAppState();
}

class _SigapBencanaAppState extends State<SigapBencanaApp>
    with SingleTickerProviderStateMixin {
  final GlobalKey _boundaryKey = GlobalKey();
  late final AnimationController _themeRevealController;
  ui.Image? _previousThemeSnapshot;
  Offset? _revealOrigin;
  bool _targetDark = false;
  bool _isAnimatingTheme = false;

  @override
  void initState() {
    super.initState();
    _themeRevealController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 380),
    )..addStatusListener(_onRevealStatus);
    SigapThemeController.registerTransitionHandler(_handleThemeTransition);
  }

  @override
  void dispose() {
    SigapThemeController.clearTransitionHandler();
    _themeRevealController
      ..removeStatusListener(_onRevealStatus)
      ..dispose();
    _previousThemeSnapshot?.dispose();
    super.dispose();
  }

  void _onRevealStatus(AnimationStatus status) {
    if (status != AnimationStatus.completed) return;
    final oldImage = _previousThemeSnapshot;
    if (mounted) {
      setState(() {
        _previousThemeSnapshot = null;
        _isAnimatingTheme = false;
      });
    } else {
      _previousThemeSnapshot = null;
      _isAnimatingTheme = false;
    }
    oldImage?.dispose();
  }

  Future<void> _handleThemeTransition(bool dark, Offset? origin) async {
    if (!mounted) {
      await SigapThemeController.applyThemeNow(dark);
      return;
    }

    if (MediaQuery.maybeDisableAnimationsOf(context) == true) {
      await SigapThemeController.applyThemeNow(dark);
      return;
    }

    if (_isAnimatingTheme) {
      _themeRevealController.stop();
      _previousThemeSnapshot?.dispose();
      _previousThemeSnapshot = null;
    }

    ui.Image? snapshot;
    try {
      final renderObject = _boundaryKey.currentContext?.findRenderObject();
      if (renderObject is RenderRepaintBoundary && !renderObject.debugNeedsPaint) {
        snapshot = await renderObject.toImage(pixelRatio: 1.0);
      }
    } catch (_) {
      snapshot = null;
    }

    if (!mounted) {
      snapshot?.dispose();
      return;
    }

    if (snapshot == null) {
      await SigapThemeController.applyThemeNow(dark);
      return;
    }

    setState(() {
      _previousThemeSnapshot = snapshot;
      _revealOrigin = origin;
      _targetDark = dark;
      _isAnimatingTheme = true;
    });

    await SigapThemeController.applyThemeNow(dark);
    if (!mounted) return;
    _themeRevealController.forward(from: 0);
  }

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<ThemeMode>(
      valueListenable: SigapThemeController.mode,
      builder: (context, themeMode, _) {
        final app = RepaintBoundary(
          key: _boundaryKey,
          child: MaterialApp(
            debugShowCheckedModeBanner: false,
            title: 'SIGAP BENCANA',
            locale: const Locale('id'),
            supportedLocales: const [Locale('id'), Locale('en')],
            localizationsDelegates: GlobalMaterialLocalizations.delegates,
            theme: SigapTheme.light,
            darkTheme: SigapTheme.dark,
            themeMode: themeMode,
            routes: {
              '/welcome': (_) => const WelcomePage(),
              '/login': (_) => const LoginPage(),
              '/register': (_) => const RegisterPage(),
              '/emergency-contacts': (_) =>
                  const EmergencyContactDirectoryPage(),
              '/risk-map': (_) => const RiskMapPage(),
              '/profile': (_) => const ProfilePage(),
            },
            home: const SessionGate(),
          ),
        );

        final snapshot = _previousThemeSnapshot;
        if (snapshot == null || !_isAnimatingTheme) {
          return app;
        }

        return Directionality(
          textDirection: TextDirection.ltr,
          child: Stack(
            fit: StackFit.expand,
            children: [
              app,
              IgnorePointer(
                child: AnimatedBuilder(
                  animation: _themeRevealController,
                  builder: (context, child) {
                    final curved = Curves.easeOutCubic.transform(
                      _themeRevealController.value,
                    );
                    return Stack(
                      fit: StackFit.expand,
                      children: [
                        ClipPath(
                          clipper: _InverseThemeRevealClipper(
                            progress: curved,
                            origin: _revealOrigin,
                          ),
                          child: RawImage(
                            image: snapshot,
                            fit: BoxFit.fill,
                          ),
                        ),
                        RepaintBoundary(
                          child: CustomPaint(
                            painter: _ThemeRevealRingPainter(
                              progress: curved,
                              origin: _revealOrigin,
                              toDark: _targetDark,
                            ),
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _InverseThemeRevealClipper extends CustomClipper<Path> {
  const _InverseThemeRevealClipper({
    required this.progress,
    required this.origin,
  });

  final double progress;
  final Offset? origin;

  @override
  Path getClip(Size size) {
    final center = origin ?? Offset(size.width - 36, 48);
    final maxDx = math.max(center.dx, size.width - center.dx);
    final maxDy = math.max(center.dy, size.height - center.dy);
    final maxRadius = math.sqrt(maxDx * maxDx + maxDy * maxDy) + 16;
    final radius = maxRadius * progress;

    final path = Path()
      ..fillType = PathFillType.evenOdd
      ..addRect(Offset.zero & size)
      ..addOval(Rect.fromCircle(center: center, radius: radius));
    return path;
  }

  @override
  bool shouldReclip(covariant _InverseThemeRevealClipper oldClipper) =>
      oldClipper.progress != progress || oldClipper.origin != origin;
}

class _ThemeRevealRingPainter extends CustomPainter {
  const _ThemeRevealRingPainter({
    required this.progress,
    required this.origin,
    required this.toDark,
  });

  final double progress;
  final Offset? origin;
  final bool toDark;

  @override
  void paint(Canvas canvas, Size size) {
    if (progress <= 0.01 || progress >= 0.99) return;
    final center = origin ?? Offset(size.width - 36, 48);
    final maxDx = math.max(center.dx, size.width - center.dx);
    final maxDy = math.max(center.dy, size.height - center.dy);
    final maxRadius = math.sqrt(maxDx * maxDx + maxDy * maxDy) + 16;
    final radius = maxRadius * progress;
    final fade = (1.0 - progress).clamp(0.0, 1.0);

    final ringColor = toDark ? SigapColors.darkSigapAccent : SigapColors.sigap;
    final paint = Paint()
      ..color = ringColor.withValues(alpha: 0.55 * fade)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.0 + (3.0 * fade);
    canvas.drawCircle(center, radius, paint);
  }

  @override
  bool shouldRepaint(covariant _ThemeRevealRingPainter oldDelegate) =>
      oldDelegate.progress != progress ||
      oldDelegate.origin != origin ||
      oldDelegate.toDark != toDark;
}

class SessionGate extends StatefulWidget {
  const SessionGate({super.key});

  @override
  State<SessionGate> createState() => _SessionGateState();
}

class _SessionGateState extends State<SessionGate> {
  SessionRestoreStatus? _status;
  bool _hasSavedSession = false;
  String? _savedRole;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    await ApiConfig.ensureReachableServer();
    final status = await AuthService.restoreSession();
    final savedUser = await AuthService.getSavedUser();
    final savedToken = await AuthService.getToken();

    if (!mounted) return;

    setState(() {
      _status = status;
      _hasSavedSession = savedUser != null && savedToken?.isNotEmpty == true;
      _savedRole = savedUser?['role']?.toString();
    });
  }

  @override
  Widget build(BuildContext context) {
    if (_status == null) {
      return const _SplashArtScreen();
    }

    if (_status == SessionRestoreStatus.authenticated) {
      return _signedInPage(_savedRole);
    }

    if (_status == SessionRestoreStatus.accessDenied) {
      return Scaffold(
        backgroundColor: SigapColors.blush,
        body: SafeArea(
          child: Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.lock_outline, size: 42),
                  const SizedBox(height: 12),
                  const Text(
                    'Akun tidak diizinkan melanjutkan sesi. Silakan masuk kembali atau hubungi administrator.',
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 16),
                  FilledButton(
                    onPressed: () =>
                        Navigator.of(context)
                            .pushNamedAndRemoveUntil('/login', (_) => false),
                    child: const Text('Masuk kembali'),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    }

    if (_status == SessionRestoreStatus.networkUnavailable &&
        _hasSavedSession) {
      final offlinePage = signedInPageForRole(
        _savedRole,
        offlineMode: true,
        onRetryConnection: _restoreSession,
      );
      if (offlinePage != null) {
        return offlinePage;
      }
    }

    if (_status == SessionRestoreStatus.networkUnavailable) {
      return HomePage(
        guestMode: true,
        offlineMode: true,
        onRetryConnection: _restoreSession,
      );
    }

    if (_status == SessionRestoreStatus.signedOut) {
      return const WelcomePage();
    }

    return Scaffold(
      backgroundColor: WelcomePage.pinkBackground,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.cloud_off_outlined, size: 48),
                const SizedBox(height: 16),
                const Text(
                  'Sesi belum dapat diperiksa karena server tidak terjangkau.',
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: _restoreSession,
                  child: const Text('Coba Lagi'),
                ),
                TextButton.icon(
                  onPressed: () async {
                    final changed = await showServerConfigDialog(context);
                    if (changed && mounted) {
                      _restoreSession();
                    }
                  },
                  icon: const Icon(Icons.dns_outlined, size: 18),
                  label: const Text('Atur Alamat Server'),
                ),
                TextButton(
                  onPressed: () => setState(() {
                    _status = SessionRestoreStatus.signedOut;
                  }),
                  child: const Text('Ke halaman masuk'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _signedInPage(String? role) {
    return signedInPageForRole(role) ?? const WelcomePage();
  }
}

class _SplashArtScreen extends StatelessWidget {
  const _SplashArtScreen();

  static const Color _navigationBarColor = SigapColors.obsidian;

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        systemNavigationBarColor: _navigationBarColor,
        systemNavigationBarIconBrightness: Brightness.light,
        systemNavigationBarDividerColor: _navigationBarColor,
      ),
      child: Scaffold(
        backgroundColor: _navigationBarColor,
        body: Stack(
          fit: StackFit.expand,
          children: [
            // Full-bleed volcano artwork from app assets
            Image.asset(
              'assets/images/SplashArt.png',
              fit: BoxFit.cover,
              alignment: Alignment.topCenter,
            ),
            // Layered atmospheric crimson-obsidian scrim
            const DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  stops: [0.0, 0.38, 0.68, 1.0],
                  colors: [
                    Color(0xB817050A),
                    Color(0x47730312),
                    Color(0x6B120D14),
                    Color(0xEB0D121C),
                  ],
                ),
              ),
            ),
            // Cartographic graticule + volcano radar rings
            const IgnorePointer(
              child: RepaintBoundary(
                child: CustomPaint(
                  painter: SigapCivicRadarPainter(centerYFactor: 0.56),
                ),
              ),
            ),
            // Foreground Swiss Civic layout
            SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(24, 18, 24, 28),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 5,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(0xE6D2002F),
                                borderRadius: BorderRadius.circular(3),
                                border: Border.all(
                                  color: const Color(0x40FFFFFF),
                                ),
                              ),
                              child: const Text(
                                'BMKG · BNPB · IRBI',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                  letterSpacing: 0.7,
                                ),
                              ),
                            ),
                            const Text(
                              '-0.947° S · 100.417° E',
                              style: TextStyle(
                                color: Color(0xB8FFFFFF),
                                fontSize: 10,
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 18),
                        Image.asset(
                          'assets/images/logo_sigap_putih_transparan.png',
                          width: 142,
                          height: 84,
                          fit: BoxFit.contain,
                          alignment: Alignment.centerLeft,
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Siaga Sebelum\nBencana Tiba.',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 28,
                            height: 1.2,
                            fontWeight: FontWeight.w700,
                            letterSpacing: -0.6,
                          ),
                        ),
                        const SizedBox(height: 10),
                        const Text(
                          'Peringatan dini resmi, peta indeks risiko IRBI, posko evakuasi terverifikasi, dan tombol darurat SOS dalam satu genggaman.',
                          style: TextStyle(
                            color: Color(0xE6FFEDEF),
                            fontSize: 13,
                            height: 1.5,
                          ),
                        ),
                      ],
                    ),
                    // Bottom Auto-Discovery Status Card
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 14,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xD10F151F),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: const Color(0x2EFFFFFF)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'AUTO-DISCOVERY LAN · AKTIF',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                  letterSpacing: 0.5,
                                ),
                              ),
                              Text(
                                'v2.0',
                                style: TextStyle(
                                  color: Color(0xFFFFA6B3),
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          ClipRRect(
                            borderRadius: BorderRadius.circular(4),
                            child: const LinearProgressIndicator(
                              minHeight: 4,
                              backgroundColor: Color(0x2EFFFFFF),
                              color: SigapColors.sigap,
                            ),
                          ),
                          const SizedBox(height: 8),
                          const Text(
                            'Menyambungkan ke server SIGAP BENCANA...',
                            style: TextStyle(
                              color: Color(0xD9D1D9E6),
                              fontSize: 11,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class WelcomePage extends StatelessWidget {
  const WelcomePage({super.key});

  static const Color pinkBackground = SigapColors.blush;
  static const Color red = SigapColors.sigap;

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.sizeOf(context);
    final dark = SigapColors.isDark(context);

    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      body: SigapCivicBackdrop(
        child: SafeArea(
          child: Column(
            children: [
              // Swiss Masthead
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 20,
                  vertical: 12,
                ),
                decoration: BoxDecoration(
                  color: SigapColors.surfaceOf(context),
                  border: const Border(
                    bottom: BorderSide(color: SigapColors.sigap, width: 2),
                  ),
                ),
                child: Row(
                  children: [
                    Image.asset(
                      dark
                          ? 'assets/images/logo_dark.png'
                          : 'assets/images/logo.png',
                      height: 28,
                      fit: BoxFit.contain,
                      errorBuilder: (_, _, _) => Image.asset(
                        'assets/images/logo_sigap_putih_transparan.png',
                        height: 28,
                        fit: BoxFit.contain,
                      ),
                    ),
                    const Spacer(),
                    SigapStatusBadge(
                      label: 'ID · v2.0',
                      backgroundColor: SigapColors.tintOf(context),
                      foregroundColor: SigapColors.accentDarkOf(context),
                      borderColor: SigapColors.borderOf(context),
                    ),
                    const SizedBox(width: 8),
                    const SigapThemeToggleButton(),
                  ],
                ),
              ),
              Expanded(
                child: SingleChildScrollView(
                  padding: EdgeInsets.fromLTRB(
                    20,
                    size.height < 700 ? 16 : 22,
                    20,
                    12,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '00 / AKSES PUBLIK & DARURAT',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.8,
                          color: SigapColors.accentOf(context),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Kenali Risiko.\nSiapkan Diri.',
                        style: TextStyle(
                          fontSize: 30,
                          height: 1.15,
                          fontWeight: FontWeight.w700,
                          letterSpacing: -0.7,
                          color: SigapColors.inkOf(context),
                        ),
                      ),
                      const SizedBox(height: 10),
                      Text(
                        'Informasi, Peringatan dan Bantuan Bencana untuk Indonesia yang lebih aman.',
                        style: TextStyle(
                          fontSize: 14,
                          height: 1.45,
                          color: SigapColors.slateOf(context),
                        ),
                      ),
                      const SizedBox(height: 18),
                      SigapCivicCard(
                        padding: EdgeInsets.zero,
                        child: Column(
                          children: [
                            const _WelcomeFeatureRow(
                              index: '01',
                              title: 'Peringatan Dini Resmi',
                              subtitle: 'Feed cuaca ekstrem & gempa BMKG/BNPB',
                            ),
                            Divider(
                              height: 1,
                              color: SigapColors.borderOf(context),
                            ),
                            const _WelcomeFeatureRow(
                              index: '02',
                              title: 'Peta Risiko IRBI & InaRISK',
                              subtitle: 'Analisis zona bahaya berbasis GPS',
                            ),
                            Divider(
                              height: 1,
                              color: SigapColors.borderOf(context),
                            ),
                            const _WelcomeFeatureRow(
                              index: '03',
                              title: 'SOS & Laporan Kejadian',
                              subtitle: 'Terhubung ke Pusdalops & BPBD',
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              Padding(
                padding: EdgeInsets.fromLTRB(
                  20,
                  10,
                  20,
                  size.height < 700 ? 16 : 22,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    SizedBox(
                      height: 48,
                      child: ElevatedButton(
                        onPressed: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const LoginPage(),
                            ),
                          );
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: red,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: const Text(
                          'Masuk',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),
                    SizedBox(
                      height: 48,
                      child: OutlinedButton(
                        onPressed: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const RegisterPage(),
                            ),
                          );
                        },
                        style: OutlinedButton.styleFrom(
                          foregroundColor: SigapColors.inkOf(context),
                          backgroundColor: SigapColors.surfaceOf(context),
                          side: BorderSide(
                            color: dark
                                ? SigapColors.darkLine
                                : SigapColors.ink,
                            width: 1.4,
                          ),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: const Text(
                          'Daftar Akun',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextButton(
                      onPressed: () {
                        Navigator.of(context).pushReplacement(
                          MaterialPageRoute<void>(
                            builder: (_) => const HomePage(guestMode: true),
                          ),
                        );
                      },
                      style: TextButton.styleFrom(
                        foregroundColor: SigapColors.inkOf(context),
                        backgroundColor: dark
                            ? SigapColors.darkSurfaceAlt
                            : const Color(0xFFEBEFF3),
                        minimumSize: const Size.fromHeight(46),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      child: const Text(
                        'Masuk sebagai Guest',
                        style: TextStyle(fontWeight: FontWeight.w600),
                      ),
                    ),
                    TextButton.icon(
                      onPressed: () => showServerConfigDialog(context),
                      icon: const Icon(Icons.wifi, size: 16),
                      label: const Text('Atur & Tes Server API'),
                      style: TextButton.styleFrom(
                        foregroundColor: SigapColors.slateOf(context),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _WelcomeFeatureRow extends StatelessWidget {
  const _WelcomeFeatureRow({
    required this.index,
    required this.title,
    required this.subtitle,
  });

  final String index;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            index,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: SigapColors.accentOf(context),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: SigapColors.inkOf(context),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: TextStyle(
                    fontSize: 11,
                    color: SigapColors.mutedOf(context),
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
