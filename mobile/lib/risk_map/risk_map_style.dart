import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';

/// Colours and decoration shared by the native risk map chrome.
///
/// Values mirror the CSS the WebView used so the redesign keeps the same
/// visual language.
class RiskMapStyle {
  const RiskMapStyle._();

  static const Color accent = SigapColors.sigap;
  static const Color accentText = Color(0xFFC9002C);
  static const Color mapBackground = Color(0xFFE8E7E5);
  static const Color pinkBackground = SigapColors.blush;

  static const Color searchBorder = Color(0xFF9E9E9E);
  static const Color inactiveBorder = Color(0xFFDDDDDD);
  static const Color inactiveText = Color(0xFF333333);

  static const Color sectionBorder = Color(0xFFE5E7EB);
  static const Color handle = Color(0xFFD1D5DB);
  static const Color radioBorder = Color(0xFF9CA3AF);
  static const Color muted = Color(0xFF64748B);

  static const Color legendBorder = Color(0xFFF7E4E6);
  static const Color legendBackground = Color(0xFAFFF8F8);
  static const Color legendSummaryBorder = Color(0xFFE5E7EB);
  static const Color legendSummaryBackground = Color(0xFAFFFFFF);
  static const Color legendNote = Color(0xFF666666);

  static const Color statusText = Color(0xFF555555);
  static const Color statusError = Color(0xFFB00020);

  static const Color riskHigh = Color(0xFFFF0000);
  static const Color riskMedium = Color(0xFFFFFF00);
  static const Color riskLow = Color(0xFF00CC00);
  static const Color riskUnavailable = Color(0xFFD1D5DB);

  static const List<BoxShadow> softShadow = [
    BoxShadow(color: Color(0x33000000), blurRadius: 5, offset: Offset(0, 2)),
  ];

  static const List<BoxShadow> panelShadow = [
    BoxShadow(color: Color(0x33000000), blurRadius: 10, offset: Offset(0, 2)),
  ];

  static const List<BoxShadow> modeShadow = [
    BoxShadow(color: Color(0x22000000), blurRadius: 8, offset: Offset(0, 2)),
  ];
}
