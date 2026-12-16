import 'package:material_ui/material_ui.dart';

import 'app_bottom_navigation.dart';

/// Shared destination switching for the five screens that show AppBottomNavigation.
class AppDestinationNavigator {
  const AppDestinationNavigator._();

  static void select(
    BuildContext context, {
    required AppDestination selected,
    required AppDestination destination,
    required Map<AppDestination, Widget Function()> pages,
    Widget? Function(AppDestination destination)? guestPage,
    bool Function(AppDestination destination)? shouldPopToRoot,
  }) {
    if (destination == selected) {
      return;
    }

    final navigator = Navigator.of(context);

    if (destination == AppDestination.home) {
      navigator.popUntil((route) => route.isFirst);
      return;
    }

    final guest = guestPage?.call(destination);
    if (guest != null) {
      navigator.push(NoTransitionPageRoute<void>(builder: (_) => guest));
      return;
    }

    final page = pages[destination]?.call();
    if (page == null) {
      return;
    }

    if (destination == AppDestination.sos) {
      navigator.push(SosBeaconRevealRoute<void>(builder: (_) => page));
      return;
    }

    final route = NoTransitionPageRoute<void>(builder: (_) => page);
    if (shouldPopToRoot?.call(destination) ?? false) {
      navigator.popUntil((r) => r.isFirst);
      navigator.push(route);
      return;
    }

    if (selected != AppDestination.home) {
      navigator.pushReplacement(route);
      return;
    }

    navigator.push(route);
  }
}
