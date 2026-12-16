import 'dart:async';
import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../guest_access_page.dart';
import '../notifications/notification_page.dart';
import '../profile/location_service.dart';
import '../profile/profile_page.dart';
import '../sos/sos_activation_page.dart';
import '../theme/sigap_theme.dart';
import '../widgets/app_bottom_navigation.dart';
import '../widgets/app_navigation.dart';
import 'inarisk_layer_service.dart';
import 'irbi_map_service.dart';
import 'location_analysis_service.dart';
import 'risk_map_controller.dart';
import 'risk_map_models.dart';
import 'risk_map_service.dart';
import 'widgets/risk_map_filter_sheet.dart';
import 'widgets/risk_map_legend.dart';
import 'widgets/risk_map_map_view.dart';
import 'widgets/risk_map_mode_selector.dart';
import 'widgets/risk_map_top_bar.dart';

class RiskMapPage extends StatefulWidget {
  const RiskMapPage({
    this.guestMode = false,
    this.riskMapService,
    this.irbiMapService,
    this.inaRiskLayerService,
    this.locationService,
    this.locationAnalysisService,
    super.key,
  });

  final bool guestMode;
  final RiskMapService? riskMapService;
  final IrbiMapService? irbiMapService;
  final InaRiskLayerService? inaRiskLayerService;
  final LocationService? locationService;
  final LocationAnalysisService? locationAnalysisService;

  @override
  State<RiskMapPage> createState() => _RiskMapPageState();
}

class _RiskMapPageState extends State<RiskMapPage> {
  /// Horizontal inset shared by every floating map control, so the location
  /// button and the legend always align on the same right edge.
  static const double _mapInset = 16;

  /// Vertical gap between the legend and the location button.
  static const double _legendGap = 12;

  /// Diameter of the floating location button.
  static const double _locationButtonExtent = 52;

  /// Share of the viewport the legend may use before it scrolls internally.
  static const double _legendMaxHeightFactor = 0.27;

  late final RiskMapController _controller;
  late final LocationService _locationService =
      widget.locationService ?? LocationService();
  late final LocationAnalysisService _locationAnalysisService =
      widget.locationAnalysisService ?? LocationAnalysisService();

  bool _isAnalyzingLocation = false;
  String? _locationError;
  LocationAnalysisResult? _locationResult;
  bool _isSheetModalOpen = false;

  @override
  void initState() {
    super.initState();
    _controller = RiskMapController(
      catalogService: widget.riskMapService ?? RiskMapService(),
      irbiService: widget.irbiMapService ?? IrbiMapService(),
      inaRiskService: widget.inaRiskLayerService ?? InaRiskLayerService(),
    );
    _controller.onInaRiskLoadFailed = _showInaRiskLoadError;
    _controller.addListener(_onMapStateChanged);
    _controller.initialize();
  }

  void _onMapStateChanged() {
    if (!mounted) return;

    if (_controller.sheetOpen && !_isSheetModalOpen) {
      _isSheetModalOpen = true;
      unawaited(
        showRiskMapFilterSheet(
          context: context,
          controller: _controller,
        ).whenComplete(() {
          _isSheetModalOpen = false;
        }),
      );
    }

    setState(() {});
  }

  Future<void> _analyzeCurrentLocation() async {
    if (_isAnalyzingLocation) return;
    setState(() {
      _isAnalyzingLocation = true;
      _locationError = null;
    });

    try {
      final location = await _locationService.getCurrentLocation();
      if (!mounted) return;
      _controller.showUserLocation(location);

      final result = await _locationAnalysisService.analyze(location);
      if (!mounted) return;
      setState(() => _locationResult = result);
    } on LocationServiceException catch (error) {
      if (!mounted) return;
      final message = switch (error.code) {
        'permissionDeniedForever' =>
          'Izin lokasi ditolak permanen. Aktifkan izin lokasi SIGAP BENCANA melalui Pengaturan aplikasi, lalu coba lagi.',
        'permissionDenied' =>
          'Izin lokasi tidak diberikan. Izinkan lokasi saat memakai fitur ini, lalu coba lagi. Jika dialog tidak muncul, aktifkan izin melalui Pengaturan aplikasi.',
        'locationDisabled' || 'locationUnavailable' =>
          'Lokasi perangkat belum tersedia. Aktifkan GPS atau layanan lokasi, lalu coba lagi.',
        _ => error.message,
      };
      setState(() => _locationError = message);
      _showLocationErrorSnackBar(message);
    } on LocationAnalysisException catch (error) {
      if (!mounted) return;
      setState(() => _locationError = error.message);
      _showLocationErrorSnackBar(error.message);
    } finally {
      if (mounted) setState(() => _isAnalyzingLocation = false);
    }
  }

  void _showLocationErrorSnackBar(String message) {
    final messenger = ScaffoldMessenger.of(context);
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          behavior: SnackBarBehavior.floating,
          action: SnackBarAction(
            label: 'Coba lagi',
            onPressed: _analyzeCurrentLocation,
          ),
        ),
      );
  }

  void _openLocationAnalysisSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxHeight: MediaQuery.sizeOf(context).height * 0.65,
            ),
            child: SingleChildScrollView(
              child: _locationAnalysisCard(inModal: true),
            ),
          ),
        ),
      ),
    );
  }

  void _selectDestination(BuildContext context, AppDestination destination) {
    AppDestinationNavigator.select(
      context,
      selected: AppDestination.map,
      destination: destination,
      pages: {
        AppDestination.profile: () => const ProfilePage(),
        AppDestination.sos: () => const SosActivationPage(),
        AppDestination.notifications: () => const NotificationPage(),
      },
      guestPage: widget.guestMode ? _guestPage : null,
    );
  }

  Widget? _guestPage(AppDestination destination) {
    final (title, description, icon) = switch (destination) {
      AppDestination.sos => (
        'SOS',
        'Login diperlukan untuk mengirim permintaan SOS dan melihat status akun. Kontak darurat tetap dapat dibuka sebagai guest.',
        Icons.sos,
      ),
      AppDestination.notifications => (
        'Notifikasi',
        'Notifikasi laporan dan SOS hanya dapat dilihat oleh pemilik akun.',
        Icons.notifications_outlined,
      ),
      AppDestination.profile => (
        'Profil',
        'Data pribadi, lokasi tersimpan, serta preferensi akun memerlukan login.',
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

  void _showInaRiskLoadError() {
    if (!mounted || _controller.mode != RiskMapMode.inaRisk) return;
    final messenger = ScaffoldMessenger.of(context);
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: const Text(
            'Layer InaRISK spasial gagal dimuat. Basemap tetap tersedia.',
          ),
          duration: const Duration(seconds: 5),
          behavior: SnackBarBehavior.floating,
          margin: EdgeInsets.fromLTRB(
            16,
            0,
            16,
            MediaQuery.sizeOf(context).height * 0.30,
          ),
          action: SnackBarAction(
            label: 'Coba lagi',
            onPressed: _controller.retryInaRisk,
          ),
        ),
      );
  }

  @override
  void dispose() {
    _controller.removeListener(_onMapStateChanged);
    _controller.onInaRiskLoadFailed = null;
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final mapReady = _controller.mapReady;

    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      extendBody: true,
      body: Theme(
        data: SigapTheme.light,
        child: SafeArea(
          bottom: false,
          child: Stack(
            children: [
              // The map stays full-bleed underneath the floating chrome & dock.
              Positioned.fill(child: RiskMapMapView(controller: _controller)),
              if (!mapReady)
                const Positioned.fill(
                  child: AbsorbPointer(child: _RiskMapSkeleton()),
                ),
              if (mapReady)
                Positioned.fill(
                  child: Padding(
                    padding: EdgeInsets.fromLTRB(
                      _mapInset,
                      12,
                      _mapInset,
                      AppBottomNavigation.overlayHeight(context) + 4,
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        RiskMapTopBar(onOpenSettings: _controller.openSheet),
                        const SizedBox(height: 8),
                        RiskMapModeSelector(
                          mode: _controller.mode,
                          irbiLabel: 'IRBI ${_controller.irbiYear}',
                          onSelect: _controller.selectMode,
                        ),
                        // Taking the remaining height here is what guarantees the
                        // bottom block can never collide with the top chrome: the
                        // layout measures the free space instead of guessing from
                        // the viewport height. Empty space stays hit-transparent,
                        // so the map keeps receiving gestures.
                        Expanded(
                          child: LayoutBuilder(
                            builder: (context, constraints) => Align(
                              alignment: Alignment.bottomCenter,
                              child: SizedBox(
                                width: double.infinity,
                                child: _buildBottomBlock(
                                  context,
                                  constraints.maxHeight,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
      bottomNavigationBar: AppBottomNavigation(
        selected: AppDestination.map,
        onSelect: (destination) => _selectDestination(context, destination),
      ),
    );
  }

  /// The location action and legend are rendered in one bottom-up block. The
  /// button is a sibling placed directly above the legend, so it is always glued
  /// to the legend's top edge and shares its horizontal bounds at any width.
  /// Both panels flex inside the space measured by the layout, which makes an
  /// overlap with the top chrome structurally impossible.
  Widget _buildBottomBlock(BuildContext context, double availableHeight) {
    final hasLocationPill = _locationResult != null;

    // Space left for panels once the button row is accounted for. Never
    // negative, so the layout degrades by scrolling instead of overflowing.
    const buttonBlock = _locationButtonExtent + _legendGap;
    final panelSpace = math.max(0.0, availableHeight - buttonBlock);

    // Keep the design-locked ceiling (27% of the viewport) but never ask for
    // more than the space that actually exists under the top chrome.
    final legendCeiling = math.min(
      MediaQuery.sizeOf(context).height * _legendMaxHeightFactor,
      panelSpace,
    );

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: _legendGap),
          child: SizedBox(
            height: _locationButtonExtent,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                if (hasLocationPill) ...[
                  Flexible(
                    child: Align(
                      alignment: Alignment.centerLeft,
                      child: _locationSummaryPill(),
                    ),
                  ),
                  const SizedBox(width: 10),
                ],
                _locationButton(),
              ],
            ),
          ),
        ),
        Flexible(
          flex: 1,
          child: ConstrainedBox(
            constraints: BoxConstraints(maxHeight: legendCeiling),
            child: RiskMapLegend(controller: _controller),
          ),
        ),
      ],
    );
  }

  Widget _locationSummaryPill() {
    final result = _locationResult;
    final label = result?.district ?? result?.province ?? 'Info lokasi saya';

    return Semantics(
      button: true,
      label: 'Lihat analisis lokasi $label',
      child: Material(
        color: Colors.white,
        elevation: 3,
        borderRadius: BorderRadius.circular(999),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: _openLocationAnalysisSheet,
          child: Container(
            height: 44,
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 8,
                  height: 8,
                  decoration: const BoxDecoration(
                    color: Color(0xFF1686E8),
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 7),
                Flexible(
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF111827),
                    ),
                  ),
                ),
                const SizedBox(width: 4),
                const Icon(
                  Icons.info_outline_rounded,
                  size: 15,
                  color: Color(0xFF555555),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _locationButton() {
    return Material(
      color: Colors.white,
      shape: const CircleBorder(),
      elevation: 3,
      child: SizedBox(
        width: _locationButtonExtent,
        height: _locationButtonExtent,
        child: IconButton(
          onPressed: _isAnalyzingLocation ? null : _analyzeCurrentLocation,
          tooltip: 'Gunakan lokasi saya',
          icon: _isAnalyzingLocation
              ? const SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(strokeWidth: 2.5),
                )
              : const Icon(Icons.my_location, color: Color(0xFFD2002F)),
        ),
      ),
    );
  }

  Widget _locationAnalysisCard({bool inModal = false}) {
    final result = _locationResult;
    return Theme(
      data: SigapTheme.light,
      child: Material(
      color: Colors.white,
      elevation: 4,
      borderRadius: BorderRadius.circular(14),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Analisis lokasi saya',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
                  ),
                ),
                IconButton(
                  visualDensity: VisualDensity.compact,
                  onPressed: () {
                    if (inModal) {
                      Navigator.of(context).pop();
                      return;
                    }
                    setState(() {
                      _locationError = null;
                      _locationResult = null;
                    });
                  },
                  tooltip: 'Tutup hasil',
                  icon: const Icon(Icons.close, size: 20),
                ),
              ],
            ),
            if (_locationError case final error?) ...[
              Text(error, style: const TextStyle(color: Color(0xFFB00020))),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  onPressed: _isAnalyzingLocation
                      ? null
                      : _analyzeCurrentLocation,
                  icon: const Icon(Icons.refresh),
                  label: const Text('Coba lagi'),
                ),
              ),
            ] else if (result != null) ...[
              if (result.administrativeStatus == 'matched') ...[
                _resultLine(
                  'Kabupaten/kota',
                  result.district ?? 'Tidak tersedia',
                ),
                _resultLine('Provinsi', result.province ?? 'Tidak tersedia'),
              ] else
                Text(_administrativeStatusMessage(result.administrativeStatus)),
              const SizedBox(height: 4),
              if (result.irbiStatus == 'available' && result.score != null)
                _resultLine(
                  'Indeks IRBI ${result.year ?? ''}',
                  '${result.score!.toStringAsFixed(2)} (${_riskClassLabel(result.riskClass)})',
                )
              else
                Text(
                  'Data indeks IRBI ${result.year ?? ''} tidak tersedia untuk wilayah ini.',
                ),
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(
                  _warningStatusMessage(result),
                  style: TextStyle(
                    color: result.warningStatus == 'unavailable'
                        ? const Color(0xFF8A4B08)
                        : Colors.black87,
                  ),
                ),
              ),
              if (result.warningStatus == 'available' &&
                  result.unstructuredWarningCount > 0)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(
                    '${result.unstructuredWarningCount} peringatan aktif belum memiliki kode wilayah terstruktur dan tidak dicocokkan.',
                    style: const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                ),
              for (final warning in result.warnings)
                _locationWarningCard(warning),
              const Padding(
                padding: EdgeInsets.only(top: 8),
                child: Text(
                  'IRBI adalah indeks kabupaten/kota, bukan nilai risiko pada titik GPS. Analisis raster InaRISK pada titik ini belum tersedia.',
                  style: TextStyle(fontSize: 11, color: Colors.black54),
                ),
              ),
            ],
          ],
        ),
      ),
      ),
    );
  }

  Widget _resultLine(String label, String value) => Padding(
    padding: const EdgeInsets.only(top: 3),
    child: Text.rich(
      TextSpan(
        children: [
          TextSpan(
            text: '$label: ',
            style: const TextStyle(fontWeight: FontWeight.w600),
          ),
          TextSpan(text: value),
        ],
      ),
    ),
  );

  Widget _locationWarningCard(LocationWarning warning) {
    final regions = warning.affectedDistricts.join(' · ');
    final startsAt = _formatWarningTime(warning.startsAt);
    final expiresAt = _formatWarningTime(warning.expiresAt);
    final sourcePublishedAt = warning.sourcePublishedAt == null
        ? ''
        : ' · Diterbitkan ${_formatWarningTime(warning.sourcePublishedAt)}';

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(top: 8),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF7F7),
        border: Border.all(color: const Color(0xFFFFCDD2)),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            warning.title,
            style: const TextStyle(fontWeight: FontWeight.w600),
          ),
          if (warning.disasterType != null || warning.urgency != null)
            Text(
              [
                if (warning.disasterType != null) warning.disasterType!,
                if (warning.urgency != null) 'Urgensi: ${warning.urgency}',
              ].join(' · '),
            ),
          if (regions.isNotEmpty) Text('Wilayah terdampak: $regions'),
          Text('Berlaku: $startsAt – $expiresAt'),
          Text(
            'Sumber: ${warning.source ?? 'Tidak tersedia'}$sourcePublishedAt',
          ),
          const Text(
            'Cocok berdasarkan kode kabupaten/kota yang sama.',
            style: TextStyle(fontSize: 11, color: Colors.black54),
          ),
        ],
      ),
    );
  }

  String _formatWarningTime(String? value) {
    if (value == null) return 'Tidak dicantumkan';
    final parsed = DateTime.tryParse(value);
    if (parsed == null) return 'Tidak dicantumkan';
    final local = parsed.toLocal();
    String twoDigit(int number) => number.toString().padLeft(2, '0');
    return '${twoDigit(local.day)}/${twoDigit(local.month)}/${local.year} ${twoDigit(local.hour)}:${twoDigit(local.minute)}';
  }

  String _warningStatusMessage(LocationAnalysisResult result) {
    return switch (result.warningStatus) {
      'available' when result.warnings.isNotEmpty =>
        'Peringatan resmi aktif untuk wilayah ini:',
      'available' when result.warningReason == 'no_active_warnings' =>
        'Tidak ada peringatan resmi aktif saat ini.',
      'available' =>
        'Tidak ada peringatan aktif yang cocok dengan wilayah ini.',
      'location_unavailable' => 'Wilayah administratif belum dapat dipastikan, jadi peringatan tidak dapat dicocokkan.',
      'not_evaluated' =>
        'Peringatan tidak dianalisis karena koordinat tidak valid.',
      'unavailable'
          when result.warningReason ==
              'structured_affected_area_codes_unavailable' =>
        'Peringatan aktif belum memiliki wilayah terstruktur untuk dicocokkan.',
      _ => 'Data peringatan berdasarkan lokasi sedang tidak tersedia.',
    };
  }

  String _administrativeStatusMessage(String status) => switch (status) {
    'not_found' => 'Koordinat tidak cocok dengan batas administratif yang tersedia. Ini bukan pernyataan bahwa lokasi aman.',
    'ambiguous' => 'Koordinat berada pada batas beberapa wilayah; wilayah tidak dapat dipastikan.',
    _ => 'Data batas administratif belum dapat dimuat.',
  };

  String _riskClassLabel(String? riskClass) => switch (riskClass) {
    'rendah' => 'Rendah',
    'sedang' => 'Sedang',
    'tinggi' => 'Tinggi',
    _ => 'Kategori tidak tersedia',
  };
}

class _RiskMapSkeleton extends StatelessWidget {
  const _RiskMapSkeleton();

  @override
  Widget build(BuildContext context) {
    return ColoredBox(
      color: const Color(0xFFE8E7E5),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(
              width: 28,
              height: 28,
              child: CircularProgressIndicator(
                strokeWidth: 2.6,
                color: Color(0xFFD2002F),
              ),
            ),
            const SizedBox(height: 14),
            const Text(
              'Menyiapkan peta...',
              style: TextStyle(
                fontSize: 13,
                color: Color(0xFF5F6368),
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
