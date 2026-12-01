<div align="center">

# SuraTrend

**Sistem Informasi Berbasis Web untuk Menyajikan Informasi Kondisi Sungai di Kota Surabaya**

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Node.js](https://img.shields.io/badge/Node.js-24.x-339933?logo=node.js&logoColor=white)](https://nodejs.org/)
[![Docker](https://img.shields.io/badge/Docker-supported-2496ED?logo=docker&logoColor=white)](https://www.docker.com/)
[![Build](https://github.com/ervina0604/SIF121150-SuraTrend-Team-2026/actions/workflows/docker-publish.yml/badge.svg?branch=develop)](https://github.com/ervina0604/SIF121150-SuraTrend-Team-2026/actions)

</div>

---

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Latar Belakang dan Tujuan](#latar-belakang-dan-tujuan)
- [Fitur Utama](#fitur-utama)
- [Pengguna Sistem](#pengguna-sistem)
- [Pratinjau Antarmuka](#pratinjau-antarmuka)
- [Tech Stack](#tech-stack)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Prasyarat](#prasyarat)
- [Instalasi Lokal](#instalasi-lokal)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Pengujian](#pengujian)
- [Deployment](#deployment)
- [Dokumentasi API](#dokumentasi-api)
- [Struktur Direktori](#struktur-direktori)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)
- [Tim Pengembang](#tim-pengembang)

## Tentang Proyek

SuraTrend adalah aplikasi sistem informasi berbasis web yang menyajikan dokumentasi dan informasi kondisi sungai di Kota Surabaya berdasarkan lokasi dan periode data yang tersedia. Informasi dihimpun dari sumber digital, diperiksa dan diolah sebelum diintegrasikan ke basis data dan ditampilkan melalui aplikasi.

SuraTrend merupakan proyek Capstone Program Studi Sistem Informasi, Fakultas Sains dan Teknologi, Universitas Islam Negeri Sunan Ampel Surabaya.

> **Batasan sistem:** Informasi yang ditampilkan tidak bersifat real-time. SuraTrend bukan sistem pengukuran kualitas air dan tidak menggantikan verifikasi langsung di lapangan.

## Latar Belakang dan Tujuan

Informasi mengenai kondisi sungai tersebar di berbagai sumber digital, seperti media sosial, dokumentasi komunitas, dan halaman web. Informasi tersebut tidak selalu mudah ditelusuri berdasarkan lokasi maupun periode. SuraTrend dikembangkan untuk mengintegrasikan dan menyajikan informasi tersebut secara lebih terstruktur.

Tujuan pengembangan:
- Memudahkan masyarakat memperoleh informasi kondisi sungai di Kota Surabaya.
- Menyajikan persebaran informasi melalui peta interaktif.
- Memudahkan penelusuran dokumentasi berdasarkan sungai, lokasi, dan periode.
- Menampilkan hasil analisis sentimen, kesesuaian gambar dan caption, serta pemeringkatan prioritas sebagai informasi pendukung.

## Fitur Utama

| Fitur | Deskripsi |
|---|---|
| Dashboard | Ringkasan informasi sungai dan dokumentasi yang tersedia. |
| Peta interaktif | Persebaran lokasi sungai dan penanda dokumentasi. |
| Daftar sungai | Daftar sungai beserta ringkasan informasi. |
| Detail sungai | Informasi dan dokumentasi berdasarkan sungai yang dipilih. |
| Dokumentasi visual | Gambar, caption, tanggal, sumber, dan informasi pendukung jika tersedia. |
| Pencarian dan filter | Pencarian kata kunci dan penyaringan berdasarkan lokasi, kategori permasalahan, periode, atau prioritas. |
| Analisis sentimen | Klasifikasi sentimen caption menggunakan IndoBERT. |
| Analisis gambar dan teks | Nilai kesesuaian gambar dan caption menggunakan CLIP. |
| Prioritas perhatian sungai | Nilai preferensi dan peringkat menggunakan Simple Additive Weighting (SAW). |
| Informasi periode | Ringkasan atau perkembangan dokumentasi berdasarkan periode. |

## Pengguna Sistem

SuraTrend dirancang untuk diakses secara publik tanpa mewajibkan proses login.

| Pengguna / Pihak | Peran |
|---|---|
| Masyarakat umum | Melihat dashboard, peta, daftar sungai, dokumentasi, pencarian, filter, dan hasil analisis. |
| Komunitas Peduli Sungai Surabaya (PSS) | Memanfaatkan informasi dan dokumentasi kondisi sungai. |
| Perusahaan / penyelenggara CSR | Mengakses informasi sebagai bahan pendukung untuk memahami dokumentasi kondisi sungai. |
| Tim pengembang / pengolah data | Mengumpulkan, memeriksa, membersihkan, menganalisis, dan mengintegrasikan data di luar aplikasi web. |

**Keterangan akses:** Berdasarkan rancangan sistem, aplikasi publik tidak menyediakan akun dummy atau autentikasi multi-role. Proses pengolahan data dilakukan di luar aplikasi sebelum hasilnya disajikan.

## Pratinjau Antarmuka

Tambahkan tangkapan layar aktual aplikasi ke folder `docs/screenshots/`, kemudian sesuaikan nama file berikut.

| Halaman | File gambar |
|---|---|
| Beranda / Dashboard | `docs/screenshots/dashboard.png` |
| Peta Interaktif | `docs/screenshots/peta-interaktif.png` |
| Detail Dokumentasi dan Analisis | `docs/screenshots/detail-analisis.png` |

Contoh penyisipan gambar setelah file tersedia:

```markdown
![Dashboard SuraTrend](docs/screenshots/dashboard.png)
![Peta Interaktif SuraTrend](docs/screenshots/peta-interaktif.png)
![Detail Dokumentasi SuraTrend](docs/screenshots/detail-analisis.png)
```

Gunakan tangkapan layar dari aplikasi yang benar-benar berjalan, bukan gambar contoh yang tidak merepresentasikan aplikasi.

## Tech Stack

| Komponen | Teknologi |
|---|---|
| Backend | PHP 8.4+, Laravel 13 |
| Frontend | Blade, JavaScript, Tailwind CSS |
| Build frontend | Node.js 24, npm 11, Vite 8 |
| Database lokal | SQLite |
| Database deployment | Mengikuti layanan shared database yang disediakan administrator hosting, misalnya MySQL, MariaDB, atau PostgreSQL |
| Pengolahan data | Python 3 |
| Analisis sentimen | IndoBERT |
| Analisis kesesuaian gambar dan caption | CLIP |
| Pemeringkatan | Simple Additive Weighting (SAW) |
| Web server / container | Apache HTTP Server, Docker |
| CI/CD dan image registry | GitHub Actions, GitHub Container Registry (GHCR) |
| Version control | Git dan GitHub |

Versi paket yang lebih rinci dapat diperiksa pada `composer.json`, `composer.lock`, `package.json`, dan `package-lock.json`.

## Arsitektur Sistem

Aplikasi Laravel membaca data dan hasil analisis yang telah diintegrasikan ke basis data. Proses pengumpulan data, preprocessing, IndoBERT, CLIP, dan SAW dilakukan di lingkungan pengolahan data di luar aplikasi web.

```mermaid
flowchart TD
    A["Sumber data digital<br/>Media sosial dan halaman web"] --> B["Pengumpulan dan pemeriksaan data"]
    B --> C["Preprocessing dengan Python"]
    C --> D["Analisis IndoBERT"]
    C --> E["Analisis CLIP"]
    D --> F["Perhitungan prioritas SAW"]
    E --> G["Hasil analisis gambar-caption"]
    F --> H[("Database")]
    G --> H
    B --> H
    H --> I["Aplikasi Web Laravel"]
    I --> J["Dashboard dan Peta Interaktif"]
    I --> K["Detail Dokumentasi"]
    I --> L["Hasil Analisis"]
    J --> M["Pengguna publik melalui browser"]
    K --> M
    L --> M
```

## Prasyarat

- PHP 8.4 atau versi yang kompatibel dengan dependency Laravel proyek.
- Composer 2.
- Node.js 24 dan npm 11.
- Ekstensi PHP yang dibutuhkan Laravel, termasuk `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `curl`, `fileinfo`, dan `zip`.
- Git.
- Docker Engine dan Docker Compose jika ingin menguji container.

Pastikan versi dependency sesuai dengan file lock yang tersedia di repository.

## Instalasi Lokal

### 1. Clone repository

```bash
git clone https://github.com/ervina0604/SIF121150-SuraTrend-Team-2026.git
cd SIF121150-SuraTrend-Team-2026
```

### 2. Install dependency backend dan frontend

```bash
composer install
npm ci
```

### 3. Siapkan file environment

Linux / macOS:

```bash
cp .env.example .env
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

### 4. Siapkan database SQLite lokal

Windows PowerShell:

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

Linux / macOS:

```bash
touch database/database.sqlite
```

Atur `.env` untuk penggunaan lokal:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### 5. Generate key dan jalankan migrasi

```bash
php artisan key:generate
php artisan migrate
```

Jika seeder tersedia dan memang diperlukan, jalankan:

```bash
php artisan db:seed
```

### 6. Build asset frontend

```bash
npm run build
```

Untuk pengembangan frontend:

```bash
npm run dev
```

### 7. Jalankan aplikasi

```bash
php artisan serve
```

Buka alamat yang ditampilkan Artisan, umumnya `http://127.0.0.1:8000`.

## Konfigurasi Environment

Jangan mengunggah `.env` yang berisi kredensial atau secret ke repository. Gunakan `.env.example` sebagai template tanpa nilai rahasia.

| Variabel | Fungsi |
|---|---|
| `APP_NAME` | Nama aplikasi. |
| `APP_ENV` | Lingkungan aplikasi, misalnya `local` atau `production`. |
| `APP_KEY` | Kunci enkripsi Laravel. |
| `APP_DEBUG` | Mengaktifkan atau menonaktifkan detail debug. Nonaktifkan di produksi. |
| `APP_URL` | URL aplikasi. |
| `DB_CONNECTION` | Driver database yang digunakan. |
| `DB_DATABASE` | Nama database atau lokasi file SQLite sesuai driver. |
| `DB_HOST` | Host database server. |
| `DB_PORT` | Port database server. |
| `DB_USERNAME` | Username database server. |
| `DB_PASSWORD` | Password database server. |
| `SESSION_DRIVER` | Media penyimpanan session Laravel. |
| `CACHE_STORE` | Media penyimpanan cache Laravel. |
| `QUEUE_CONNECTION` | Driver antrean pekerjaan Laravel. |

Contoh konfigurasi lokal:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Untuk produksi, gunakan variabel koneksi database yang diberikan administrator hosting. Jangan menyalin kredensial produksi ke README atau GitHub.

## Pengujian

Jalankan automated test Laravel:

```bash
php artisan test
```

Periksa informasi aplikasi dan route:

```bash
php artisan about
php artisan route:list
```

Ketersediaan dan kelulusan automated test bergantung pada test case di folder `tests/`. Pengujian manual dapat mencakup:
- Dashboard dan ringkasan informasi.
- Peta interaktif dan penanda lokasi.
- Daftar dan detail sungai.
- Dokumentasi visual dan sumber informasi.
- Pencarian serta filter.
- Hasil IndoBERT, CLIP, dan SAW.
- Tampilan responsif pada desktop dan perangkat seluler.

## Deployment

GitHub Actions digunakan untuk membangun Docker image dan memublikasikannya ke GitHub Container Registry (GHCR). Alur deployment:

1. Perubahan kode dikirim ke branch repository.
2. GitHub Actions menjalankan proses build Docker image.
3. Image yang berhasil dibangun dipublikasikan ke GHCR.
4. Image dideploy melalui Portainer sesuai ketentuan lingkungan hosting.
5. Environment variable produksi dikonfigurasi melalui Portainer.
6. Aplikasi diuji setelah deployment.

### Build dan uji container lokal

```bash
docker compose build
docker compose up -d
docker compose ps
```

Lihat log container:

```bash
docker compose logs -f app
```

Hentikan container:

```bash
docker compose down
```

> **Penting untuk deployment laboratorium:** Jangan menambahkan container database sendiri apabila lingkungan hosting mewajibkan penggunaan shared database. Gunakan host, port, nama database, username, dan password yang diberikan administrator. Konfigurasi produksi dilakukan melalui Environment Variables pada Portainer. Port publik mengikuti alokasi administrator.

### Image Docker

Alamat image GHCR proyek:

```text
ghcr.io/ervina0604/suratrend
```

Repository/package saat ini bersifat privat. Karena itu, akses pull image memerlukan autentikasi atau pengaturan akses yang sesuai pada Portainer. Periksa halaman **Packages** di GitHub untuk melihat tag image yang tersedia.

## Dokumentasi API

SuraTrend dirancang sebagai aplikasi web Laravel untuk menyajikan halaman dan informasi kepada pengguna publik. Dokumentasi API Swagger/OpenAPI publik belum dicantumkan pada repository ini.

Jika endpoint API dan spesifikasi OpenAPI telah disiapkan, tambahkan tautannya pada bagian ini, misalnya file `docs/openapi.yaml` atau halaman Swagger UI. Jangan mencantumkan endpoint yang belum tersedia atau belum diverifikasi.

## Struktur Direktori

```text
SIF121150-SuraTrend-Team-2026/
├── ai_service/           # Script layanan/pengolahan data pendukung
├── app/                  # Kode utama aplikasi Laravel
├── bootstrap/            # Bootstrap aplikasi Laravel
├── config/               # Konfigurasi aplikasi
├── database/             # Migration, seeder, dan database lokal
├── model/                # Artefak/model analisis jika disertakan
├── public/               # Entry point dan aset publik aplikasi
├── resources/             # Blade view, CSS, dan JavaScript
├── routes/                # Definisi route aplikasi
├── scripts/               # Script pendukung
├── storage/               # File runtime, log, dan hasil penyimpanan
├── tests/                 # Automated test
├── .github/workflows/     # Workflow GitHub Actions
├── .dockerignore          # File yang dikecualikan dari Docker build context
├── .env.example           # Template environment tanpa secret
├── artisan                # CLI Laravel
├── composer.json          # Dependency PHP
├── composer.lock          # Lock dependency PHP
├── Dockerfile             # Instruksi build Docker image
├── docker-compose.yml     # Konfigurasi Docker Compose
├── package.json           # Dependency frontend
├── package-lock.json      # Lock dependency frontend
└── README.md              # Dokumentasi proyek
```

## Kontribusi

Kontribusi dilakukan melalui branch agar perubahan dapat ditinjau sebelum digabungkan ke branch utama.

1. Buat branch dari `develop`.
2. Gunakan nama branch seperti `feature/nama-fitur`, `fix/nama-perbaikan`, atau `docs/perubahan-dokumentasi`.
3. Gunakan commit message yang jelas, misalnya:
   - `feat: add river map filter`
   - `fix: correct dashboard data query`
   - `docs: update deployment guide`
4. Pastikan aplikasi dapat dijalankan dan test yang tersedia telah diperiksa.
5. Ajukan Pull Request ke branch `develop` dan jelaskan perubahan yang dilakukan.

## Lisensi

Lisensi proyek belum ditetapkan pada dokumentasi ini. Jangan menggunakan badge MIT atau menyatakan proyek berlisensi MIT sebelum file `LICENSE` resmi ditambahkan dan disepakati oleh tim.

Setelah lisensi ditentukan, tambahkan file `LICENSE` pada root repository dan cantumkan tautannya di bagian ini.

## Tim Pengembang

Proyek ini dikembangkan oleh mahasiswa Program Studi Sistem Informasi, Fakultas Sains dan Teknologi, Universitas Islam Negeri Sunan Ampel Surabaya.

| Nama | NIM | Tanggung Jawab |
|---|---|---|
| Ervina Anggraeni | Lengkapi NIM | Frontend dashboard, peta interaktif, dokumentasi visual, pencarian, filter, dan penyajian informasi. |
| Adiana Afida Rochmah | Lengkapi NIM | Backend Laravel, model, controller, integrasi basis data, dan penyajian data aplikasi. |
| Lailatul Faidah | Lengkapi NIM | Pengolahan data Python, preprocessing, analisis sentimen IndoBERT, analisis CLIP, dan pemeringkatan SAW. |

**Dosen Pengampu:**
- Dwi Rolliawati, MT
- Yunita Ardilla, S.Kom., M.MT.

---

<div align="center">

**SuraTrend — Capstone Project 2026**  
Program Studi Sistem Informasi · Fakultas Sains dan Teknologi  
Universitas Islam Negeri Sunan Ampel Surabaya

</div>
