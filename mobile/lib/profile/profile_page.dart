import 'package:material_ui/material_ui.dart';

import '../notifications/notification_page.dart';
import '../reports/report_list_page.dart';
import '../risk_map/risk_map_page.dart';
import '../services/auth_service.dart';
import '../sos/sos_activation_page.dart';
import '../theme/sigap_theme.dart';
import '../widgets/app_bottom_navigation.dart';
import '../widgets/app_navigation.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'emergency_contact_directory_page.dart';
import 'profile_service.dart';
import 'profile_tools_pages.dart';

class ProfilePage extends StatefulWidget {
  const ProfilePage({super.key});

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  Map<String, dynamic>? _profile;
  String? _error;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  Future<void> _loadProfile() async {
    if (_profile == null) {
      final cached = await AuthService.getSavedUser();
      if (!mounted) return;
      if (cached != null) {
        setState(() {
          _profile = cached;
          _isLoading = false;
          _error = null;
        });
      } else {
        setState(() {
          _isLoading = true;
          _error = null;
        });
      }
    }

    try {
      final profile = await ProfileService.fetchProfile();
      if (!mounted) return;
      setState(() {
        _profile = profile;
        _error = null;
        _isLoading = false;
      });
    } on ProfileSessionExpired {
      if (mounted) _goToWelcome();
    } on ProfileServiceException catch (error) {
      if (!mounted) return;
      if (_profile == null) {
        setState(() {
          _error = error.message;
          _isLoading = false;
        });
      }
    }
  }

  void _goToWelcome() {
    Navigator.of(context).pushNamedAndRemoveUntil('/welcome', (_) => false);
  }

  void _selectDestination(AppDestination destination) {
    AppDestinationNavigator.select(
      context,
      selected: AppDestination.profile,
      destination: destination,
      pages: {
        AppDestination.map: () => const RiskMapPage(),
        AppDestination.sos: () => const SosActivationPage(),
        AppDestination.notifications: () => const NotificationPage(),
      },
      shouldPopToRoot: (destination) => destination == AppDestination.map,
    );
  }

  Future<void> _openPersonalInfo() async {
    final profile = _profile;
    if (profile == null) return;

    final updatedProfile = await Navigator.of(context)
        .push<Map<String, dynamic>>(
          MaterialPageRoute(
            builder: (_) => ProfileDetailsPage(profile: profile),
          ),
        );

    if (updatedProfile != null && mounted) {
      setState(() => _profile = updatedProfile);
    }
  }

  Future<void> _openReportHistory() async {
    await Navigator.of(context)
        .push<void>(MaterialPageRoute(builder: (_) => const ReportListPage()));
  }

  void _openProfilePage(Widget page) {
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));
  }

  Future<void> _logout() async {
    final shouldLogout = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: SigapColors.paper,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        title: const Text(
          'Keluar dari akun?',
          style: TextStyle(
            fontSize: 17,
            fontWeight: FontWeight.w700,
            color: SigapColors.ink,
          ),
        ),
        content: const Text(
          'Sesi SIGAP Bencana di perangkat ini akan dihapus.',
          style: TextStyle(fontSize: 13, color: SigapColors.slate, height: 1.4),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text(
              'Batal',
              style: TextStyle(color: SigapColors.slate),
            ),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: FilledButton.styleFrom(
              backgroundColor: SigapColors.sigap,
              minimumSize: const Size(88, 40),
            ),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (shouldLogout != true) return;
    final serverRevoked = await AuthService.logout();
    if (!mounted) return;

    if (!serverRevoked) {
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          backgroundColor: SigapColors.paper,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
          title: const Text(
            'Sesi perangkat dihapus',
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.w700,
              color: SigapColors.ink,
            ),
          ),
          content: const Text(
            'Server belum mengonfirmasi pencabutan token. Token server mungkin masih aktif sampai dicabut saat koneksi tersedia.',
            style: TextStyle(
              fontSize: 13,
              color: SigapColors.slate,
              height: 1.4,
            ),
          ),
          actions: [
            FilledButton(
              onPressed: () => Navigator.pop(dialogContext),
              style: FilledButton.styleFrom(
                backgroundColor: SigapColors.sigap,
                minimumSize: const Size(96, 40),
              ),
              child: const Text('Mengerti'),
            ),
          ],
        ),
      );
    }

    if (mounted) _goToWelcome();
  }

  String _roleLabel(String? role) {
    return switch (role) {
      'admin' => 'ADMIN',
      'petugas_lapangan' => 'PETUGAS LAPANGAN',
      _ => 'AKUN WARGA',
    };
  }

  String _initials(String name) {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((p) => p.isNotEmpty)
        .toList();
    if (parts.isEmpty) return 'P';
    if (parts.length == 1) return parts.first[0].toUpperCase();
    return '${parts.first[0]}${parts[1][0]}'.toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final profile = _profile;
    final dark = SigapColors.isDark(context);

    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      extendBody: true,
      body: SigapCivicBackdrop(
        child: SafeArea(
          bottom: false,
          child: Column(
            children: [
              // Crisp Swiss Masthead with 2px crimson bottom hairline
              Container(
                padding: const EdgeInsets.fromLTRB(16, 10, 12, 10),
                decoration: BoxDecoration(
                  color: SigapColors.surfaceOf(context),
                  border: const Border(
                    bottom: BorderSide(color: SigapColors.sigap, width: 2),
                  ),
                ),
                child: Row(
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          '00 · AKUN SIGAP',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 0.9,
                            color: SigapColors.accentOf(context),
                            fontFeatures: const [FontFeature.tabularFigures()],
                          ),
                        ),
                        const SizedBox(height: 1),
                        Text(
                          'Profil Saya',
                          style: TextStyle(
                            fontSize: 19,
                            fontWeight: FontWeight.w700,
                            letterSpacing: -0.4,
                            color: SigapColors.inkOf(context),
                          ),
                        ),
                      ],
                    ),
                    const Spacer(),
                    const SigapThemeToggleButton(),
                    const SizedBox(width: 6),
                    IconButton(
                      onPressed: () => _openProfilePage(
                        const NotificationPreferencesPage(),
                      ),
                      tooltip: 'Preferensi Notifikasi',
                      style: IconButton.styleFrom(
                        backgroundColor: SigapColors.tintOf(context),
                        foregroundColor: SigapColors.accentDarkOf(context),
                        minimumSize: const Size(40, 40),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                          side: BorderSide(
                            color: SigapColors.borderOf(context),
                          ),
                        ),
                      ),
                      icon: const Icon(Icons.tune_rounded, size: 19),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: _isLoading
                    ? const Center(
                        child: CircularProgressIndicator(
                          color: SigapColors.sigap,
                        ),
                      )
                    : _error != null
                    ? _errorState()
                    : RefreshIndicator(
                        color: SigapColors.sigap,
                        onRefresh: _loadProfile,
                        child: SingleChildScrollView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: EdgeInsets.fromLTRB(
                            16,
                            16,
                            16,
                            AppBottomNavigation.scrollPadding(context),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              _identityCard(profile!),
                              const SizedBox(height: 14),
                              _appearanceToggleCard(dark),
                              const SizedBox(height: 18),
                              _sectionHeader('01', 'Akun & Kesiapsiagaan'),
                              const SizedBox(height: 10),
                              _menuGroup([
                                _ProfileMenuRow(
                                  icon: Icons.person_outline_rounded,
                                  accent: SigapColors.accentOf(context),
                                  tint: SigapColors.tintOf(context),
                                  title: 'Data Pribadi',
                                  subtitle: 'Lihat dan edit informasi akun',
                                  onTap: _openPersonalInfo,
                                ),
                                _ProfileMenuRow(
                                  icon: Icons.location_on_outlined,
                                  accent: SigapColors.accentDarkOf(context),
                                  tint: SigapColors.tintOf(context),
                                  title: 'Lokasi Tersimpan',
                                  subtitle:
                                      'Kelola alamat domisili dan lokasi penting',
                                  onTap: () => _openProfilePage(
                                    const SavedLocationsPage(),
                                  ),
                                ),
                                _ProfileMenuRow(
                                  icon: Icons.notifications_none_rounded,
                                  accent: SigapColors.amber,
                                  tint: dark
                                      ? SigapColors.amberDarkSoft
                                      : SigapColors.amberSoft,
                                  title: 'Preferensi Notifikasi',
                                  subtitle:
                                      'Atur jenis peringatan yang diterima',
                                  onTap: () => _openProfilePage(
                                    const NotificationPreferencesPage(),
                                  ),
                                ),
                                _ProfileMenuRow(
                                  icon: Icons.phone_in_talk_outlined,
                                  accent: SigapColors.emerald,
                                  tint: dark
                                      ? SigapColors.emeraldDarkSoft
                                      : SigapColors.emeraldSoft,
                                  title: 'Kontak Darurat',
                                  subtitle:
                                      'Lihat nomor layanan darurat tersedia',
                                  onTap: () => _openProfilePage(
                                    const EmergencyContactDirectoryPage(),
                                  ),
                                ),
                                _ProfileMenuRow(
                                  icon: Icons.folder_open_rounded,
                                  accent: SigapColors.inkOf(context),
                                  tint: dark
                                      ? SigapColors.darkSurfaceAlt
                                      : const Color(0xFFF3F4F6),
                                  title: 'Riwayat Laporan',
                                  subtitle:
                                      'Lihat laporan yang pernah Anda kirim',
                                  onTap: _openReportHistory,
                                ),
                              ]),
                              const SizedBox(height: 18),
                              _sectionHeader('02', 'Informasi & Bantuan'),
                              const SizedBox(height: 10),
                              _menuGroup([
                                _ProfileMenuRow(
                                  icon: Icons.help_outline_rounded,
                                  accent: SigapColors.inkOf(context),
                                  tint: dark
                                      ? SigapColors.darkSurfaceAlt
                                      : const Color(0xFFF3F4F6),
                                  title: 'Pusat Bantuan',
                                  subtitle: 'Pertanyaan umum dan panduan',
                                  onTap: () => _openProfilePage(
                                    const HelpCenterPage(),
                                  ),
                                ),
                                _ProfileMenuRow(
                                  icon: Icons.info_outline_rounded,
                                  accent: SigapColors.slateOf(context),
                                  tint: dark
                                      ? SigapColors.darkSurfaceAlt
                                      : const Color(0xFFF3F4F6),
                                  title: 'Tentang Aplikasi',
                                  subtitle: 'SIGAP BENCANA · Versi 1.0.0',
                                  onTap: () => _openProfilePage(
                                    const AboutAppPage(),
                                  ),
                                ),
                              ]),
                              const SizedBox(height: 16),
                              SigapCivicCard(
                                onTap: _logout,
                                borderRadius: 12,
                                borderColor: SigapColors.lineOf(context),
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 14,
                                  vertical: 13,
                                ),
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.logout_rounded,
                                      color: SigapColors.accentOf(context),
                                      size: 20,
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Text(
                                        'Keluar dari Akun',
                                        style: TextStyle(
                                          fontSize: 13.5,
                                          fontWeight: FontWeight.w700,
                                          color: SigapColors.accentOf(context),
                                        ),
                                      ),
                                    ),
                                    Icon(
                                      Icons.chevron_right_rounded,
                                      color: SigapColors.accentOf(context),
                                      size: 20,
                                    ),
                                  ],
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
      bottomNavigationBar: AppBottomNavigation(
        selected: AppDestination.profile,
        onSelect: _selectDestination,
      ),
    );
  }

  Widget _appearanceToggleCard(bool dark) {
    return Builder(
      builder: (cardContext) {
        Offset? cardOrigin() {
          final renderObject = cardContext.findRenderObject();
          if (renderObject is RenderBox && renderObject.hasSize) {
            return renderObject.localToGlobal(
              Offset(renderObject.size.width - 36, renderObject.size.height * 0.5),
            );
          }
          return null;
        }

        return SigapCivicCard(
          onTap: () => SigapThemeController.toggle(origin: cardOrigin()),
          borderRadius: 12,
          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
          child: Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: SigapColors.tintOf(context),
                  borderRadius: BorderRadius.circular(9),
                ),
                child: Icon(
                  dark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
                  color: SigapColors.accentOf(context),
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Mode Gelap',
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w600,
                        color: SigapColors.inkOf(context),
                      ),
                    ),
                    const SizedBox(height: 1),
                    Text(
                      dark
                          ? 'Aktif · nyaman untuk cahaya rendah'
                          : 'Nonaktif · tampilan terang standar',
                      style: TextStyle(
                        fontSize: 11,
                        color: SigapColors.mutedOf(context),
                      ),
                    ),
                  ],
                ),
              ),
              Switch.adaptive(
                value: dark,
                activeTrackColor: SigapColors.sigap,
                onChanged: (value) =>
                    SigapThemeController.setDark(value, origin: cardOrigin()),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _sectionHeader(String index, String title) {
    return Container(
      padding: const EdgeInsets.only(top: 10),
      decoration: BoxDecoration(
        border: Border(
          top: BorderSide(color: SigapColors.lineOf(context), width: 1),
        ),
      ),
      child: Row(
        children: [
          Text(
            index,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: SigapColors.accentOf(context),
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
          const SizedBox(width: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.25,
              color: SigapColors.inkOf(context),
            ),
          ),
        ],
      ),
    );
  }

  Widget _errorState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: SigapCivicCard(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.cloud_off_outlined,
                size: 40,
                color: SigapColors.muted,
              ),
              const SizedBox(height: 12),
              Text(
                _error!,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 13,
                  color: SigapColors.slate,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: 14),
              FilledButton.icon(
                onPressed: _loadProfile,
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: const Text('Coba lagi'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _identityCard(Map<String, dynamic> profile) {
    final name = profile['name']?.toString() ?? 'Pengguna';
    final email = profile['email']?.toString() ?? 'Email belum tersedia';
    final phone = profile['phone']?.toString() ?? '';
    final role = _roleLabel(profile['role']?.toString());

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            Color(0xFF140B10),
            Color(0xFF2B0B14),
            Color(0xFF7B041B),
          ],
        ),
        boxShadow: SigapColors.crimsonShadows,
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(height: 3, color: SigapColors.sigapBright),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 54,
                      height: 54,
                      decoration: BoxDecoration(
                        color: const Color(0x26FFFFFF),
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: const Color(0x59FFFFFF),
                          width: 1.5,
                        ),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        _initials(name),
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 2.5,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0x26FFFFFF),
                              borderRadius: BorderRadius.circular(5),
                              border: Border.all(
                                color: const Color(0x3DFFFFFF),
                              ),
                            ),
                            child: Text(
                              role,
                              style: const TextStyle(
                                fontSize: 9.5,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.7,
                                color: Colors.white,
                              ),
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            name,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -0.3,
                              height: 1.18,
                              color: Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.only(top: 12),
                  decoration: const BoxDecoration(
                    border: Border(
                      top: BorderSide(color: Color(0x26FFFFFF), width: 1),
                    ),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              email,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: Colors.white,
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                            if (phone.isNotEmpty) ...[
                              const SizedBox(height: 2),
                              Text(
                                phone,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 11,
                                  color: Colors.white70,
                                  fontFeatures: [FontFeature.tabularFigures()],
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(width: 10),
                      SizedBox(
                        height: 34,
                        child: ElevatedButton(
                          onPressed: _openPersonalInfo,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.white,
                            foregroundColor: SigapColors.sigapDark,
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(8),
                            ),
                          ),
                          child: const Text(
                            'Detail Akun',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _menuGroup(List<_ProfileMenuRow> items) {
    return SigapCivicCard(
      padding: EdgeInsets.zero,
      borderRadius: 12,
      child: Column(
        children: [
          for (final entry in items.indexed) ...[
            if (entry.$1 > 0)
              Divider(
                height: 1,
                indent: 62,
                color: SigapColors.borderOf(context),
              ),
            InkWell(
              onTap: entry.$2.onTap,
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 13,
                  vertical: 12,
                ),
                child: Row(
                  children: [
                    Container(
                      width: 38,
                      height: 38,
                      decoration: BoxDecoration(
                        color: entry.$2.tint,
                        borderRadius: BorderRadius.circular(9),
                      ),
                      child: Icon(
                        entry.$2.icon,
                        color: entry.$2.accent,
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            entry.$2.title,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w600,
                              color: SigapColors.inkOf(context),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            entry.$2.subtitle,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11,
                              color: SigapColors.mutedOf(context),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 6),
                    Icon(
                      Icons.chevron_right_rounded,
                      size: 20,
                      color: SigapColors.mutedOf(context),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _ProfileMenuRow {
  const _ProfileMenuRow({
    required this.icon,
    required this.accent,
    required this.tint,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final Color accent;
  final Color tint;
  final String title;
  final String subtitle;
  final VoidCallback onTap;
}

class ProfileDetailsPage extends StatefulWidget {
  const ProfileDetailsPage({required this.profile, super.key});

  final Map<String, dynamic> profile;

  @override
  State<ProfileDetailsPage> createState() => _ProfileDetailsPageState();
}

class _ProfileDetailsPageState extends State<ProfileDetailsPage> {
  late Map<String, dynamic> _profile;

  @override
  void initState() {
    super.initState();
    _profile = Map<String, dynamic>.from(widget.profile);
  }

  Future<void> _editProfile() async {
    final updated = await Navigator.of(context).push<Map<String, dynamic>>(
      MaterialPageRoute(builder: (_) => EditProfilePage(profile: _profile)),
    );

    if (updated != null && mounted) {
      setState(() => _profile = updated);
    }
  }

  String _initials(String name) {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((p) => p.isNotEmpty)
        .toList();
    if (parts.isEmpty) return 'P';
    if (parts.length == 1) return parts.first[0].toUpperCase();
    return '${parts.first[0]}${parts[1][0]}'.toUpperCase();
  }

  Widget _dataCard(List<(IconData, String, String)> rows) {
    return SigapCivicCard(
      padding: EdgeInsets.zero,
      borderRadius: 12,
      child: Column(
        children: [
          for (final entry in rows.indexed) ...[
            if (entry.$1 > 0)
              Divider(
                height: 1,
                indent: 48,
                color: SigapColors.borderOf(context),
              ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    entry.$2.$1,
                    color: SigapColors.accentOf(context),
                    size: 19,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          entry.$2.$2,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: SigapColors.mutedOf(context),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          entry.$2.$3,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w600,
                            color: SigapColors.inkOf(context),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _sectionLabel(String index, String title) {
    return Container(
      padding: const EdgeInsets.only(top: 10),
      decoration: BoxDecoration(
        border: Border(
          top: BorderSide(color: SigapColors.lineOf(context), width: 1),
        ),
      ),
      child: Row(
        children: [
          Text(
            index,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: SigapColors.accentOf(context),
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
          const SizedBox(width: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.25,
              color: SigapColors.inkOf(context),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final name = _profile['name']?.toString() ?? 'Pengguna';

    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Data Pribadi'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 8),
            child: TextButton.icon(
              onPressed: _editProfile,
              style: TextButton.styleFrom(
                foregroundColor: SigapColors.accentOf(context),
              ),
              icon: const Icon(Icons.edit_outlined, size: 17),
              label: const Text(
                'Edit',
                style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
              ),
            ),
          ),
        ],
      ),
      body: SigapCivicBackdrop(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
          children: [
            SigapCivicCard(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Container(
                    width: 56,
                    height: 56,
                    decoration: BoxDecoration(
                      color: SigapColors.tintOf(context),
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: SigapColors.sigap,
                        width: 1.5,
                      ),
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      _initials(name),
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: SigapColors.accentDarkOf(context),
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                            letterSpacing: -0.3,
                            color: SigapColors.inkOf(context),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          _profile['email']?.toString() ?? '—',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 12,
                            color: SigapColors.slateOf(context),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            _sectionLabel('01', 'Informasi Pribadi'),
            const SizedBox(height: 10),
            _dataCard([
              (
                Icons.person_outline_rounded,
                'Nama Lengkap',
                _profile['name']?.toString() ?? '—',
              ),
              (
                Icons.email_outlined,
                'Email',
                _profile['email']?.toString() ?? '—',
              ),
              (
                Icons.phone_outlined,
                'Nomor Telepon',
                _profile['phone']?.toString() ?? 'Belum tersedia',
              ),
            ]),
            const SizedBox(height: 18),
            _sectionLabel('02', 'Informasi Tambahan'),
            const SizedBox(height: 10),
            _dataCard([
              (
                Icons.location_on_outlined,
                'Alamat Domisili',
                _profileValue('domicile_address'),
              ),
              (Icons.map_outlined, 'Provinsi', _profileValue('province')),
              (
                Icons.location_city_outlined,
                'Kabupaten/Kota',
                _profileValue('regency_city'),
              ),
              (Icons.map_outlined, 'Kecamatan', _profileValue('district')),
              (
                Icons.location_on_outlined,
                'Kelurahan/Desa',
                _profileValue('village'),
              ),
              (
                Icons.markunread_mailbox_outlined,
                'Kode Pos',
                _profileValue('postal_code'),
              ),
              (
                Icons.calendar_month_outlined,
                'Tanggal Lahir',
                _formatDate(_profile['date_of_birth']?.toString()),
              ),
              (
                Icons.person_outline_rounded,
                'Jenis Kelamin',
                _profileValue('gender'),
              ),
            ]),
          ],
        ),
      ),
    );
  }

  String _profileValue(String key) {
    final value = _profile[key]?.toString().trim();

    return value == null || value.isEmpty ? 'Belum diisi' : value;
  }

  String _formatDate(String? value) {
    final date = value == null ? null : DateTime.tryParse(value);
    if (date == null) return 'Belum diisi';

    return '${date.day.toString().padLeft(2, '0')}/'
        '${date.month.toString().padLeft(2, '0')}/${date.year}';
  }
}

class EditProfilePage extends StatefulWidget {
  const EditProfilePage({required this.profile, super.key});

  final Map<String, dynamic> profile;

  @override
  State<EditProfilePage> createState() => _EditProfilePageState();
}

class _EditProfilePageState extends State<EditProfilePage> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _emailController;
  late final TextEditingController _phoneController;
  late final TextEditingController _domicileAddressController;
  late final TextEditingController _provinceController;
  late final TextEditingController _regencyCityController;
  late final TextEditingController _districtController;
  late final TextEditingController _villageController;
  late final TextEditingController _postalCodeController;
  late final TextEditingController _dateOfBirthController;
  String? _gender;
  bool _isSaving = false;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(
      text: widget.profile['name']?.toString(),
    );
    _emailController = TextEditingController(
      text: widget.profile['email']?.toString(),
    );
    _phoneController = TextEditingController(
      text: widget.profile['phone']?.toString(),
    );
    _domicileAddressController = TextEditingController(
      text: widget.profile['domicile_address']?.toString(),
    );
    _provinceController = TextEditingController(
      text: widget.profile['province']?.toString(),
    );
    _regencyCityController = TextEditingController(
      text: widget.profile['regency_city']?.toString(),
    );
    _districtController = TextEditingController(
      text: widget.profile['district']?.toString(),
    );
    _villageController = TextEditingController(
      text: widget.profile['village']?.toString(),
    );
    _postalCodeController = TextEditingController(
      text: widget.profile['postal_code']?.toString(),
    );
    final storedDate = DateTime.tryParse(
      widget.profile['date_of_birth']?.toString() ?? '',
    );
    _dateOfBirthController = TextEditingController(
      text: storedDate == null ? '' : _formatApiDate(storedDate),
    );
    final storedGender = widget.profile['gender']?.toString();
    _gender = const ['laki-laki', 'perempuan'].contains(storedGender)
        ? storedGender
        : null;
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _domicileAddressController.dispose();
    _provinceController.dispose();
    _regencyCityController.dispose();
    _districtController.dispose();
    _villageController.dispose();
    _postalCodeController.dispose();
    _dateOfBirthController.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isSaving = true);

    try {
      final updated = await ProfileService.updateProfile(
        name: _nameController.text.trim(),
        email: _emailController.text.trim(),
        phone: _phoneController.text.trim(),
        domicileAddress: _domicileAddressController.text,
        province: _provinceController.text,
        regencyCity: _regencyCityController.text,
        district: _districtController.text,
        village: _villageController.text,
        postalCode: _postalCodeController.text,
        dateOfBirth: _dateOfBirthController.text,
        gender: _gender ?? '',
      );
      if (mounted) Navigator.of(context).pop(updated);
    } on ProfileSessionExpired {
      if (mounted) {
        Navigator.of(context).pushNamedAndRemoveUntil('/welcome', (_) => false);
      }
    } on ProfileServiceException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  InputDecoration _decoration(String label, IconData icon) => InputDecoration(
    labelText: label,
    prefixIcon: Icon(icon, color: SigapColors.sigap, size: 19),
    filled: true,
    fillColor: SigapColors.paper,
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
      borderSide: const BorderSide(color: SigapColors.sigap, width: 1.5),
    ),
  );

  Future<void> _selectDateOfBirth() async {
    final today = DateUtils.dateOnly(DateTime.now());
    final savedDate = DateTime.tryParse(_dateOfBirthController.text);
    final initialDate = savedDate != null && !savedDate.isAfter(today)
        ? savedDate
        : DateTime(today.year - 18, today.month, today.day);
    final selectedDate = await showDatePicker(
      context: context,
      initialDate: initialDate,
      firstDate: DateTime(1900),
      lastDate: today,
      locale: const Locale('id'),
    );

    if (selectedDate != null) {
      _dateOfBirthController.text = _formatApiDate(selectedDate);
    }
  }

  String _formatApiDate(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-'
      '${date.month.toString().padLeft(2, '0')}-'
      '${date.day.toString().padLeft(2, '0')}';

  Widget _sectionLabel(String index, String title) {
    return Container(
      padding: const EdgeInsets.only(top: 10),
      decoration: const BoxDecoration(
        border: Border(
          top: BorderSide(color: SigapColors.blushLine, width: 1),
        ),
      ),
      child: Row(
        children: [
          Text(
            index,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: SigapColors.accentOf(context),
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
          const SizedBox(width: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.25,
              color: SigapColors.inkOf(context),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Edit Profil'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 8),
            child: TextButton(
              onPressed: _isSaving ? null : _save,
              child: _isSaving
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: SigapColors.sigap,
                      ),
                    )
                  : const Text(
                      'Simpan',
                      style: TextStyle(
                        color: SigapColors.sigap,
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
            ),
          ),
        ],
      ),
      body: SigapCivicBackdrop(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
            children: [
              _sectionLabel('01', 'Informasi Pribadi'),
              const SizedBox(height: 10),
              SigapCivicCard(
                padding: const EdgeInsets.all(14),
                child: Column(
                  children: [
                    TextFormField(
                      controller: _nameController,
                      decoration: _decoration(
                        'Nama Lengkap',
                        Icons.person_outline,
                      ),
                      validator: (value) =>
                          value == null || value.trim().isEmpty
                          ? 'Nama wajib diisi.'
                          : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _emailController,
                      keyboardType: TextInputType.emailAddress,
                      decoration: _decoration('Email', Icons.email_outlined),
                      validator: (value) {
                        if (value == null || value.trim().isEmpty) {
                          return 'Email wajib diisi.';
                        }
                        if (!value.contains('@')) {
                          return 'Format email tidak valid.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _phoneController,
                      keyboardType: TextInputType.phone,
                      decoration: _decoration(
                        'Nomor Telepon',
                        Icons.phone_outlined,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              _sectionLabel('02', 'Informasi Tambahan'),
              const SizedBox(height: 10),
              SigapCivicCard(
                padding: const EdgeInsets.all(14),
                child: Column(
                  children: [
                    TextFormField(
                      controller: _domicileAddressController,
                      maxLength: 255,
                      maxLines: 2,
                      decoration: _decoration(
                        'Alamat Domisili',
                        Icons.location_on_outlined,
                      ),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _provinceController,
                      maxLength: 100,
                      decoration: _decoration('Provinsi', Icons.map_outlined),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _regencyCityController,
                      maxLength: 100,
                      decoration: _decoration(
                        'Kabupaten/Kota',
                        Icons.location_city_outlined,
                      ),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _districtController,
                      maxLength: 100,
                      decoration: _decoration('Kecamatan', Icons.map_outlined),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _villageController,
                      maxLength: 100,
                      decoration: _decoration(
                        'Kelurahan/Desa',
                        Icons.location_on_outlined,
                      ),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _postalCodeController,
                      maxLength: 10,
                      keyboardType: TextInputType.number,
                      decoration: _decoration(
                        'Kode Pos',
                        Icons.markunread_mailbox_outlined,
                      ),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _dateOfBirthController,
                      readOnly: true,
                      onTap: _isSaving ? null : _selectDateOfBirth,
                      decoration: _decoration(
                        'Tanggal Lahir',
                        Icons.calendar_month_outlined,
                      ).copyWith(
                        suffixIcon: const Icon(
                          Icons.calendar_today_outlined,
                          size: 18,
                          color: SigapColors.slate,
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      initialValue: _gender,
                      decoration: _decoration(
                        'Jenis Kelamin',
                        Icons.person_outline,
                      ),
                      items: const [
                        DropdownMenuItem(
                          value: 'laki-laki',
                          child: Text('Laki-laki'),
                        ),
                        DropdownMenuItem(
                          value: 'perempuan',
                          child: Text('Perempuan'),
                        ),
                      ],
                      onChanged: _isSaving
                          ? null
                          : (value) => setState(() => _gender = value),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              FilledButton(
                onPressed: _isSaving ? null : _save,
                child: _isSaving
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Text('Simpan Perubahan'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
