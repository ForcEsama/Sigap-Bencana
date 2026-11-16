import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../config/api_config.dart';
import '../guest_access_page.dart';
import '../notifications/notification_page.dart';
import '../profile/profile_page.dart';
import '../sos/sos_activation_page.dart';
import '../widgets/app_bottom_navigation.dart';
import 'risk_map_service.dart';

class RiskMapPage extends StatefulWidget {
  const RiskMapPage({this.guestMode = false, super.key});

  final bool guestMode;

  @override
  State<RiskMapPage> createState() => _RiskMapPageState();
}

class _RiskMapPageState extends State<RiskMapPage> {
  static const Color _pink = Color(0xFFFFEEF1);

  final RiskMapService _service = RiskMapService();
  List<RiskMapLayer> _layers = const [];
  String _defaultLayerId = 'banjir';
  String? _configurationError;
  bool _isLoadingConfiguration = true;
  int _platformViewRevision = 0;

  @override
  void initState() {
    super.initState();
    _loadLayerCatalog();
  }

  Future<void> _loadLayerCatalog() async {
    setState(() {
      _isLoadingConfiguration = true;
      _configurationError = null;
    });

    try {
      final catalog = await _service.fetchCatalog();
      if (!mounted) return;
      setState(() {
        _layers = catalog.layers;
        _defaultLayerId = catalog.defaultLayerId;
        _platformViewRevision++;
        _isLoadingConfiguration = false;
      });
    } on RiskMapServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _configurationError = error.message;
        _isLoadingConfiguration = false;
        _platformViewRevision++;
      });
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
        Navigator.of(context)
            .push(NoTransitionPageRoute<void>(builder: (_) => const ProfilePage()));
        break;
      case AppDestination.sos:
        if (widget.guestMode) {
          _openGuestSection(context, destination);
          break;
        }
        Navigator.of(context).push(
          NoTransitionPageRoute<void>(builder: (_) => const SosActivationPage()),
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
            if (_isLoadingConfiguration || _configurationError != null)
              Positioned(
                top: 78,
                left: 16,
                right: 16,
                child: _configurationStatusCard(),
              ),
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
          ],
        ),
      ),
      bottomNavigationBar: AppBottomNavigation(
        selected: AppDestination.map,
        onSelect: (destination) => _selectDestination(context, destination),
      ),
    );
  }

  Widget _configurationStatusCard() {
    final hasError = _configurationError != null;
    return Material(
      color: Colors.white,
      elevation: 3,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Expanded(
              child: Text(
                hasError
                    ? 'Layer InaRISK spasial gagal dimuat. IRBI kabupaten/kota tetap dapat dicoba; OpenStreetMap tetap tersedia.'
                    : 'Memuat konfigurasi layer InaRISK…',
                style: TextStyle(
                  color: hasError ? const Color(0xFFB00020) : Colors.black87,
                  fontSize: 12,
                ),
              ),
            ),
            if (hasError) ...[
              const SizedBox(width: 8),
              TextButton(
                onPressed: _loadLayerCatalog,
                child: const Text('Coba lagi'),
              ),
            ] else ...[
              const SizedBox(width: 8),
              const SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
