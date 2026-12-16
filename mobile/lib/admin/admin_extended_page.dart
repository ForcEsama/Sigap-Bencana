import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../services/auth_service.dart';
import '../theme/sigap_theme.dart';
import 'admin_extended_service.dart';

class AdminExtendedPage extends StatefulWidget {
  const AdminExtendedPage({super.key, this.service});
  final AdminExtendedService? service;

  @override
  State<AdminExtendedPage> createState() => _AdminExtendedPageState();
}

class _AdminExtendedPageState extends State<AdminExtendedPage>
    with SingleTickerProviderStateMixin {
  static const _red = Color(0xFFD2002F);
  static const _pink = Color(0xFFFFECED);
  late final AdminExtendedService _service =
      widget.service ?? AdminExtendedService();
  late final bool _ownsService = widget.service == null;
  late final TabController _tabs = TabController(length: 2, vsync: this)
    ..addListener(_reloadOnTab);
  List<dynamic> _candidates = const [];
  List<dynamic> _warnings = const [];
  bool _loading = true;
  String? _error;
  String _candidateStatus = '';
  final TextEditingController _sourceFilter = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _tabs.removeListener(_reloadOnTab);
    _tabs.dispose();
    _sourceFilter.dispose();
    if (_ownsService) _service.close();
    super.dispose();
  }

  void _reloadOnTab() {
    if (!_tabs.indexIsChanging) _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        _service.get(
          Uri.parse(ApiConfig.adminEvacuationCandidates)
              .replace(
                queryParameters: {
                  if (_candidateStatus.isNotEmpty) 'status': _candidateStatus,
                  if (_sourceFilter.text.trim().isNotEmpty)
                    'source': _sourceFilter.text.trim(),
                },
              )
              .toString(),
        ),
        _service.get(ApiConfig.adminEarlyWarnings),
      ]);
      if (!mounted) return;
      setState(() {
        _candidates = _items(results[0]);
        _warnings = _items(results[1]);
        _loading = false;
      });
    } on AdminExtendedException catch (error) {
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      }
      if (mounted) {
        setState(() {
          _error = error.message;
          _loading = false;
        });
      }
    }
  }

  List<dynamic> _items(Map<String, dynamic> response) {
    final data = response['data'];
    if (data is List) return data;
    if (data is Map<String, dynamic> && data['data'] is List) {
      return data['data'] as List;
    }
    return const [];
  }

  Future<void> _candidateDetail(Map<String, dynamic> item) async {
    final id = (item['id'] as num).toInt();
    try {
      final result = await _service.get(ApiConfig.adminEvacuationCandidate(id));
      final data = result['data'] as Map<String, dynamic>;
      if (!mounted) return;
      await Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => _CandidateDetailPage(
            candidate: data,
            service: _service,
            onChanged: _load,
          ),
        ),
      );
      await _load();
    } on AdminExtendedException catch (error) {
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      }
      _show(error.message);
    }
  }

  Future<void> _warningDetail(Map<String, dynamic> item) async {
    try {
      final id = (item['id'] as num).toInt();
      final response = await _service.get(ApiConfig.adminEarlyWarning(id));
      final warning = response['data'] as Map<String, dynamic>;
      if (!mounted) return;
      await Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) =>
              _WarningRegionsPage(warning: warning, service: _service),
        ),
      );
      await _load();
    } on AdminExtendedException catch (error) {
      _show(error.message);
    }
  }

  void _show(String text) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
    }
  }

  @override
  Widget build(BuildContext context) => Theme(
    data: SigapTheme.light,
    child: Scaffold(
    backgroundColor: _pink,
    appBar: AppBar(
      backgroundColor: _pink,
      title: const Text('Review & Peringatan'),
      bottom: TabBar(
        controller: _tabs,
        labelColor: _red,
        tabs: const [
          Tab(text: 'Kandidat evakuasi'),
          Tab(text: 'Peringatan'),
        ],
      ),
      actions: [
        IconButton(
          onPressed: _load,
          icon: const Icon(Icons.refresh),
          tooltip: 'Muat ulang',
        ),
      ],
    ),
    body: _loading
        ? const Center(child: CircularProgressIndicator(color: _red))
        : _error != null
        ? Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(_error!, textAlign: TextAlign.center),
                TextButton(onPressed: _load, child: const Text('Coba lagi')),
              ],
            ),
          )
        : TabBarView(
            controller: _tabs,
            children: [
              _candidateTab(),
              _list(
                _warnings,
                'Belum ada peringatan.',
                (item) => _warningDetail(item as Map<String, dynamic>),
              ),
            ],
          ),
    ),
  );

  Widget _list(
    List<dynamic> items,
    String empty,
    ValueChanged<dynamic> onTap, {
    bool candidate = false,
  }) => RefreshIndicator(
    onRefresh: _load,
    color: _red,
    child: items.isEmpty
        ? ListView(
            children: [
              const SizedBox(height: 180),
              Center(child: Text(empty)),
            ],
          )
        : ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            itemBuilder: (context, index) {
              final item = items[index] as Map<String, dynamic>;
              return Card(
                color: Colors.white,
                child: ListTile(
                  onTap: () => onTap(item),
                  leading: Icon(
                    candidate
                        ? Icons.fact_check_outlined
                        : Icons.warning_amber_rounded,
                    color: _red,
                  ),
                  title: Text(
                    item['name']?.toString() ??
                        item['title']?.toString() ??
                        'Tanpa judul',
                  ),
                  subtitle: Text(
                    candidate
                        ? '${item['source'] ?? item['source_slug'] ?? 'Sumber tidak tersedia'} · ${item['verification_status'] ?? 'status tidak tersedia'} · v${item['revision_number'] ?? '—'}'
                        : '${item['disaster_type'] ?? 'Peringatan'} · ${item['status'] ?? ''}\nWilayah: ${item['affected_area'] ?? 'Tidak tersedia'}',
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                  trailing: const Icon(Icons.chevron_right),
                ),
              );
            },
          ),
  );

  Widget _candidateTab() => Column(
    children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
        child: Column(
          children: [
            DropdownButtonFormField<String>(
              initialValue: _candidateStatus,
              decoration: const InputDecoration(
                labelText: 'Status review',
                filled: true,
                fillColor: Colors.white,
              ),
              items:
                  const [
                        ('', 'Semua status'),
                        ('pending_review', 'Menunggu review'),
                        ('needs_revision', 'Perlu revisi'),
                        ('verified', 'Terverifikasi'),
                        ('rejected', 'Ditolak'),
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
                  setState(() => _candidateStatus = value);
                  _load();
                }
              },
            ),
            const SizedBox(height: 8),
            TextField(
              controller: _sourceFilter,
              decoration: InputDecoration(
                labelText: 'Slug sumber (opsional)',
                suffixIcon: IconButton(
                  onPressed: _load,
                  icon: const Icon(Icons.search),
                ),
                filled: true,
                fillColor: Colors.white,
              ),
              onSubmitted: (_) => _load(),
            ),
          ],
        ),
      ),
      Expanded(
        child: _list(
          _candidates,
          'Belum ada kandidat yang cocok.',
          (item) => _candidateDetail(item as Map<String, dynamic>),
          candidate: true,
        ),
      ),
    ],
  );
}

class _CandidateDetailPage extends StatefulWidget {
  const _CandidateDetailPage({
    required this.candidate,
    required this.service,
    required this.onChanged,
  });
  final Map<String, dynamic> candidate;
  final AdminExtendedService service;
  final Future<void> Function() onChanged;
  @override
  State<_CandidateDetailPage> createState() => _CandidateDetailPageState();
}

class _CandidateDetailPageState extends State<_CandidateDetailPage> {
  static const _red = Color(0xFFD2002F);
  bool _saving = false;
  Map<String, dynamic> get _candidate => widget.candidate;
  int get _id => (_candidate['id'] as num).toInt();

  Future<String?> _input(
    String title, {
    String hint = 'Alasan atau bukti pemeriksaan',
  }) async {
    final controller = TextEditingController();
    final result = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(title),
        content: TextField(
          controller: controller,
          minLines: 2,
          maxLines: 5,
          maxLength: 2000,
          decoration: InputDecoration(hintText: hint),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (controller.text.trim().length >= 3) {
                Navigator.pop(context, controller.text.trim());
              }
            },
            child: const Text('Kirim'),
          ),
        ],
      ),
    );
    controller.dispose();
    return result;
  }

  Future<void> _send(String action, Map<String, Object?> body) async {
    setState(() => _saving = true);
    try {
      final response = await widget.service.post(
        ApiConfig.adminCandidateAction(_id, action),
        body,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            response['message']?.toString() ?? 'Tindakan berhasil.',
          ),
        ),
      );
      await widget.onChanged();
      if (mounted) Navigator.pop(context);
    } on AdminExtendedException catch (error) {
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      }
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _decide(String decision) async {
    final reason = await _input(
      decision == 'rejected' ? 'Alasan penolakan' : 'Instruksi revisi',
    );
    if (reason == null || !mounted) return;
    await _send('decision', {'decision': decision, 'reason': reason});
  }

  Future<void> _approve() async {
    final allowed = (_candidate['approval_targets'] as List? ?? const [])
        .cast<String>();
    var target = allowed.length == 1 ? allowed.single : 'existing';
    int? postId;
    if (allowed.length > 1) {
      final selected = await showDialog<String>(
        context: context,
        builder: (context) => SimpleDialog(
          title: const Text('Target approval'),
          children: [
            SimpleDialogOption(
              onPressed: () => Navigator.pop(context, 'new'),
              child: const Text('Buat lokasi baru'),
            ),
            SimpleDialogOption(
              onPressed: () => Navigator.pop(context, 'existing'),
              child: const Text('Tautkan lokasi existing'),
            ),
          ],
        ),
      );
      if (selected == null || !mounted) return;
      target = selected;
    }
    if (target == 'existing') {
      postId = await _selectExistingPost();
      if (postId == null || !mounted) return;
    }
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Setujui kandidat?'),
        content: const Text(
          'Approval akan memakai workflow backend. Post baru tetap dibuat inactive dan tidak otomatis aktif untuk publik.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Setujui'),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      await _send('approve', {'target': target, 'evacuation_post_id': ?postId});
    }
  }

  Future<int?> _selectExistingPost() async {
    var search = '';
    var loading = true;
    var started = false;
    String? error;
    List<Map<String, dynamic>> posts = const [];

    Future<void> loadPosts(
      BuildContext dialogContext,
      void Function(void Function()) setDialogState,
    ) async {
      setDialogState(() {
        loading = true;
        error = null;
      });
      try {
        posts = await widget.service.fetchVerifiedEvacuationTargets(
          search: search,
        );
      } on AdminExtendedException catch (exception) {
        error = exception.message;
        if (exception.statusCode == 401) {
          await AuthService.clearSession();
          if (mounted) {
            Navigator.of(context)
                .pushNamedAndRemoveUntil('/welcome', (_) => false);
          }
        }
      }
      if (!dialogContext.mounted) return;
      setDialogState(() => loading = false);
    }

    return showDialog<int>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) {
          if (!started) {
            started = true;
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (dialogContext.mounted && loading) {
                loadPosts(dialogContext, setDialogState);
              }
            });
          }

          return AlertDialog(
            title: const Text('Pilih lokasi terverifikasi'),
            content: SizedBox(
              width: double.maxFinite,
              height: 420,
              child: Column(
                children: [
                  TextField(
                    decoration: InputDecoration(
                      labelText: 'Cari nama atau alamat',
                      suffixIcon: IconButton(
                        onPressed: loading
                            ? null
                            : () => loadPosts(dialogContext, setDialogState),
                        icon: const Icon(Icons.search),
                      ),
                    ),
                    onChanged: (value) => search = value,
                    onSubmitted: (_) =>
                        loadPosts(dialogContext, setDialogState),
                  ),
                  const SizedBox(height: 12),
                  Expanded(
                    child: loading
                        ? const Center(child: CircularProgressIndicator())
                        : error != null
                        ? Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(error!, textAlign: TextAlign.center),
                                TextButton(
                                  onPressed: () =>
                                      loadPosts(dialogContext, setDialogState),
                                  child: const Text('Coba lagi'),
                                ),
                              ],
                            ),
                          )
                        : posts.isEmpty
                        ? const Center(
                            child: Text(
                              'Tidak ada lokasi dengan provenance terverifikasi.',
                              textAlign: TextAlign.center,
                            ),
                          )
                        : ListView.separated(
                            itemCount: posts.length,
                            separatorBuilder: (context, index) =>
                                const Divider(height: 1),
                            itemBuilder: (context, index) {
                              final post = posts[index];
                              return ListTile(
                                contentPadding: EdgeInsets.zero,
                                title: Text(
                                  post['name']?.toString() ?? 'Lokasi',
                                ),
                                subtitle: Text(
                                  '${post['address'] ?? 'Alamat tidak tersedia'}\nStatus: ${post['status'] ?? 'Tidak tersedia'}',
                                ),
                                isThreeLine: true,
                                onTap: () => Navigator.pop(
                                  dialogContext,
                                  (post['id'] as num).toInt(),
                                ),
                              );
                            },
                          ),
                  ),
                ],
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext),
                child: const Text('Batal'),
              ),
            ],
          );
        },
      ),
    );
  }

  Future<void> _verifyCoordinates() async {
    final evidence = await _input(
      'Referensi bukti koordinat',
      hint: 'URL/dokumen atau dasar pemeriksaan yang dapat diaudit',
    );
    if (evidence == null || !mounted) return;
    await _send('verify-coordinates', {
      'evidence_reference': evidence,
      'confirm_coordinates': 'accepted',
      'coordinate_fingerprint': _candidate['coordinate_fingerprint'],
    });
  }

  @override
  Widget build(BuildContext context) {
    final reviews = (_candidate['reviews'] as List? ?? const [])
        .cast<Map<String, dynamic>>();
    final revisions = (_candidate['revisions'] as List? ?? const [])
        .cast<Map<String, dynamic>>();
    return Scaffold(
      backgroundColor: const Color(0xFFFFECED),
      appBar: AppBar(
        title: const Text('Detail kandidat'),
        backgroundColor: const Color(0xFFFFECED),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _panel('Identitas', [
            Text(
              _candidate['name']?.toString() ?? 'Tanpa nama',
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w600),
            ),
            Text(_candidate['address']?.toString() ?? 'Alamat tidak tersedia'),
            Text('Status: ${_candidate['verification_status']}'),
            Text(
              'Sumber: ${_candidate['source'] ?? _candidate['source_slug'] ?? 'Tidak tersedia'}',
            ),
            Text('Kode lokasi: ${_candidate['import_location_code'] ?? '—'}'),
            Text('Checksum: ${_candidate['import_file_checksum'] ?? '—'}'),
            Text(
              'Group: ${_candidate['revision_group_key'] ?? '—'} · versi ${_candidate['revision_number'] ?? '—'} · parent ${_candidate['revision_of_record_id'] ?? '—'}',
            ),
            Text(
              'Pengaju: ${_candidate['submitted_by'] ?? 'Proses sistem / tidak tercatat'}',
            ),
            if (_candidate['latitude'] != null)
              Text(
                'Koordinat: ${_candidate['latitude']}, ${_candidate['longitude']}',
              ),
          ]),
          if (_candidate['approval_blocked_reason'] != null)
            _panel('Persyaratan approval', [
              Text(
                _candidate['approval_blocked_reason'].toString(),
                style: const TextStyle(color: _red),
              ),
            ]),
          if (_candidate['can_verify_coordinates'] == true)
            FilledButton.tonalIcon(
              onPressed: _saving ? null : _verifyCoordinates,
              icon: const Icon(Icons.my_location),
              label: const Text('Verifikasi koordinat dengan bukti'),
            ),
          if (_candidate['can_approve'] == true)
            FilledButton(
              onPressed: _saving ? null : _approve,
              style: FilledButton.styleFrom(backgroundColor: _red),
              child: const Text('Setujui'),
            ),
          if (_candidate['can_decide'] == true)
            Wrap(
              spacing: 8,
              children: [
                OutlinedButton(
                  onPressed: _saving ? null : () => _decide('needs_revision'),
                  child: const Text('Minta revisi'),
                ),
                OutlinedButton(
                  onPressed: _saving ? null : () => _decide('rejected'),
                  child: const Text('Tolak'),
                ),
              ],
            ),
          _panel(
            'Riwayat versi',
            revisions.isEmpty
                ? [const Text('Informasi versi tidak tersedia.')]
                : revisions
                      .map(
                        (r) => Text(
                          'v${r['revision_number'] ?? '—'} · ${r['verification_status']} · ${r['is_latest'] == true ? 'terbaru' : 'superseded'} · parent ${r['revision_of_record_id'] ?? '—'}',
                        ),
                      )
                      .toList(),
          ),
          _panel(
            'Riwayat review',
            reviews.isEmpty
                ? [const Text('Belum ada review.')]
                : reviews
                      .map(
                        (r) => Text(
                          '${r['decision']} · ${r['reviewer'] ?? 'Reviewer'} · ${r['reviewed_at'] ?? ''}\n${r['reason'] ?? ''}',
                        ),
                      )
                      .toList(),
          ),
        ],
      ),
    );
  }

  Widget _panel(String title, List<Widget> children) => Card(
    color: Colors.white,
    child: Padding(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 8),
          ...children,
        ],
      ),
    ),
  );
}

class _WarningRegionsPage extends StatefulWidget {
  const _WarningRegionsPage({required this.warning, required this.service});
  final Map<String, dynamic> warning;
  final AdminExtendedService service;
  @override
  State<_WarningRegionsPage> createState() => _WarningRegionsPageState();
}

class _WarningRegionsPageState extends State<_WarningRegionsPage> {
  static const _red = Color(0xFFD2002F);
  Map<String, dynamic>? _regions;
  String? _error;
  bool _loading = true;
  int get _id => (widget.warning['id'] as num).toInt();
  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await widget.service.get(
        ApiConfig.adminWarningDistricts(_id),
      );
      if (mounted) {
        setState(() {
          _regions = result['data'] as Map<String, dynamic>;
          _loading = false;
        });
      }
    } on AdminExtendedException catch (error) {
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      }
      if (mounted) {
        setState(() {
          _error = error.message;
          _loading = false;
        });
      }
    }
  }

  Future<void> _add() async {
    final available = (_regions?['available'] as List? ?? const [])
        .cast<Map<String, dynamic>>();
    final selected = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (context) {
        final searchController = TextEditingController();
        return StatefulBuilder(
          builder: (context, setDialogState) {
            final term = searchController.text.toLowerCase();
            final matches = available
                .where(
                  (item) =>
                      '${item['name']} ${item['province']} ${item['code']}'
                          .toLowerCase()
                          .contains(term),
                )
                .toList();
            return AlertDialog(
              title: const Text('Tambah wilayah terdampak'),
              content: SizedBox(
                width: 380,
                height: 420,
                child: Column(
                  children: [
                    TextField(
                      controller: searchController,
                      decoration: const InputDecoration(
                        labelText: 'Cari kabupaten/kota atau provinsi',
                        prefixIcon: Icon(Icons.search),
                      ),
                      onChanged: (_) => setDialogState(() {}),
                    ),
                    const SizedBox(height: 8),
                    Expanded(
                      child: ListView.builder(
                        itemCount: matches.length,
                        itemBuilder: (context, index) {
                          final item = matches[index];
                          return ListTile(
                            title: Text(item['name'].toString()),
                            subtitle: Text(
                              '${item['province']} · ${item['code']}',
                            ),
                            onTap: () => Navigator.pop(context, item),
                          );
                        },
                      ),
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('Batal'),
                ),
              ],
            );
          },
        );
      },
    );
    if (selected == null || !mounted) return;
    try {
      await widget.service.post(ApiConfig.adminWarningDistricts(_id), {
        'district_codes': [selected['code']],
      });
      await _load();
    } on AdminExtendedException catch (error) {
      if (error.statusCode == 401) {
        await AuthService.clearSession();
        if (mounted) {
          Navigator.of(context)
              .pushNamedAndRemoveUntil('/welcome', (_) => false);
        }
      }
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
  }

  Future<void> _remove(String code) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus asosiasi wilayah?'),
        content: Text(
          'Wilayah $code akan dilepas dari peringatan. Peringatan tetap tersimpan.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      await widget.service.delete(ApiConfig.adminWarningDistrict(_id, code));
      await _load();
    } on AdminExtendedException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: const Color(0xFFFFECED),
    appBar: AppBar(
      title: const Text('Wilayah terdampak'),
      backgroundColor: const Color(0xFFFFECED),
      actions: [
        IconButton(
          onPressed: _add,
          icon: const Icon(Icons.add_location_alt_outlined),
        ),
      ],
    ),
    body: _loading
        ? const Center(child: CircularProgressIndicator(color: _red))
        : _error != null
        ? Center(child: Text(_error!))
        : ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(
                widget.warning['title']?.toString() ?? 'Peringatan',
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w600,
                ),
              ),
              Text(
                '${widget.warning['disaster_type'] ?? 'Jenis tidak tersedia'} · status ${widget.warning['status'] ?? 'tidak tersedia'}',
              ),
              Text('Sumber: ${widget.warning['source'] ?? 'Tidak tersedia'}'),
              if (widget.warning['starts_at'] != null)
                Text('Mulai: ${widget.warning['starts_at']}'),
              if (widget.warning['expires_at'] != null)
                Text('Berakhir: ${widget.warning['expires_at']}'),
              const SizedBox(height: 12),
              for (final district
                  in (_regions?['linked'] as List? ?? const [])
                      .cast<Map<String, dynamic>>())
                Card(
                  color: Colors.white,
                  child: ListTile(
                    title: Text(district['district_name'].toString()),
                    subtitle: Text(
                      '${district['province_name']} · ${district['district_code']}',
                    ),
                    trailing: IconButton(
                      onPressed: () =>
                          _remove(district['district_code'].toString()),
                      icon: const Icon(
                        Icons.remove_circle_outline,
                        color: _red,
                      ),
                    ),
                  ),
                ),
              if ((_regions?['linked'] as List? ?? const []).isEmpty)
                const Card(
                  color: Colors.white,
                  child: Padding(
                    padding: EdgeInsets.all(16),
                    child: Text(
                      'Belum ada wilayah kabupaten/kota yang terhubung.',
                    ),
                  ),
                ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: _add,
                icon: const Icon(Icons.add),
                label: const Text('Tambah kode wilayah'),
              ),
              const Text(
                'Kode dan label wilayah divalidasi server memakai dataset IRBI 2025.',
              ),
            ],
          ),
  );
}
