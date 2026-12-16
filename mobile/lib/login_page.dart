import 'package:material_ui/material_ui.dart';

import 'config/server_config_dialog.dart';
import 'services/auth_service.dart';
import 'services/role_home_page.dart';
import 'theme/sigap_theme.dart';
import 'widgets/auth_hero.dart';
import 'widgets/sigap_civic_widgets.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  static const Color red = SigapColors.sigap;
  static const Color ink = SigapColors.ink;
  static const Color muted = SigapColors.muted;
  static const Color line = SigapColors.blushBorder;

  final _formKey = GlobalKey<FormState>();
  final _identityController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _obscurePassword = true;
  bool _rememberMe = false;
  bool _isLoading = false;

  @override
  void dispose() {
    _identityController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message), backgroundColor: red));
  }

  Future<void> _login() async {
    FocusScope.of(context).unfocus();

    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    try {
      final userData = await AuthService.login(
        email: _identityController.text.trim(),
        password: _passwordController.text,
      );

      if (!mounted) return;

      _showMessage('Login berhasil! Selamat datang.');
      await Future.delayed(const Duration(milliseconds: 700));

      if (!mounted) return;

      final role = userData['role']?.toString();
      final destination = signedInPageForRole(role);
      if (destination == null) {
        await AuthService.clearSession();
        if (mounted) {
          _showMessage('Role akun tidak dikenali. Hubungi administrator.');
        }
        return;
      }
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => destination),
        (route) => false,
      );
    } on AuthServiceException catch (error) {
      if (mounted) {
        _showMessage(error.message);
      }
    } catch (_) {
      if (mounted) {
        _showMessage('Login gagal. Periksa koneksi dan coba lagi.');
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Widget _field({
    required String label,
    required String hint,
    required TextEditingController controller,
    required IconData icon,
    bool obscureText = false,
    Widget? suffixIcon,
    TextInputType keyboardType = TextInputType.text,
    String? Function(String?)? validator,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w600,
            color: SigapColors.inkOf(context),
          ),
        ),
        const SizedBox(height: 8),
        TextFormField(
          controller: controller,
          keyboardType: keyboardType,
          obscureText: obscureText,
          validator: validator,
          style: TextStyle(fontSize: 14, color: SigapColors.inkOf(context)),
          decoration: InputDecoration(
            hintText: hint,
            hintStyle: TextStyle(
              fontSize: 13,
              color: SigapColors.mutedOf(context),
            ),
            prefixIcon: Padding(
              padding: const EdgeInsets.only(left: 14, right: 10),
              child: Icon(icon, size: 19, color: SigapColors.mutedOf(context)),
            ),
            suffixIcon: suffixIcon,
            filled: true,
            fillColor: SigapColors.surfaceAltOf(context),
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 14,
              vertical: 16,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: BorderSide(color: SigapColors.borderOf(context)),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: BorderSide(color: SigapColors.borderOf(context)),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: const BorderSide(color: red, width: 1.5),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: const BorderSide(color: red),
            ),
            focusedErrorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: const BorderSide(color: red, width: 1.5),
            ),
            errorStyle: const TextStyle(
              fontSize: 11.5,
              color: red,
              height: 1.35,
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      body: SigapCivicBackdrop(
        child: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.only(bottom: 32),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                AuthHero(
                  eyebrow: '01 / AUTENTIKASI AKUN',
                  headline: 'Informasi bencana untuk wilayah Anda',
                  description:
                      'Peringatan dini, peta risiko, dan titik evakuasi terverifikasi.',
                  onBack: () => Navigator.pop(context),
                ),

                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
                  child: SigapCivicCard(
                    borderRadius: 12,
                    padding: const EdgeInsets.fromLTRB(18, 20, 18, 20),
                    child: Form(
                      key: _formKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            'Masuk',
                            style: TextStyle(
                              fontSize: 24,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -0.4,
                              color: SigapColors.inkOf(context),
                              height: 1.15,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Satu akun untuk peringatan dini, peta risiko, dan titik evakuasi.',
                            style: TextStyle(
                              fontSize: 13,
                              color: SigapColors.slateOf(context),
                              height: 1.45,
                            ),
                          ),
                          const SizedBox(height: 20),

                          _field(
                            label: 'Email atau nomor telepon',
                            hint: 'nama@email.com',
                            controller: _identityController,
                            icon: Icons.person_outline,
                            keyboardType: TextInputType.emailAddress,
                            validator: (value) {
                              if (value == null || value.trim().isEmpty) {
                                return 'Email atau nomor telepon wajib diisi.';
                              }
                              return null;
                            },
                          ),
                          const SizedBox(height: 14),

                          _field(
                            label: 'Kata sandi',
                            hint: 'Masukkan kata sandi',
                            controller: _passwordController,
                            icon: Icons.lock_outline,
                            obscureText: _obscurePassword,
                            suffixIcon: IconButton(
                              onPressed: () {
                                setState(() {
                                  _obscurePassword = !_obscurePassword;
                                });
                              },
                              icon: Icon(
                                _obscurePassword
                                    ? Icons.visibility_off_outlined
                                    : Icons.visibility_outlined,
                                size: 20,
                                color: muted,
                              ),
                              tooltip: _obscurePassword
                                  ? 'Tampilkan kata sandi'
                                  : 'Sembunyikan kata sandi',
                            ),
                            validator: (value) {
                              if (value == null || value.isEmpty) {
                                return 'Kata sandi wajib diisi.';
                              }
                              return null;
                            },
                          ),
                          const SizedBox(height: 10),

                          Row(
                            children: [
                              Expanded(
                                child: Row(
                                  children: [
                                    SizedBox(
                                      width: 34,
                                      height: 44,
                                      child: Checkbox(
                                        value: _rememberMe,
                                        onChanged: (value) {
                                          setState(() {
                                            _rememberMe = value ?? false;
                                          });
                                        },
                                        activeColor: red,
                                        checkColor: Colors.white,
                                        side: const BorderSide(
                                          color: line,
                                          width: 1.4,
                                        ),
                                        shape: RoundedRectangleBorder(
                                          borderRadius: BorderRadius.circular(
                                            5,
                                          ),
                                        ),
                                        materialTapTargetSize:
                                            MaterialTapTargetSize.shrinkWrap,
                                      ),
                                    ),
                                    const SizedBox(width: 2),
                                    Flexible(
                                      child: GestureDetector(
                                        onTap: () {
                                          setState(() {
                                            _rememberMe = !_rememberMe;
                                          });
                                        },
                                        child: const Text(
                                          'Ingat saya',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: 12.5,
                                            color: ink,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 4),
                              Flexible(
                                child: TextButton(
                                  onPressed: () {
                                    _showMessage(
                                      'Fitur lupa kata sandi akan dibuat berikutnya.',
                                    );
                                  },
                                  style: TextButton.styleFrom(
                                    foregroundColor: red,
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 4,
                                    ),
                                    minimumSize: const Size(0, 44),
                                  ),
                                  child: const Text(
                                    'Lupa kata sandi?',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 18),

                          SizedBox(
                            height: 52,
                            child: ElevatedButton(
                              onPressed: _isLoading ? null : _login,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: red,
                                foregroundColor: Colors.white,
                                disabledBackgroundColor: const Color(
                                  0xFFDD8094,
                                ),
                                elevation: 0,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              child: _isLoading
                                  ? const SizedBox(
                                      height: 20,
                                      width: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : const Text(
                                      'Masuk',
                                      style: TextStyle(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                            ),
                          ),
                          const SizedBox(height: 18),

                          const Row(
                            children: [
                              Expanded(child: Divider(color: line)),
                              Padding(
                                padding: EdgeInsets.symmetric(horizontal: 12),
                                child: Text(
                                  'atau',
                                  style: TextStyle(fontSize: 12, color: muted),
                                ),
                              ),
                              Expanded(child: Divider(color: line)),
                            ],
                          ),
                          const SizedBox(height: 16),

                          SizedBox(
                            height: 52,
                            child: OutlinedButton(
                              onPressed: () {
                                _showMessage(
                                  'Login Google akan diintegrasikan berikutnya.',
                                );
                              },
                              style: OutlinedButton.styleFrom(
                                backgroundColor: Colors.white,
                                foregroundColor: ink,
                                side: const BorderSide(color: line),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              child: const Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  CustomPaint(
                                    size: Size.square(20),
                                    painter: _GoogleGLogoPainter(),
                                  ),
                                  SizedBox(width: 10),
                                  Flexible(
                                    child: Text(
                                      'Masuk dengan Google',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          const SizedBox(height: 18),

                          Wrap(
                            alignment: WrapAlignment.center,
                            crossAxisAlignment: WrapCrossAlignment.center,
                            children: [
                              const Text(
                                'Belum punya akun?',
                                style: TextStyle(fontSize: 13, color: muted),
                              ),
                              TextButton(
                                onPressed: () =>
                                    Navigator.of(context)
                                        .pushNamed('/register'),
                                style: TextButton.styleFrom(
                                  foregroundColor: red,
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 6,
                                  ),
                                  minimumSize: const Size(0, 44),
                                ),
                                child: const Text(
                                  'Daftar',
                                  style: TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 4),
                          Center(
                            child: TextButton.icon(
                              onPressed: () => showServerConfigDialog(context),
                              icon: const Icon(Icons.dns_outlined, size: 16),
                              label: const Text(
                                'Atur Alamat Server',
                                style: TextStyle(fontSize: 12.5),
                              ),
                              style: TextButton.styleFrom(
                                foregroundColor: muted,
                                minimumSize: const Size(0, 44),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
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

class _GoogleGLogoPainter extends CustomPainter {
  const _GoogleGLogoPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width * 0.39;
    final strokeWidth = size.width * 0.22;
    final bounds = Rect.fromCircle(center: center, radius: radius);
    final segments = <(Color, double, double)>[
      (const Color(0xFFEA4335), 3.927, 1.571),
      (const Color(0xFF4285F4), 5.498, 1.571),
      (const Color(0xFF34A853), 0.785, 1.571),
      (const Color(0xFFFBBC05), 2.356, 1.571),
    ];

    for (final (color, startAngle, sweepAngle) in segments) {
      canvas.drawArc(
        bounds,
        startAngle,
        sweepAngle,
        false,
        Paint()
          ..color = color
          ..style = PaintingStyle.stroke
          ..strokeWidth = strokeWidth
          ..strokeCap = StrokeCap.butt,
      );
    }

    canvas.drawLine(
      Offset(center.dx, center.dy),
      Offset(size.width - 0.5, center.dy),
      Paint()
        ..color = const Color(0xFF4285F4)
        ..strokeWidth = strokeWidth
        ..strokeCap = StrokeCap.butt,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
