import 'package:material_ui/material_ui.dart';

import 'admin/admin_dashboard_page.dart';
import 'evacuation/evacuation_page.dart';
import 'evacuation/evacuation_post.dart';
import 'evacuation/evacuation_service.dart';
import 'field/field_dashboard_page.dart';
import 'guest_access_page.dart';
import 'news/news_article.dart';
import 'news/news_detail_page.dart';
import 'news/news_page.dart';
import 'news/news_service.dart';
import 'notifications/notification_page.dart';
import 'profile/location_service.dart';
import 'profile/profile_page.dart';
import 'reports/report_form_page.dart';
import 'reports/report_list_page.dart';
import 'risk_map/risk_map_page.dart';
import 'services/auth_service.dart';
import 'sos/sos_activation_page.dart';
import 'theme/sigap_theme.dart';
import 'warnings/disaster_warning.dart';
import 'warnings/warning_detail_page.dart';
import 'warnings/warning_service.dart';
import 'warnings/warnings_page.dart';
import 'widgets/app_bottom_navigation.dart';
import 'widgets/app_navigation.dart';
import 'widgets/sigap_civic_widgets.dart';

class HomePage extends StatefulWidget {
  const HomePage({
    this.guestMode = false,
    this.offlineMode = false,
    this.onRetryConnection,
    super.key,
  });

  final bool guestMode;
  final bool offlineMode;
  final VoidCallback? onRetryConnection;

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  String userName = 'Pengguna';
  String? _userRole;
  CurrentLocation? _currentLocation;
  bool _isDetectingLocation = false;
  final NewsService _newsService = NewsService();
  final WarningService _warningService = WarningService();
  final EvacuationService _evacuationService = EvacuationService();
  List<NewsArticle> _latestArticles = [];
  List<DisasterWarning> _activeWarnings = [];
  List<EvacuationPost> _nearbyEvacuationPosts = const [];
  Object? _newsError;
  Object? _warningError;
  String? _nearbyEvacuationError;
  double _nearbyEvacuationRadiusKm = 25;
  bool _isLoadingNews = true;
  bool _newsFromCache = false;
  bool _isLoadingWarnings = true;
  bool _isLoadingNearbyEvacuation = false;

  @override
  void initState() {
    super.initState();
    _loadUser();
    _restoreLastDetectedLocation();
    _loadHomeContent();
  }

  @override
  void dispose() {
    _evacuationService.close();
    super.dispose();
  }

  Future<void> _loadHomeContent() async {
    final cachedNews = await _newsService.fetchCachedArticles(
      category: NewsCategory.latest,
    );
    final cachedWarnings = await _warningService.fetchCachedActiveWarnings();
    if (!mounted) return;

    setState(() {
      if (cachedNews != null) {
        _latestArticles = cachedNews;
        _newsFromCache = true;
      }
      if (cachedWarnings.isNotEmpty) {
        _activeWarnings = cachedWarnings;
        _warningError = const WarningApiException(
          'Menampilkan data peringatan tersimpan sementara.',
        );
      }
    });

    await Future.wait([_loadLatestNews(), _loadWarnings()]);
  }

  Future<void> _restoreLastDetectedLocation() async {
    final location = await LocationService().readLastDetectedLocation();
    if (!mounted || _currentLocation != null || location == null) return;

    setState(() => _currentLocation = location);
    await _loadNearbyEvacuation();
  }

  Future<void> _loadUser() async {
    final user = await AuthService.getSavedUser();
    if (!mounted) return;

    setState(() {
      userName = user?['name']?.toString() ?? 'Pengguna';
      _userRole = user?['role']?.toString();
    });
  }

  void _openRoleDashboard() {
    final Widget? dashboard = switch (_userRole) {
      'admin' => AdminDashboardPage(offlineMode: widget.offlineMode),
      'petugas_lapangan' => FieldDashboardPage(offlineMode: widget.offlineMode),
      _ => null,
    };
    if (dashboard == null) return;

    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => dashboard),
    );
  }

  Widget? _guestPage(AppDestination destination) {
    if (destination == AppDestination.home ||
        destination == AppDestination.map) {
      return null;
    }

    final (title, description, icon) = switch (destination) {
      AppDestination.sos => (
        'SOS',
        'Mode guest dapat melihat informasi dan kontak darurat. Login diperlukan untuk mengirim SOS dan melihat status permintaan.',
        Icons.sos,
      ),
      AppDestination.notifications => (
        'Notifikasi',
        'Notifikasi aktivitas, laporan, dan SOS bersifat pribadi. Login untuk melihat notifikasi akun Anda.',
        Icons.notifications_outlined,
      ),
      AppDestination.profile => (
        'Profil',
        'Data pribadi, lokasi tersimpan, dan preferensi akun memerlukan login. Informasi publik tetap bisa dibuka dari halaman ini.',
        Icons.person_outline,
      ),
      AppDestination.home || AppDestination.map => ('', '', Icons.info),
    };

    return GuestAccessPage(
      title: title,
      description: description,
      icon: icon,
      selectedDestination: destination,
    );
  }

  Future<void> _loadLatestNews() async {
    setState(() {
      _isLoadingNews = true;
      _newsError = null;
    });

    try {
      final articles = await _newsService.fetchArticles(
        category: NewsCategory.latest,
      );
      if (!mounted) return;
      setState(() {
        _latestArticles = articles;
        _newsFromCache = _newsService.lastReadFromCache;
        _isLoadingNews = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _newsError = error;
        _newsFromCache = false;
        _isLoadingNews = false;
      });
    }
  }

  Future<void> _loadWarnings() async {
    setState(() {
      _isLoadingWarnings = true;
      if (_activeWarnings.isEmpty) {
        _warningError = null;
      }
    });
    try {
      final warnings = (await _warningService.fetchActiveWarnings())
          .where((warning) => warning.isOfficialWarning)
          .toList();
      if (!mounted) return;
      setState(() {
        _activeWarnings = warnings;
        _warningError = _warningService.warningSourceIsStale
            ? const WarningApiException(
                'Sumber peringatan belum berhasil diperbarui.',
              )
            : null;
        _isLoadingWarnings = false;
      });
    } catch (error) {
      final cachedWarnings = await _warningService.fetchCachedActiveWarnings();
      if (!mounted) return;
      setState(() {
        _activeWarnings = cachedWarnings;
        _warningError = error;
        _isLoadingWarnings = false;
      });
    }
  }

  Future<void> _refreshHome() async {
    await Future.wait([_loadLatestNews(), _loadWarnings()]);
  }

  Future<void> _detectCurrentLocation() async {
    if (_isDetectingLocation) return;
    setState(() => _isDetectingLocation = true);

    try {
      final location = await LocationService().getCurrentLocation();
      if (!mounted) return;
      setState(() {
        _currentLocation = location;
        _isDetectingLocation = false;
      });
      await _loadNearbyEvacuation();
      try {
        await LocationService().saveLastDetectedLocation(location);
      } on Exception {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                'Lokasi terdeteksi, tetapi belum dapat disimpan untuk dibuka kembali.',
              ),
            ),
          );
        }
      }
    } on LocationServiceException catch (error) {
      if (!mounted) return;
      setState(() => _isDetectingLocation = false);
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(error.message)));
    }
  }

  Future<void> _loadNearbyEvacuation({double radiusKm = 25}) async {
    final location = _currentLocation;
    if (location == null) return;
    setState(() {
      _isLoadingNearbyEvacuation = true;
      _nearbyEvacuationError = null;
      _nearbyEvacuationRadiusKm = radiusKm;
    });
    try {
      final result = await _evacuationService.fetchNearby(
        latitude: location.latitude,
        longitude: location.longitude,
        radiusKm: radiusKm,
      );
      if (!mounted) return;
      setState(() {
        _nearbyEvacuationPosts = result.posts;
        _nearbyEvacuationRadiusKm = result.radiusKm;
        _isLoadingNearbyEvacuation = false;
      });
    } on EvacuationServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _nearbyEvacuationError = error.message;
        _isLoadingNearbyEvacuation = false;
      });
    }
  }

  void _openEvacuation() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const EvacuationPage()),
    );
  }

  void _openNews({NewsCategory category = NewsCategory.all}) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => NewsPage(initialCategory: category),
      ),
    );
  }

  void _openArticle(NewsArticle article) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) =>
            NewsDetailPage(slug: article.slug, sourceType: article.sourceType),
      ),
    );
  }

  void _openWarnings() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) =>
            WarningsPage(locationAddress: _currentLocation?.address),
      ),
    );
  }

  void _openWarningDetail(DisasterWarning warning) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) =>
            WarningDetailPage(warningId: warning.id, initialWarning: warning),
      ),
    );
  }

  void _openReports() {
    if (widget.guestMode) {
      Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => const ReportFormPage(guestMode: true),
        ),
      );
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const ReportListPage()),
    );
  }

  Widget _editorialHeader() {
    final firstName = userName.trim().split(RegExp(r'\s+')).first;
    final greeting = widget.guestMode ? 'Akses Publik' : 'Halo, $firstName';
    final subtitle = widget.guestMode
        ? 'Pantau peringatan dini, peta risiko, dan titik evakuasi tanpa akun.'
        : 'Pantau kesiapsiagaan wilayah Anda secara langsung.';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(
              '00',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: SigapColors.accentOf(context),
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'BERANDA SIAGA',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  letterSpacing: 1.0,
                  color: SigapColors.slateOf(context),
                ),
              ),
            ),
            Container(
              width: 7,
              height: 7,
              decoration: BoxDecoration(
                color: widget.offlineMode
                    ? SigapColors.amber
                    : SigapColors.sigap,
                shape: BoxShape.circle,
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        Text(
          greeting,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 24,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.6,
            height: 1.12,
            color: SigapColors.inkOf(context),
          ),
        ),
        const SizedBox(height: 4),
        Text(
          subtitle,
          style: TextStyle(
            fontSize: 12.5,
            height: 1.4,
            color: SigapColors.slateOf(context),
          ),
        ),
      ],
    );
  }

  Widget _roleDashboardShortcut() {
    if (widget.guestMode) return const SizedBox.shrink();

    final role = _userRole;
    if (role != 'admin' && role != 'petugas_lapangan') {
      return const SizedBox.shrink();
    }

    final isAdmin = role == 'admin';
    final title = isAdmin ? 'Dashboard Admin' : 'Dashboard Petugas';
    final description = isAdmin
        ? 'Kelola laporan kejadian dan permintaan bantuan.'
        : 'Lihat tugas lapangan yang ditugaskan kepada Anda.';

    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: SigapCivicCard(
        onTap: _openRoleDashboard,
        padding: EdgeInsets.zero,
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(width: 3.5, color: SigapColors.sigap),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 13,
                    vertical: 12,
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: SigapColors.tintOf(context),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: SigapColors.borderOf(context),
                          ),
                        ),
                        child: Icon(
                          isAdmin
                              ? Icons.admin_panel_settings_outlined
                              : Icons.assignment_outlined,
                          color: SigapColors.accentOf(context),
                          size: 20,
                        ),
                      ),
                      const SizedBox(width: 11),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              title,
                              style: TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w700,
                                color: SigapColors.inkOf(context),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              description,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 11,
                                height: 1.35,
                                color: SigapColors.slateOf(context),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      const Icon(
                        Icons.arrow_forward_rounded,
                        size: 18,
                        color: SigapColors.sigap,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _noticeBanner({
    required IconData icon,
    required String message,
    required Color accentColor,
    required Color backgroundColor,
    Widget? trailing,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: accentColor.withValues(alpha: 0.28)),
      ),
      clipBehavior: Clip.antiAlias,
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Container(width: 3, color: accentColor),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 11,
                  vertical: 9,
                ),
                child: Row(
                  children: [
                    Icon(icon, size: 16, color: accentColor),
                    const SizedBox(width: 9),
                    Expanded(
                      child: Text(
                        message,
                        style: TextStyle(
                          fontSize: 11.5,
                          height: 1.38,
                          color: SigapColors.inkOf(context),
                        ),
                      ),
                    ),
                    ?trailing,
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _currentLocationButton() {
    final location = _currentLocation;
    final label = _isDetectingLocation
        ? 'Mencari…'
        : location?.displayLabel ?? 'Deteksi lokasi';

    return Semantics(
      button: true,
      label: location == null
          ? 'Deteksi lokasi saat ini'
          : 'Perbarui lokasi saat ini',
      child: Material(
        color: SigapColors.tintOf(context),
        borderRadius: BorderRadius.circular(100),
        child: InkWell(
          borderRadius: BorderRadius.circular(100),
          onTap: _isDetectingLocation ? null : _detectCurrentLocation,
          child: Container(
            constraints: const BoxConstraints(minHeight: 36),
            padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 11),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(100),
              border: Border.all(color: SigapColors.borderOf(context)),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.location_on_outlined,
                  size: 14,
                  color: SigapColors.accentOf(context),
                ),
                const SizedBox(width: 5),
                ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 116),
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: SigapColors.accentDarkOf(context),
                    ),
                  ),
                ),
                const SizedBox(width: 3),
                if (_isDetectingLocation)
                  SizedBox(
                    width: 12,
                    height: 12,
                    child: CircularProgressIndicator(
                      strokeWidth: 1.6,
                      color: SigapColors.accentOf(context),
                    ),
                  )
                else
                  Icon(
                    Icons.keyboard_arrow_down_rounded,
                    size: 15,
                    color: SigapColors.accentDarkOf(context),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _warningBanner() {
    final locationAddress = _currentLocation?.address;
    final locationCity = _currentLocation?.displayCity;
    final nearbyWarnings = locationAddress == null
        ? const <DisasterWarning>[]
        : _activeWarnings
              .where(
                (warning) =>
                    warning.affectsAdministrativeAddress(locationAddress),
              )
              .toList(growable: false);
    final warning = nearbyWarnings.isEmpty ? null : nearbyWarnings.first;
    final isStale = _warningError != null;
    final hasActiveWarning = warning != null;

    final statusLabel = _isLoadingWarnings && _activeWarnings.isEmpty
        ? 'MEMERIKSA'
        : hasActiveWarning
        ? (isStale ? 'TERSIMPAN' : 'PERINGATAN AKTIF')
        : (_currentLocation == null ? 'LOKASI BELUM AKTIF' : 'WILAYAH AMAN');

    final scrimColors = hasActiveWarning || _isLoadingWarnings
        ? const [
            Color(0xF014070B),
            Color(0xD96E0518),
            Color(0xB8D2002F),
          ]
        : _currentLocation == null
        ? const [
            Color(0xF212151C),
            Color(0xE01F2430),
            Color(0xBF4A0D1B),
          ]
        : const [
            Color(0xF0071C17),
            Color(0xD9064E3B),
            Color(0xB8059669),
          ];

    late final Widget body;
    if (_isLoadingWarnings && _activeWarnings.isEmpty) {
      body = const Padding(
        padding: EdgeInsets.symmetric(vertical: 8),
        child: Row(
          children: [
            SizedBox(
              width: 16,
              height: 16,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: Colors.white,
              ),
            ),
            SizedBox(width: 10),
            Expanded(
              child: Text(
                'Memeriksa peringatan aktif di sekitar Anda…',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ),
          ],
        ),
      );
    } else if (warning == null) {
      final headline = isStale
          ? 'Peringatan aktif belum dapat diperiksa'
          : _currentLocation == null
          ? 'Deteksi lokasi untuk memantau peringatan sekitar'
          : locationAddress == null
          ? 'Wilayah lokasi belum terbaca untuk mencocokkan peringatan'
          : 'Tidak ada peringatan aktif di wilayah Anda';

      body = Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            headline,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 16.5,
              height: 1.28,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.2,
            ),
          ),
          if (locationCity != null) ...[
            const SizedBox(height: 5),
            Row(
              children: [
                const Icon(
                  Icons.location_on_outlined,
                  size: 13,
                  color: Colors.white70,
                ),
                const SizedBox(width: 4),
                Expanded(
                  child: Text(
                    locationCity,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Colors.white70,
                      fontSize: 11.5,
                    ),
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 12),
          Row(
            children: [
              if (_currentLocation == null)
                SizedBox(
                  height: 36,
                  child: ElevatedButton.icon(
                    onPressed:
                        _isDetectingLocation ? null : _detectCurrentLocation,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: SigapColors.sigapDark,
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                    ),
                    icon: const Icon(Icons.my_location_rounded, size: 15),
                    label: const Text(
                      'Deteksi Lokasi',
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                )
              else
                SizedBox(
                  height: 34,
                  child: OutlinedButton(
                    onPressed: _openWarnings,
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.white,
                      backgroundColor: const Color(0x1FFFFFFF),
                      side: const BorderSide(color: Color(0x4DFFFFFF)),
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                    ),
                    child: const Text(
                      'Lihat Semua Peringatan',
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),
              if (isStale) ...[
                const SizedBox(width: 6),
                IconButton(
                  onPressed: _loadWarnings,
                  tooltip: 'Coba lagi',
                  visualDensity: VisualDensity.compact,
                  icon: const Icon(
                    Icons.refresh_rounded,
                    color: Colors.white,
                    size: 20,
                  ),
                ),
              ],
            ],
          ),
        ],
      );
    } else {
      body = Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Text(
                  warning.title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 19,
                    height: 1.22,
                    fontWeight: FontWeight.w700,
                    letterSpacing: -0.3,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: const Color(0x2BFFFFFF),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0x3DFFFFFF)),
                ),
                child: const Icon(
                  Icons.thunderstorm_rounded,
                  size: 26,
                  color: Colors.white,
                ),
              ),
            ],
          ),
          if (locationCity != null) ...[
            const SizedBox(height: 6),
            Row(
              children: [
                const Icon(
                  Icons.location_on_outlined,
                  size: 13,
                  color: Colors.white70,
                ),
                const SizedBox(width: 4),
                Expanded(
                  child: Text(
                    locationCity,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 9),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              _warningBadge('Severity ${warning.severity}'),
              if (warning.urgency != null)
                _warningBadge('Urgensi ${warning.urgency}'),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            'Berlaku sampai ${warning.formattedExpiresAt}',
            style: const TextStyle(color: Colors.white70, fontSize: 10.5),
          ),
          if (isStale)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                'Pembaruan gagal · terakhir ${warning.formattedUpdatedAt}',
                style: const TextStyle(color: Colors.white70, fontSize: 10),
              ),
            ),
          const SizedBox(height: 12),
          Row(
            children: [
              SizedBox(
                height: 36,
                child: ElevatedButton.icon(
                  onPressed: () => _openWarningDetail(warning),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: SigapColors.sigapDark,
                    padding: const EdgeInsets.symmetric(horizontal: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  icon: const Icon(Icons.arrow_forward_rounded, size: 15),
                  label: Text(
                    isStale ? 'Lihat Detail Tersimpan' : 'Lihat Detail',
                    style: const TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
              if (isStale) ...[
                const SizedBox(width: 6),
                IconButton(
                  onPressed: _loadWarnings,
                  tooltip: 'Coba lagi',
                  visualDensity: VisualDensity.compact,
                  icon: const Icon(
                    Icons.refresh_rounded,
                    color: Colors.white,
                    size: 20,
                  ),
                ),
              ],
            ],
          ),
        ],
      );
    }

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        boxShadow: hasActiveWarning
            ? SigapColors.crimsonShadows
            : SigapColors.cardShadows,
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(14),
        child: Stack(
          children: [
            Positioned.fill(
              child: Image.asset(
                'assets/images/home-hero1.png',
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => const SizedBox.shrink(),
              ),
            ),
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: scrimColors,
                  ),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 3.5,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0x2BFFFFFF),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(color: const Color(0x3DFFFFFF)),
                        ),
                        child: Text(
                          statusLabel,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 9.5,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 0.6,
                          ),
                        ),
                      ),
                      const Spacer(),
                      const Text(
                        'BMKG · BNPB',
                        style: TextStyle(
                          color: Colors.white70,
                          fontSize: 10,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.6,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  body,
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _warningBadge(String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: const Color(0x26FFFFFF),
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: const Color(0x33FFFFFF)),
      ),
      child: Text(
        label,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 10.5,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _nearbyEvacuationCard() {
    final posts = _nearbyEvacuationPosts;
    final radiusLabel = _nearbyEvacuationRadiusKm.toStringAsFixed(0);

    return SigapCivicCard(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.near_me_rounded,
                size: 16,
                color: SigapColors.accentOf(context),
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  'Evakuasi di Sekitar Anda',
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 13.5,
                    color: SigapColors.inkOf(context),
                  ),
                ),
              ),
              SigapStatusBadge(
                label: 'Radius $radiusLabel km',
                backgroundColor: SigapColors.tintOf(context),
                foregroundColor: SigapColors.accentDarkOf(context),
                borderColor: SigapColors.borderOf(context),
              ),
              const SizedBox(width: 4),
              IconButton(
                onPressed: _isLoadingNearbyEvacuation
                    ? null
                    : () => _loadNearbyEvacuation(
                        radiusKm: _nearbyEvacuationRadiusKm,
                      ),
                tooltip: 'Muat ulang tempat evakuasi terdekat',
                visualDensity: VisualDensity.compact,
                constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
                padding: EdgeInsets.zero,
                icon: Icon(
                  Icons.refresh_rounded,
                  size: 17,
                  color: SigapColors.slateOf(context),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            'Jarak garis lurus dari lokasi terakhir. Kandidat perencanaan ditandai belum diverifikasi.',
            style: TextStyle(
              fontSize: 10.5,
              color: SigapColors.mutedOf(context),
              height: 1.35,
            ),
          ),
          if (_isLoadingNearbyEvacuation && posts.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 10, bottom: 4),
              child: Row(
                children: [
                  const SizedBox(
                    width: 14,
                    height: 14,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: SigapColors.sigap,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    'Mencari tempat evakuasi terdekat…',
                    style: TextStyle(
                      fontSize: 11.5,
                      color: SigapColors.slateOf(context),
                    ),
                  ),
                ],
              ),
            )
          else if (_nearbyEvacuationError != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      _nearbyEvacuationError!,
                      style: TextStyle(
                        fontSize: 11,
                        color: SigapColors.slateOf(context),
                      ),
                    ),
                  ),
                  TextButton(
                    onPressed: () => _loadNearbyEvacuation(
                      radiusKm: _nearbyEvacuationRadiusKm,
                    ),
                    child: Text(
                      'Coba lagi',
                      style: TextStyle(
                        fontSize: 11,
                        color: SigapColors.accentOf(context),
                      ),
                    ),
                  ),
                ],
              ),
            )
          else if (posts.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      'Belum ada titik evakuasi dalam radius $radiusLabel km.',
                      style: TextStyle(
                        fontSize: 11,
                        color: SigapColors.slateOf(context),
                      ),
                    ),
                  ),
                  if (_nearbyEvacuationRadiusKm < 50)
                    TextButton(
                      onPressed: _isLoadingNearbyEvacuation
                          ? null
                          : () => _loadNearbyEvacuation(radiusKm: 50),
                      child: Text(
                        'Perluas 50 km',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: SigapColors.accentOf(context),
                        ),
                      ),
                    ),
                ],
              ),
            )
          else ...[
            const SizedBox(height: 10),
            Divider(height: 1, color: SigapColors.borderOf(context)),
            for (final entry in posts.take(3).indexed) ...[
              if (entry.$1 > 0)
                Divider(height: 1, color: SigapColors.borderOf(context)),
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Row(
                  children: [
                    Icon(
                      Icons.place_outlined,
                      size: 15,
                      color: SigapColors.accentOf(context),
                    ),
                    const SizedBox(width: 7),
                    Expanded(
                      child: Text(
                        entry.$2.name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: SigapColors.inkOf(context),
                        ),
                      ),
                    ),
                    if (entry.$2.distanceKm != null) ...[
                      const SizedBox(width: 8),
                      Text(
                        '${entry.$2.distanceKm!.toStringAsFixed(1)} km',
                        style: TextStyle(
                          fontSize: 11,
                          color: SigapColors.accentDarkOf(context),
                          fontWeight: FontWeight.w700,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
            Divider(height: 1, color: SigapColors.borderOf(context)),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton.icon(
                onPressed: _openEvacuation,
                style: TextButton.styleFrom(
                  foregroundColor: SigapColors.accentOf(context),
                  visualDensity: VisualDensity.compact,
                ),
                iconAlignment: IconAlignment.end,
                icon: const Icon(Icons.arrow_forward_rounded, size: 14),
                label: const Text(
                  'Lihat semua posko',
                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _sectionHeader({
    required String index,
    required String title,
    String? actionLabel,
    VoidCallback? onAction,
  }) {
    return Container(
      padding: const EdgeInsets.only(top: 10),
      decoration: BoxDecoration(
        border: Border(
          top: BorderSide(color: SigapColors.lineOf(context), width: 1),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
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
          Expanded(
            child: Text(
              title,
              style: TextStyle(
                fontSize: 16.5,
                fontWeight: FontWeight.w700,
                letterSpacing: -0.3,
                color: SigapColors.inkOf(context),
              ),
            ),
          ),
          if (actionLabel != null && onAction != null)
            TextButton.icon(
              onPressed: onAction,
              style: TextButton.styleFrom(
                foregroundColor: SigapColors.accentOf(context),
                visualDensity: VisualDensity.compact,
                padding: const EdgeInsets.symmetric(horizontal: 6),
              ),
              iconAlignment: IconAlignment.end,
              icon: const Icon(Icons.arrow_forward_rounded, size: 14),
              label: Text(
                actionLabel,
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _servicesGrid() {
    final dark = SigapColors.isDark(context);
    final services = <_CivicServiceItem>[
      _CivicServiceItem(
        index: '01',
        title: 'Peringatan Bencana',
        subtitle: 'BMKG & BNPB resmi',
        icon: Icons.warning_amber_rounded,
        accent: SigapColors.accentOf(context),
        tint: SigapColors.tintOf(context),
        onTap: _openWarnings,
      ),
      _CivicServiceItem(
        index: '02',
        title: 'Lapor Kejadian',
        subtitle: 'Kirim GPS & foto',
        icon: Icons.edit_location_alt_outlined,
        accent: SigapColors.amber,
        tint: dark ? SigapColors.amberDarkSoft : SigapColors.amberSoft,
        onTap: _openReports,
      ),
      _CivicServiceItem(
        index: '03',
        title: 'Berita & Edukasi',
        subtitle: 'Panduan siaga',
        icon: Icons.menu_book_outlined,
        accent: SigapColors.inkOf(context),
        tint: dark ? SigapColors.darkSurfaceAlt : const Color(0xFFF3F4F6),
        onTap: _openNews,
      ),
      _CivicServiceItem(
        index: '04',
        title: 'Tempat Evakuasi',
        subtitle: 'Posko terdekat',
        icon: Icons.night_shelter_outlined,
        accent: SigapColors.emerald,
        tint: dark ? SigapColors.emeraldDarkSoft : SigapColors.emeraldSoft,
        onTap: _openEvacuation,
      ),
      if (widget.guestMode)
        _CivicServiceItem(
          index: '05',
          title: 'Kontak Darurat',
          subtitle: 'Nomor penting 112',
          icon: Icons.phone_in_talk_outlined,
          accent: SigapColors.accentOf(context),
          tint: SigapColors.tintOf(context),
          onTap: () => Navigator.of(context).pushNamed('/emergency-contacts'),
        ),
    ];

    final rows = <Widget>[];
    for (int i = 0; i < services.length; i += 2) {
      final first = services[i];
      final second = i + 1 < services.length ? services[i + 1] : null;
      if (i > 0) rows.add(const SizedBox(height: 10));
      rows.add(
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Expanded(child: _CivicServiceCard(item: first)),
              const SizedBox(width: 10),
              Expanded(
                child: second != null
                    ? _CivicServiceCard(item: second)
                    : const SizedBox.shrink(),
              ),
            ],
          ),
        ),
      );
    }

    return Column(children: rows);
  }

  Widget _latestNewsSection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (_newsFromCache)
          const Padding(
            padding: EdgeInsets.only(bottom: 8),
            child: Text(
              'Offline · menampilkan berita yang tersimpan sebelumnya',
              style: TextStyle(fontSize: 11, color: Color(0xFF765500)),
            ),
          ),
        if (_isLoadingNews && _latestArticles.isEmpty)
          const NewsFeedStatus(
            icon: Icons.sync,
            message: 'Memuat berita terkini…',
            showProgress: true,
          )
        else if (_newsError != null)
          NewsFeedStatus(
            icon: Icons.wifi_off,
            message: 'Berita tidak dapat dimuat. Periksa koneksi.',
            actionLabel: 'Coba lagi',
            onAction: _loadLatestNews,
          )
        else if (_latestArticles.isEmpty)
          NewsFeedEmptyState(
            message: 'Belum ada berita terkini dengan atribusi sumber.',
            actionLabel: 'Muat ulang',
            onAction: _loadLatestNews,
          )
        else
          ..._latestArticles
              .take(3)
              .map(
                (article) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _HomeNewsCard(
                    article: article,
                    onTap: () => _openArticle(article),
                  ),
                ),
              ),
      ],
    );
  }

  Widget _bottomNavigation() {
    return AppBottomNavigation(
      selected: AppDestination.home,
      onSelect: (destination) {
        AppDestinationNavigator.select(
          context,
          selected: AppDestination.home,
          destination: destination,
          pages: {
            AppDestination.map: () => RiskMapPage(guestMode: widget.guestMode),
            AppDestination.profile: () => const ProfilePage(),
            AppDestination.sos: () => const SosActivationPage(),
            AppDestination.notifications: () => const NotificationPage(),
          },
          guestPage: widget.guestMode ? _guestPage : null,
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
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
                    Image.asset(
                      dark
                          ? 'assets/images/logo_dark.png'
                          : 'assets/images/logo.png',
                      width: 102,
                      height: 30,
                      fit: BoxFit.contain,
                      errorBuilder: (_, _, _) => Image.asset(
                        'assets/images/logo_sigap_putih_transparan.png',
                        width: 102,
                        height: 30,
                        fit: BoxFit.contain,
                      ),
                    ),
                    const Spacer(),
                    _currentLocationButton(),
                    const SizedBox(width: 6),
                    const SigapThemeToggleButton(),
                  ],
                ),
              ),
              Expanded(
                child: RefreshIndicator(
                  color: SigapColors.sigap,
                  onRefresh: _refreshHome,
                  child: SingleChildScrollView(
                    key: const PageStorageKey('home-scroll'),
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
                        _editorialHeader(),
                        _roleDashboardShortcut(),
                        if (widget.guestMode) ...[
                          const SizedBox(height: 12),
                          _noticeBanner(
                            icon: Icons.info_outline_rounded,
                            message:
                                'Mode tamu: informasi publik dapat dibuka tanpa akun. Masuk untuk memakai SOS dan mengirim laporan.',
                            accentColor: SigapColors.accentOf(context),
                            backgroundColor: SigapColors.surfaceOf(context),
                          ),
                        ],
                        if (widget.offlineMode) ...[
                          const SizedBox(height: 12),
                          _noticeBanner(
                            icon: Icons.wifi_off_rounded,
                            message:
                                'Mode offline: menampilkan data terakhir yang tersimpan. SOS/laporan belum terkirim sampai server mengonfirmasi.',
                            accentColor: SigapColors.amber,
                            backgroundColor: dark
                                ? SigapColors.amberDarkSoft
                                : SigapColors.amberSoft,
                            trailing: IconButton(
                              onPressed: widget.onRetryConnection,
                              tooltip: 'Coba sambungkan kembali',
                              visualDensity: VisualDensity.compact,
                              icon: Icon(
                                Icons.refresh_rounded,
                                color: SigapColors.inkOf(context),
                                size: 19,
                              ),
                            ),
                          ),
                        ],
                        const SizedBox(height: 14),
                        _warningBanner(),
                        if (_currentLocation != null) ...[
                          const SizedBox(height: 14),
                          _nearbyEvacuationCard(),
                        ],
                        const SizedBox(height: 18),
                        _sectionHeader(index: '01', title: 'Layanan Utama'),
                        const SizedBox(height: 10),
                        _servicesGrid(),
                        const SizedBox(height: 18),
                        _sectionHeader(
                          index: '02',
                          title: 'Berita Terkini',
                          actionLabel: 'Lihat Semua',
                          onAction: () =>
                              _openNews(category: NewsCategory.latest),
                        ),
                        const SizedBox(height: 10),
                        _latestNewsSection(),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
      bottomNavigationBar: _bottomNavigation(),
    );
  }
}

class _CivicServiceItem {
  const _CivicServiceItem({
    required this.index,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.accent,
    required this.tint,
    required this.onTap,
  });

  final String index;
  final String title;
  final String subtitle;
  final IconData icon;
  final Color accent;
  final Color tint;
  final VoidCallback onTap;
}

class _CivicServiceCard extends StatelessWidget {
  const _CivicServiceCard({required this.item});

  final _CivicServiceItem item;

  @override
  Widget build(BuildContext context) {
    return SigapCivicCard(
      onTap: item.onTap,
      borderRadius: 12,
      padding: const EdgeInsets.all(13),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: item.tint,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(item.icon, color: item.accent, size: 19),
              ),
              const Spacer(),
              Text(
                item.index,
                style: TextStyle(
                  fontSize: 10.5,
                  fontWeight: FontWeight.w700,
                  color: SigapColors.mutedOf(context),
                  fontFeatures: const [FontFeature.tabularFigures()],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            item.title,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w700,
              height: 1.22,
              letterSpacing: -0.2,
              color: SigapColors.inkOf(context),
            ),
          ),
          const SizedBox(height: 3),
          Row(
            children: [
              Expanded(
                child: Text(
                  item.subtitle,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 11,
                    color: SigapColors.mutedOf(context),
                  ),
                ),
              ),
              Icon(
                Icons.arrow_forward_rounded,
                size: 13,
                color: item.accent,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _HomeNewsCard extends StatelessWidget {
  const _HomeNewsCard({required this.article, required this.onTap});

  final NewsArticle article;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return SigapCivicCard(
      onTap: onTap,
      borderRadius: 12,
      padding: const EdgeInsets.all(11),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: article.imageUrl == null || article.imageUrl!.isEmpty
                ? Container(
                    width: 84,
                    height: 68,
                    color: SigapColors.blush,
                    child: const Icon(
                      Icons.newspaper_outlined,
                      color: SigapColors.sigapDark,
                    ),
                  )
                : Image.network(
                    article.imageUrl!,
                    width: 84,
                    height: 68,
                    fit: BoxFit.cover,
                    errorBuilder: (context, error, stackTrace) => Container(
                      width: 84,
                      height: 68,
                      color: SigapColors.blush,
                      child: const Icon(
                        Icons.broken_image_outlined,
                        color: SigapColors.muted,
                      ),
                    ),
                  ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  (article.isSimulation ? 'SIMULASI' : article.category)
                      .toUpperCase(),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 9.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.6,
                    color: SigapColors.accentOf(context),
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  article.title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 12.5,
                    height: 1.32,
                    fontWeight: FontWeight.w700,
                    letterSpacing: -0.15,
                    color: SigapColors.inkOf(context),
                  ),
                ),
                const SizedBox(height: 5),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        article.formattedDate,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 10.5,
                          color: SigapColors.mutedOf(context),
                        ),
                      ),
                    ),
                    Icon(
                      Icons.chevron_right_rounded,
                      color: SigapColors.mutedOf(context),
                      size: 18,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
