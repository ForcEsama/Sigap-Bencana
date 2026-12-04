import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/evacuation/evacuation_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test(
    'public list ignores planning candidates and only parses gated data',
    () async {
      final service = EvacuationService(
        client: MockClient((_) async {
          return http.Response(
            jsonEncode({
              'data': [
                {
                  'id': 12,
                  'name': 'Lokasi operasional',
                  'address': 'Padang',
                  'latitude': -0.8,
                  'longitude': 100.3,
                  'has_valid_coordinates': true,
                  'image_path': 'images/evacuation/tea-a1.jpg',
                  'status': 'active',
                },
              ],
              'planning_candidates': [
                {
                  'id': 99,
                  'name': 'Kandidat perencanaan',
                  'is_planning_candidate': true,
                  'address': 'Padang',
                  'latitude': -0.8,
                  'longitude': 100.3,
                  'has_valid_coordinates': true,
                  'status': 'inactive',
                },
              ],
            }),
            200,
            headers: {'content-type': 'application/json'},
          );
        }),
      );
      addTearDown(service.close);

      final result = await service.fetchPlaces();

      expect(result.posts, hasLength(1));
      expect(result.posts.single.recordId, 12);
      expect(result.posts.single.name, 'Lokasi operasional');
      expect(result.posts.single.imagePath, 'images/evacuation/tea-a1.jpg');
    },
  );

  test('nearby search sends GPS coordinates to Laravel and parses server distances', () async {
    late http.Request sentRequest;
    final service = EvacuationService(
      client: MockClient((request) async {
        sentRequest = request;
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 7,
                'name': 'Posko Terdekat',
                'category': 'Gedung',
                'address': 'Padang',
                'latitude': -0.8,
                'longitude': 100.3,
                'has_valid_coordinates': true,
                'status': 'available',
                'distance_km': 1.25,
                'capacity': 120,
                'facilities': 'Air bersih',
                'contact_person': 'Pengelola',
                'contact_phone': '0751000000',
                'administrative_area': {
                  'district_code': '1371',
                  'district_name': 'KOTA PADANG',
                  'province_name': 'SUMATERA BARAT',
                },
                'source': {
                  'name': 'Peta jalur evakuasi Kota Padang',
                  'document': 'Tabel Identifikasi Kota Padang',
                  'page': '1',
                },
              },
            ],
            'meta': {
              'radius_km': 25,
              'distance_type': 'straight_line_haversine',
              'count': 1,
            },
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }),
    );
    addTearDown(service.close);

    final result = await service.fetchNearby(latitude: -0.8, longitude: 100.3);

    expect(sentRequest.method, 'POST');
    expect(sentRequest.url.path, endsWith('/evacuation-posts/nearby'));
    final requestBody = jsonDecode(sentRequest.body) as Map<String, dynamic>;
    expect(requestBody['latitude'], -0.8);
    expect(requestBody['longitude'], 100.3);
    expect(requestBody['radius_km'], 25.0);
    expect(result.posts.single.category, 'Gedung');
    expect(result.posts.single.distanceKm, 1.25);
    expect(result.posts.single.capacity, 120);
    expect(result.posts.single.facilities, 'Air bersih');
    expect(result.posts.single.districtName, 'KOTA PADANG');
    expect(result.posts.single.provinceName, 'SUMATERA BARAT');
    expect(result.posts.single.sourceName, 'Peta jalur evakuasi Kota Padang');
    expect(
      result.posts.single.sourceDocument,
      'Tabel Identifikasi Kota Padang',
    );
    expect(result.radiusKm, 25);
  });

  test('nearby search forwards the selected radius to the server', () async {
    late http.Request sentRequest;
    final service = EvacuationService(
      client: MockClient((request) async {
        sentRequest = request;
        return http.Response(
          jsonEncode({
            'data': [],
            'meta': {
              'radius_km': 10,
              'distance_type': 'straight_line_haversine',
              'count': 0,
            },
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }),
    );
    addTearDown(service.close);

    final result = await service.fetchNearby(
      latitude: -0.8,
      longitude: 100.3,
      radiusKm: 10,
    );

    final requestBody = jsonDecode(sentRequest.body) as Map<String, dynamic>;
    expect(requestBody['radius_km'], 10.0);
    expect(result.posts, isEmpty);
    expect(result.radiusKm, 10);
  });

  test('directions response keeps the route geometry for the map', () async {
    final service = EvacuationService(
      client: MockClient((_) async {
        return http.Response(
          jsonEncode({
            'status': 'available',
            'distance_km': 8.5,
            'duration_minutes': 20,
            'provider': 'OSRM',
            'geometry': [
              [-0.95, 100.35],
              [-0.94, 100.36],
            ],
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }),
    );
    addTearDown(service.close);

    final result = await service.fetchDirections(
      7,
      latitude: -0.8964,
      longitude: 100.3555,
    );

    expect(result['status'], 'available');
    expect(result['geometry'], isA<List>());
    expect((result['geometry'] as List).first, [-0.95, 100.35]);
  });

  test(
    'nearby search reports network failure without caching GPS results',
    () async {
      final service = EvacuationService(
        client: MockClient((_) async => http.Response('{}', 503)),
      );
      addTearDown(service.close);

      await expectLater(
        service.fetchNearby(latitude: -0.8, longitude: 100.3),
        throwsA(isA<EvacuationServiceException>()),
      );
    },
  );
}
