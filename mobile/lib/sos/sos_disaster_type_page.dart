import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'sos_location_page.dart';

class SosDisasterTypePage extends StatefulWidget {
  const SosDisasterTypePage({super.key});

  @override
  State<SosDisasterTypePage> createState() => _SosDisasterTypePageState();
}

class _SosDisasterTypePageState extends State<SosDisasterTypePage> {
  static const Color _red = Color(0xFFD2002F);
  static const List<({String key, String label, IconData icon, Color color})>
  _types = [
    (
      key: 'gempa',
      label: 'Gempa Bumi',
      icon: Icons.cyclone,
      color: Color(0xFFD2002F),
    ),
    (
      key: 'banjir',
      label: 'Banjir',
      icon: Icons.flood,
      color: Color(0xFF1688D4),
    ),
    (
      key: 'longsor',
      label: 'Longsor',
      icon: Icons.landscape,
      color: Color(0xFFB8660B),
    ),
    (
      key: 'kebakaran',
      label: 'Kebakaran',
      icon: Icons.local_fire_department,
      color: Color(0xFFE75D2A),
    ),
    (
      key: 'tsunami',
      label: 'Tsunami',
      icon: Icons.waves,
      color: Color(0xFF087BC3),
    ),
  ];

  String? _selectedType;

  Future<void> _continue() async {
    final selectedType = _selectedType;
    if (selectedType == null) return;

    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => SosLocationPage(disasterType: selectedType),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Panggilan Darurat SOS'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(24, 14, 24, 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Pilih Jenis Keadaan Darurat',
                    style: TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.w600,
                      color: SigapColors.inkOf(context),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Pilih jenis bencana atau kondisi yang sedang Anda alami.',
                    style: TextStyle(
                      fontSize: 15,
                      height: 1.4,
                      color: SigapColors.slateOf(context),
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: ListView.separated(
                padding: const EdgeInsets.symmetric(horizontal: 24),
                itemCount: _types.length,
                separatorBuilder: (_, index) => const SizedBox(height: 12),
                itemBuilder: (context, index) {
                  final type = _types[index];
                  final selected = _selectedType == type.key;
                  return SigapCivicCard(
                    onTap: () => setState(() => _selectedType = type.key),
                    borderRadius: 12,
                    borderColor: selected
                        ? _red
                        : SigapColors.borderOf(context),
                    borderWidth: selected ? 2 : 1,
                    backgroundColor: selected
                        ? SigapColors.surfaceAltOf(context)
                        : SigapColors.surfaceOf(context),
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      children: [
                        Container(
                          width: 46,
                          height: 46,
                          decoration: BoxDecoration(
                            color: type.color.withValues(alpha: 0.16),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(
                            type.icon,
                            color: type.color,
                            size: 26,
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Text(
                            type.label,
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                              color: SigapColors.inkOf(context),
                            ),
                          ),
                        ),
                        if (selected)
                          const Icon(Icons.check_circle, color: _red),
                      ],
                    ),
                  );
                },
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(24, 12, 24, 20),
              child: FilledButton(
                onPressed: _selectedType == null ? null : _continue,
                style: FilledButton.styleFrom(
                  backgroundColor: _red,
                  minimumSize: const Size.fromHeight(54),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                child: const Text('Lanjutkan', style: TextStyle(fontSize: 18)),
              ),
            ),
          ],
        ),
      ),
      ),
    );
  }
}
