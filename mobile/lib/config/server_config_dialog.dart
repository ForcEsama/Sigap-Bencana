import 'package:http/http.dart' as http;
import 'package:material_ui/material_ui.dart';

import 'api_config.dart';

/// Opens a dialog that lets the user update and test the Laravel API server URL
/// directly on the phone (Wi-Fi LAN IP or HTTPS tunnel) without a USB cable.
Future<bool> showServerConfigDialog(BuildContext context) async {
  final changed = await showDialog<bool>(
    context: context,
    builder: (_) => const _ServerConfigDialog(),
  );

  return changed == true;
}

class _ServerConfigDialog extends StatefulWidget {
  const _ServerConfigDialog();

  @override
  State<_ServerConfigDialog> createState() => _ServerConfigDialogState();
}

class _ServerConfigDialogState extends State<_ServerConfigDialog> {
  static const Color _sigap = Color(0xFFD2002F);

  late final TextEditingController _controller;
  bool _testing = false;
  bool _discovering = false;
  bool _saving = false;
  String? _statusMessage;
  bool _statusOk = false;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: ApiConfig.baseUrl);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _testConnection() async {
    final normalized = ApiConfig.normalizeBaseUrl(_controller.text);
    if (normalized == null) {
      setState(() {
        _statusOk = false;
        _statusMessage =
            'Format URL tidak valid. Contoh: 192.168.18.31:8000 atau https://nama.ngrok-free.app';
      });
      return;
    }

    setState(() {
      _testing = true;
      _statusMessage = 'Menguji koneksi ke $normalized...';
      _statusOk = false;
    });

    try {
      final response = await http
          .get(
            Uri.parse('$normalized/v1/map/risk-layers'),
            headers: const {
              'Accept': 'application/json',
              'ngrok-skip-browser-warning': 'true',
            },
          )
          .timeout(const Duration(seconds: 8));

      if (!mounted) return;
      final ok = response.statusCode == 200;
      setState(() {
        _testing = false;
        _statusOk = ok;
        _statusMessage = ok
            ? 'Berhasil terhubung ke server Laravel.'
            : 'Server merespons HTTP ${response.statusCode}. Pastikan backend berjalan.';
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _testing = false;
        _statusOk = false;
        _statusMessage =
            'Tidak dapat menjangkau server. Pastikan HP & laptop di Wi-Fi sama (atau jalankan .\\dev.ps1 -Tunnel).';
      });
    }
  }

  Future<void> _autoDiscover() async {
    setState(() {
      _discovering = true;
      _statusOk = false;
      _statusMessage = 'Mencari server dev.ps1 di Wi-Fi yang sama...';
    });

    final discovered = await ApiConfig.discoverLanServer();
    if (!mounted) return;

    if (discovered != null) {
      _controller.text = discovered;
      setState(() {
        _discovering = false;
        _statusOk = true;
        _statusMessage = 'Server ditemukan & disimpan otomatis: $discovered';
      });
    } else {
      setState(() {
        _discovering = false;
        _statusOk = false;
        _statusMessage =
            'Server tidak ditemukan di Wi-Fi. Pastikan .\\dev.ps1 aktif dan HP di Wi-Fi yang sama.';
      });
    }
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    try {
      final saved = await ApiConfig.setCustomBaseUrl(_controller.text);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Alamat server disimpan: $saved')),
      );
      Navigator.of(context).pop(true);
    } on FormatException catch (error) {
      if (!mounted) return;
      setState(() {
        _saving = false;
        _statusOk = false;
        _statusMessage = error.message;
      });
    }
  }

  Future<void> _reset() async {
    await ApiConfig.resetBaseUrl();
    if (!mounted) return;
    _controller.text = ApiConfig.baseUrl;
    setState(() {
      _statusOk = true;
      _statusMessage = 'Dikembalikan ke default: ${ApiConfig.defaultBaseUrl}';
    });
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text(
        'Alamat Server API',
        style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
      ),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Masukkan IP Wi-Fi laptop (contoh: 192.168.18.31:8000) atau URL HTTPS ngrok agar aplikasi terhubung ke database tanpa kabel USB.',
              style: TextStyle(fontSize: 12.5, height: 1.45),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _controller,
              keyboardType: TextInputType.url,
              autocorrect: false,
              decoration: const InputDecoration(
                labelText: 'URL / IP Server',
                hintText: '192.168.18.31:8000',
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: _testing || _discovering || _saving
                  ? null
                  : _autoDiscover,
              icon: _discovering
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.radar, size: 18),
              label: Text(
                _discovering ? 'Mencari di Wi-Fi...' : 'Cari Otomatis (Wi-Fi)',
              ),
            ),
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: _testing || _discovering || _saving
                  ? null
                  : _testConnection,
              icon: _testing
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.wifi_find, size: 18),
              label: Text(_testing ? 'Menguji...' : 'Uji Koneksi'),
            ),
            if (_statusMessage != null) ...[
              const SizedBox(height: 10),
              Text(
                _statusMessage!,
                style: TextStyle(
                  fontSize: 12,
                  color: _statusOk ? Colors.green.shade700 : _sigap,
                ),
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: _saving ? null : _reset,
          child: const Text('Reset Default'),
        ),
        TextButton(
          onPressed: _saving ? null : () => Navigator.of(context).pop(false),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: _saving ? null : _save,
          style: FilledButton.styleFrom(backgroundColor: _sigap),
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}
