# Menyambungkan Modul ke YOS

Untuk: tim **Machine Activity**, **Tooling Management**, dan **Safety Patrol**.

YOS (Yahata Operation System) adalah nama baru untuk *Superapps YFI*. Format sambungannya
**tidak berubah** dari panduan Superapps. Jadi modul yang sudah mengikuti panduan itu, seperti
Control Stock Tooling, langsung tersambung tanpa mengubah kode.

Tiap modul tetap punya login, tampilan, dan master data sendiri. YOS hanya menambahkan dua jalur:

| Jalur | Fungsi | Siapa yang memanggil |
|---|---|---|
| **Pintu** (SSO) | Karyawan klik **Buka** di YOS dan langsung masuk ke modul tanpa login ulang | Browser karyawan |
| **Jendela** (API ringkasan) | YOS menampilkan angka ringkasan modul di dashboard gabungan | Server YOS |

---

## 1. Pintu: SSO

### Cara kerja

1. Karyawan login ke YOS dengan **NIK + password**.
2. Karyawan klik **Buka** pada kartu modul. YOS membuat tiket untuk NIK-nya, lalu mengarahkan browser ke
   `<APP_URL modul>/sso#tiket=<tiket>`.
3. Halaman `/sso` di modul membaca tiket dari `#hash`, mengirimnya dengan POST, memeriksa tiket, lalu
   login dengan akun lokal yang kolom `nik`-nya sama.

YOS menentukan siapa yang **boleh masuk**. Modul tetap menentukan **jadi apa** (role) lewat akun lokalnya.
NIK yang tidak terdaftar di modul ditolak, dan akun tidak pernah dibuat otomatis.

### Format tiket (wajib sama persis)

```
tiket = B . "." . hex( HMAC-SHA256(B, SSO_SECRET) )
B     = base64url("<nik>|<exp>") tanpa padding "="
exp   = detik unix UTC (waktu dibuat + 60)
```

Modul harus menolak tiket yang:
- tanda tangannya salah,
- sudah kedaluwarsa, atau berlaku lebih dari 120 detik ke depan,
- sudah pernah dipakai. Catat tanda tangannya di cache sampai tiket kedaluwarsa.

Batasi juga `POST /sso` maksimal 10 kali per menit per IP.

### Yang perlu disiapkan modul (Laravel)

Cara tercepat: salin dari repo **yahata-control-stock**.

| File di Control Stock | Isi |
|---|---|
| `app/Support/SsoTicket.php` | Pemeriksa tiket (ganti nama tabel/kolom bila berbeda) |
| `app/Http/Controllers/SsoController.php` | `GET /sso` (halaman) dan `POST /sso` (login) |
| `resources/js/Pages/Auth/Sso.jsx` | Membaca `#tiket=` lalu POST (khusus Inertia React) |
| `config/services.php` → `sso.secret` | Membaca `SSO_SECRET` dari `.env` |
| `routes/web.php` | `GET /sso` dan `POST /sso` dengan `throttle:10,1`, di luar grup `guest` |

Tambahkan kolom `nik` (unik) di tabel `users` modul bila belum ada. Isinya harus sama persis dengan NIK di YOS.

Path halaman SSO boleh berbeda (misalnya `/auth/yos`). Atur di **YOS → Modul → Path SSO** dan pastikan
memuat `{tiket}`.

---

## 2. Jendela: API ringkasan

```
GET <APP_URL modul>/api/v1/superapps/dashboard
X-Superapps-Key: <SUPERAPPS_API_KEY>
```

Pengaman yang disarankan (sudah ada di Control Stock, file `app/Http/Middleware/AuthenticateSuperapps.php`):

1. Kunci API khusus `SUPERAPPS_API_KEY`, minimal 32 karakter, berbeda dari `SSO_SECRET`.
2. Bila diisi, `SUPERAPPS_ALLOWED_IPS` hanya melayani IP server YOS.
3. Hanya angka agregat. Jangan kirim nama orang, NIK, atau isi laporan.
4. Maksimal 60 permintaan per menit.

YOS menyimpan hasilnya di cache 2 menit (`YOS_DASHBOARD_CACHE`) dan menunggu paling lama 5 detik
(`YOS_DASHBOARD_TIMEOUT`). Modul yang mati tidak membuat YOS ikut macet.

### Format respons yang disarankan untuk modul baru

Dengan format ini YOS langsung menampilkan kartu angka **tanpa perlu diubah**:

```json
{
  "data": {
    "kpis": [
      { "key": "open_findings", "label": "Temuan terbuka", "value": 4, "tone": "red", "hint": "2 lewat batas waktu" },
      { "key": "patrol_week",   "label": "Patroli minggu ini", "value": 12, "tone": "blue" },
      { "key": "closed_month",  "label": "Selesai bulan ini", "value": 27, "tone": "emerald" }
    ],
    "generated_at": "2026-12-04T08:00:00+07:00"
  }
}
```

| Field | Wajib | Keterangan |
|---|---|---|
| `label` | ya | Teks pendek, maksimal 60 karakter |
| `value` | ya | Angka, atau teks pendek maksimal 30 karakter |
| `tone` | tidak | `red` (perlu tindakan), `amber` (waspada), `emerald` (aman), `blue`, `slate` (default) |
| `hint` | tidak | Keterangan kecil di bawah angka, maksimal 80 karakter |
| `key` | tidak | Pengenal unik, mis. `open_findings` |

YOS menampilkan maksimal 8 angka per modul. Angka dengan `tone: "red"` dihitung di banner
**Perlu perhatian** di beranda YOS.

Format lain tetap bisa dibaca. YOS akan mengambil semua angka di dalam `data` beserta label dari
nama field-nya, tetapi tampilannya tidak serapi format di atas. Format Control Stock Tooling
(`total_items`, `stock`, `life`, `damage_reports`) sudah dikenali secara khusus.

---

## 3. Menukar kunci

Satu modul memakai **dua kunci**, dan tiap modul punya kunci sendiri:

| Di `.env` YOS | Di `.env` modul | Fungsi |
|---|---|---|
| `SSO_SECRET_<KODE>` | `SSO_SECRET` | Tanda tangan tiket pintu |
| `API_KEY_<KODE>` | `SUPERAPPS_API_KEY` | Kunci jendela dashboard |

`<KODE>` adalah kode modul di YOS: `TOOLING`, `MACHINE`, atau `SAFETY`.

1. Admin YOS menjalankan `php artisan yos:kunci` untuk membuat 2 kunci acak.
2. Kunci dikirim ke tim modul lewat **pesan pribadi**, jangan lewat grup atau git.
3. Kedua pihak mengisi `.env` lalu menjalankan `php artisan config:clear` (atau `config:cache` di server).
4. Uji di **YOS → Modul → Tes koneksi** dan tombol **Buka** di beranda.

Diagnosa dari terminal YOS: `php artisan yos:tiket TOOLING 90011` mencetak alamat SSO yang bisa
langsung dibuka di browser (berlaku 60 detik).

## 4. Checklist per modul

- [ ] Kolom `nik` ada di tabel `users` modul, dan akun karyawan diisi NIK yang sama dengan YOS.
- [ ] `GET` dan `POST /sso` sudah ada dan memeriksa tiket sesuai format di atas.
- [ ] `GET /api/v1/superapps/dashboard` dengan kunci `X-Superapps-Key` sudah ada.
- [ ] `SSO_SECRET` dan `SUPERAPPS_API_KEY` sudah diisi di `.env` modul, berbeda dari modul lain.
- [ ] Alamat web modul (`APP_URL`) sudah dikirim ke admin YOS untuk diisi di menu Modul.
- [ ] Bila memakai `SUPERAPPS_ALLOWED_IPS`, IP server YOS sudah dimasukkan.
