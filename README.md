# Booking Lapangan Futsal

[![CI](https://github.com/NaelSucksAtCoding/uts-pl-544963/actions/workflows/ci.yml/badge.svg)](https://github.com/NaelSucksAtCoding/uts-pl-544963/actions/workflows/ci.yml)

UTS Konstruksi & Evolusi Perangkat Lunak — Gunael Alexander Silalahi (544963)

Sistem manajemen booking lapangan futsal / mini soccer, terdiri dari RESTful API Laravel dan frontend Vue.js.

## Struktur Repository

| Folder | Isi |
|---|---|
| [`backend/`](backend) | RESTful API Laravel + Sanctum, feature test, dan [Postman collection](backend/postman/Booking_Lapangan_Futsal.postman_collection.json) |
| [`frontend/`](frontend) | Aplikasi Vue.js (Vite + Axios) yang memakai API backend |
| [`.github/workflows/ci.yml`](.github/workflows/ci.yml) | GitHub Actions: test backend, build frontend, dan deploy ke ghcr.io |
| [`.github/workflows/keamanan.yml`](.github/workflows/keamanan.yml) | GitHub Actions: pemindaian celah keamanan image dengan Trivy |
| [`docker-compose.yml`](docker-compose.yml) | Menjalankan seluruh sistem (MySQL, backend, frontend) dengan satu perintah |

## Menjalankan dengan Docker Compose

```bash
cp .env.example .env     # lalu isi APP_KEY, DB_PASSWORD, DB_ROOT_PASSWORD, dan ADMIN_PASSWORD
docker compose up -d --build
```

Buka http://localhost:8080 dan login dengan `admin@futsal.test` dan password dari `ADMIN_PASSWORD` di `.env`. Password bawaan `password` hanya berlaku saat menjalankan backend tanpa Docker di laptop. API diakses lewat frontend di http://localhost:8080/api (misalnya dari Postman); backend sendiri tidak punya port ke laptop.

| Service | Image | Keterangan |
|---|---|---|
| `db` | `mysql:8.4` | Data disimpan di named volume `db_data` |
| `backend` | `backend/Dockerfile` | Laravel dilayani FrankenPHP. Terhubung ke database lewat nama service `db` (`DB_HOST=db`); migrasi dan seeder dijalankan otomatis saat start |
| `frontend` | `frontend/Dockerfile` | Nginx menyajikan Vue dan meneruskan request `/api` ke service `backend` |

Alur data: browser → `frontend` (Nginx, `/api`) → `backend` (Laravel) → `db` (MySQL). Semua koneksi antar-container memakai nama service di jaringan Docker Compose, bukan alamat IP laptop.

Kredensial dibaca dari berkas `.env` di akar repository, yang tidak ikut di-commit. Contohnya ada di [`.env.example`](.env.example). `APP_KEY` dapat dibuat dengan:

```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32));"
```

Menghentikan sistem tanpa menghapus data: `docker compose down`. Data tetap ada setelah `docker compose up -d` dijalankan lagi. Untuk menghapus data sekaligus: `docker compose down -v`.

### FrankenPHP

Backend dijalankan dengan [FrankenPHP](https://frankenphp.dev) (`dunglas/frankenphp:1.14.1-php8.3.37-alpine`), server aplikasi PHP yang dibangun di atas web server Caddy, menggantikan `php artisan serve` maupun PHP-FPM dengan Nginx. Konfigurasinya ada di [`backend/docker/Caddyfile`](backend/docker/Caddyfile), dengan access log aktif sehingga setiap request tercatat di log container.

Bukti request dilayani FrankenPHP:

```bash
docker compose logs backend | grep "FrankenPHP started"   # FrankenPHP aktif beserta versi PHP
docker compose logs backend | grep "handled request"      # access log setiap request
docker compose exec backend curl -sI localhost:8080/up    # header "Server: FrankenPHP Caddy"; versi PHP tidak ditampilkan (expose_php Off)
```

### Log dan Health Check

- Log Laravel keluar ke stdout dalam bentuk JSON, tidak ada berkas log di dalam container. Lihat dengan `docker compose logs backend`.
- Setiap log memuat `siapa`, `aksi`, dan `sebab`. Password, token, email, nama penyewa, dan alamat IP tidak dicatat.
- `GET /health` (di dalam container: `docker compose exec backend curl -s localhost:8080/health`) memeriksa database dan cache. Balasannya 200 kalau sehat, dan 503 kalau ada yang bermasalah, dengan nama bagian yang bermasalah di `bermasalah`.
- Healthcheck backend di `docker-compose.yml` memakai `/health`, jadi statusnya menjadi `unhealthy` saat database mati dan kembali `healthy` setelah database menyala.
- Log tiap container dibatasi 3 berkas @ 10 MB.

```bash
docker compose stop db     # setelah sekitar 30 detik backend menjadi unhealthy
docker compose ps
docker compose logs backend --tail 5
docker compose start db    # backend kembali healthy
```

### Monitoring (Prometheus dan Grafana)

`docker compose up -d` juga menjalankan Prometheus, Grafana, cAdvisor, dan node-exporter. Semua versi image dikunci, dan data Prometheus serta Grafana disimpan di volume.

| Layanan | Alamat | Isi |
|---|---|---|
| Grafana | http://localhost:3000 | Dashboard "Booking Futsal: Kesehatan Layanan" (login `admin` dengan `GRAFANA_ADMIN_PASSWORD` dari `.env`) |

- Konfigurasi ada di [`monitoring/`](monitoring/): `prometheus/prometheus.yml`, `prometheus/alerts.yml`, dan dashboard `grafana/dashboards/booking-futsal.json` yang dimuat otomatis.
- Metrik aplikasi diambil dari FrankenPHP di `backend:9180/metrics`. Port ini tidak dibuka ke laptop.
- Port Grafana hanya dibuka di `127.0.0.1`. Password admin Grafana wajib diisi di `.env`, jadi `admin/admin` tidak bisa dipakai.
- Prometheus tidak punya login, jadi port-nya tidak dibuka. Status sumber metrik dan alarm dilihat lewat Grafana (Explore dan Alerting), atau dari dalam container: `docker compose exec prometheus wget -qO- localhost:9090/api/v1/alerts`.
- Alarm `BackendMati` berbunyi kalau backend tidak bisa ditarik selama 1 menit. Coba dengan `docker compose stop backend`.

### Catat Pembayaran

Admin bisa mencatat pembayaran tiap booking (DP lalu pelunasan), dan status pembayaran booking berubah otomatis. Dokumennya: [PRD.md](PRD.md), [erd.md](erd.md), [openapi.yaml](openapi.yaml), dan [plan.md](plan.md).

- Di frontend, klik ikon dompet di kartu booking untuk melihat riwayat, sisa tagihan, dan mencatat pembayaran.
- `GET /api/bookings/{id}/pembayaran` menampilkan riwayat dan ringkasan. `POST /api/bookings/{id}/pembayaran` mencatat satu pembayaran (`jumlah`, `metode`: `tunai`/`transfer`/`qris`, `catatan` opsional).
- Pembayaran pertama minimal 30% dari total harga, dan total pembayaran tidak boleh melebihi total harga. Kalau dilanggar, API membalas 422.
- Tesnya ada di `backend/tests/Feature/PembayaranApiTest.php`, dan contoh request-nya ada di folder "Pembayaran" pada koleksi Postman.

## Menjalankan tanpa Docker

**Backend** (terminal 1):

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

**Frontend** (terminal 2):

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Buka http://localhost:5173 dan login dengan `admin@futsal.test` / `password`.

Dokumentasi lengkap: [backend/README.md](backend/README.md) dan [frontend/README.md](frontend/README.md).

## Dockerfile

| Berkas | Isi |
|---|---|
| [`backend/Dockerfile`](backend/Dockerfile) | FrankenPHP 1.14.1 (PHP 8.3.37) di Alpine. Berjalan sebagai `www-data` di port 8080. `composer.json` dan `composer.lock` disalin dan dipasang sebelum kode aplikasi supaya cache lapisan bekerja |
| [`frontend/Dockerfile`](frontend/Dockerfile) | Multi-stage: Node.js membangun aplikasi, Nginx 1.30.7 (Alpine, slim) menyajikan hasil build (tanpa `node_modules`). Berjalan sebagai `nginx` di port 8080 |
| `backend/.dockerignore`, `frontend/.dockerignore` | Mengecualikan `.git`, dependency, `.env`, database lokal, berkas tes, dan berkas yang tidak dibutuhkan |

Nilai rahasia seperti `APP_KEY` dan `DB_PASSWORD` tidak ditulis di Dockerfile, melainkan diberikan lewat environment variable saat container dijalankan (dari `.env` pada Docker Compose, atau dari GitHub Secrets pada job deploy).

## Keamanan

- **Tanpa root.** Backend berjalan sebagai `www-data` dan frontend sebagai `nginx`. Kode aplikasi milik root, jadi hanya bisa dibaca; yang boleh ditulis hanya `storage` dan `bootstrap/cache` (lewat `COPY --chown`). Cek dengan `docker compose exec backend whoami`.
- **Image dikunci versinya** dan memakai varian Alpine yang kecil. Paket Alpine frontend diperbarui saat build.
- **Port seperlunya.** Hanya frontend (`8080`) dan Grafana (`127.0.0.1:3000`) yang dibuka. Database ada di jaringan internal `data`, backend di jaringan internal `data` dan `aplikasi`, jadi keduanya tidak bisa dijangkau dari laptop dan tidak punya akses ke internet.
- **Hak container dibatasi.** Backend dan frontend memakai `cap_drop: ALL` dan `no-new-privileges`; filesystem frontend read-only.
- **Header keamanan.** Nginx frontend mengirim Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, dan Cross-Origin-*-Policy di setiap balasan (lihat [`frontend/header-keamanan.conf`](frontend/header-keamanan.conf)).
- **CORS dibatasi.** API tidak lagi membalas `Access-Control-Allow-Origin: *`. Origin yang diizinkan dibaca dari `CORS_ALLOWED_ORIGINS`; lewat Docker Compose nilainya kosong karena frontend dan API ada di origin yang sama.
- **Scan dari luar.** Diuji dengan OWASP ZAP Baseline: `docker run --rm -v "$(pwd)":/zap/wrk/:rw -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t http://host.docker.internal:8080 -r zap.html -I`.
- **Rahasia.** `.env` tidak di-commit; password admin aplikasi (`ADMIN_PASSWORD`), database, dan Grafana wajib diisi di `.env`.
- **Pemindaian otomatis.** [`keamanan.yml`](.github/workflows/keamanan.yml) memindai image backend dan frontend dengan Trivy (CRITICAL dan HIGH) di setiap push dan setiap Senin. Bisa juga dijalankan di laptop:

```bash
docker run --rm -v /var/run/docker.sock:/var/run/docker.sock aquasec/trivy:0.77.0 \
  image --severity CRITICAL,HIGH --ignore-unfixed uts-backend
```

## Alur Kerja Git

- `main`: kode stabil. `dev`: gabungan fitur yang sedang dikembangkan. `feat/*`: satu branch per fitur.
- Perubahan masuk ke `dev` dan `main` hanya melalui Pull Request (`feat/*` → `dev` → `main`).
- Branch protection pada `main` dan `dev` mewajibkan Pull Request dan status check CI lulus sebelum merge.

## Continuous Integration

Workflow [`ci.yml`](.github/workflows/ci.yml) berjalan pada setiap push ke `main`, `dev`, dan `feat/**`, serta pull request ke `main` dan `dev`:

| Job | Langkah | Berjalan pada |
|---|---|---|
| Backend (Laravel API) | `composer install` → `php artisan test` | Semua push dan pull request |
| Frontend (Vue.js) | `npm ci` → `npm run build` | Semua push dan pull request |
| Deploy (ghcr.io) | Build image backend dan frontend → uji image (backend dengan MySQL) → unggah ke ghcr.io | **Hanya push ke `main`**, setelah kedua job di atas lulus |

## Continuous Deployment

Job deploy mengunggah dua image ke GitHub Container Registry dengan tag nomor commit (`github.sha`), bukan `latest`:

- `ghcr.io/naelsucksatcoding/uts-pl-544963-backend:<commit-sha>`
- `ghcr.io/naelsucksatcoding/uts-pl-544963-frontend:<commit-sha>`

Nilai rahasia disimpan di **GitHub Secrets** (Settings → Secrets and variables → Actions), tidak di repository:

| Secret | Dipakai untuk |
|---|---|
| `APP_KEY` | Kunci enkripsi Laravel saat menguji image backend |
| `DB_PASSWORD` | Password MySQL saat menguji image backend |
