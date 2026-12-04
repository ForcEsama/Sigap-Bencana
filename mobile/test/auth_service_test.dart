import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/config/api_config.dart';
import 'package:mobile/services/auth_service.dart';

class _MemoryAuthSessionStorage implements AuthSessionStorage {
  final Map<String, String> values = {};

  @override
  Future<void> delete({required String key}) async {
    values.remove(key);
  }

  @override
  Future<String?> read({required String key}) async => values[key];

  @override
  Future<void> write({required String key, required String value}) async {
    values[key] = value;
  }
}

void main() {
  late _MemoryAuthSessionStorage storage;

  setUp(() {
    storage = _MemoryAuthSessionStorage();
    AuthService.configureForTesting(
      client: MockClient((_) async => http.Response('{}', 200)),
      storage: storage,
    );
  });

  tearDown(AuthService.resetTestingDependencies);

  void useClient(MockClient client) {
    AuthService.configureForTesting(client: client, storage: storage);
  }

  test(
    'login sends email/password and stores returned Sanctum token',
    () async {
      late http.Request request;
      useClient(
        MockClient((incoming) async {
          request = incoming;
          return http.Response(
            jsonEncode({
              'token': 'test-token',
              'token_type': 'Bearer',
              'user': {'id': 8, 'name': 'Admin', 'role': 'admin'},
            }),
            200,
            headers: {'content-type': 'application/json'},
          );
        }),
      );

      final user = await AuthService.login(
        email: ' admin@example.test ',
        password: 'secret-password',
      );

      expect(request.url.toString(), ApiConfig.login);
      expect(request.method, 'POST');
      expect(jsonDecode(request.body), {
        'email': 'admin@example.test',
        'password': 'secret-password',
      });
      expect(await AuthService.getToken(), 'test-token');
      expect(await AuthService.getSavedUser(), user);
    },
  );

  test(
    '401, 403, and 422 return server-safe messages with status codes',
    () async {
      for (final statusCode in [401, 403, 422]) {
        useClient(
          MockClient((_) async {
            final body = statusCode == 422
                ? {
                    'message': 'The email field is required.',
                    'errors': {
                      'email': ['Email wajib diisi.'],
                    },
                  }
                : {
                    'message': statusCode == 401
                        ? 'Email atau password salah.'
                        : 'Akun sedang dinonaktifkan.',
                  };
            return http.Response(jsonEncode(body), statusCode);
          }),
        );

        await expectLater(
          AuthService.login(email: 'user@example.test', password: 'wrong'),
          throwsA(
            isA<AuthServiceException>().having(
              (error) => error.statusCode,
              'statusCode',
              statusCode,
            ),
          ),
        );
      }
    },
  );

  test(
    'registration preserves Laravel contract and does not create a session',
    () async {
      late http.Request request;
      useClient(
        MockClient((incoming) async {
          request = incoming;
          return http.Response(
            jsonEncode({'message': 'Registrasi berhasil.'}),
            201,
          );
        }),
      );

      final message = await AuthService.register(
        name: 'Warga',
        email: 'warga@example.test',
        phone: '08123456789',
        password: 'secret-password',
        passwordConfirmation: 'secret-password',
      );

      expect(request.url.toString(), ApiConfig.register);
      expect(request.method, 'POST');
      expect(jsonDecode(request.body)['email'], 'warga@example.test');
      expect(message, 'Registrasi berhasil.');
      expect(await AuthService.getToken(), isNull);
    },
  );

  test('session restore retains token on network failure', () async {
    await AuthService.saveSession(
      token: 'retained-token',
      user: {'id': 2, 'role': 'masyarakat'},
    );
    useClient(MockClient((_) async => throw http.ClientException('offline')));

    expect(
      await AuthService.restoreSession(),
      SessionRestoreStatus.networkUnavailable,
    );
    expect(await AuthService.getToken(), 'retained-token');
  });

  test('session restore clears token after 401', () async {
    await AuthService.saveSession(
      token: 'expired-token',
      user: {'id': 2, 'role': 'masyarakat'},
    );
    useClient(MockClient((_) async => http.Response('{}', 401)));

    expect(await AuthService.restoreSession(), SessionRestoreStatus.signedOut);
    expect(await AuthService.getToken(), isNull);
    expect(await AuthService.getSavedUser(), isNull);
  });

  test(
    'session restore clears token and reports access denied after 403',
    () async {
      await AuthService.saveSession(
        token: 'inactive-account-token',
        user: {'id': 2, 'role': 'masyarakat'},
      );
      useClient(MockClient((_) async => http.Response('{}', 403)));

      expect(
        await AuthService.restoreSession(),
        SessionRestoreStatus.accessDenied,
      );
      expect(await AuthService.getToken(), isNull);
    },
  );

  test(
    'session restore sends Bearer token and updates user on success',
    () async {
      await AuthService.saveSession(
        token: 'valid-token',
        user: {'id': 2, 'role': 'masyarakat'},
      );
      late http.Request request;
      useClient(
        MockClient((incoming) async {
          request = incoming;
          return http.Response(
            jsonEncode({
              'id': 2,
              'name': 'Warga terbaru',
              'role': 'masyarakat',
            }),
            200,
          );
        }),
      );

      expect(
        await AuthService.restoreSession(),
        SessionRestoreStatus.authenticated,
      );
      expect(request.headers['authorization'], 'Bearer valid-token');
      expect((await AuthService.getSavedUser())?['name'], 'Warga terbaru');
    },
  );

  test('logout sends Bearer token and always clears local session', () async {
    await AuthService.saveSession(
      token: 'logout-token',
      user: {'id': 2, 'role': 'masyarakat'},
    );
    late http.Request request;
    useClient(
      MockClient((incoming) async {
        request = incoming;
        return http.Response(jsonEncode({'message': 'Logout berhasil.'}), 200);
      }),
    );

    expect(await AuthService.logout(), isTrue);
    expect(request.url.toString(), ApiConfig.logout);
    expect(request.headers['authorization'], 'Bearer logout-token');
    expect(await AuthService.getToken(), isNull);
    expect(await AuthService.getSavedUser(), isNull);
  });
}
