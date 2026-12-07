# YOS — Yahata Operation System

Portal satu pintu untuk sistem produksi PT. Yahata Fastener Indonesia:
**Machine Activity**, **Tooling Management**, dan **Safety Patrol**.

- **Login sekali** dengan NIK + password, lalu klik **Buka** untuk langsung masuk ke modul (SSO).
- **Dashboard gabungan**: angka ringkasan tiap modul tampil di beranda YOS.
- **Admin YOS** mengatur akun karyawan, modul mana yang boleh dibuka tiap orang, dan melihat riwayat akses.

Tiap modul tetap aplikasi terpisah dengan login, tampilan, dan master data sendiri.
YOS adalah nama baru untuk *Superapps YFI*, dengan format sambungan yang sama
(lihat [docs/INTEGRASI-MODUL.md](docs/INTEGRASI-MODUL.md)).

Stack sama dengan Control Stock Tooling: Laravel 12, Inertia + React 19, Tailwind 4, PostgreSQL.

---

## 1. Instalasi di laptop (Windows)

Prasyarat: PHP 8.2+, Composer, Node.js 20+, PostgreSQL. Semuanya sama dengan yang dipakai Control Stock.

```bash
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Buat database kosong `yahata_yos` di pgAdmin, lalu cek `DB_*` di `.env`. Setelah itu:

```bash
php artisan migrate --seed
composer dev
```

Buka **http://127.0.0.1:8080**, lalu login dengan NIK `000001` dan password `yahata123`.

> Pakai `127.0.0.1`, bukan `localhost`. Control Stock jalan di `localhost:8000`. Kalau dua aplikasi
> Laravel sama-sama di `localhost`, cookie-nya saling timpa dan form sering gagal "sesi kedaluwarsa".

Seeder membuat 3 modul (Machine `:8001`, Tooling `:8000`, Safety `:8002`) dan 1 admin. Seeder hanya
untuk laptop. Di server, buat admin dengan `php artisan yos:admin <NIK> "<Nama>"`.

## 2. Menyambungkan Control Stock Tooling (uji di laptop)

Control Stock sudah punya pintu `/sso` dan jendela `/api/v1/superapps/dashboard`, jadi tidak perlu
mengubah kodenya.

1. Di folder YOS, jalankan `php artisan yos:kunci` untuk membuat 2 kunci acak.
2. `.env` **YOS**:
   ```
   SSO_SECRET_TOOLING=<kunci 1>
   API_KEY_TOOLING=<kunci 2>
   ```
3. `.env` **Control Stock**:
   ```
   SSO_SECRET=<kunci 1>
   SUPERAPPS_API_KEY=<kunci 2>
   ```
4. Di kedua folder, jalankan `php artisan config:clear`, lalu jalankan ulang `composer dev`.
5. Di Control Stock → **Pengaturan Akun**, isi **NIK Karyawan** akun admin dengan `000001`
   (sama dengan admin YOS).
6. Di YOS → **Modul**, klik **Tes koneksi** pada Tooling Management, lalu klik **Buka** di beranda.

Kalau gagal, pesan di kartu modul menjelaskan penyebabnya (kunci salah, modul mati, NIK belum terdaftar,
dan sebagainya). Riwayat ada di **Admin → Riwayat Akses**.

## 3. Menu

| Menu | Siapa | Isi |
|---|---|---|
| Beranda | Semua | Kartu modul yang boleh dibuka + angka ringkasan. Diperbarui otomatis tiap 5 menit. |
| Pengguna & Akses | Admin | Tambah akun (NIK, nama, departemen), centang modul, reset password, nonaktifkan |
| Modul | Admin | Alamat modul, path SSO & API, ikon, status kunci, tombol **Tes koneksi** |
| Riwayat Akses | Admin | Login, gagal login, keluar, buka modul, dan buka modul yang ditolak |

Akun baru dan akun yang direset wajib ganti password saat login pertama.
Admin YOS otomatis bisa membuka semua modul.

## 4. Perintah artisan

| Perintah | Fungsi |
|---|---|
| `php artisan yos:kunci` | Buat kunci acak untuk `SSO_SECRET_<KODE>` / `API_KEY_<KODE>` |
| `php artisan yos:admin <NIK> "<Nama>"` | Buat atau pulihkan akun Admin YOS |
| `php artisan yos:tiket <KODE> <NIK>` | Cetak alamat SSO untuk uji sambungan (berlaku 60 detik) |

## 5. Keamanan

- Kunci rahasia hanya ada di `.env`, tidak di database dan tidak bisa dilihat dari web.
- Satu kunci per modul: tiket untuk Tooling tidak bisa dipakai masuk ke Safety.
- Tiket berlaku 60 detik, sekali pakai, dan dikirim lewat `#hash` sehingga tidak tercatat di log server.
- Kunci API dashboard dipakai dari server YOS dan tidak pernah sampai ke browser.
- Login dikunci 5 menit setelah 5 kali salah password.
- Filter jaringan kantor (`OFFICE_IP_RESTRICTION`) sama seperti di Control Stock.

## 6. Deploy

Pola sama dengan Control Stock: `Dockerfile` + `render.yaml` (Render + Neon). Pakai database Neon
**terpisah** dari Control Stock. Sebelum deploy pertama, jalankan `npm install` sekali dan commit
`package-lock.json` (dibutuhkan `npm ci` di Dockerfile).

## 7. Testing

```bash
composer test     # PHPUnit, SQLite in-memory
```

Tes mencakup login, wajib ganti password, hak akses modul, format tiket (dicocokkan dengan pemeriksa
milik Control Stock), dashboard gabungan (cache, modul mati, kunci salah), dan menu admin.

## 8. Struktur

```
app/
├── Enums/                 UserStatus, AccessEvent
├── Http/Controllers/      Auth, Portal, ModuleLaunch, Admin/{User, Module, AccessLog}
├── Http/Middleware/       EnsureAccountIsUsable, EnsureUserIsAdmin, RestrictToOfficeNetwork, ...
├── Models/                User, Module, AccessLog
├── Services/              ModuleDashboardService (panggil API modul + cache), DashboardNormalizer
└── Support/               SsoTicket (pembuat tiket, format Superapps)
config/yos.php             Kunci per modul dibaca dari .env SSO_SECRET_* dan API_KEY_*
resources/js/Pages/        Portal, Auth/{Login, ChangePassword}, Admin/{Users, Modules, AccessLogs}
docs/INTEGRASI-MODUL.md    Panduan untuk tim modul
```
