import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../config/api_config.dart';
import '../guest_access_page.dart';
import '../notifications/notification_page.dart';
import '../profile/location_service.dart';
import '../profile/profile_page.dart';
import '../sos/sos_activation_page.dart';
import '../widgets/app_bottom_navigation.dart';
import 'risk_map_service.dart';
import 'location_analysis_service.dart';

class RiskMapPage extends StatefulWidget {
  const RiskMapPage({
    this.guestMode = false,
    this.riskMapService,
    this.locationService,
    this.locationAnalysisService,
    super.key,
  });

  final bool guestMode;
  final RiskMapService? riskMapService;
  final LocationService? locationService;
  final LocationAnalysisService? locationAnalysisService;

  @override
  State<RiskMapPage> createState() => _RiskMapPageState();
}

class _RiskMapPageState extends State<RiskMapPage> {
  static const Color _pink = Color(0xFFFFEEF1);

  late final RiskMapService _service =
      widget.riskMapService ?? RiskMapService();
  late final LocationService _locationService =
      widget.locationService ?? LocationService();
  late final LocationAnalysisService _locationAnalysisService =
      widget.locationAnalysisService ?? LocationAnalysisService();
  List<RiskMapLayer> _layers = const [];
  String _defaultLayerId = 'banjir';
  String? _configurationError;
  int _platformViewRevision = 0;
  MethodChannel? _riskMapChannel;
  bool _isMapInitialized = !Platform.isAndroid;
  bool _isMapSettingsOpen = false;
  String _activeRiskMapMode = 'irbi';
  bool _isAnalyzingLocation = false;
  String? _locationError;
  LocationAnalysisResult? _locationResult;

  @override
  void initState() {
    super.initState();
    _loadLayerCatalog();
  }

  Future<void> _loadLayerCatalog() async {
    setState(() {
      _configurationError = null;
    });

    try {
      final catalog = await _service.fetchCatalog();
      if (!mounted) return;
      setState(() {
        _layers = catalog.layers;
        _defaultLayerId = catalog.defaultLayerId;
        _platformViewRevision++;
        _isMapInitialized = !Platform.isAndroid;
        _isMapSettingsOpen = false;
      });
    } on RiskMapServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _configurationError = error.message;
        _platformViewRevision++;
        _isMapInitialized = !Platform.isAndroid;
        _isMapSettingsOpen = false;
      });
    }
  }

  Future<void> _analyzeCurrentLocation() async {
    if (_isAnalyzingLocation) return;
    setState(() {
      _isAnalyzingLocation = true;
      _locationError = null;
    });

    try {
      final location = await _locationService.getCurrentLocation();
      final result = await _locationAnalysisService.analyze(location);
      if (!mounted) return;
      setState(() => _locationResult = result);
    } on LocationServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _locationError = switch (error.code) {
          'permissionDeniedForever' => 'Izin lokasi ditolak permanen. Aktifkan izin lokasi SIGAP BENCANA melalui Pengaturan aplikasi, lalu coba lagi.',
          'permissionDenied' => 'Izin lokasi tidak diberikan. Izinkan lokasi saat memakai fitur ini, lalu coba lagi. Jika dialog tidak muncul, aktifkan izin melalui Pengaturan aplikasi.',
          'locationDisabled' || 'locationUnavailable' => 'Lokasi perangkat belum tersedia. Aktifkan GPS atau layanan lokasi, lalu coba lagi.',
          _ => error.message,
        };
      });
    } on LocationAnalysisException catch (error) {
      if (!mounted) return;
      setState(() => _locationError = error.message);
    } finally {
      if (mounted) setState(() => _isAnalyzingLocation = false);
    }
  }

  void _selectDestination(BuildContext context, AppDestination destination) {
    switch (destination) {
      case AppDestination.home:
        Navigator.of(context).popUntil((route) => route.isFirst);
        break;
      case AppDestination.map:
        break;
      case AppDestination.profile:
        if (widget.guestMode) {
          _openGuestSection(context, destination);
          break;
        }
        Navigator.of(context).push(
          NoTransitionPageRoute<void>(builder: (_) => const ProfilePage()),
        );
        break;
      case AppDestination.sos:
        if (widget.guestMode) {
          _openGuestSection(context, destination);
          break;
        }
        Navigator.of(context).push(
          NoTransitionPageRoute<void>(
            builder: (_) => const SosActivationPage(),
          ),
        );
        break;
      case AppDestination.notifications:
        if (widget.guestMode) {
          _openGuestSection(context, destination);
          break;
        }
        Navigator.of(context).push(
          NoTransitionPageRoute<void>(builder: (_) => const NotificationPage()),
        );
        break;
    }
  }

  void _openGuestSection(BuildContext context, AppDestination destination) {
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

    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => GuestAccessPage(
          title: title,
          description: description,
          icon: icon,
          selectedDestination: destination,
        ),
      ),
    );
  }

  void _onRiskMapPlatformViewCreated(int viewId) {
    final channel = MethodChannel('sigap/risk-map/$viewId');
    _riskMapChannel = channel;
    channel.setMethodCallHandler((call) async {
      if (!mounted) return;
      switch (call.method) {
        case 'mapInitialized':
          await _markRiskMapInitialized(channel);
          break;
        case 'filterVisibilityChanged':
          setState(() => _isMapSettingsOpen = call.arguments == true);
          break;
        case 'mapModeChanged':
          _activeRiskMapMode = call.arguments as String? ?? 'irbi';
          if (_activeRiskMapMode == 'irbi') {
            ScaffoldMessenger.of(context).hideCurrentSnackBar();
          }
          break;
        case 'inaRISKLoadFailed':
          if (_activeRiskMapMode == 'inarisk') _showLayerCatalogError();
          break;
      }
    });
    unawaited(
      channel
          .invokeMethod<bool>('requestMapReady')
          .then((isReady) async {
            if (isReady == true) await _markRiskMapInitialized(channel);
          })
          .catchError((Object _) {}),
    );
  }

  Future<void> _markRiskMapInitialized(MethodChannel channel) async {
    if (!mounted) return;
    if (!_isMapInitialized) {
      setState(() => _isMapInitialized = true);
    }
    await channel.invokeMethod<void>('showMapControls');
  }

  void _showLayerCatalogError() {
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
            onPressed: _loadLayerCatalog,
          ),
        ),
      );
  }

  @override
  void dispose() {
    _riskMapChannel?.setMethodCallHandler(null);
    super.dispose();
  }

  void _showLayerInfo(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      builder: (sheetContext) => const SafeArea(
        child: Padding(
          padding: EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Sumber peta risiko',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
              ),
              SizedBox(height: 8),
              Text(
                'Peta menyediakan IRBI administratif kabupaten/kota 2024 dan 2025 serta layer risiko spasial InaRISK/BNPB pada pilihan terpisah. Nilai IRBI mewakili wilayah administrasi, bukan titik GPS.',
              ),
              SizedBox(height: 12),
              Text(
                'Peta memerlukan koneksi internet. Tile OpenStreetMap dan layer InaRISK belum disimpan untuk penggunaan offline.',
                style: TextStyle(color: Colors.black54),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _pink,
      body: SafeArea(
        child: Stack(
          children: [
            Positioned.fill(
              child: Platform.isAndroid
                  ? AndroidView(
                      key: ValueKey<int>(_platformViewRevision),
                      viewType: 'sigap/risk-map',
                      layoutDirection: TextDirection.ltr,
                      creationParams: {
                        'risk_layers': _layers
                            .map((layer) => layer.toPlatformMap())
                            .toList(growable: false),
                        'default_layer': _defaultLayerId,
                        'configuration_error': _configurationError != null,
                        'irbi_data_url': ApiConfig.irbiDistrictMap,
                        'webview_base_url': Uri.parse(ApiConfig.baseUrl)
                            .replace(path: '/', query: null, fragment: null)
                            .toString(),
                      },
                      creationParamsCodec: const StandardMessageCodec(),
                      onPlatformViewCreated: _onRiskMapPlatformViewCreated,
                    )
                  : const ColoredBox(
                      color: Color(0xFFE8E7E5),
                      child: Center(
                        child: Text(
                          'Peta risiko tersedia pada aplikasi Android.',
                          textAlign: TextAlign.center,
                        ),
                      ),
                    ),
            ),
            if (_isMapInitialized && !_isMapSettingsOpen)
              Positioned(
                top: 12,
                left: 16,
                right: 16,
                child: Row(
                  children: [
                    Expanded(
                      child: Container(
                        height: 54,
                        decoration: BoxDecoration(
                          color: Colors.white,
                          border: Border.all(color: const Color(0xFF9E9E9E)),
                          borderRadius: BorderRadius.circular(10),
                          boxShadow: const [
                            BoxShadow(
                              color: Color(0x22000000),
                              blurRadius: 5,
                              offset: Offset(0, 2),
                            ),
                          ],
                        ),
                        child: const TextField(
                          enabled: false,
                          decoration: InputDecoration(
                            hintText: 'Cari Lokasi...',
                            hintStyle: TextStyle(
                              fontSize: 18,
                              color: Colors.black,
                            ),
                            prefixIcon: Icon(
                              Icons.location_on_outlined,
                              size: 28,
                              color: Colors.black,
                            ),
                            border: InputBorder.none,
                            contentPadding: EdgeInsets.symmetric(vertical: 14),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Material(
                      color: Colors.white,
                      shape: const CircleBorder(),
                      elevation: 2,
                      child: SizedBox(
                        width: 56,
                        height: 56,
                        child: IconButton(
                          onPressed: () => _showLayerInfo(context),
                          tooltip: 'Sumber layer peta',
                          icon: const Icon(
                            Icons.layers_rounded,
                            size: 29,
                            color: Colors.black,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            if (_isMapInitialized && !_isMapSettingsOpen)
              Positioned(
                left: 16,
                right: 16,
                bottom: MediaQuery.sizeOf(context).height * 0.25,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    if (_locationError != null || _locationResult != null) ...[
                      SizedBox(
                        width: double.infinity,
                        child: _locationAnalysisCard(),
                      ),
                      const SizedBox(height: 12),
                    ],
                    Material(
                      color: Colors.white,
                      shape: const CircleBorder(),
                      elevation: 3,
                      child: SizedBox(
                        width: 52,
                        height: 52,
                        child: IconButton(
                          onPressed: _isAnalyzingLocation
                              ? null
                              : _analyzeCurrentLocation,
                          tooltip: 'Gunakan lokasi saya',
                          icon: _isAnalyzingLocation
                              ? const SizedBox(
                                  width: 22,
                                  height: 22,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2.5,
                                  ),
                                )
                              : const Icon(
                                  Icons.my_location,
                                  color: Color(0xFFD2002F),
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
      bottomNavigationBar: IgnorePointer(
        ignoring: _isMapSettingsOpen,
        child: Opacity(
          opacity: _isMapSettingsOpen ? 0.48 : 1,
          child: AppBottomNavigation(
            selected: AppDestination.map,
            onSelect: (destination) => _selectDestination(context, destination),
          ),
        ),
      ),
    );
  }

  Widget _locationAnalysisCard() {
    final result = _locationResult;
    return Material(
      color: Colors.white,
      elevation: 4,
      borderRadius: BorderRadius.circular(12),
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
                  onPressed: () => setState(() {
                    _locationError = null;
                    _locationResult = null;
                  }),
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
