import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../profile/profile_local_data.dart';
import '../profile/profile_page.dart';
import '../profile/profile_tools_pages.dart';
import '../risk_map/risk_map_page.dart';
import '../sos/sos_status_page.dart';
import '../sos/sos_activation_page.dart';
import '../warnings/disaster_warning.dart';
import '../warnings/warning_detail_page.dart';
import '../warnings/warning_service.dart';
import '../theme/sigap_theme.dart';
import '../widgets/app_bottom_navigation.dart';
import '../widgets/app_navigation.dart';
import '../widgets/app_status_widgets.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'notification_item.dart';
import 'notification_service.dart';

class NotificationPage extends StatefulWidget {
  const NotificationPage({
    super.key,
    this.notificationService,
    this.warningService,
  });

  final NotificationService? notificationService;
  final WarningService? warningService;

  @override
  State<NotificationPage> createState() => _NotificationPageState();
}

class _NotificationPageState extends State<NotificationPage> {
  static const List<String> _filters = [
    'Semua',
    'Peringatan',
    'Informasi',
    'Aktivitas',
  ];

  List<NotificationItem> _allItems = [];
  List<NotificationItem> _items = [];
  List<DisasterWarning> _officialWarnings = [];
  String _selectedFilter = 'Semua';
  String? _error;
  bool _isLoading = true;
  bool _isOfflineCache = false;
  int _loadVersion = 0;
  Map<String, bool> _notificationPreferences = {
    ...ProfileLocalData.defaultNotificationPreferences,
  };

  @override
  void initState() {
    super.initState();
    _loadNotifications();
  }

  Future<void> _loadNotifications() async {
    final loadVersion = ++_loadVersion;
    final notificationService =
        widget.notificationService ?? NotificationService();
    final warningService = widget.warningService ?? WarningService();
    final includeWarnings =
        _selectedFilter == 'Semua' || _selectedFilter == 'Peringatan';

    if (_allItems.isEmpty && _officialWarnings.isEmpty) {
      final cachedPrefs = await ProfileLocalData.readNotificationPreferences();
      final cachedItems = await notificationService.fetchCachedNotifications();
      final cachedWarnings = includeWarnings
          ? (await warningService.fetchCachedActiveWarnings())
              .where((warning) => warning.isOfficialWarning)
              .toList()
          : const <DisasterWarning>[];

      if (!mounted || loadVersion != _loadVersion) return;

      if (cachedItems != null || cachedWarnings.isNotEmpty) {
        final prefFiltered = (cachedItems ?? const <NotificationItem>[])
            .where((item) => cachedPrefs[item.type] ?? true)
            .toList();
        setState(() {
          _notificationPreferences = cachedPrefs;
          _allItems = prefFiltered;
          _items = _filterItems(prefFiltered);
          _officialWarnings = cachedWarnings;
          _isOfflineCache = cachedItems != null;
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
      final prefsFuture = ProfileLocalData.readNotificationPreferences();
      final itemsFuture = notificationService.fetchNotifications();
      final warningsFuture = includeWarnings
          ? warningService
              .fetchActiveWarnings()
              .then(
                (items) => items
                    .where((warning) => warning.isOfficialWarning)
                    .toList(),
              )
              .catchError((_) => <DisasterWarning>[])
          : Future.value(<DisasterWarning>[]);

      final results = await Future.wait<Object>([
        prefsFuture,
        itemsFuture,
        warningsFuture,
      ]);

      final preferences = results[0] as Map<String, bool>;
      final items = results[1] as List<NotificationItem>;
      final officialWarnings = results[2] as List<DisasterWarning>;
      final preferenceFilteredItems = items
          .where((item) => preferences[item.type] ?? true)
          .toList();
      final visibleItems = _filterItems(preferenceFilteredItems);

      if (!mounted) return;
      if (loadVersion != _loadVersion) return;
      setState(() {
        _notificationPreferences = preferences;
        _allItems = preferenceFilteredItems;
        _items = visibleItems;
        _officialWarnings = officialWarnings;
        _isOfflineCache = notificationService.lastReadFromCache;
        _isLoading = false;
        _error = null;
      });
    } on NotificationSessionExpired {
      if (mounted && loadVersion == _loadVersion) {
        Navigator.of(context).pushNamedAndRemoveUntil('/welcome', (_) => false);
      }
    } on NotificationServiceException catch (error) {
      if (!mounted) return;
      if (loadVersion != _loadVersion) return;
      if (_allItems.isEmpty && _officialWarnings.isEmpty) {
        setState(() {
          _error = error.message;
          _allItems = [];
          _items = [];
          _officialWarnings = [];
          _isOfflineCache = false;
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _selectFilter(String filter) async {
    if (_selectedFilter == filter) return;
    setState(() {
      _selectedFilter = filter;
      _items = _filterItems(_allItems);
      if (filter != 'Semua' && filter != 'Peringatan') {
        _officialWarnings = [];
      }
    });
    await _loadNotifications();
  }

  List<NotificationItem> _filterItems(List<NotificationItem> items) {
    if (_selectedFilter == 'Semua') return items;
    return items.where((item) => item.type == _selectedFilter).toList();
  }

  Future<void> _openNotification(NotificationItem item) async {
    if (item.relatedType == 'sos_request' && item.relatedId != null) {
      if (!item.isRead) {
        unawaited(_markReadInBackground(item));
      }
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (_) => SosStatusPage(
            sosRequestId: item.relatedId!,
            initialRequest: item.relatedSosRequest,
          ),
        ),
      );
      return;
    }

    if (!item.isRead) {
      try {
        final updated =
            await (widget.notificationService ?? NotificationService())
                .markRead(item.id);
        if (!mounted) return;
        setState(() {
          _allItems = _allItems
              .map((current) => current.id == updated.id ? updated : current)
              .toList();
          _items = _items
              .map((current) => current.id == updated.id ? updated : current)
              .toList();
        });
      } on NotificationSessionExpired {
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
        return;
      } on NotificationServiceException catch (error) {
        if (!mounted) return;
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }

    if (!mounted) return;
    final style = _styleFor(item.type);
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: SigapColors.surfaceOf(context),
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: SigapColors.lineOf(sheetContext),
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  SigapStatusBadge(
                    label: _displayType(item.type).toUpperCase(),
                    icon: style.$1,
                    backgroundColor: style.$3,
                    foregroundColor: style.$2,
                  ),
                  const Spacer(),
                  Text(
                    _timeLabel(item.createdAt),
                    style: TextStyle(
                      color: SigapColors.mutedOf(sheetContext),
                      fontSize: 11.5,
                      fontWeight: FontWeight.w500,
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Text(
                item.title,
                style: TextStyle(
                  fontSize: 17.5,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.25,
                  color: SigapColors.inkOf(sheetContext),
                  height: 1.28,
                ),
              ),
              const SizedBox(height: 12),
              Divider(height: 1, color: SigapColors.borderOf(sheetContext)),
              const SizedBox(height: 12),
              Text(
                item.message,
                style: TextStyle(
                  fontSize: 13.5,
                  color: SigapColors.slateOf(sheetContext),
                  height: 1.55,
                ),
              ),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.of(sheetContext).pop(),
                  style: FilledButton.styleFrom(
                    backgroundColor: SigapColors.sigap,
                    foregroundColor: Colors.white,
                    minimumSize: const Size(double.infinity, 46),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    textStyle: const TextStyle(
                      fontFamily: SigapTheme.fontFamily,
                      fontSize: 13.5,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  child: const Text('Tutup'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _markReadInBackground(NotificationItem item) async {
    try {
      final updated =
          await (widget.notificationService ?? NotificationService()).markRead(
            item.id,
          );
      if (!mounted) return;
      setState(() {
        _allItems = _allItems
            .map((current) => current.id == updated.id ? updated : current)
            .toList();
        _items = _items
            .map((current) => current.id == updated.id ? updated : current)
            .toList();
      });
    } on NotificationServiceException {
      // Opening SOS status is independent of the read receipt request.
    } on NotificationSessionExpired {
      // The SOS detail request will handle an expired session.
    }
  }

  Future<void> _openSettings() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => const NotificationPreferencesPage(),
      ),
    );
    if (mounted) await _loadNotifications();
  }

  void _selectDestination(AppDestination destination) {
    AppDestinationNavigator.select(
      context,
      selected: AppDestination.notifications,
      destination: destination,
      pages: {
        AppDestination.map: () => const RiskMapPage(),
        AppDestination.profile: () => const ProfilePage(),
        AppDestination.sos: () => const SosActivationPage(),
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final unreadCount = _allItems.where((item) => !item.isRead).length;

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
                          '00 · PUSAT NOTIFIKASI',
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
                          'Notifikasi',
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
                    if (unreadCount > 0) ...[
                      SigapStatusBadge(
                        label: '$unreadCount BARU',
                        backgroundColor: SigapColors.tintOf(context),
                        foregroundColor: SigapColors.accentDarkOf(context),
                        borderColor: SigapColors.lineOf(context),
                      ),
                      const SizedBox(width: 6),
                    ],
                    const SigapThemeToggleButton(),
                    const SizedBox(width: 6),
                    IconButton(
                      onPressed: _openSettings,
                      tooltip: 'Pengaturan notifikasi',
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
              SizedBox(
                height: 54,
                child: ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
                  scrollDirection: Axis.horizontal,
                  itemCount: _filters.length,
                  separatorBuilder: (_, index) => const SizedBox(width: 8),
                  itemBuilder: (context, index) {
                    final filter = _filters[index];
                    final selected = filter == _selectedFilter;
                    return ChoiceChip(
                      label: Text(filter),
                      selected: selected,
                      onSelected: (_) => _selectFilter(filter),
                      selectedColor: SigapColors.sigap,
                      backgroundColor: SigapColors.surfaceOf(context),
                      surfaceTintColor: Colors.transparent,
                      labelStyle: TextStyle(
                        fontFamily: SigapTheme.fontFamily,
                        color: selected
                            ? Colors.white
                            : SigapColors.inkOf(context),
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                        side: BorderSide(
                          color: selected
                              ? SigapColors.sigap
                              : SigapColors.borderOf(context),
                        ),
                      ),
                      showCheckmark: false,
                      visualDensity: VisualDensity.compact,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 4,
                      ),
                    );
                  },
                ),
              ),
              if (_isOfflineCache)
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 2, 16, 8),
                  child: Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color: SigapColors.amberSoft,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: SigapColors.amber.withValues(alpha: 0.35),
                      ),
                    ),
                    child: const Row(
                      children: [
                        Icon(
                          Icons.cloud_off_rounded,
                          size: 15,
                          color: SigapColors.amber,
                        ),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Mode offline · menampilkan notifikasi yang tersimpan',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w500,
                              color: Color(0xFF78350F),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              Expanded(child: _content()),
            ],
          ),
        ),
      ),
      bottomNavigationBar: AppBottomNavigation(
        selected: AppDestination.notifications,
        onSelect: _selectDestination,
      ),
    );
  }

  Widget _content() {
    if (_isLoading) {
      return SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: EdgeInsets.fromLTRB(
          16,
          8,
          16,
          AppBottomNavigation.scrollPadding(context),
        ),
        child: AppSkeletonList(rows: 4),
      );
    }
    if (_error != null) {
      return Center(
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            20,
            16,
            20,
            AppBottomNavigation.scrollPadding(context),
          ),
          child: SigapCivicCard(
            padding: const EdgeInsets.all(22),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 52,
                  height: 52,
                  decoration: BoxDecoration(
                    color: SigapColors.tintOf(context),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: SigapColors.borderOf(context)),
                  ),
                  child: Icon(
                    Icons.cloud_off_rounded,
                    size: 26,
                    color: SigapColors.accentOf(context),
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  'Gagal memuat notifikasi',
                  style: TextStyle(
                    fontSize: 15.5,
                    fontWeight: FontWeight.w700,
                    color: SigapColors.inkOf(context),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  _error!,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 12.5,
                    color: SigapColors.slateOf(context),
                    height: 1.45,
                  ),
                ),
                const SizedBox(height: 16),
                OutlinedButton.icon(
                  onPressed: _loadNotifications,
                  icon: const Icon(Icons.refresh_rounded, size: 18),
                  label: const Text('Coba lagi'),
                ),
              ],
            ),
          ),
        ),
      );
    }
    if (_items.isEmpty) {
      if (_officialWarnings.isNotEmpty) return _notificationList();

      final isPreferenceDisabled =
          _selectedFilter != 'Semua' &&
          _notificationPreferences[_selectedFilter] == false;
      return Center(
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            20,
            16,
            20,
            AppBottomNavigation.scrollPadding(context),
          ),
          child: SigapCivicCard(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 56,
                  height: 56,
                  decoration: BoxDecoration(
                    color: SigapColors.tintOf(context),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: SigapColors.borderOf(context)),
                  ),
                  child: Icon(
                    isPreferenceDisabled
                        ? Icons.notifications_off_outlined
                        : Icons.notifications_none_rounded,
                    size: 28,
                    color: SigapColors.accentOf(context),
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  isPreferenceDisabled
                      ? 'Kategori disembunyikan'
                      : _selectedFilter == 'Semua'
                      ? 'Belum ada notifikasi'
                      : 'Belum ada notifikasi $_selectedFilter',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 15.5,
                    fontWeight: FontWeight.w700,
                    color: SigapColors.inkOf(context),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  isPreferenceDisabled
                      ? 'Aktifkan kategori ini dari pengaturan notifikasi di Profil Saya.'
                      : 'Peringatan dini, informasi resmi, dan pembaruan aktivitas akan muncul di sini.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: SigapColors.slateOf(context),
                    fontSize: 12.5,
                    height: 1.45,
                  ),
                ),
                if (isPreferenceDisabled) ...[
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    onPressed: _openSettings,
                    icon: const Icon(Icons.tune_rounded, size: 18),
                    label: const Text('Buka Pengaturan'),
                  ),
                ],
              ],
            ),
          ),
        ),
      );
    }

    return _notificationList();
  }

  Widget _notificationList() {
    final cards = <Widget>[
      ..._officialWarnings.map(_warningCard),
      ..._items.map(_notificationCard),
    ];

    return RefreshIndicator(
      onRefresh: _loadNotifications,
      color: SigapColors.sigap,
      backgroundColor: SigapColors.surfaceOf(context),
      child: ListView.separated(
        key: const PageStorageKey('notifications-list-scroll'),
        padding: EdgeInsets.fromLTRB(
          16,
          6,
          16,
          AppBottomNavigation.scrollPadding(context),
        ),
        itemCount: cards.length,
        separatorBuilder: (_, index) => const SizedBox(height: 10),
        itemBuilder: (context, index) => cards[index],
      ),
    );
  }

  Widget _warningCard(DisasterWarning warning) {
    final style = _styleFor('Peringatan');
    return _buildCard(
      icon: style.$1,
      accentColor: style.$2,
      softColor: style.$3,
      title: warning.title,
      message:
          'Wilayah: ${warning.affectedArea}\nSumber: ${warning.source} · Berlaku sampai ${warning.formattedExpiresAt}',
      category: 'Peringatan',
      createdAt: warning.publishedAt ?? warning.updatedAt,
      isRead: true,
      isOfficialWarning: true,
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => WarningDetailPage(
            warningId: warning.id,
            initialWarning: warning,
            service: widget.warningService,
          ),
        ),
      ),
    );
  }

  Widget _notificationCard(NotificationItem item) {
    final style = _styleFor(item.type);
    return _buildCard(
      icon: style.$1,
      accentColor: style.$2,
      softColor: style.$3,
      title: item.title,
      message: item.message,
      category: _displayType(item.type),
      createdAt: item.createdAt,
      isRead: item.isRead,
      onTap: () => _openNotification(item),
    );
  }

  Widget _buildCard({
    required IconData icon,
    required Color accentColor,
    required Color softColor,
    required String title,
    required String message,
    required String category,
    required DateTime? createdAt,
    required bool isRead,
    bool isOfficialWarning = false,
    required VoidCallback onTap,
  }) {
    return SigapCivicCard(
      padding: const EdgeInsets.fromLTRB(13, 12, 10, 12),
      borderRadius: 12,
      backgroundColor: isRead
          ? SigapColors.surfaceOf(context)
          : SigapColors.surfaceAltOf(context),
      borderColor: !isRead || isOfficialWarning
          ? SigapColors.lineOf(context)
          : SigapColors.borderOf(context),
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 7,
                  vertical: 2.5,
                ),
                decoration: BoxDecoration(
                  color: softColor,
                  borderRadius: BorderRadius.circular(5),
                ),
                child: Text(
                  isOfficialWarning
                      ? 'PERINGATAN RESMI'
                      : category.toUpperCase(),
                  style: TextStyle(
                    color: accentColor,
                    fontSize: 9.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.45,
                  ),
                ),
              ),
              const Spacer(),
              if (!isRead) ...[
                Container(
                  width: 6.5,
                  height: 6.5,
                  decoration: const BoxDecoration(
                    color: SigapColors.sigap,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 6),
              ],
              Text(
                _timeLabel(createdAt),
                style: TextStyle(
                  color: SigapColors.mutedOf(context),
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                  fontFeatures: const [FontFeature.tabularFigures()],
                ),
              ),
            ],
          ),
          const SizedBox(height: 9),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: softColor,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: accentColor.withValues(alpha: 0.22),
                  ),
                ),
                child: Icon(icon, color: accentColor, size: 19),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: !isRead || isOfficialWarning
                            ? FontWeight.w700
                            : FontWeight.w600,
                        color: SigapColors.inkOf(context),
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      message,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        color: SigapColors.slateOf(context),
                        height: 1.42,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 4),
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Icon(
                  Icons.chevron_right_rounded,
                  size: 18,
                  color: SigapColors.mutedOf(context),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  (IconData, Color, Color) _styleFor(String type) {
    final dark = SigapColors.isDark(context);
    switch (type) {
      case 'Peringatan':
        return (
          Icons.warning_amber_rounded,
          dark ? SigapColors.darkSigapAccent : SigapColors.sigap,
          dark ? SigapColors.darkSurfaceAlt : SigapColors.blush,
        );
      case 'Informasi':
        return (
          Icons.info_outline_rounded,
          dark ? const Color(0xFF60A5FA) : SigapColors.infoBlue,
          dark ? SigapColors.infoBlueDarkSoft : SigapColors.infoBlueSoft,
        );
      case 'Aktivitas':
        return (
          Icons.task_alt_rounded,
          dark ? const Color(0xFF34D399) : SigapColors.emerald,
          dark ? SigapColors.emeraldDarkSoft : SigapColors.emeraldSoft,
        );
      default:
        return (
          Icons.notifications_none_rounded,
          SigapColors.inkOf(context),
          dark ? SigapColors.darkSurfaceAlt : const Color(0xFFF3F4F6),
        );
    }
  }

  String _displayType(String type) =>
      _filters.contains(type) && type != 'Semua' ? type : 'Notifikasi';

  String _timeLabel(DateTime? date) {
    if (date == null) return '';
    final elapsed = DateTime.now().difference(date.toLocal());
    if (elapsed.inMinutes < 1) return 'Baru saja';
    if (elapsed.inHours < 1) return '${elapsed.inMinutes} menit lalu';
    if (elapsed.inDays < 1) return '${elapsed.inHours} jam lalu';
    if (elapsed.inDays < 7) return '${elapsed.inDays} hari lalu';
    return '${date.toLocal().day}/${date.toLocal().month}/${date.toLocal().year}';
  }
}
