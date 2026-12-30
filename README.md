# FlipPlay

Platform katalog film, series, dan anime. User bisa mengoleksi konten, creator bisa mengelola konten.

- **Backend:** Laravel 12 REST API, JWT, MySQL
- **Frontend:** HTML, CSS, JavaScript

## Struktur folder
```
flipplay/
├── flipplay-api/        backend
└── flipplay-frontend/   frontend
```

## Kebutuhan
- PHP 8.2 atau lebih baru
- Composer
- MySQL (Laragon / XAMPP)
- Git

## Instalasi

### 1. Clone
```bash
git clone https://github.com/Avichiss/flipplay-web.git
cd flipplay-web/flipplay-api
```

### 2. Install dependency
```bash
composer install
```

### 3. Buat file `.env`
```bash
cp .env.example .env
```
Di CMD Windows pakai `copy .env.example .env`

### 4. Siapkan database
Nyalakan MySQL, buat database kosong bernama `flipplay`, lalu pastikan isi `.env`:
```env
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Generate key, migrasi, dan storage
```bash
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
```

## Menjalankan

**Terminal 1 (backend):**
```bash
cd flipplay-api
php artisan serve
```

**Terminal 2 (frontend):**
```bash
cd flipplay-frontend
php -S 127.0.0.1:5500
```

Buka http://127.0.0.1:5500. Alamat API diatur di `flipplay-frontend/js/config.js`.

## Akun demo
| Role | Email | Password |
|---|---|---|
| creator | creator@flipplay.test | creator123 |
| user | ram@flipplay.test | password |

## Fitur dan cara pakai
| Fitur | Role | Cara pakai |
|---|---|---|
| Register | Tamu | Menu Register, isi form |
| Login dan logout | Semua | Menu Login, tombol Logout |
| Lihat, cari, filter konten | Semua | Beranda, isi judul atau pilih jenis, klik Cari |
| Tambah ke koleksi | user | Klik Koleksi di kartu konten |
| Lihat dan hapus koleksi | user | Menu Koleksi Saya |
| Tambah konten dan upload cover | creator | Creator Studio, isi form, klik Simpan |
| Edit, ganti cover, hapus | creator | Tombol pada kartu di Creator Studio |
| Proteksi halaman | Semua | Akses tanpa hak ditolak (401 / 403) |

## Pengujian API
Import `flipplay-api/FlipPlay-User-Collection.postman_collection.json` ke Postman, jalankan **Login user** dan **Login creator** dulu, lalu request lainnya.

Daftar endpoint ada di `flipplay-api/README.md`.

## Kalau error
| Masalah | Solusi |
|---|---|
| `Connection refused` | Nyalakan MySQL |
| Email sudah ada saat seed | `php artisan migrate:fresh --seed` (menghapus semua data) |
| Cover tidak muncul | Cek `APP_URL`, lalu `php artisan storage:link` |
| Route tidak ditemukan | `php artisan route:clear` |
| Tidak bisa terhubung ke server | Pastikan `php artisan serve` jalan |