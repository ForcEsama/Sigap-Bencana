import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/login_page.dart';
import 'package:mobile/register_page.dart';

void main() {
  testWidgets('register page mirrors the login page structure', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const MaterialApp(home: RegisterPage()));

    expect(
      find.text('Laporkan, terima peringatan, cari jalur aman'),
      findsOneWidget,
    );
    expect(find.text('Buat akun'), findsNWidgets(2));
    expect(find.text('Nama lengkap'), findsOneWidget);
    expect(find.text('Email'), findsOneWidget);
    expect(find.text('Nomor telepon'), findsOneWidget);
    expect(find.text('Kata sandi'), findsOneWidget);
    expect(find.text('Konfirmasi kata sandi'), findsOneWidget);
    expect(find.text('Sudah punya akun?'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);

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
    expect(fields, findsNWidgets(5));
    for (var index = 0; index < fields.evaluate().length; index++) {
      expect(tester.getSize(fields.at(index)).height, greaterThanOrEqualTo(48));
    }
  });

  testWidgets('register page fits a narrow phone without overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(375, 812);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(const MaterialApp(home: RegisterPage()));

    expect(tester.takeException(), isNull);
    expect(find.byType(RegisterPage), findsOneWidget);
  });

  testWidgets('Masuk opens the login screen', (WidgetTester tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: const RegisterPage(),
        routes: {'/login': (_) => const LoginPage()},
      ),
    );

    await tester.ensureVisible(find.text('Masuk'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();

    expect(find.byType(LoginPage), findsOneWidget);
    expect(find.text('Informasi bencana untuk wilayah Anda'), findsOneWidget);
  });
}
