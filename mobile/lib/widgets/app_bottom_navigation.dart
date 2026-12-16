import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';

enum AppDestination { home, map, sos, notifications, profile }

class NoTransitionPageRoute<T> extends PageRouteBuilder<T> {
  NoTransitionPageRoute({required WidgetBuilder builder})
    : super(
        pageBuilder: (context, animation, secondaryAnimation) =>
            builder(context),
        transitionDuration: Duration.zero,
        reverseTransitionDuration: Duration.zero,
        transitionsBuilder: (context, animation, secondaryAnimation, child) =>
            child,
      );
}

/// Truly floating Civic Dock with raised circular `SOS 112` beacon.
///
/// Designed to be placed in `Scaffold.bottomNavigationBar` with
/// `Scaffold(extendBody: true)` so scrolling content, cards, and maps render
/// naturally behind the dock with zero opaque rectangular cutout.
class AppBottomNavigation extends StatelessWidget {
  const AppBottomNavigation({
    required this.selected,
    required this.onSelect,
    this.hasUnreadNotifications = false,
    super.key,
  });

  final AppDestination selected;
  final ValueChanged<AppDestination> onSelect;
  final bool hasUnreadNotifications;

  static bool _isCompact(BuildContext context) =>
      MediaQuery.sizeOf(context).height < 500;

  /// Total vertical footprint of the floating dock + safe-area inset.
  static double overlayHeight(BuildContext context) {
    final compact = _isCompact(context);
    final bottomInset = MediaQuery.paddingOf(context).bottom;
    return (compact ? 68.0 : 88.0) + bottomInset;
  }

  /// Recommended bottom padding for scrollable lists so the last item can
  /// scroll completely clear of the floating dock and raised SOS button.
  static double scrollPadding(BuildContext context) =>
      overlayHeight(context) + 16.0;

  @override
  Widget build(BuildContext context) {
    final compact = _isCompact(context);
    final bottomInset = MediaQuery.paddingOf(context).bottom;
    final totalHeight = (compact ? 68.0 : 88.0) + bottomInset;
    final dockHeight = compact ? 54.0 : 62.0;
    final dockBottom = (compact ? 6.0 : 10.0) + bottomInset;
    final sosHaloSize = compact ? 56.0 : 66.0;
    final sosCoreSize = compact ? 48.0 : 56.0;

    return ColoredBox(
      color: Colors.transparent,
      child: SizedBox(
        height: totalHeight,
        child: Stack(
          clipBehavior: Clip.none,
          alignment: Alignment.bottomCenter,
          children: [
            // Floating Civic Dock (only this rounded card is styled)
            Positioned(
              left: 14,
              right: 14,
              bottom: dockBottom,
              height: dockHeight,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [Color(0xF2FFFFFF), Color(0xF2FFF6F7)],
                  ),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: SigapColors.blushBorder),
                  boxShadow: SigapColors.dockShadows,
                ),
                child: Row(
                  children: [
                    _item(
                      'Beranda',
                      Icons.home_outlined,
                      Icons.home_rounded,
                      AppDestination.home,
                      compact: compact,
                    ),
                    _item(
                      'Peta',
                      Icons.map_outlined,
                      Icons.map_rounded,
                      AppDestination.map,
                      compact: compact,
                    ),
                    Expanded(
                      child: Align(
                        alignment: Alignment.bottomCenter,
                        child: Padding(
                          padding: EdgeInsets.only(bottom: compact ? 0 : 2),
                          child: const Text(
                            'DARURAT',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 8,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 0.7,
                              color: SigapColors.sigap,
                            ),
                          ),
                        ),
                      ),
                    ),
                    _item(
                      'Notifikasi',
                      Icons.notifications_none_rounded,
                      Icons.notifications_rounded,
                      AppDestination.notifications,
                      showDot: hasUnreadNotifications,
                      compact: compact,
                    ),
                    _item(
                      'Profil',
                      Icons.person_outline_rounded,
                      Icons.person_rounded,
                      AppDestination.profile,
                      compact: compact,
                    ),
                  ],
                ),
              ),
            ),

            // Raised Circular SOS 112 Beacon (protrudes halfway above dock)
            Positioned(
              bottom: dockBottom + dockHeight - (sosHaloSize * 0.56),
              child: Semantics(
                button: true,
                label: 'Tombol Darurat SOS 112',
                child: Material(
                  color: Colors.transparent,
                  shape: const CircleBorder(),
                  child: InkWell(
                    onTap: () => onSelect(AppDestination.sos),
                    customBorder: const CircleBorder(),
                    child: Container(
                      width: sosHaloSize,
                      height: sosHaloSize,
                      decoration: BoxDecoration(
                        color: SigapColors.blush,
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 3),
                        boxShadow: const [
                          BoxShadow(
                            color: Color(0x47D2002F),
                            offset: Offset(0, 6),
                            blurRadius: 16,
                          ),
                        ],
                      ),
                      alignment: Alignment.center,
                      child: Container(
                        width: sosCoreSize,
                        height: sosCoreSize,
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
                            color: const Color(0x59FFFFFF),
                            width: 1.5,
                          ),
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'SOS',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: compact ? 13 : 15,
                                height: 1.08,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            Text(
                              '112',
                              style: TextStyle(
                                color: const Color(0xFFFFDBE3),
                                fontSize: compact ? 8 : 9,
                                height: 1.12,
                                fontWeight: FontWeight.w600,
                                letterSpacing: 0.6,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _item(
    String label,
    IconData icon,
    IconData activeIcon,
    AppDestination destination, {
    bool showDot = false,
    bool compact = false,
  }) {
    final isSelected = selected == destination;

    return Expanded(
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: () => onSelect(destination),
          borderRadius: BorderRadius.circular(10),
          child: SizedBox(
            height: compact ? 46 : 54,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                if (isSelected && !compact)
                  Container(
                    width: 20,
                    height: 2.5,
                    margin: const EdgeInsets.only(bottom: 2),
                    decoration: BoxDecoration(
                      color: SigapColors.sigap,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                Container(
                  width: 40,
                  height: compact ? 22 : 26,
                  decoration: isSelected
                      ? BoxDecoration(
                          color: SigapColors.blush,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: SigapColors.blushLine),
                        )
                      : null,
                  alignment: Alignment.center,
                  child: Stack(
                    clipBehavior: Clip.none,
                    children: [
                      Icon(
                        isSelected ? activeIcon : icon,
                        size: compact ? 16 : 18,
                        color: isSelected
                            ? SigapColors.sigap
                            : SigapColors.muted,
                      ),
                      if (showDot)
                        Positioned(
                          top: -1,
                          right: -2,
                          child: Container(
                            width: 7,
                            height: 7,
                            decoration: BoxDecoration(
                              color: SigapColors.sigap,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: Colors.white,
                                width: 1.3,
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 1),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: compact ? 9 : 10,
                    fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                    color: isSelected ? SigapColors.sigap : SigapColors.muted,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
