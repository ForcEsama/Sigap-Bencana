import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/profile/location_service.dart';

void main() {
  CurrentLocation locationWithAddress(String? address) {
    return CurrentLocation(
      latitude: -0.9,
      longitude: 100.3,
      accuracyMeters: 5,
      capturedAt: DateTime(2026, 1, 1),
      address: address,
    );
  }

  group('displayCity', () {
    test('reads the kota component from a full reverse-geocoded address', () {
      expect(
        locationWithAddress(
          'Jl. Kijang III No.3, Air Tawar Barat, Padang Utara, '
          'Kota Padang, Sumatera Barat 25173, Indonesia',
        ).displayCity,
        'Kota Padang',
      );
    });

    test('keeps the kabupaten component when the address uses one', () {
      expect(
        locationWithAddress(
          'Jalan Raya, Cibinong, Kabupaten Bogor, Jawa Barat 16911, Indonesia',
        ).displayCity,
        'Kabupaten Bogor',
      );
    });

    test('falls back to the city before the province without a prefix', () {
      expect(
        locationWithAddress(
          'Air Tawar Barat, Padang, Sumatera Barat',
        ).displayCity,
        'Padang',
      );
    });

    test('returns null when there is no city to read', () {
      expect(locationWithAddress(null).displayCity, isNull);
      expect(locationWithAddress('   ').displayCity, isNull);
      expect(
        locationWithAddress('Sumatera Barat 25173, Indonesia').displayCity,
        isNull,
      );
    });
  });
}
