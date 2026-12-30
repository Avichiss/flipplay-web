# FlipPlay REST API

API Laravel 12 untuk FlipPlay: autentikasi JWT, role user dan creator, koleksi, Creator Studio, dan upload cover.

## Menjalankan backend

Buat database MySQL `flipplay`, lalu:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

## Menjalankan frontend

```bash
cd flipplay-frontend
php -S 127.0.0.1:5500
```

## Akun demo

| Role | Email | Password |
|---|---|---|
| creator | creator@flipplay.test | creator123 |
| user | ram@flipplay.test | password |

## Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | /api/auth/register | Tidak | - | Daftar akun baru (role user) |
| POST | /api/auth/login | Tidak | - | Login, mengembalikan token JWT |
| GET | /api/auth/me | Bearer | user, creator | Profil pengguna aktif |
| POST | /api/auth/logout | Bearer | user, creator | Logout, token dibatalkan |
| GET | /api/media?search=&type= | Tidak | - | Daftar media |
| GET | /api/media/{id} | Tidak | - | Detail media |
| GET | /api/users | Tidak | - | Daftar pengguna |
| GET | /api/users/{id} | Tidak | - | Profil pengguna dan koleksinya |
| GET | /api/users/{id}/collection | Tidak | - | Koleksi pengguna |
| POST | /api/users/{id}/collection | Bearer | user (milik sendiri) | Tambah ke koleksi |
| DELETE | /api/users/{id}/collection/{media_id} | Bearer | user (milik sendiri) | Hapus dari koleksi |
| GET | /api/user/access | Bearer | user | Cek akses role user |
| GET | /api/creator/access | Bearer | creator | Cek akses role creator |
| POST | /api/creator/media | Bearer | creator | Tambah media (bisa upload cover) |
| PUT/PATCH | /api/creator/media/{id} | Bearer | creator | Ubah media |
| POST | /api/creator/media/{id}/thumbnail | Bearer | creator | Ganti cover |
| DELETE | /api/creator/media/{id} | Bearer | creator | Hapus media |

Uji dengan `FlipPlay-User-Collection.postman_collection.json`: jalankan Login dulu, token tersimpan otomatis.

## Catatan teknis

- Duplikasi koleksi dicegah dua lapis: pengecekan `exists()` (409) dan `unique(media_id, user_id)` di pivot.
- Perubahan koleksi memakai role `user` dan hanya boleh mengubah koleksi milik pemegang token.
- Upload cover memakai multipart (FormData).
- Saat update, judul milik media itu sendiri tidak dianggap duplikat.
