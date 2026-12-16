import 'dart:async';
import 'dart:convert';
import 'dart:io';

/// Discovers a running `dev.ps1` SIGAP BENCANA backend on the local Wi-Fi/LAN.
///
/// Strategy:
/// 1. Fast UDP broadcast/beacon on [port] using BOTH the device's directed
///    subnet broadcast (e.g. `192.168.18.255`) and `255.255.255.255`.
/// 2. If UDP broadcast is blocked by the router or Android Wi-Fi firmware,
///    automatically falls back to a fast parallel TCP/HTTP probe on the
///    device's active `/24` Wi-Fi subnet on port [httpPort] (default `8000`).
Future<String?> discoverLanApiUrl({
  int port = 45454,
  int httpPort = 8000,
  Duration timeout = const Duration(seconds: 3),
}) async {
  final localAddresses = await _localIpv4Addresses();

  // Stage 1: UDP discovery (fast path, ~1.5s budget so TCP fallback has room).
  final udpBudget = timeout > const Duration(milliseconds: 1600)
      ? const Duration(milliseconds: 1500)
      : timeout;
  final udpResult = await _discoverViaUdp(
    port: port,
    localAddresses: localAddresses,
    timeout: udpBudget,
  );
  if (udpResult != null) {
    return udpResult;
  }

  // Stage 2: Parallel TCP/HTTP subnet fallback (works even when UDP broadcast
  // is filtered by router AP isolation / Android Wi-Fi power-save).
  if (localAddresses.isEmpty) {
    return null;
  }

  return _discoverViaSubnetHttpScan(
    localAddresses: localAddresses,
    httpPort: httpPort,
  );
}

Future<List<String>> _localIpv4Addresses() async {
  try {
    final interfaces = await NetworkInterface.list(
      includeLoopback: false,
      includeLinkLocal: false,
      type: InternetAddressType.IPv4,
    );
    final results = <String>[];
    for (final iface in interfaces) {
      final name = iface.name.toLowerCase();
      if (name.contains('rmnet') ||
          name.contains('ccmni') ||
          name.contains('tun') ||
          name.contains('vpn')) {
        continue;
      }
      for (final addr in iface.addresses) {
        final ip = addr.address;
        if (_isPrivateLanIpv4(ip) && !results.contains(ip)) {
          results.add(ip);
        }
      }
    }
    return results;
  } catch (_) {
    return const [];
  }
}

bool _isPrivateLanIpv4(String ip) {
  if (ip.startsWith('192.168.') || ip.startsWith('10.')) {
    return true;
  }
  if (ip.startsWith('172.')) {
    final parts = ip.split('.');
    if (parts.length == 4) {
      final second = int.tryParse(parts[1]) ?? -1;
      return second >= 16 && second <= 31;
    }
  }
  return false;
}

String? _directedBroadcastFor(String ip) {
  final parts = ip.split('.');
  if (parts.length != 4) return null;
  return '${parts[0]}.${parts[1]}.${parts[2]}.255';
}

Future<String?> _discoverViaUdp({
  required int port,
  required List<String> localAddresses,
  required Duration timeout,
}) async {
  RawDatagramSocket? socket;
  final completer = Completer<String?>();
  Timer? timer;
  Timer? retryTimer;

  void finish(String? value) {
    if (!completer.isCompleted) {
      completer.complete(value);
    }
  }

  try {
    try {
      socket = await RawDatagramSocket.bind(
        InternetAddress.anyIPv4,
        port,
        reuseAddress: true,
      );
    } catch (_) {
      socket = await RawDatagramSocket.bind(InternetAddress.anyIPv4, 0);
    }

    socket.broadcastEnabled = true;

    socket.listen(
      (event) {
        if (event != RawSocketEvent.read) {
          return;
        }
        final datagram = socket?.receive();
        if (datagram == null) {
          return;
        }
        try {
          final decoded = jsonDecode(utf8.decode(datagram.data));
          if (decoded is Map &&
              decoded['app'] == 'sigap-bencana' &&
              decoded['api_url'] is String) {
            final url = (decoded['api_url'] as String).trim();
            if (url.isNotEmpty) {
              finish(url);
            }
          }
        } catch (_) {
          // Ignore unrelated UDP packets.
        }
      },
      onError: (_) => finish(null),
      onDone: () => finish(null),
    );

    final probe = utf8.encode('SIGAP_DISCOVER');
    final targets = <String>{
      for (final ip in localAddresses) ?_directedBroadcastFor(ip),
      '255.255.255.255',
    };

    void sendProbes() {
      for (final target in targets) {
        try {
          socket?.send(probe, InternetAddress(target), port);
        } catch (_) {
          // Continue to next broadcast target.
        }
      }
    }

    sendProbes();
    retryTimer = Timer(const Duration(milliseconds: 650), sendProbes);
    timer = Timer(timeout, () => finish(null));
    return await completer.future;
  } catch (_) {
    return null;
  } finally {
    retryTimer?.cancel();
    timer?.cancel();
    socket?.close();
  }
}

Future<String?> _discoverViaSubnetHttpScan({
  required List<String> localAddresses,
  required int httpPort,
}) async {
  // Scan the primary Wi-Fi /24 subnet in fast parallel batches.
  final primaryIp = localAddresses.first;
  final parts = primaryIp.split('.');
  if (parts.length != 4) return null;
  final prefix = '${parts[0]}.${parts[1]}.${parts[2]}';
  final selfLastOctet = int.tryParse(parts[3]) ?? -1;

  // Build candidate host list (skip self).
  final candidates = <String>[
    for (var i = 1; i <= 254; i++)
      if (i != selfLastOctet) '$prefix.$i',
  ];

  const batchSize = 48;
  for (var start = 0; start < candidates.length; start += batchSize) {
    final end = (start + batchSize < candidates.length)
        ? start + batchSize
        : candidates.length;
    final batch = candidates.sublist(start, end);

    final openHosts = await Future.wait(
      batch.map((ip) => _checkTcpPortOpen(ip, httpPort)),
    );

    for (final host in openHosts) {
      if (host == null) continue;
      if (await _verifySigapApi(host, httpPort)) {
        return 'http://$host:$httpPort/api';
      }
    }
  }

  return null;
}

Future<String?> _checkTcpPortOpen(String ip, int port) async {
  Socket? s;
  try {
    s = await Socket.connect(
      ip,
      port,
      timeout: const Duration(milliseconds: 280),
    );
    return ip;
  } catch (_) {
    return null;
  } finally {
    s?.destroy();
  }
}

Future<bool> _verifySigapApi(String ip, int port) async {
  final client = HttpClient()
    ..connectionTimeout = const Duration(milliseconds: 700);
  try {
    final request = await client
        .getUrl(Uri.parse('http://$ip:$port/api/v1/map/risk-layers'))
        .timeout(const Duration(milliseconds: 900));
    request.headers.set('Accept', 'application/json');
    final response = await request.close().timeout(
      const Duration(milliseconds: 900),
    );
    await response.drain<void>();
    return response.statusCode == 200;
  } catch (_) {
    return false;
  } finally {
    client.close(force: true);
  }
}
