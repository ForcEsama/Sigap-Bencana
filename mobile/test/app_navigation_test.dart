import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/widgets/app_bottom_navigation.dart';
import 'package:mobile/widgets/app_navigation.dart';

void main() {
  late Map<AppDestination, Widget Function()> pages;

  Widget buildHarness() {
    Widget page(String label, BuildContext context) => Scaffold(
      body: Column(
        children: [
          Text(label),
          ElevatedButton(
            onPressed: () => AppDestinationNavigator.select(
              context,
              selected: AppDestination.map,
              destination: AppDestination.home,
              pages: pages,
            ),
            child: const Text('Beranda'),
          ),
        ],
      ),
    );

    pages = {
      AppDestination.map: () => const Scaffold(body: Text('Peta')),
      AppDestination.profile: () => const Scaffold(body: Text('Profil')),
      AppDestination.sos: () => const Scaffold(body: Text('SOS')),
      AppDestination.notifications: () =>
          const Scaffold(body: Text('Notifikasi')),
    };

    return MaterialApp(
      home: Scaffold(
        body: Builder(
          builder: (context) {
            pages[AppDestination.map] = () => page('Peta', context);
            pages[AppDestination.profile] = () => page('Profil', context);
            return Column(
              children: [
                for (final destination in AppDestination.values)
                  ElevatedButton(
                    key: ValueKey(destination),
                    child: Text(destination.name),
                    onPressed: () => AppDestinationNavigator.select(
                      context,
                      selected: AppDestination.home,
                      destination: destination,
                      pages: pages,
                    ),
                  ),
              ],
            );
          },
        ),
      ),
    );
  }

  testWidgets('select ignores the current destination', (tester) async {
    await tester.pumpWidget(buildHarness());
    await tester.tap(find.byKey(const ValueKey(AppDestination.home)));
    await tester.pump();
    expect(find.text('Peta'), findsNothing);
  });

  testWidgets('select pushes a destination page', (tester) async {
    await tester.pumpWidget(buildHarness());
    await tester.tap(find.byKey(const ValueKey(AppDestination.map)));
    await tester.pumpAndSettle();
    expect(find.text('Peta'), findsOneWidget);
  });

  testWidgets('select home pops back to the root page', (tester) async {
    await tester.pumpWidget(buildHarness());
    await tester.tap(find.byKey(const ValueKey(AppDestination.profile)));
    await tester.pumpAndSettle();
    expect(find.text('Profil'), findsOneWidget);

    await tester.tap(find.text('Beranda'));
    await tester.pumpAndSettle();
    expect(find.text('Profil'), findsNothing);
  });
}
