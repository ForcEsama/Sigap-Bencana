import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';

/// Colours, radii and decoration shared by the native evacuation page.
///
/// The palette is the same one the risk map uses so both map screens read as
/// one product: a single crimson accent, warm off-white surfaces and neutral
/// text on top of the OpenStreetMap basemap.
class EvacuationStyle {
  const EvacuationStyle._();

  // Brand -------------------------------------------------------------------
  static const Color accent = SigapColors.sigap;
  static const Color accentText = Color(0xFFC9002C);
  static const Color accentSoft = SigapColors.blush;
  static const Color accentSoftBorder = Color(0xFFF6D9DE);

  // Surfaces ----------------------------------------------------------------
  static const Color mapBackground = Color(0xFFE8E7E5);
  static const Color pinkBackground = SigapColors.blush;
  static const Color surface = Color(0xFFFFFFFF);
  static const Color sheetBackground = Color(0xFFFBF8F9);
  static const Color fieldBackground = Color(0xFFF6F2F3);

  // Text --------------------------------------------------------------------
  static const Color ink = SigapColors.ink;
  static const Color muted = Color(0xFF6B6565);
  static const Color mutedDark = Color(0xFF555555);

  // Lines -------------------------------------------------------------------
  static const Color hairline = Color(0xFFEDE3E5);
  static const Color fieldBorder = Color(0xFFE7DADF);
  static const Color cardBorder = Color(0xFFEADCE0);
  static const Color handle = Color(0xFFD1D5DB);
  static const Color thumbnailBackground = Color(0xFFF3EDEE);

  // Map ---------------------------------------------------------------------
  static const Color currentLocation = Color(0xFF1686E8);

  // Planning candidates: deliberately amber so they never read as a verified
  // evacuation point.
  static const Color planning = Color(0xFF8A5200);
  static const Color planningBackground = Color(0xFFFFF4DE);
  static const Color planningBorder = Color(0xFFF3DFB4);
  static const Color planningText = Color(0xFF6B4A00);

  // Operational status ------------------------------------------------------
  static const Color statusAvailableText = Color(0xFF166534);
  static const Color statusAvailableBackground = Color(0xFFE7F5EC);
  static const Color statusFullText = Color(0xFF9F1239);
  static const Color statusFullBackground = Color(0xFFFDE8EC);
  static const Color statusAlmostText = Color(0xFF8A5200);
  static const Color statusAlmostBackground = Color(0xFFFFF1D6);
  static const Color statusInactiveText = Color(0xFF4B5563);
  static const Color statusInactiveBackground = Color(0xFFF1F0F1);

  // Radii -------------------------------------------------------------------
  static const double sheetRadius = 20;
  static const double cardRadius = 14;
  static const double fieldRadius = 12;
  static const double chipRadius = 9;

  // Elevation ---------------------------------------------------------------
  static const List<BoxShadow> softShadow = [
    BoxShadow(color: Color(0x1F000000), blurRadius: 8, offset: Offset(0, 2)),
  ];

  static const List<BoxShadow> panelShadow = [
    BoxShadow(color: Color(0x26000000), blurRadius: 12, offset: Offset(0, 3)),
  ];

  static const List<BoxShadow> sheetShadow = [
    BoxShadow(color: Color(0x26000000), blurRadius: 16, offset: Offset(0, -3)),
  ];
}
