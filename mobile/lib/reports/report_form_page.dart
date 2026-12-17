import 'package:material_ui/material_ui.dart';

import '../profile/location_service.dart';
import '../theme/sigap_theme.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'report_formatters.dart';
import 'report_service.dart';

class ReportFormPage extends StatefulWidget {
  const ReportFormPage({this.guestMode = false, super.key});

  final bool guestMode;

  @override
  State<ReportFormPage> createState() => _ReportFormPageState();
}

class _ReportFormPageState extends State<ReportFormPage> {
  static const Color red = SigapColors.sigap;

  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _addressController = TextEditingController();
  final TextEditingController _descriptionController = TextEditingController();
  final TextEditingController _latitudeController = TextEditingController();
  final TextEditingController _longitudeController = TextEditingController();
  final ReportService _reportService = ReportService();
  final LocationService _locationService = LocationService();

  String? _disasterType;
  String? _locationMessage;
  DateTime? _occurredAt;
  bool _isSubmitting = false;
  bool _isDetectingLocation = false;
  bool _locationDetectionFailed = false;

  @override
  void dispose() {
    _addressController.dispose();
    _descriptionController.dispose();
    _latitudeController.dispose();
    _longitudeController.dispose();
    super.dispose();
  }

  String? _coordinateValidator(String? value, {required bool latitude}) {
    final parsed = double.tryParse((value ?? '').trim().replaceAll(',', '.'));
    final min = latitude ? -90.0 : -180.0;
    final max = latitude ? 90.0 : 180.0;

    if (parsed == null) return 'Koordinat wajib berupa angka.';
    if (parsed < min || parsed > max) {
      return latitude
          ? 'Latitude harus berada antara -90 dan 90.'
          : 'Longitude harus berada antara -180 dan 180.';
    }

    return null;
  }

  Future<void> _detectCurrentLocation() async {
    if (_isDetectingLocation || _isSubmitting) return;

    setState(() {
      _isDetectingLocation = true;
      _locationDetectionFailed = false;
      _locationMessage = 'Meminta izin dan mengambil lokasi GPS…';
    });

    try {
      final location = await _locationService.getCurrentLocation();
      if (!mounted) return;

      _latitudeController.text = location.latitude.toStringAsFixed(7);
      _longitudeController.text = location.longitude.toStringAsFixed(7);
      if (location.address != null) {
        _addressController.text = location.address!;
      }
      setState(() {
        _locationMessage =
            'Koordinat terisi dari GPS (akurasi ±${location.accuracyMeters.round()} m). Periksa alamat dan titiknya sebelum mengirim.';
      });
    } on LocationServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _locationDetectionFailed = true;
        _locationMessage = error.message;
      });
    } finally {
      if (mounted) setState(() => _isDetectingLocation = false);
    }
  }

  Future<void> _chooseOccurredAt() async {
    final now = DateTime.now();
    final selectedDate = await showDatePicker(
      context: context,
      initialDate: _occurredAt ?? now,
      firstDate: DateTime(2000),
      lastDate: now,
      locale: const Locale('id'),
    );
    if (selectedDate == null || !mounted) return;

    final selectedTime = await showTimePicker(
      context: context,
      initialTime: _occurredAt == null
          ? TimeOfDay.fromDateTime(now)
          : TimeOfDay.fromDateTime(_occurredAt!),
    );
    if (selectedTime == null || !mounted) return;

    setState(() {
      _occurredAt = DateTime(
        selectedDate.year,
        selectedDate.month,
        selectedDate.day,
        selectedTime.hour,
        selectedTime.minute,
      );
    });
  }

  String _titleDate(DateTime date) {
    const months = [
      'Januari',
      'Februari',
      'Maret',
      'April',
      'Mei',
      'Juni',
      'Juli',
      'Agustus',
      'September',
      'Oktober',
      'November',
      'Desember',
    ];
    final hour = date.hour.toString().padLeft(2, '0');
    final minute = date.minute.toString().padLeft(2, '0');

    return '${date.day} ${months[date.month - 1]} ${date.year} $hour:$minute';
  }

  Future<void> _submit() async {
    if (widget.guestMode) {
      await _showLoginPrompt();
      return;
    }

    FocusScope.of(context).unfocus();

    if (!_formKey.currentState!.validate()) return;

    if (_disasterType == null) {
      _showMessage('Pilih jenis bencana.');
      return;
    }

    if (_occurredAt?.isAfter(DateTime.now()) == true) {
      _showMessage('Waktu kejadian tidak boleh berada di masa depan.');
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      final reportTime = _occurredAt ?? DateTime.now();
      final report = await _reportService.createReport({
        'title':
            'Laporan ${reportTypeLabel(_disasterType)} - ${_titleDate(reportTime)}',
        'disaster_type': _disasterType,
        'description': _descriptionController.text.trim(),
        'address': _addressController.text.trim(),
        'latitude': double.parse(
          _latitudeController.text.trim().replaceAll(',', '.'),
        ),
        'longitude': double.parse(
          _longitudeController.text.trim().replaceAll(',', '.'),
        ),
        'occurred_at': _occurredAt?.toUtc().toIso8601String(),
      });

      if (!mounted) return;

      if (report['id'] == null) {
        _showMessage('Laporan dikirim, tetapi nomor laporan tidak diterima.');
        return;
      }

      Navigator.of(context).pop(true);
    } on ReportApiException catch (exception) {
      if (!mounted) return;

      if (exception.statusCode == 401) {
        Navigator.of(
          context,
        ).pushNamedAndRemoveUntil('/welcome', (route) => false);
      } else {
        _showMessage(exception.message);
      }
    } catch (_) {
      if (mounted) {
        _showMessage('Laporan belum dapat dikirim. Coba lagi nanti.');
      }
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Future<void> _showLoginPrompt() async {
    final shouldLogin = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Login untuk mengirim laporan'),
        content: const Text(
          'Mode guest dapat melihat dan mengisi form. Laporan hanya dikirim setelah Anda login.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Nanti'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('Masuk'),
          ),
        ],
      ),
    );

    if (shouldLogin == true && mounted) {
      Navigator.of(context).pushNamed('/login');
    }
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message), backgroundColor: red));
  }

  Widget _sectionKicker(String label) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: Text(
      label,
      style: const TextStyle(
        fontSize: 10,
        fontWeight: FontWeight.w700,
        letterSpacing: 0.7,
        color: SigapColors.sigap,
      ),
    ),
  );

  Widget _textField({
    required String label,
    required TextEditingController controller,
    required String hint,
    int maxLines = 1,
    TextInputType? keyboardType,
    Widget? suffixIcon,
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
        const SizedBox(height: 6),
        TextFormField(
          controller: controller,
          maxLines: maxLines,
          keyboardType: keyboardType,
          validator: validator,
          style: TextStyle(fontSize: 13.5, color: SigapColors.inkOf(context)),
          decoration: InputDecoration(
            hintText: hint,
            hintStyle: TextStyle(
              fontSize: 13,
              color: SigapColors.mutedOf(context),
            ),
            filled: true,
            fillColor: SigapColors.surfaceAltOf(context),
            suffixIcon: suffixIcon,
            suffixIconConstraints: const BoxConstraints(
              minWidth: 48,
              minHeight: 48,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(color: SigapColors.borderOf(context)),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(color: SigapColors.borderOf(context)),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: const BorderSide(color: red, width: 1.5),
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final dark = SigapColors.isDark(context);

    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Lapor Kejadian'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
            children: [
              Text(
                'Bantu sebarkan informasi lapangan yang akurat agar petugas BPBD dapat merespons lebih cepat.',
                style: TextStyle(
                  fontSize: 13,
                  height: 1.45,
                  color: SigapColors.slateOf(context),
                ),
              ),
              if (widget.guestMode) ...[
                const SizedBox(height: 12),
                SigapCivicCard(
                  backgroundColor: dark
                      ? SigapColors.amberDarkSoft
                      : SigapColors.amberSoft,
                  borderColor: dark
                      ? SigapColors.amber.withValues(alpha: 0.4)
                      : const Color(0xFFFDE68A),
                  padding: const EdgeInsets.all(12),
                  child: Text(
                    'Mode guest: Anda dapat melihat dan mengisi form. Login diperlukan sebelum laporan dapat dikirim.',
                    style: TextStyle(
                      fontSize: 12,
                      height: 1.4,
                      color: dark
                          ? SigapColors.darkInk
                          : const Color(0xFF92400E),
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 16),

              // 01 / KLASIFIKASI BENCANA
              SigapCivicCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _sectionKicker('01 / KLASIFIKASI BENCANA'),
                    Text(
                      'Jenis Bencana',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                        color: SigapColors.inkOf(context),
                      ),
                    ),
                    const SizedBox(height: 6),
                    DropdownButtonFormField<String>(
                      initialValue: _disasterType,
                      dropdownColor: SigapColors.surfaceOf(context),
                      style: TextStyle(
                        fontFamily: SigapTheme.fontFamily,
                        fontSize: 13.5,
                        color: SigapColors.inkOf(context),
                      ),
                      decoration: InputDecoration(
                        hintText: 'Pilih jenis bencana',
                        filled: true,
                        fillColor: SigapColors.surfaceAltOf(context),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: SigapColors.borderOf(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: SigapColors.borderOf(context),
                          ),
                        ),
                      ),
                      items: disasterTypeLabels.entries
                          .map(
                            (entry) => DropdownMenuItem<String>(
                              value: entry.key,
                              child: Text(entry.value),
                            ),
                          )
                          .toList(),
                      onChanged: (value) =>
                          setState(() => _disasterType = value),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 14),

              // 02 / LOKASI & KOORDINAT GPS
              SigapCivicCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _sectionKicker('02 / LOKASI & KOORDINAT GPS'),
                    _textField(
                      label: 'Lokasi Kejadian',
                      controller: _addressController,
                      hint: 'Alamat atau keterangan lokasi',
                      suffixIcon: IconButton(
                        onPressed: _isDetectingLocation || _isSubmitting
                            ? null
                            : _detectCurrentLocation,
                        tooltip: 'Deteksi lokasi saat ini',
                        color: red,
                        icon: _isDetectingLocation
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                ),
                              )
                            : const Icon(Icons.my_location_rounded),
                      ),
                      validator: (value) =>
                          value == null || value.trim().isEmpty
                          ? 'Lokasi kejadian wajib diisi.'
                          : null,
                    ),
                    if (_locationMessage != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        _locationMessage!,
                        style: TextStyle(
                          fontSize: 11.5,
                          color: _locationDetectionFailed
                              ? red
                              : SigapColors.slate,
                        ),
                      ),
                    ],
                    const SizedBox(height: 10),
                    const Text(
                      'Koordinat lokasi diperlukan agar laporan dapat dipetakan.',
                      style: TextStyle(fontSize: 11, color: SigapColors.muted),
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: _textField(
                            label: 'Latitude',
                            controller: _latitudeController,
                            hint: '-0.9471000',
                            keyboardType: const TextInputType.numberWithOptions(
                              decimal: true,
                              signed: true,
                            ),
                            validator: (value) =>
                                _coordinateValidator(value, latitude: true),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: _textField(
                            label: 'Longitude',
                            controller: _longitudeController,
                            hint: '100.4172000',
                            keyboardType: const TextInputType.numberWithOptions(
                              decimal: true,
                              signed: true,
                            ),
                            validator: (value) =>
                                _coordinateValidator(value, latitude: false),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 14),

              // 03 / KRONOLOGI & WAKTU KEJADIAN
              SigapCivicCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _sectionKicker('03 / KRONOLOGI & WAKTU KEJADIAN'),
                    _textField(
                      label: 'Deskripsi Kejadian',
                      controller: _descriptionController,
                      hint:
                          'Jelaskan kondisi di lapangan, dampak, dan kebutuhan mendesak...',
                      maxLines: 5,
                      validator: (value) =>
                          value == null || value.trim().isEmpty
                          ? 'Deskripsi kejadian wajib diisi.'
                          : null,
                    ),
                    const SizedBox(height: 14),
                    Text(
                      'Waktu Kejadian (Opsional)',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                        color: SigapColors.inkOf(context),
                      ),
                    ),
                    const SizedBox(height: 6),
                    OutlinedButton.icon(
                      onPressed: _chooseOccurredAt,
                      icon: const Icon(Icons.schedule, size: 18),
                      label: Text(
                        _occurredAt == null
                            ? 'Pilih tanggal dan waktu'
                            : reportDateLabel(_occurredAt!.toIso8601String()),
                      ),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: SigapColors.inkOf(context),
                        backgroundColor: SigapColors.surfaceAltOf(context),
                        minimumSize: const Size.fromHeight(48),
                        side: BorderSide(color: SigapColors.borderOf(context)),
                        alignment: Alignment.centerLeft,
                      ),
                    ),
                    if (_occurredAt != null)
                      Align(
                        alignment: Alignment.centerRight,
                        child: TextButton(
                          onPressed: () => setState(() => _occurredAt = null),
                          child: const Text('Hapus waktu'),
                        ),
                      ),
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: SigapColors.surfaceAltOf(context),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: SigapColors.borderOf(context),
                        ),
                      ),
                      child: Text(
                        'Lampiran foto/video belum didukung oleh endpoint laporan mobile. Laporan akan dikirim tanpa lampiran.',
                        style: TextStyle(
                          fontSize: 11,
                          height: 1.4,
                          color: SigapColors.slateOf(context),
                        ),
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 18),

              FilledButton(
                onPressed: _isSubmitting ? null : _submit,
                style: FilledButton.styleFrom(
                  backgroundColor: red,
                  minimumSize: const Size.fromHeight(52),
                ),
                child: _isSubmitting
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(
                        widget.guestMode
                            ? 'Masuk untuk mengirim laporan'
                            : 'Kirim Laporan',
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
