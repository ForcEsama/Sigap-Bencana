import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'sos_receipt_page.dart';
import 'sos_request.dart';
import 'sos_service.dart';

class SosSendingPage extends StatefulWidget {
  const SosSendingPage({
    required this.disasterType,
    required this.latitude,
    required this.longitude,
    required this.address,
    required this.clientRequestId,
    super.key,
  });

  final String disasterType;
  final double latitude;
  final double longitude;
  final String address;
  final String clientRequestId;

  @override
  State<SosSendingPage> createState() => _SosSendingPageState();
}

class _SosSendingPageState extends State<SosSendingPage> {
  final SosService _sosService = SosService();
  bool _isSending = false;
  bool _isSavedOffline = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _send());
  }

  Future<void> _send() async {
    if (_isSending) return;
    setState(() {
      _isSending = true;
      _error = null;
    });

    try {
      final payload = {
        'client_request_id': widget.clientRequestId,
        'disaster_type': widget.disasterType,
        'latitude': widget.latitude,
        'longitude': widget.longitude,
        'address': widget.address,
      };
      await _sosService.enqueuePendingRequest(payload);
      final request = await _sosService.createRequest(payload);
      if (!mounted) return;
      await Navigator.of(context).pushReplacement<void, void>(
        MaterialPageRoute<void>(
          builder: (_) => SosReceiptPage(request: request),
        ),
      );
    } on SosSessionExpired {
      if (mounted) {
        Navigator.of(context).pushNamedAndRemoveUntil('/welcome', (_) => false);
      }
    } on SosQueueException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _isSavedOffline = false;
      });
    } on SosApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _isSavedOffline = error.statusCode == 0;
      });
    } finally {
      if (mounted) setState(() => _isSending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final hasError = _error != null;
    final coordLabel =
        '${widget.latitude.toStringAsFixed(3)}, ${widget.longitude.toStringAsFixed(3)}';

    return PopScope(
      canPop: !_isSending,
      child: Scaffold(
        backgroundColor: SigapColors.obsidian,
        body: Stack(
          fit: StackFit.expand,
          children: [
            // Real Padang risk map texture underneath atmospheric scrim
            Image.asset(
              'assets/images/map_dummy1.png',
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => const SizedBox.shrink(),
            ),
            const DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  stops: [0.0, 0.34, 0.65, 1.0],
                  colors: [
                    Color(0xEB0F0A12),
                    Color(0xCC610314),
                    Color(0xE0170A14),
                    Color(0xF50D121C),
                  ],
                ),
              ),
            ),
            const IgnorePointer(
              child: RepaintBoundary(
                child: CustomPaint(
                  painter: SigapCivicRadarPainter(
                    centerYFactor: 0.30,
                    showSweep: true,
                  ),
                ),
              ),
            ),
            SafeArea(
              child: LayoutBuilder(
                builder: (context, constraints) {
                  return SingleChildScrollView(
                    child: ConstrainedBox(
                      constraints: BoxConstraints(
                        minHeight: constraints.maxHeight,
                      ),
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            // Top Live Telemetry Strip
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
                                    borderRadius: BorderRadius.circular(100),
                                    border: Border.all(
                                      color: const Color(0x40FFFFFF),
                                    ),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Container(
                                        width: 6,
                                        height: 6,
                                        decoration: const BoxDecoration(
                                          color: Colors.white,
                                          shape: BoxShape.circle,
                                        ),
                                      ),
                                      const SizedBox(width: 6),
                                      const Text(
                                        'PRIORITAS 1 · LIVE',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 9,
                                          fontWeight: FontWeight.w600,
                                          letterSpacing: 0.6,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Text(
                                  coordLabel,
                                  style: const TextStyle(
                                    color: Color(0xE6FFDFE4),
                                    fontSize: 10,
                                    fontWeight: FontWeight.w500,
                                  ),
                                ),
                              ],
                            ),

                            const SizedBox(height: 24),

                            // Centerpiece Luminous Circular SOS Beacon + Copy
                            Column(
                              children: [
                                SizedBox(
                                  width: 170,
                                  height: 170,
                                  child: Stack(
                                    alignment: Alignment.center,
                                    children: [
                                      _ring(
                                        166,
                                        const Color(0x29D2002F),
                                        const Color(0x59FFDFE4),
                                        1,
                                      ),
                                      _ring(
                                        130,
                                        const Color(0x4DD2002F),
                                        const Color(0x59FFFFFF),
                                        1.5,
                                      ),
                                      if (_isSending)
                                        const SizedBox(
                                          width: 110,
                                          height: 110,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 3.5,
                                            valueColor:
                                                AlwaysStoppedAnimation<Color>(
                                                  Colors.white,
                                                ),
                                          ),
                                        ),
                                      Container(
                                        width: 96,
                                        height: 96,
                                        decoration: BoxDecoration(
                                          shape: BoxShape.circle,
                                          gradient: const LinearGradient(
                                            begin: Alignment.topLeft,
                                            end: Alignment.bottomRight,
                                            colors: [
                                              SigapColors.sigapBright,
                                              SigapColors.sigapDark,
                                            ],
                                          ),
                                          border: Border.all(
                                            color: Colors.white,
                                            width: 2.5,
                                          ),
                                          boxShadow: const [
                                            BoxShadow(
                                              color: Color(0x8CF11D48),
                                              blurRadius: 28,
                                              spreadRadius: 4,
                                            ),
                                          ],
                                        ),
                                        child: const Column(
                                          mainAxisAlignment:
                                              MainAxisAlignment.center,
                                          children: [
                                            Text(
                                              'SOS',
                                              style: TextStyle(
                                                color: Colors.white,
                                                fontSize: 24,
                                                height: 1.08,
                                                fontWeight: FontWeight.w700,
                                              ),
                                            ),
                                            Text(
                                              '112 · DARURAT',
                                              style: TextStyle(
                                                color: Color(0xFFFFDFE4),
                                                fontSize: 8.5,
                                                fontWeight: FontWeight.w600,
                                                letterSpacing: 0.5,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(height: 18),
                                Text(
                                  hasError
                                      ? 'Permintaan Belum Terkonfirmasi'
                                      : 'Mengirim Permintaan Bantuan...',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 21,
                                    fontWeight: FontWeight.w700,
                                    letterSpacing: -0.3,
                                  ),
                                ),
                                const SizedBox(height: 8),
                                Text(
                                  hasError
                                      ? _error!
                                      : 'Tetap tenang dan jangan tutup aplikasi. Lokasi GPS & kategori darurat Anda sedang diteruskan ke Pusdalops.',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    color: Color(0xE6FFDFE4),
                                    fontSize: 12.5,
                                    height: 1.5,
                                  ),
                                ),
                              ],
                            ),

                            const SizedBox(height: 24),

                            // Bottom Live Telemetry Card + Actions
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(15),
                                  decoration: BoxDecoration(
                                    color: const Color(0xD6111827),
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(
                                      color: const Color(0x29FFFFFF),
                                    ),
                                  ),
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          ClipRRect(
                                            borderRadius: BorderRadius.circular(
                                              8,
                                            ),
                                            child: Image.asset(
                                              'assets/images/emergency-contacts/bpbd-kota-padang.png',
                                              width: 36,
                                              height: 36,
                                              fit: BoxFit.contain,
                                              errorBuilder: (_, _, _) =>
                                                  const Icon(
                                                    Icons.shield_outlined,
                                                    color: Colors.white,
                                                  ),
                                            ),
                                          ),
                                          const SizedBox(width: 10),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                const Text(
                                                  'PUSDALOPS BPBD KOTA PADANG',
                                                  style: TextStyle(
                                                    color: Color(0xFFFFDFE4),
                                                    fontSize: 10,
                                                    fontWeight: FontWeight.w600,
                                                    letterSpacing: 0.4,
                                                  ),
                                                ),
                                                Text(
                                                  'Kategori: ${sosDisasterTypeLabel(widget.disasterType)}',
                                                  style: const TextStyle(
                                                    color: Colors.white,
                                                    fontSize: 12.5,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                      const Padding(
                                        padding: EdgeInsets.symmetric(
                                          vertical: 10,
                                        ),
                                        child: Divider(
                                          height: 1,
                                          color: Color(0x1FFFFFFF),
                                        ),
                                      ),
                                      _stepRow(
                                        icon: Icons.check,
                                        color: SigapColors.emerald,
                                        title: 'Koordinat GPS terkunci',
                                        subtitle: widget.address.isEmpty
                                            ? coordLabel
                                            : widget.address,
                                        highlighted: true,
                                      ),
                                      const SizedBox(height: 8),
                                      _stepRow(
                                        icon: hasError
                                            ? Icons.priority_high
                                            : Icons.circle,
                                        color: SigapColors.sigapBright,
                                        title: hasError
                                            ? 'Koneksi ke posko terputus'
                                            : 'Menghubungkan ke Posko BPBD...',
                                        subtitle: hasError
                                            ? 'Jangan menganggap bantuan sudah diterima.'
                                            : 'Jalur prioritas darurat 112',
                                        highlighted: true,
                                      ),
                                      if (!hasError) ...[
                                        const SizedBox(height: 12),
                                        ClipRRect(
                                          borderRadius: BorderRadius.circular(
                                            4,
                                          ),
                                          child: const LinearProgressIndicator(
                                            minHeight: 4,
                                            backgroundColor: Color(0x29FFFFFF),
                                            color: SigapColors.sigapBright,
                                          ),
                                        ),
                                      ],
                                      if (hasError && _isSavedOffline) ...[
                                        const SizedBox(height: 10),
                                        const Text(
                                          'Permintaan tersimpan aman di perangkat, tetapi BELUM terkirim ke server atau diterima petugas. Saat koneksi tersedia, buka Riwayat Laporan lalu kirim ulang.',
                                          style: TextStyle(
                                            fontSize: 11,
                                            height: 1.4,
                                            color: Color(0xFFFFB4BE),
                                            fontWeight: FontWeight.w500,
                                          ),
                                        ),
                                      ],
                                    ],
                                  ),
                                ),
                                if (hasError) ...[
                                  const SizedBox(height: 12),
                                  FilledButton.icon(
                                    onPressed: _send,
                                    icon: const Icon(Icons.refresh),
                                    label: const Text('Coba Kirim Ulang'),
                                    style: FilledButton.styleFrom(
                                      backgroundColor: SigapColors.sigap,
                                      minimumSize: const Size.fromHeight(48),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  OutlinedButton(
                                    onPressed: () => Navigator.of(
                                      context,
                                    ).popUntil((route) => route.isFirst),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: Colors.white,
                                      backgroundColor: const Color(0x17FFFFFF),
                                      side: const BorderSide(
                                        color: Color(0x47FFFFFF),
                                      ),
                                      minimumSize: const Size.fromHeight(46),
                                    ),
                                    child: const Text('Kembali ke Beranda'),
                                  ),
                                ],
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _ring(
    double diameter,
    Color fill,
    Color border,
    double borderWidth,
  ) => Container(
    width: diameter,
    height: diameter,
    decoration: BoxDecoration(
      color: fill,
      shape: BoxShape.circle,
      border: Border.all(color: border, width: borderWidth),
    ),
  );

  Widget _stepRow({
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
    required bool highlighted,
  }) {
    return Row(
      children: [
        Container(
          width: 22,
          height: 22,
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.2),
            shape: BoxShape.circle,
            border: Border.all(color: color.withValues(alpha: 0.8)),
          ),
          alignment: Alignment.center,
          child: Icon(icon, size: 12, color: color),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  color: highlighted ? Colors.white : const Color(0xFFB8C2D1),
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                ),
              ),
              Text(
                subtitle,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: Color(0xFFB8C2D1),
                  fontSize: 10.5,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
