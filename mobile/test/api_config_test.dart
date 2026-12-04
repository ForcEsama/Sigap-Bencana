import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  test('web development default uses localhost', () {
    expect(ApiConfig.chromeDevelopmentBaseUrl, 'http://localhost:8000/api');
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
}
