import 'package:material_ui/material_ui.dart';

import '../evacuation/evacuation_post.dart';
import '../services/auth_service.dart';
import '../theme/sigap_theme.dart';
import 'admin_evacuation_service.dart';

class AdminEvacuationPage extends StatefulWidget {
  const AdminEvacuationPage({super.key, this.service});

  final AdminEvacuationService? service;

  @override
  State<AdminEvacuationPage> createState() => _AdminEvacuationPageState();
}

class _AdminEvacuationPageState extends State<AdminEvacuationPage> {
  static const Color _pink = Color(0xFFFFECED);
  static const Color _red = Color(0xFFD2002F);

  late final AdminEvacuationService _service =
      widget.service ?? AdminEvacuationService();
  late final bool _ownsService = widget.service == null;
  List<EvacuationPost> _posts = const [];
  String? _error;
  bool _loading = true;
  bool _saving = false;
  String _statusFilter = '';
  final TextEditingController _searchController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadPosts();
  }

  @override
  void dispose() {
    _searchController.dispose();
    if (_ownsService) _service.close();
    super.dispose();
  }

  Future<void> _loadPosts() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final posts = await _service.fetchInventory(
        status: _statusFilter,
        search: _searchController.text.trim(),
      );
      if (!mounted) return;
      setState(() {
        _posts = posts;
        _loading = false;
      });
    } on AdminEvacuationException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      }
    }
  }

  Future<void> _runOperation(Future<void> Function() operation) async {
    if (_saving) return;
    setState(() => _saving = true);
    try {
      await operation();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Perubahan operasional tersimpan.')),
      );
      await _loadPosts();
    } on AdminEvacuationException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _changeStatus(EvacuationPost post) async {
    final selection = await _statusDialog(post.status);
    if (selection == null || !mounted) return;
    final confirmed = await _confirm(
      'Ubah status lokasi?',
      'Status ${post.name} akan diubah menjadi ${_statusLabel(selection.status)}. Alasan perubahan akan dicatat di riwayat.',
    );
    if (!confirmed || !mounted) return;
    await _runOperation(
      () => _service.updateStatus(
        post.recordId!,
        status: selection.status,
        reason: selection.reason,
      ),
    );
  }

  Future<void> _changeOccupancy(EvacuationPost post) async {
    final input = await _occupancyDialog(post);
    if (input == null || !mounted) return;
    final confirmed = await _confirm(
      'Perbarui jumlah penghuni?',
      'Jumlah penghuni ${post.name} akan diatur menjadi ${input.occupancy}. Alasan perubahan akan dicatat.',
    );
    if (!confirmed || !mounted) return;
    await _runOperation(
      () => _service.updateOccupancy(
        post.recordId!,
        currentOccupancy: input.occupancy,
        reason: input.reason,
      ),
    );
  }

  Future<void> _showHistory(EvacuationPost post) async {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: _pink,
      builder: (context) => _OperationalHistorySheet(
        post: post,
        loadHistory: () => _service.fetchHistory(post.recordId!),
      ),
    );
  }

  Future<void> _showPostDetails(EvacuationPost post) async {
    try {
      final details = await _service.fetchPost(post.recordId!);
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(details['name']?.toString() ?? post.name),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(details['address']?.toString() ?? 'Alamat tidak tersedia'),
                Text('Status: ${details['status'] ?? 'Tidak tersedia'}'),
                Text(
                  'Koordinat: ${details['latitude'] ?? '—'}, ${details['longitude'] ?? '—'}',
                ),
                Text(
                  'Wilayah: ${details['administrative_area']?['district_name'] ?? 'Tidak tersedia'} · ${details['administrative_area']?['province_name'] ?? ''}',
                ),
                Text(
                  'Sumber: ${details['source']?['name'] ?? 'Tidak tersedia'}',
                ),
                Text(
                  'Provenance terverifikasi: ${(details['verified_provenance'] as List? ?? const []).length}',
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
          ],
        ),
      );
    } on AdminEvacuationException catch (error) {
      if (!mounted) return;
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      } else {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
  }

  Future<bool> _confirm(String title, String message) async {
    return await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
            title: Text(title),
            content: Text(message),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Batal'),
              ),
              FilledButton(
                style: FilledButton.styleFrom(backgroundColor: _red),
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Konfirmasi'),
              ),
            ],
          ),
        ) ??
        false;
  }

  Future<_StatusInput?> _statusDialog(String currentStatus) async {
    final reasonController = TextEditingController();
    var selectedStatus = currentStatus;
    final result = await showDialog<_StatusInput>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Perbarui status operasional'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: selectedStatus,
                decoration: const InputDecoration(labelText: 'Status'),
                items: _statuses
                    .map(
                      (status) => DropdownMenuItem(
                        value: status,
                        child: Text(_statusLabel(status)),
                      ),
                    )
                    .toList(growable: false),
                onChanged: (value) {
                  if (value != null) {
                    setDialogState(() => selectedStatus = value);
                  }
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: reasonController,
                minLines: 2,
                maxLines: 4,
                maxLength: 2000,
                decoration: const InputDecoration(
                  labelText: 'Alasan perubahan',
                  border: OutlineInputBorder(),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () {
                final reason = reasonController.text.trim();
                if (reason.length < 3) return;
                Navigator.pop(context, _StatusInput(selectedStatus, reason));
              },
              style: FilledButton.styleFrom(backgroundColor: _red),
              child: const Text('Lanjutkan'),
            ),
          ],
        ),
      ),
    );
    reasonController.dispose();
    return result;
  }

  Future<_OccupancyInput?> _occupancyDialog(EvacuationPost post) async {
    final occupancyController = TextEditingController(
      text: post.currentOccupancy?.toString() ?? '0',
    );
    final reasonController = TextEditingController();
    final result = await showDialog<_OccupancyInput>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Perbarui jumlah penghuni'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: occupancyController,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(
                labelText: 'Jumlah penghuni',
                helperText: post.capacity == null
                    ? 'Kapasitas lokasi tidak tersedia.'
                    : 'Kapasitas: ${post.capacity}',
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: reasonController,
              minLines: 2,
              maxLines: 4,
              maxLength: 2000,
              decoration: const InputDecoration(
                labelText: 'Alasan perubahan',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              final occupancy = int.tryParse(occupancyController.text.trim());
              final reason = reasonController.text.trim();
              if (occupancy == null || occupancy < 0 || reason.length < 3) {
                return;
              }
              Navigator.pop(context, _OccupancyInput(occupancy, reason));
            },
            style: FilledButton.styleFrom(backgroundColor: _red),
            child: const Text('Lanjutkan'),
          ),
        ],
      ),
    );
    occupancyController.dispose();
    reasonController.dispose();
    return result;
  }

  @override
  Widget build(BuildContext context) {
    return Theme(
      data: SigapTheme.light,
      child: Scaffold(
      backgroundColor: _pink,
      appBar: AppBar(
        backgroundColor: _pink,
        title: const Text('Operasional Evakuasi'),
        actions: [
          IconButton(
            onPressed: _loadPosts,
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: _red))
          : _error != null
          ? _errorState()
          : _postList(),
      ),
    );
  }

  Widget _errorState() => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.cloud_off_outlined, size: 42),
          const SizedBox(height: 12),
          Text(_error!, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _loadPosts,
            icon: const Icon(Icons.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      ),
    ),
  );

  Widget _postList() {
    return RefreshIndicator(
      onRefresh: _loadPosts,
      color: _red,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _infoCard(
            'Inventaris admin mencakup seluruh lokasi, termasuk yang inactive dan belum tampil untuk masyarakat. Status operasional dan riwayat tetap dikelola melalui API admin.',
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _searchController,
            decoration: InputDecoration(
              labelText: 'Cari nama atau alamat',
              suffixIcon: IconButton(
                onPressed: _loadPosts,
                icon: const Icon(Icons.search),
              ),
              filled: true,
              fillColor: Colors.white,
            ),
            onSubmitted: (_) => _loadPosts(),
          ),
          const SizedBox(height: 8),
          DropdownButtonFormField<String>(
            initialValue: _statusFilter,
            decoration: const InputDecoration(
              labelText: 'Filter status',
              filled: true,
              fillColor: Colors.white,
            ),
            items:
                const [
                      ('', 'Semua status'),
                      ('active', 'Aktif'),
                      ('available', 'Tersedia'),
                      ('almost_full', 'Hampir penuh'),
                      ('full', 'Penuh'),
                      ('inactive', 'Tidak aktif'),
                    ]
                    .map(
                      (item) => DropdownMenuItem(
                        value: item.$1,
                        child: Text(item.$2),
                      ),
                    )
                    .toList(growable: false),
            onChanged: (value) {
              if (value != null) {
                setState(() => _statusFilter = value);
                _loadPosts();
              }
            },
          ),
          const SizedBox(height: 14),
          if (_posts.isEmpty)
            _infoCard(
              'Belum ada lokasi operasional yang tersedia untuk dikelola.',
            )
          else
            ..._posts.map(_postCard),
        ],
      ),
    );
  }

  Widget _infoCard(String message) => Container(
    padding: const EdgeInsets.all(15),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
    ),
    child: Text(message, style: const TextStyle(height: 1.4)),
  );

  Widget _postCard(EvacuationPost post) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFFFD5DC)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  post.name,
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
              ),
              IconButton(
                tooltip: 'Detail lokasi',
                onPressed: () => _showPostDetails(post),
                icon: const Icon(Icons.info_outline, color: _red),
              ),
            ],
          ),
          if (post.address.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(post.address, style: const TextStyle(color: Colors.black54)),
          ],
          const SizedBox(height: 8),
          Text('Status: ${post.statusLabel}'),
          Text(
            'Penghuni: ${post.currentOccupancy ?? 'Tidak tersedia'}${post.capacity == null ? '' : ' / ${post.capacity}'}',
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              OutlinedButton.icon(
                onPressed: _saving ? null : () => _changeStatus(post),
                icon: const Icon(Icons.sync_alt),
                label: const Text('Status'),
              ),
              OutlinedButton.icon(
                onPressed: _saving ? null : () => _changeOccupancy(post),
                icon: const Icon(Icons.people_outline),
                label: const Text('Penghuni'),
              ),
              TextButton.icon(
                onPressed: () => _showHistory(post),
                icon: const Icon(Icons.history),
                label: const Text('Riwayat'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

const List<String> _statuses = [
  'active',
  'available',
  'almost_full',
  'full',
  'inactive',
];

String _statusLabel(String status) => switch (status) {
  'active' => 'Aktif',
  'available' => 'Tersedia',
  'almost_full' => 'Hampir penuh',
  'full' => 'Penuh',
  'inactive' => 'Tidak aktif',
  _ => status,
};

class _StatusInput {
  const _StatusInput(this.status, this.reason);

  final String status;
  final String reason;
}

class _OccupancyInput {
  const _OccupancyInput(this.occupancy, this.reason);

  final int occupancy;
  final String reason;
}

class _OperationalHistorySheet extends StatefulWidget {
  const _OperationalHistorySheet({
    required this.post,
    required this.loadHistory,
  });

  final EvacuationPost post;
  final Future<List<AdminEvacuationEvent>> Function() loadHistory;

  @override
  State<_OperationalHistorySheet> createState() =>
      _OperationalHistorySheetState();
}

class _OperationalHistorySheetState extends State<_OperationalHistorySheet> {
  late final Future<List<AdminEvacuationEvent>> _history = widget.loadHistory();

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: SizedBox(
        height: MediaQuery.sizeOf(context).height * 0.72,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Text(
                'Riwayat · ${widget.post.name}',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            Expanded(
              child: FutureBuilder<List<AdminEvacuationEvent>>(
                future: _history,
                builder: (context, snapshot) {
                  if (snapshot.hasError) {
                    final error = snapshot.error;
                    return Center(
                      child: Padding(
                        padding: const EdgeInsets.all(20),
                        child: Text(
                          error is AdminEvacuationException
                              ? error.message
                              : 'Riwayat belum dapat dimuat.',
                          textAlign: TextAlign.center,
                        ),
                      ),
                    );
                  }
                  if (!snapshot.hasData) {
                    return const Center(
                      child: CircularProgressIndicator(
                        color: Color(0xFFD2002F),
                      ),
                    );
                  }
                  final events = snapshot.data!;
                  if (events.isEmpty) {
                    return const Center(
                      child: Text('Belum ada riwayat operasional.'),
                    );
                  }
                  return ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 20),
                    itemCount: events.length,
                    itemBuilder: (context, index) {
                      final event = events[index];
                      return Card(
                        color: Colors.white,
                        child: ListTile(
                          title: Text(event.actionType),
                          subtitle: Text(
                            [
                              if (event.actor?.isNotEmpty == true) event.actor!,
                              if (event.reason.isNotEmpty) event.reason,
                              event.occurredAt,
                            ].join('\n'),
                          ),
                          isThreeLine: true,
                        ),
                      );
                    },
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}
