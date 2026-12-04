import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/login_page.dart';
import 'package:mobile/register_page.dart';

void main() {
  testWidgets(
    'login page presents a clear field briefing and full-size controls',
    (WidgetTester tester) async {
      await tester.pumpWidget(const MaterialApp(home: LoginPage()));

      expect(find.text('Masuk'), findsNWidgets(2));
      expect(find.text('Informasi bencana untuk wilayah Anda'), findsOneWidget);
      expect(find.text('Email atau nomor telepon'), findsOneWidget);
      expect(find.text('Kata sandi'), findsOneWidget);
      expect(find.text('Ingat saya'), findsOneWidget);
      expect(find.text('Lupa kata sandi?'), findsOneWidget);
      expect(find.text('Masuk dengan Google'), findsOneWidget);
      expect(find.text('Belum punya akun?'), findsOneWidget);
      expect(find.text('Daftar'), findsOneWidget);

      expect(
        find.byWidgetPredicate(
          (widget) =>
              widget is Image &&
              widget.image is AssetImage &&
              (widget.image as AssetImage).assetName ==
                  'assets/images/home-hero1.png',
        ),
        findsOneWidget,
      );

      final fields = find.byType(TextFormField);
      for (var index = 0; index < fields.evaluate().length; index++) {
        expect(
          tester.getSize(fields.at(index)).height,
          greaterThanOrEqualTo(48),
        );
      }
    },
  );

  testWidgets('login page fits a narrow phone without overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(375, 812);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(const MaterialApp(home: LoginPage()));

    expect(tester.takeException(), isNull);
    expect(find.byType(LoginPage), findsOneWidget);
  });

  testWidgets('Daftar opens the registration screen', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: const LoginPage(),
        routes: {'/register': (_) => const RegisterPage()},
      ),
    );

    await tester.ensureVisible(find.text('Daftar'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Daftar'));
    await tester.pumpAndSettle();

    expect(find.byType(RegisterPage), findsOneWidget);
    expect(find.text('Buat akun'), findsNWidgets(2));
  });
}
