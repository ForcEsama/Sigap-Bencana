import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'emergency_contact_directory_page.dart';
import 'location_service.dart';
import 'profile_local_data.dart';

const Color _profilePink = Color(0xFFFFECED);
const Color _profileRed = Color(0xFFD2002F);

class SavedLocationsPage extends StatefulWidget {
  const SavedLocationsPage({super.key});

  @override
  State<SavedLocationsPage> createState() => _SavedLocationsPageState();
}

class _SavedLocationsPageState extends State<SavedLocationsPage> {
  List<Map<String, dynamic>> _locations = [];
  CurrentLocation? _currentLocation;
  String? _locationError;
  bool _isLoading = true;
  bool _isDetectingLocation = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final locations = await ProfileLocalData.readSavedLocations();
    if (!mounted) return;
    setState(() {
      _locations = locations;
      _isLoading = false;
    });
  }

  Future<void> _editLocation([Map<String, dynamic>? existing]) async {
    final isExistingLocation =
        existing != null &&
        _locations.any((item) => item['id'] == existing['id']);
    final result = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => _LocationEditDialog(
        existing: existing,
        isEditing: isExistingLocation,
        isPrimaryByDefault: _locations.isEmpty,
      ),
    );
    if (result == null || !mounted) return;
    setState(() {
      final index = _locations.indexWhere((item) => item['id'] == result['id']);
      if (index < 0) {
        _locations.add(result);
      } else {
        _locations[index] = result;
      }
      if (result['is_primary'] == true) {
        for (final item in _locations) {
          item['is_primary'] = item['id'] == result['id'];
        }
      }
    });
    await _persistLocations();
  }

  Future<void> _setPrimary(Map<String, dynamic> location) async {
    setState(() {
      for (final item in _locations) {
        item['is_primary'] = item['id'] == location['id'];
      }
    });
    await _persistLocations();
  }

  Future<void> _detectCurrentLocation() async {
    setState(() {
      _isDetectingLocation = true;
      _locationError = null;
    });

    try {
      final location = await LocationService().getCurrentLocation();
      if (!mounted) return;
      setState(() {
        _currentLocation = location;
        _isDetectingLocation = false;
      });
    } on LocationServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _locationError = error.message;
        _isDetectingLocation = false;
      });
    }
  }

  Future<void> _saveCurrentLocationAsDomicile() async {
    final location = _currentLocation;
    if (location == null) return;

    await _editLocation({
      'id': DateTime.now().microsecondsSinceEpoch,
      'name': 'Domisili',
      'address': location.address ?? '',
      'is_primary': true,
      'latitude': location.latitude,
      'longitude': location.longitude,
      'accuracy': location.accuracyMeters,
      'captured_at': location.capturedAt.toIso8601String(),
    });
  }

  Future<void> _delete(Map<String, dynamic> location) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Hapus lokasi?'),
        content: Text(
          'Lokasi ${location['name']} akan dihapus dari perangkat.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(
      () => _locations.removeWhere((item) => item['id'] == location['id']),
    );
    if (_locations.isNotEmpty &&
        !_locations.any((item) => item['is_primary'] == true)) {
      _locations.first['is_primary'] = true;
    }
    await _persistLocations();
  }

  Future<void> _persistLocations() async {
    try {
      await ProfileLocalData.saveSavedLocations(_locations);
    } catch (error) {
      debugPrint('Gagal menyimpan lokasi lokal: $error');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Lokasi belum dapat disimpan di perangkat.'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Theme(
      data: SigapTheme.light,
      child: Scaffold(
      backgroundColor: _profilePink,
      appBar: AppBar(
        backgroundColor: _profilePink,
        title: const Text('Lokasi Tersimpan'),
        actions: [
          IconButton(
            onPressed: _editLocation,
            tooltip: 'Tambah lokasi',
            icon: const Icon(Icons.add),
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: _profileRed))
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _currentLocationCard(),
                const SizedBox(height: 16),
                if (_locations.isEmpty)
                  _emptyState(
                    Icons.location_on_outlined,
                    'Belum ada lokasi domisili',
                    'Tambahkan alamat domisili agar titik ini dapat dipakai sebagai acuan saat menyiapkan SOS.',
                    action: _editLocation,
                  )
                else
                  ..._locations.map(_savedLocationCard),
              ],
            ),
      ),
    );
  }

  Widget _currentLocationCard() {
    final location = _currentLocation;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.my_location, color: _profileRed),
              SizedBox(width: 9),
              Text(
                'Lokasi saat ini',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            location == null
                ? 'Ambil titik GPS hanya saat Anda menekan tombol. Izin lokasi akan diminta oleh Android.'
                : 'Koordinat: ${location.formattedCoordinates}\nAkurasi ±${location.accuracyMeters.round()} m · Diambil ${_formatTime(location.capturedAt)}',
            style: const TextStyle(
              color: Colors.black54,
              fontSize: 13,
              height: 1.45,
            ),
          ),
          if (location != null && location.address != null) ...[
            const SizedBox(height: 4),
            Text(
              'Perkiraan alamat: ${location.address}',
              style: const TextStyle(fontSize: 13, height: 1.4),
            ),
          ],
          if (_locationError != null) ...[
            const SizedBox(height: 8),
            Text(
              _locationError!,
              style: const TextStyle(color: _profileRed, fontSize: 12),
            ),
          ],
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              FilledButton.icon(
                onPressed: _isDetectingLocation ? null : _detectCurrentLocation,
                icon: _isDetectingLocation
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.my_location),
                label: Text(
                  _isDetectingLocation
                      ? 'Mencari lokasi…'
                      : 'Deteksi lokasi saat ini',
                ),
                style: FilledButton.styleFrom(backgroundColor: _profileRed),
              ),
              if (location != null)
                OutlinedButton.icon(
                  onPressed: _saveCurrentLocationAsDomicile,
                  icon: const Icon(Icons.home_outlined),
                  label: const Text('Simpan sebagai domisili'),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _savedLocationCard(Map<String, dynamic> location) {
    final isPrimary = location['is_primary'] == true;
    final address = location['address']?.toString() ?? '';
    final latitude = location['latitude'];
    final longitude = location['longitude'];
    final coordinateText = latitude is num && longitude is num
        ? 'Koordinat: ${_formatCoordinate(latitude)}, ${_formatCoordinate(longitude)}'
        : null;

    return Padding(
      padding: const EdgeInsets.only(bottom: 9),
      child: Card(
        color: Colors.white,
        child: ListTile(
          leading: Icon(
            isPrimary ? Icons.home_filled : Icons.location_on_outlined,
            color: _profileRed,
          ),
          title: Text(location['name']?.toString() ?? 'Lokasi'),
          subtitle: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (address.isNotEmpty) Text(address),
              if (coordinateText != null) Text(coordinateText),
              if (isPrimary)
                const Text(
                  'Domisili utama',
                  style: TextStyle(
                    color: _profileRed,
                    fontWeight: FontWeight.w500,
                  ),
                ),
            ],
          ),
          isThreeLine: true,
          trailing: PopupMenuButton<String>(
            onSelected: (action) {
              if (action == 'primary') _setPrimary(location);
              if (action == 'edit') _editLocation(location);
              if (action == 'delete') _delete(location);
            },
            itemBuilder: (context) => [
              if (!isPrimary)
                const PopupMenuItem(
                  value: 'primary',
                  child: Text('Jadikan domisili utama'),
                ),
              const PopupMenuItem(value: 'edit', child: Text('Edit')),
              const PopupMenuItem(value: 'delete', child: Text('Hapus')),
            ],
          ),
        ),
      ),
    );
  }
}

String _formatCoordinate(Object? value) =>
    (value as num).toDouble().toStringAsFixed(6);

String _formatTime(DateTime value) {
  final local = value.toLocal();
  final hour = local.hour.toString().padLeft(2, '0');
  final minute = local.minute.toString().padLeft(2, '0');
  return '${local.day}/${local.month}/${local.year} $hour:$minute';
}

class NotificationPreferencesPage extends StatefulWidget {
  const NotificationPreferencesPage({super.key});

  @override
  State<NotificationPreferencesPage> createState() =>
      _NotificationPreferencesPageState();
}

class _NotificationPreferencesPageState
    extends State<NotificationPreferencesPage> {
  Map<String, bool> _preferences = {
    ...ProfileLocalData.defaultNotificationPreferences,
  };
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    ProfileLocalData.readNotificationPreferences().then((preferences) {
      if (!mounted) return;
      setState(() {
        _preferences = preferences;
        _isLoading = false;
      });
    });
  }

  Future<void> _setPreference(String category, bool enabled) async {
    final previous = _preferences;
    final updated = {..._preferences, category: enabled};
    setState(() => _preferences = updated);
    try {
      await ProfileLocalData.saveNotificationPreferences(updated);
    } catch (_) {
      if (!mounted) return;
      setState(() => _preferences = previous);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Preferensi belum dapat disimpan di perangkat.'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Preferensi Notifikasi'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: _isLoading
            ? const Center(
                child: CircularProgressIndicator(color: _profileRed),
              )
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  SigapCivicCard(
                    padding: const EdgeInsets.all(14),
                    child: Text(
                      'Pilihan ini mengatur kategori yang ditampilkan pada halaman Notifikasi di perangkat ini. Pengiriman push notification belum tersedia.',
                      style: TextStyle(
                        fontSize: 12,
                        height: 1.45,
                        color: SigapColors.slateOf(context),
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  for (final category
                      in ProfileLocalData.defaultNotificationPreferences.keys)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: SigapCivicCard(
                        padding: EdgeInsets.zero,
                        child: SwitchListTile(
                          value: _preferences[category] ?? true,
                          onChanged: (value) => _setPreference(category, value),
                          title: Text(
                            category,
                            style: TextStyle(
                              fontWeight: FontWeight.w600,
                              color: SigapColors.inkOf(context),
                            ),
                          ),
                          subtitle: Text(
                            'Tampilkan notifikasi $category di aplikasi',
                            style: TextStyle(
                              fontSize: 12,
                              color: SigapColors.mutedOf(context),
                            ),
                          ),
                          activeThumbColor: _profileRed,
                        ),
                      ),
                    ),
                ],
              ),
      ),
    );
  }
}

class HelpCenterPage extends StatefulWidget {
  const HelpCenterPage({super.key});

  @override
  State<HelpCenterPage> createState() => _HelpCenterPageState();
}

class _HelpCenterPageState extends State<HelpCenterPage> {
  static const List<({String index, String category, String question, String answer})>
      _faqs = [
        (
          index: '01',
          category: 'PERINGATAN DINI',
          question: 'Bagaimana cara melihat peringatan bencana resmi?',
          answer:
              'Buka Beranda atau menu Peringatan Bencana. Setiap peringatan menampilkan sumber resmi BMKG/BNPB, wilayah terdampak, tingkat keparahan, serta masa berlaku peringatan.',
        ),
        (
          index: '02',
          category: 'PETA RISIKO',
          question: 'Apa perbedaan layer IRBI dan InaRISK pada Peta Risiko?',
          answer:
              'IRBI 2025 menampilkan indeks risiko tingkat kabupaten/kota (Rendah, Sedang, Tinggi), sedangkan InaRISK menampilkan overlay raster spasial bahaya dari BNPB. Tekan tombol lokasi untuk langsung menyorot posisi Anda di peta.',
        ),
        (
          index: '03',
          category: 'EVAKUASI',
          question: 'Bagaimana mencari tempat evakuasi dan rute jalan terdekat?',
          answer:
              'Buka menu Tempat Evakuasi lalu tekan Gunakan lokasi saya. Pilih radius pencarian (5–50 km), ketuk pin lokasi atau kartu posko untuk melihat detail dan foto lokasi, lalu tekan Lihat rute / navigasi.',
        ),
        (
          index: '04',
          category: 'LAPOR KEJADIAN',
          question: 'Bagaimana mengirim laporan kejadian dan memantau statusnya?',
          answer:
              'Pilih Lapor Kejadian, lengkapi jenis bencana, titik GPS, keterangan, dan foto bukti jika ada, lalu kirim. Seluruh laporan yang sudah Anda kirim dapat dipantau di Profil Saya → Riwayat Laporan.',
        ),
        (
          index: '05',
          category: 'DARURAT SOS',
          question: 'Kapan tombol SOS 112 sebaiknya digunakan?',
          answer:
              'Gunakan tombol SOS di tengah bilah navigasi bawah hanya saat kondisi darurat nyata yang membutuhkan pertolongan cepat. Aplikasi akan mengirimkan koordinat GPS dan jenis keadaan darurat Anda kepada petugas.',
        ),
        (
          index: '06',
          category: 'KONEKSI & OFFLINE',
          question: 'Apa yang harus dilakukan jika data tidak berhasil dimuat?',
          answer:
              'Periksa koneksi internet Anda lalu tarik layar ke bawah (pull-to-refresh) atau tekan tombol Coba lagi. Saat offline, aplikasi menampilkan data tersimpan terakhir dengan penanda status offline yang jelas.',
        ),
      ];

  String _query = '';

  @override
  Widget build(BuildContext context) {
    final normalized = _query.trim().toLowerCase();
    final visibleFaqs = normalized.isEmpty
        ? _faqs
        : _faqs
              .where(
                (item) =>
                    item.question.toLowerCase().contains(normalized) ||
                    item.answer.toLowerCase().contains(normalized) ||
                    item.category.toLowerCase().contains(normalized),
              )
              .toList(growable: false);

    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Pusat Bantuan'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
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
                Text(
                  'PANDUAN PENGGUNA',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    letterSpacing: 0.9,
                    color: SigapColors.slateOf(context),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              'Pertanyaan yang Sering Diajukan',
              style: TextStyle(
                fontSize: 21,
                fontWeight: FontWeight.w700,
                letterSpacing: -0.4,
                height: 1.18,
                color: SigapColors.inkOf(context),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Panduan ringkas menggunakan fitur peringatan dini, peta risiko, evakuasi, dan pelaporan SIGAP BENCANA.',
              style: TextStyle(
                fontSize: 12.5,
                height: 1.45,
                color: SigapColors.slateOf(context),
              ),
            ),
            const SizedBox(height: 14),
            TextField(
              onChanged: (value) => setState(() => _query = value),
              decoration: InputDecoration(
                hintText: 'Cari topik bantuan (mis. SOS, peta, laporan)…',
                prefixIcon: Icon(
                  Icons.search_rounded,
                  color: SigapColors.accentOf(context),
                  size: 20,
                ),
                suffixIcon: _query.isNotEmpty
                    ? IconButton(
                        onPressed: () => setState(() => _query = ''),
                        icon: const Icon(Icons.close_rounded, size: 18),
                      )
                    : null,
              ),
            ),
            const SizedBox(height: 16),
            if (visibleFaqs.isEmpty)
              SigapCivicCard(
                padding: const EdgeInsets.all(20),
                child: Column(
                  children: [
                    Icon(
                      Icons.search_off_rounded,
                      size: 32,
                      color: SigapColors.mutedOf(context),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Topik bantuan tidak ditemukan',
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w700,
                        color: SigapColors.inkOf(context),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Tidak ada pertanyaan yang cocok dengan "$_query".',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 12,
                        color: SigapColors.slateOf(context),
                      ),
                    ),
                  ],
                ),
              )
            else
              for (final item in visibleFaqs)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _HelpQuestion(
                    index: item.index,
                    category: item.category,
                    question: item.question,
                    answer: item.answer,
                  ),
                ),
            const SizedBox(height: 8),
            SigapCivicCard(
              padding: const EdgeInsets.all(15),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'BUTUH BANTUAN DARURAT?',
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.8,
                      color: SigapColors.accentOf(context),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Hubungi layanan darurat resmi seperti BPBD, Basarnas, Pemadam, dan Ambulans langsung dari direktori.',
                    style: TextStyle(
                      fontSize: 12,
                      height: 1.45,
                      color: SigapColors.slateOf(context),
                    ),
                  ),
                  const SizedBox(height: 10),
                  FilledButton.icon(
                    onPressed: () {
                      Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => const EmergencyContactDirectoryPage(),
                        ),
                      );
                    },
                    icon: const Icon(Icons.phone_in_talk_outlined, size: 17),
                    label: const Text('Buka Kontak Darurat'),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HelpQuestion extends StatelessWidget {
  const _HelpQuestion({
    required this.index,
    required this.category,
    required this.question,
    required this.answer,
  });

  final String index;
  final String category;
  final String question;
  final String answer;

  @override
  Widget build(BuildContext context) {
    return SigapCivicCard(
      padding: EdgeInsets.zero,
      borderRadius: 12,
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.fromLTRB(14, 6, 12, 6),
          childrenPadding: const EdgeInsets.fromLTRB(14, 0, 14, 14),
          iconColor: SigapColors.accentOf(context),
          collapsedIconColor: SigapColors.slateOf(context),
          title: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    index,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      color: SigapColors.accentOf(context),
                      fontFeatures: const [FontFeature.tabularFigures()],
                    ),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    category,
                    style: TextStyle(
                      fontSize: 9.5,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.7,
                      color: SigapColors.mutedOf(context),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                question,
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w600,
                  height: 1.32,
                  color: SigapColors.inkOf(context),
                ),
              ),
            ],
          ),
          children: [
            Divider(height: 1, color: SigapColors.borderOf(context)),
            const SizedBox(height: 10),
            Align(
              alignment: Alignment.centerLeft,
              child: Text(
                answer,
                style: TextStyle(
                  fontSize: 12.5,
                  height: 1.5,
                  color: SigapColors.slateOf(context),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class AboutAppPage extends StatelessWidget {
  const AboutAppPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Tentang Aplikasi'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
          children: [
            // Editorial Dark Brand Hero Card
            Container(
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
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Image.asset(
                              'assets/images/logo_dark.png',
                              width: 112,
                              height: 30,
                              fit: BoxFit.contain,
                              errorBuilder: (_, _, _) => Image.asset(
                                'assets/images/logo_sigap_putih_transparan.png',
                                width: 112,
                                height: 30,
                                fit: BoxFit.contain,
                              ),
                            ),
                            const Spacer(),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 9,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(0x26FFFFFF),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(
                                  color: const Color(0x3DFFFFFF),
                                ),
                              ),
                              child: const Text(
                                'VERSI 1.0.0',
                                style: TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 0.7,
                                  color: Colors.white,
                                  fontFeatures: [FontFeature.tabularFigures()],
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'Bersama Lebih Siap\nHadapi Bencana.',
                          style: TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w700,
                            letterSpacing: -0.4,
                            height: 1.16,
                            color: Colors.white,
                          ),
                        ),
                        const SizedBox(height: 8),
                        const Text(
                          'Platform informasi, pemantauan risiko, evakuasi, dan pelaporan kebencanaan untuk membantu masyarakat tetap waspada dan tangguh.',
                          style: TextStyle(
                            fontSize: 12.5,
                            height: 1.5,
                            color: Colors.white70,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            _aboutSectionHeader(context, '01', 'Visi & Misi'),
            const SizedBox(height: 10),
            SigapCivicCard(
              padding: const EdgeInsets.all(15),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'VISI',
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.9,
                      color: SigapColors.accentOf(context),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'Terwujudnya masyarakat Indonesia yang tangguh, terinformasi, dan siap menghadapi bencana.',
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      height: 1.45,
                      color: SigapColors.inkOf(context),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            SigapCivicCard(
              padding: const EdgeInsets.all(15),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'MISI',
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.9,
                      color: SigapColors.accentOf(context),
                    ),
                  ),
                  const SizedBox(height: 10),
                  _missionRow(
                    context,
                    '01',
                    'Menyediakan informasi peringatan dini dan indeks risiko bencana yang akurat dan terkini.',
                  ),
                  Divider(height: 18, color: SigapColors.borderOf(context)),
                  _missionRow(
                    context,
                    '02',
                    'Memudahkan masyarakat melaporkan kejadian darurat dan menjangkau posko evakuasi terdekat.',
                  ),
                  Divider(height: 18, color: SigapColors.borderOf(context)),
                  _missionRow(
                    context,
                    '03',
                    'Meningkatkan literasi, edukasi, dan kesiapsiagaan mitigasi bencana di lingkungan warga.',
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            _aboutSectionHeader(context, '02', 'Sumber Data Resmi'),
            const SizedBox(height: 10),
            SigapCivicCard(
              padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 12),
              child: Column(
                children: [
                  _sourceRow(
                    context,
                    'BMKG',
                    'Peringatan dini cuaca (CAP) & informasi gempa dirasakan',
                  ),
                  Divider(height: 18, color: SigapColors.borderOf(context)),
                  _sourceRow(
                    context,
                    'BNPB · IRBI 2025',
                    'Indeks Risiko Bencana Indonesia & berita kebencanaan',
                  ),
                  Divider(height: 18, color: SigapColors.borderOf(context)),
                  _sourceRow(
                    context,
                    'InaRISK & OpenStreetMap',
                    'Layer spasial bahaya & peta rute evakuasi',
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            Center(
              child: Text(
                'SIGAP BENCANA © 2026 · Siaga, Tanggap, Selamat.',
                style: TextStyle(
                  fontFamily: SigapTheme.fontFamily,
                  fontSize: 11.5,
                  color: SigapColors.mutedOf(context),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _aboutSectionHeader(BuildContext context, String index, String title) {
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

  Widget _missionRow(BuildContext context, String number, String text) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          number,
          style: TextStyle(
            fontSize: 11.5,
            fontWeight: FontWeight.w700,
            color: SigapColors.accentOf(context),
            fontFeatures: const [FontFeature.tabularFigures()],
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              fontSize: 12.5,
              height: 1.48,
              color: SigapColors.inkOf(context),
            ),
          ),
        ),
      ],
    );
  }

  Widget _sourceRow(BuildContext context, String name, String description) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          margin: const EdgeInsets.only(top: 5),
          width: 7,
          height: 7,
          decoration: BoxDecoration(
            color: SigapColors.accentOf(context),
            shape: BoxShape.circle,
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                name,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: SigapColors.inkOf(context),
                ),
              ),
              const SizedBox(height: 2),
              Text(
                description,
                style: TextStyle(
                  fontSize: 11.5,
                  height: 1.4,
                  color: SigapColors.slateOf(context),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

Widget _emptyState(
  IconData icon,
  String title,
  String description, {
  VoidCallback? action,
}) => Center(
  child: Padding(
    padding: const EdgeInsets.all(28),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 48, color: _profileRed),
        const SizedBox(height: 12),
        Text(
          title,
          style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16),
        ),
        const SizedBox(height: 6),
        Text(
          description,
          textAlign: TextAlign.center,
          style: const TextStyle(color: Colors.black54, height: 1.4),
        ),
        if (action != null) ...[
          const SizedBox(height: 14),
          FilledButton.icon(
            onPressed: action,
            icon: const Icon(Icons.add),
            label: const Text('Tambah'),
          ),
        ],
      ],
    ),
  ),
);

class _LocationEditDialog extends StatefulWidget {
  const _LocationEditDialog({
    required this.existing,
    required this.isEditing,
    required this.isPrimaryByDefault,
  });

  final Map<String, dynamic>? existing;
  final bool isEditing;
  final bool isPrimaryByDefault;

  @override
  State<_LocationEditDialog> createState() => _LocationEditDialogState();
}

class _LocationEditDialogState extends State<_LocationEditDialog> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _addressController;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(
      text: widget.existing?['name']?.toString() ?? '',
    );
    _addressController = TextEditingController(
      text: widget.existing?['address']?.toString() ?? '',
    );
  }

  @override
  void dispose() {
    _nameController.dispose();
    _addressController.dispose();
    super.dispose();
  }

  void _save() {
    if (!_formKey.currentState!.validate()) return;
    final existing = widget.existing;

    Navigator.of(context).pop({
      'id': existing?['id'] ?? DateTime.now().microsecondsSinceEpoch,
      'name': _nameController.text.trim(),
      'address': _addressController.text.trim(),
      'is_primary': existing?['is_primary'] ?? widget.isPrimaryByDefault,
      'latitude': existing?['latitude'],
      'longitude': existing?['longitude'],
      'accuracy': existing?['accuracy'],
      'captured_at': existing?['captured_at'],
    });
  }

  @override
  Widget build(BuildContext context) {
    final existing = widget.existing;

    return AlertDialog(
      title: Text(widget.isEditing ? 'Edit lokasi' : 'Tambah lokasi'),
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextFormField(
              controller: _nameController,
              decoration: const InputDecoration(labelText: 'Nama lokasi'),
              validator: (value) => value == null || value.trim().isEmpty
                  ? 'Nama lokasi wajib diisi.'
                  : null,
            ),
            TextFormField(
              controller: _addressController,
              decoration: const InputDecoration(labelText: 'Alamat'),
              minLines: 1,
              maxLines: 3,
              validator: (value) =>
                  (value == null || value.trim().isEmpty) &&
                      existing?['latitude'] == null
                  ? 'Alamat wajib diisi.'
                  : null,
            ),
            if (existing?['latitude'] is num &&
                existing?['longitude'] is num) ...[
              const SizedBox(height: 8),
              Text(
                'Titik GPS: ${_formatCoordinate(existing!['latitude'])}, ${_formatCoordinate(existing['longitude'])}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              if (existing['accuracy'] is num)
                Text(
                  'Akurasi sekitar ±${(existing['accuracy'] as num).round()} m',
                  style: const TextStyle(fontSize: 12, color: Colors.black54),
                ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(onPressed: _save, child: const Text('Simpan')),
      ],
    );
  }
}
