# SIGAP BENCANA Mobile

Flutter client for the shared Laravel API. Set the API root with the
`API_BASE_URL` Dart define; the value must include `/api`.

## Android emulator (development)

The development fallback is `http://10.0.2.2:8000/api`, which uses the Android
emulator host bridge. It is not the same address as `localhost` inside Android.
If Laravel uses another port or host, pass the URL explicitly:

```powershell
cd mobile
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

Debug builds allow cleartext HTTP through
`android/app/src/debug/AndroidManifest.xml` only.

## Chrome / Flutter web (development, no phone or emulator)

Chrome runs on the developer machine, so the API must use a local address, not
the emulator bridge address (`10.0.2.2`) and not a LAN IP. The web default is
`http://sigap-bencana.test/api`, served by the Laragon Apache vhost.

```powershell
cd mobile
flutter run -d chrome
```

Use the Apache vhost instead of `php artisan serve` because the PHP built-in
server handles one request at a time on Windows. A single slow request (the
news and warning feeds can take 20 to 30 seconds on a cold cache) blocks every
other call, so login and database requests appear to hang even though MySQL and
Laravel are healthy.

If you prefer `php artisan serve`, start it and pass the define explicitly:

```powershell
# terminal 1
php artisan serve --host=0.0.0.0 --port=8000

# terminal 2
cd mobile
flutter run -d chrome --dart-define=API_BASE_URL=http://localhost:8000/api
```

Pass the define for any other port or host as well:

```powershell
flutter run -d chrome --dart-define=API_BASE_URL=http://localhost:<PORT>/api
```

If testing a built bundle instead of the dev server:

```powershell
cd mobile
flutter build web --debug
python -m http.server 8080 --directory build/web
```

Then open `http://localhost:8080`. Keep the Flutter web page on `localhost` so
the browser treats the origin as secure; opening the web app through a LAN IP
can break secure storage and cross-origin requests.

Release web builds still require HTTPS, so do not use the localhost debug URL
for `flutter build web` in release mode.

## Physical Android device on a LAN (development)

Use the Windows host's reachable LAN IPv4 address, not `localhost` and not the
emulator bridge address. The phone and computer must be able to reach each
other on the same network, and Laravel must listen on an interface the phone
can reach. Choose the address and port for the current network and run:

```powershell
cd mobile
flutter run --dart-define=API_BASE_URL=http://<HOST-LAN-IP>:8000/api
```

Replace `<HOST-LAN-IP>` with the developer machine's current LAN address. Do
not commit a machine-specific IP. Local firewall or server binding may also
need to permit the development connection; the app does not change those
settings automatically.

## Release build

Release builds require HTTPS. `ApiConfig.validate()` rejects non-HTTPS API URLs
in release mode; there is no global cleartext exception in the main manifest.

```powershell
cd mobile
flutter build apk --release --dart-define=API_BASE_URL=https://<API-HOST>/api
```

Use the deployed HTTPS Laravel API host. Do not put credentials, tokens, or
machine-specific secrets in the define. The define contains only the API base
URL.
