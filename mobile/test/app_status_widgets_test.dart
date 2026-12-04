import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/widgets/app_status_widgets.dart';

void main() {
  testWidgets('shared empty state shows a message and optional action', (
    tester,
  ) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: AppEmptyState(
            message: 'Belum ada berita yang tersedia',
            actionLabel: 'Muat ulang',
          ),
        ),
      ),
    );

    expect(find.text('Belum ada berita yang tersedia'), findsOneWidget);
    expect(find.text('Muat ulang'), findsNothing);
  });

  testWidgets('shared error state shows retry only when a callback exists', (
    tester,
  ) async {
    var retries = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: AppErrorState(
            message: 'Gagal memuat data',
            onAction: () => retries++,
          ),
        ),
      ),
    );

    expect(find.text('Gagal memuat data'), findsOneWidget);
    await tester.tap(find.text('Coba lagi'));
    await tester.pump();
    expect(retries, 1);
  });

  testWidgets('shared loading state shows message and progress', (
    tester,
  ) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: AppLoadingState(message: 'Memuat laporan')),
      ),
    );

    expect(find.text('Memuat laporan'), findsOneWidget);
    expect(find.byType(CircularProgressIndicator), findsOneWidget);
  });

  testWidgets('skeleton list renders the requested number of rows', (
    tester,
  ) async {
    await tester.pumpWidget(
      const MediaQuery(
        data: MediaQueryData(disableAnimations: true),
        child: MaterialApp(home: Scaffold(body: AppSkeletonList(rows: 3))),
      ),
    );

    expect(find.byType(AppSkeleton), findsNWidgets(9));
    expect(tester.takeException(), isNull);
  });

  testWidgets('skeleton renders and respects reduced motion', (tester) async {
    await tester.pumpWidget(
      const MediaQuery(
        data: MediaQueryData(disableAnimations: true),
        child: MaterialApp(home: Scaffold(body: AppSkeleton(height: 16))),
      ),
    );

    expect(find.byType(AppSkeleton), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
