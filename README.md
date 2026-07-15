# 🎬 Sistem Pembelian Tiket Bioskop
**Backend API Laravel 11 — Basis Data Lanjut**

---

## 📋 Informasi Proyek
- **Mata Kuliah** : Basis Data Lanjut
- **Studi Kasus** : Sistem Informasi Pembelian Tiket Bioskop
- **Framework**   : Laravel 11.x
- **Auth**        : Laravel Sanctum (Bearer Token)
- **Database**    : MySQL 8.0+ / MariaDB 10.6+

---

## 🗂 Struktur Tabel (11 Tabel)
| No | Tabel              | Fungsi                                         |
|----|--------------------|------------------------------------------------|
| 1  | users              | Akun login semua aktor (pelanggan/admin)       |
| 2  | pelanggan          | Profil detail pelanggan + poin reward          |
| 3  | bioskop            | Master data gedung bioskop                     |
| 4  | studio             | Ruang/studio per bioskop + tipe                |
| 5  | film               | Katalog film yang ditayangkan                  |
| 6  | kursi              | Denah kursi statis per studio                  |
| 7  | jadwal_tayang      | Jadwal tayang film per studio + harga          |
| 8  | pemesanan          | Header transaksi pemesanan tiket               |
| 9  | detail_pemesanan   | Rincian kursi per pemesanan (junction M:N)     |
| 10 | pembayaran         | Rekaman pembayaran + status gateway            |
| 11 | notifikasi         | Pesan in-app per pengguna                      |

---

## 🚀 Instalasi (Laravel Herd)

### Prasyarat
- PHP >= 8.2
- Composer
- MySQL 8.0+
- Laravel Herd (atau Laragon)

### Langkah Instalasi

**1. Buat project Laravel baru**
```bash
composer create-project laravel/laravel tiket-bioskop
cd tiket-bioskop
```

**2. Install Laravel Sanctum**
```bash
composer require laravel/sanctum
```

**3. Salin file dari folder ini ke project Laravel**
```
app/Http/Controllers/Api/   → Controllers API
app/Http/Middleware/         → RoleMiddleware
app/Models/                  → Semua Model
database/migrations/         → Semua Migration
database/seeders/            → Semua Seeder
routes/api.php               → Route API
```

**4. Konfigurasi .env**
```env
APP_NAME="Tiket Bioskop"
APP_URL=http://tiket-bioskop.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_tiket_bioskop
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
```

**5. Daftarkan Middleware di bootstrap/app.php**
```php
use App\Http\Middleware\RoleMiddleware;

->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role' => RoleMiddleware::class,
    ]);
})
```

**6. Jalankan Migration & Seeder**
```bash
php artisan migrate:fresh --seed
```

**7. Aktifkan API routing di bootstrap/app.php (jika belum)**
```php
->withRouting(
    api: __DIR__.'/../routes/api.php',
    web: __DIR__.'/../routes/web.php',
    apiPrefix: 'api',
    health: '/up',
)
```

---

## 🔐 Akun Default (setelah seeder)

| Role          | Email                    | Password     |
|---------------|--------------------------|--------------|
| super_admin   | superadmin@bioskop.id    | password123  |
| admin_bioskop | admin.cgv@bioskop.id     | password123  |
| pelanggan     | budi@gmail.com           | password123  |
| pelanggan     | siti@gmail.com           | password123  |
| pelanggan     | ahmad@gmail.com          | password123  |

---

## 📡 Ringkasan Endpoint API

### Auth
| Method | Endpoint            | Akses       | Keterangan              |
|--------|---------------------|-------------|-------------------------|
| POST   | /api/auth/register  | Publik      | Registrasi pelanggan    |
| POST   | /api/auth/login     | Publik      | Login semua role        |
| POST   | /api/auth/logout    | Auth        | Logout                  |
| GET    | /api/auth/me        | Auth        | Profil user login       |
| PUT    | /api/auth/profile   | Auth        | Update profil           |

### Film
| Method | Endpoint              | Akses       | Keterangan            |
|--------|-----------------------|-------------|-----------------------|
| GET    | /api/film             | Publik      | Daftar film           |
| GET    | /api/film/{id}        | Publik      | Detail + jadwal       |
| GET    | /api/film/sedang-tayang| Publik     | Film sedang tayang    |
| POST   | /api/film             | Admin       | Tambah film           |
| PUT    | /api/film/{id}        | Admin       | Edit film             |
| DELETE | /api/film/{id}        | Super Admin | Hapus film            |

### Jadwal Tayang
| Method | Endpoint                  | Akses  | Keterangan              |
|--------|---------------------------|--------|-------------------------|
| GET    | /api/jadwal               | Publik | Daftar jadwal           |
| GET    | /api/jadwal/{id}          | Publik | Detail jadwal           |
| GET    | /api/jadwal/{id}/kursi    | Publik | Denah kursi + status    |
| POST   | /api/jadwal               | Admin  | Tambah jadwal           |
| DELETE | /api/jadwal/{id}          | Admin  | Hapus jadwal            |

### Pemesanan
| Method | Endpoint                     | Akses | Keterangan            |
|--------|------------------------------|-------|-----------------------|
| GET    | /api/pemesanan               | Auth  | Riwayat pemesanan     |
| POST   | /api/pemesanan               | Auth  | Buat pemesanan        |
| GET    | /api/pemesanan/{id}          | Auth  | Detail pemesanan      |
| POST   | /api/pemesanan/{id}/cancel   | Auth  | Batalkan pemesanan    |
| GET    | /api/pemesanan/{id}/tiket    | Auth  | E-tiket               |

### Pembayaran
| Method | Endpoint                  | Akses | Keterangan               |
|--------|---------------------------|-------|--------------------------|
| GET    | /api/pembayaran/{id}      | Auth  | Status pembayaran        |
| POST   | /api/pembayaran/konfirmasi| Auth  | Konfirmasi dari gateway  |
| GET    | /api/pembayaran/laporan   | Admin | Laporan pendapatan       |

---

## 🔄 Alur Pemesanan

```
Pelanggan Login
     ↓
GET /api/jadwal?film_id=1&tanggal=2025-05-16
     ↓
GET /api/jadwal/{id}/kursi  ← Lihat denah kursi
     ↓
POST /api/pemesanan  ← Pilih kursi + metode bayar
  [Validasi berlapis: jadwal aktif → kursi valid → kursi tersedia → hitung harga]
     ↓
POST /api/pembayaran/konfirmasi  ← Bayar (dari gateway)
     ↓
GET /api/pemesanan/{id}/tiket  ← Ambil e-tiket
```

---

## ⚙️ Fitur Teknis
- ✅ **DB Transaction** pada semua operasi multi-tabel
- ✅ **Eager Loading** (`with()`) mencegah N+1 query
- ✅ **Row Locking** (`lockForUpdate()`) mencegah race condition double booking
- ✅ **Role Middleware** otorisasi berbasis peran
- ✅ **Soft Delete** pada tabel users
- ✅ **Query Scope** di setiap Model
- ✅ **Accessor/Cast** tipe data yang tepat
- ✅ **Validasi berlapis** multi-step di PemesananController & PembayaranController
