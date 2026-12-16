# Panduan Deploy Cloud Gratis & QR Pameran — SIGAP BENCANA

Paket ini menyiapkan **SIGAP BENCANA** (Website Laravel + REST API + distribusi APK Android opsional) pada arsitektur cloud gratis yang siap dijadikan **QR Code permanen** di pamflet pameran.

## Arsitektur Ringkas
- **Website & REST API:** Render Free Plan (Region `Singapore`, runtime `Docker`, blueprint [`render.yaml`](../render.yaml)).
- **Database:** TiDB Cloud Serverless (MySQL-compatible, Port `4000`, TLS via `/etc/ssl/certs/ca-certificates.crt`).
- **Halaman QR Pamflet:** `https://<domain-render-anda>/demo` (mobile-first, ringan, mendukung Light/Dark mode).
- **Distribusi APK Android (Opsional):** GitHub Releases, ditautkan lewat environment variable `DEMO_APK_DOWNLOAD_URL`.
- **Anti-Sleep Hari Pameran:** UptimeRobot ping ke `/up` setiap 5 menit.

---

## 1. Export Database Lokal & Import ke TiDB Cloud

> **Penting:** Jangan gunakan fitur Export bawaan phpMyAdmin karena sering menyertakan syntax GTID/tablespace yang ditolak TiDB Cloud. Gunakan `mysqldump` dengan flag berikut.

### Export dari MySQL Lokal (Laragon / PowerShell)
```powershell
New-Item -ItemType Directory -Force -Path database/dumps | Out-Null

mysqldump -u root -p `
  --single-transaction `
  --skip-lock-tables `
  --set-gtid-purged=OFF `
  --no-tablespaces `
  --add-drop-table `
  --default-character-set=utf8mb4 `
  --result-file=database/dumps/sigap_bencana_tidb.sql `
  sigap_bencana
```

*(Folder `database/dumps/` dan semua file `*.sql` / `*.sql.gz` sudah otomatis masuk `.gitignore` dan `.dockerignore` agar tidak pernah ter-commit ke Git atau masuk image Docker.)*

Jika muncul error `Unsupported charset cp850` (khas export MySQL di Windows), bersihkan dulu `cp850` ke `utf8mb4` sebelum import:

```powershell
$p = (Resolve-Path "database/dumps/sigap_bencana_tidb.sql").Path
$sql = [System.IO.File]::ReadAllText($p) -replace 'cp850_general_ci', 'utf8mb4_unicode_ci' -replace '\bcp850\b', 'utf8mb4'
[System.IO.File]::WriteAllText($p, $sql, (New-Object System.Text.UTF8Encoding($false)))
```

### Import ke TiDB Cloud Serverless
Ambil detail koneksi (`HOST`, `PORT=4000`, `USER`, `PASSWORD`, `DATABASE`) dari dashboard **TiDB Cloud → Connect**, lalu jalankan:

```powershell
mysql --comments `
  --default-character-set=utf8mb4 `
  -h <TIDB_HOST> `
  -P 4000 `
  -u <TIDB_USERNAME> `
  -p `
  --ssl-mode=REQUIRED `
  <TIDB_DATABASE> `
  -e "SOURCE database/dumps/sigap_bencana_tidb.sql"
```

Jika ingin memulai dari skema kosong (tanpa dump lokal), cukup set `RUN_MIGRATIONS=true` sekali saat deploy pertama di Render, lalu kembalikan ke `false` setelah migrasi selesai.

---

## 2. Deploy ke Render via Blueprint (`render.yaml`)

1. Push seluruh perubahan repo ke GitHub.
2. Buka **Render Dashboard → New + → Blueprint**, pilih repository `sigap-bencana`.
3. Render otomatis membaca `render.yaml` (plan `free`, region `singapore`, Docker runtime, healthcheck `/up`).
4. Isi Environment Variables rahasia (`sync: false`) di dashboard Render:
   - `APP_KEY`: generate di lokal via `php artisan key:generate --show` (format `base64:...`).
   - `APP_URL`: URL HTTPS Render Anda, mis. `https://sigap-bencana.onrender.com` (tanpa slash di akhir).
   - `DB_HOST`: host cluster TiDB Cloud (mis. `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`).
   - `DB_DATABASE`: nama database di TiDB Cloud (mis. `sigap_bencana`).
   - `DB_USERNAME`: username TiDB Cloud.
   - `DB_PASSWORD`: password TiDB Cloud.
   - `DEMO_APK_DOWNLOAD_URL`: *(opsional)* tautan langsung `.apk` dari GitHub Releases. Kosongkan jika belum ada APK — halaman `/demo` akan menampilkan pesan fallback yang jujur.
5. Klik **Apply / Deploy** dan tunggu build Docker selesai hingga status **Live** (endpoint `/up` mengembalikan HTTP `200`).

> **HTTPS & Mixed Content:** Aplikasi sudah mengaktifkan `trustProxies(at: '*')` (`bootstrap/app.php`) dan `URL::forceScheme('https')` di produksi (`AppServiceProvider`), sehingga seluruh aset Vite, Livewire, dan form berjalan mulus di HTTPS tanpa error mixed content.

---

## 3. Rilis APK Android via GitHub Releases (Opsional)

1. Build APK release yang langsung terhubung ke API produksi Render:
   ```powershell
   Set-Location mobile
   flutter build apk --release --dart-define=API_BASE_URL=https://sigap-bencana.onrender.com/api
   ```
   File APK tersimpan di `mobile/build/app/outputs/flutter-apk/app-release.apk`.
2. Buka repository GitHub Anda → **Releases → Draft a new release**.
3. Buat tag (mis. `v1.0.0-pameran`), unggah file `app-release.apk` (rename menjadi `sigap-bencana.apk` agar rapi), lalu klik **Publish release**.
4. Klik kanan pada aset `sigap-bencana.apk` → **Copy link address**, contoh:
   `https://github.com/<username>/<repo>/releases/download/v1.0.0-pameran/sigap-bencana.apk`
5. Tempel URL tersebut ke environment variable `DEMO_APK_DOWNLOAD_URL` di Render Dashboard lalu **Save Changes** (Render otomatis redeploy cepat).

---

## 4. Anti-Sleep Hari Pameran dengan UptimeRobot

Render Free Plan otomatis menidurkan (*spin down*) container setelah 15 menit tanpa trafik (cold start ~30–50 detik). Agar pengunjung pameran yang memindai QR langsung masuk secara instan:

1. Buat akun gratis di [UptimeRobot](https://uptimerobot.com/).
2. Klik **+ Add New Monitor**:
   - **Monitor Type:** `HTTP(s)`
   - **Friendly Name:** `SIGAP BENCANA Pameran`
   - **URL (or IP):** `https://<domain-render-anda>/up`
   - **Monitoring Interval:** `5 minutes`
3. Simpan monitor — selama hari pameran, layanan akan tetap hangat (*always awake*). Anda dapat menjeda monitor setelah pameran selesai jika ingin menghemat kuota jam gratis Render.

---

## 5. Membuat QR Code Permanen untuk Pamflet

Arahkan QR Code pamflet ke URL:

```text
https://<domain-render-anda>/demo
```

**Keuntungan memakai `/demo` sebagai target QR permanen:**
- Pengunjung langsung mendapatkan pilihan **Buka Demo Website** dan **Unduh APK Android** di satu layar mobile-first.
- Jika suatu hari Anda memperbarui versi APK, cukup ubah nilai `DEMO_APK_DOWNLOAD_URL` di Render tanpa perlu mencetak ulang QR Code pamflet.
