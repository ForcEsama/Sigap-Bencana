import dgram from 'node:dgram';
import os from 'node:os';

const apiUrl = process.argv[2];
const port = Number(process.argv[3] || 45454);

if (!apiUrl) {
    console.error('Usage: node scripts/lan-beacon.mjs <apiUrl> [udpPort]');
    process.exit(1);
}

const payload = Buffer.from(
    JSON.stringify({ app: 'sigap-bencana', api_url: apiUrl }),
);

function ipv4ToInt(ip) {
    return ip
        .split('.')
        .reduce((acc, octet) => ((acc << 8) | (Number(octet) & 255)) >>> 0, 0);
}

function intToIpv4(num) {
    return [
        (num >>> 24) & 255,
        (num >>> 16) & 255,
        (num >>> 8) & 255,
        num & 255,
    ].join('.');
}

function getBroadcastTargets(targetApiUrl) {
    const targets = new Set(['255.255.255.255']);
    let preferredHost = null;
    try {
        preferredHost = new URL(targetApiUrl).hostname;
    } catch {
        preferredHost = null;
    }

    const interfaces = os.networkInterfaces();
    for (const [name, entries] of Object.entries(interfaces)) {
        if (!entries) continue;
        const isVirtual = /vEthernet|VMware|VirtualBox|Loopback|Bluetooth|WSL/i.test(name);
        for (const info of entries) {
            if (info.family !== 'IPv4' || info.internal || !info.netmask) continue;
            if (isVirtual && info.address !== preferredHost) continue;
            const ipInt = ipv4ToInt(info.address);
            const maskInt = ipv4ToInt(info.netmask);
            const bcast = intToIpv4((ipInt | (~maskInt >>> 0)) >>> 0);
            targets.add(bcast);
        }
    }

    // Prioritize directed subnet broadcasts before 255.255.255.255.
    return [...targets].sort((a, b) => (a === '255.255.255.255' ? 1 : b === '255.255.255.255' ? -1 : 0));
}

const socket = dgram.createSocket({ type: 'udp4', reuseAddr: true });

socket.on('error', (error) => {
    console.error(`[beacon] UDP error: ${error.message}`);
});

socket.on('message', (message, remote) => {
    if (message.toString('utf8').trim() === 'SIGAP_DISCOVER') {
        socket.send(payload, remote.port, remote.address);
    }
});

socket.bind(port, '0.0.0.0', () => {
    try {
        socket.setBroadcast(true);
    } catch {
        // Direct unicast replies still work even if broadcast is restricted.
    }

    const broadcast = () => {
        const targets = getBroadcastTargets(apiUrl);
        for (const target of targets) {
            socket.send(payload, port, target, () => {
                // Ignore transient network-unreachable errors while switching Wi-Fi.
            });
        }
    };

    const initialTargets = getBroadcastTargets(apiUrl);
    console.log(
        `[beacon] Auto-discovery aktif di UDP :${port} -> ${apiUrl} (targets: ${initialTargets.join(', ')})`,
    );

    broadcast();
    setInterval(broadcast, 2000);
});
