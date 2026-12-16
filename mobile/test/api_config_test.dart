import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  test('web development default points at the Laragon API', () {
    expect(ApiConfig.chromeDevelopmentBaseUrl, 'http://sigap-bencana.test/api');
  });

  test('web development default is a local HTTP API URL', () {
    final fallback = Uri.parse(ApiConfig.chromeDevelopmentBaseUrl);

    expect(fallback.scheme, 'http');
    expect(fallback.host, isNotEmpty);
    expect(fallback.path, '/api');
  });

  test('native development default is a local HTTP API URL', () {
    final fallback = Uri.parse(ApiConfig.androidDevelopmentBaseUrl);

    expect(fallback.scheme, 'http');
    expect(fallback.host, isNotEmpty);
    expect(fallback.path, '/api');
  });

  test('development default follows the runtime platform', () {
    expect(
      ApiConfig.developmentBaseUrl,
      kIsWeb
          ? ApiConfig.chromeDevelopmentBaseUrl
          : ApiConfig.androidDevelopmentBaseUrl,
    );
  });

  test('api urls always include the api prefix', () {
    expect(ApiConfig.baseUrl, endsWith('/api'));
    expect(ApiConfig.login, endsWith('/api/login'));
  });

  test(
    'debug validation allows http but release validation requires https',
    () {
      expect(() => ApiConfig.validate(releaseMode: false), returnsNormally);

      if (ApiConfig.baseUrl.startsWith('https://')) {
        expect(() => ApiConfig.validate(releaseMode: true), returnsNormally);
      } else {
        expect(
          () => ApiConfig.validate(releaseMode: true),
          throwsA(isA<StateError>()),
        );
      }
    },
  );

  test('normalizeBaseUrl handles bare LAN IP and ngrok HTTPS URLs', () {
    expect(
      ApiConfig.normalizeBaseUrl('192.168.18.31:8000'),
      'http://192.168.18.31:8000/api',
    );
    expect(
      ApiConfig.normalizeBaseUrl('http://192.168.1.9:8000/'),
      'http://192.168.1.9:8000/api',
    );
    expect(
      ApiConfig.normalizeBaseUrl('https://demo.ngrok-free.app'),
      'https://demo.ngrok-free.app/api',
    );
    expect(
      ApiConfig.normalizeBaseUrl('demo.ngrok-free.app/api/'),
      'https://demo.ngrok-free.app/api',
    );
    expect(ApiConfig.normalizeBaseUrl('not a valid url'), isNull);
  });

  test('runtime override updates endpoint URLs dynamically', () {
    addTearDown(() => ApiConfig.setOverrideForTest(null));

    ApiConfig.setOverrideForTest('https://sigap.ngrok-free.app');
    expect(ApiConfig.hasCustomBaseUrl, isTrue);
    expect(ApiConfig.baseUrl, 'https://sigap.ngrok-free.app/api');
    expect(ApiConfig.login, 'https://sigap.ngrok-free.app/api/login');
    expect(() => ApiConfig.validate(releaseMode: true), returnsNormally);
  });
}
