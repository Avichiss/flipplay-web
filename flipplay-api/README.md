# FlipPlay REST API (Laravel 12) — Demo Modul 4

File di folder ini adalah **overlay**: timpa ke project Laravel 12 yang baru dibuat.

## Setup

```bash
composer create-project laravel/laravel flipplay-api
cd flipplay-api
php artisan install:api          # membuat routes/api.php + mendaftarkannya di bootstrap/app.php
```

1. Salin semua file dari folder ini ke root project (timpa `routes/api.php`, `app/Models/User.php`,
   `database/seeders/DatabaseSeeder.php`). Migration bawaan `users` dibiarkan apa adanya.
2. Buat database kosong di MySQL (Laragon/XAMPP), lalu atur `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=flipplay
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Supaya error 404/422 selalu berupa JSON (meski Postman lupa header Accept), di `bootstrap/app.php`
   ubah blok `withExceptions`:
   ```php
   ->withExceptions(function (Exceptions $exceptions): void {
       $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
   })
   ```
4. Jalankan:
   ```bash
   php artisan migrate:fresh --seed
   php artisan route:list --path=api
   php artisan serve
   php artisan test      # opsional
   ```

## Endpoint

| Method | URL | Fungsi | Status sukses |
|---|---|---|---|
| GET | /api/media?search=&type= | Daftar media (paginate 10, cari judul) | 200 |
| GET | /api/media/{id} | Detail media + pengguna pengoleksi | 200 |
| POST | /api/creator/media | Tambah media (JWT role `creator`) | 201 |
| PATCH | /api/creator/media/{id} | Ubah sebagian (JWT role `creator`) | 200 |
| POST | /api/creator/media/{id}/thumbnail | Upload/ganti thumbnail (multipart, JWT role `creator`) | 200 |
| DELETE | /api/creator/media/{id} | Hapus (JWT role `creator`) | 200 |
| GET | /api/users | Daftar pengguna | 200 |
| GET | /api/users/{id} | Profil + koleksi | 200 |
| GET | /api/users/{id}/collection | Koleksi media pengguna | 200 |
| POST | /api/users/{id}/collection `{"media_id":1}` | Tambah ke koleksi sendiri (JWT role `user`) | 201 |
| DELETE | /api/users/{id}/collection/{media_id} | Hapus dari koleksi sendiri (JWT role `user`) | 200 |

## Skenario uji Postman (header `Accept: application/json`)

Untuk request yang menulis data, kirim `Authorization: Bearer <token>` dari `/api/auth/login`.
Gunakan akun role `creator` untuk media dan role `user` untuk menambah/menghapus koleksi sendiri.

1. POST /api/creator/media `{"title":"Interstellar","type":"film","genre":"Sci-Fi","release_year":2014}` → 201
2. GET /api/media?search=inter → 200, 1 data
3. GET /api/media/{id} → 200, ada `users`
4. PATCH /api/creator/media/{id} `{"genre":"Drama","thumbnail_path":"media/new-cover.jpg"}` → 200
5. Untuk mengunggah file gambar, POST /api/creator/media/{id}/thumbnail dengan body form-data berisi `thumbnail` → 200
6. POST /api/users/{user_id}/collection `{"media_id":<id>}` → 201
7. GET /api/users/{user_id}/collection → 200
8. DELETE /api/users/{user_id}/collection/{id} → 200
9. DELETE /api/creator/media/{id} → 200

Failure path
- POST /api/creator/media `{"type":"film"}` (judul kosong) → 422
- POST /api/creator/media dengan judul yang sudah ada → 422
- POST /api/creator/media `{"title":"X","type":"podcast"}` → 422
- GET /api/media/9999 → 404
- POST koleksi tanpa token → 401, role selain `user` → 403, atau ke `{user_id}` lain → 403
- POST koleksi dua kali dengan media yang sama → 409
- POST koleksi `{"media_id":9999}` → 422
- DELETE koleksi untuk media yang tidak ada di koleksi → 404

## Mapping ke rubrik

| Rubrik | Lokasi |
|---|---|
| CRUD + status code | `MediaController` |
| Relationship (migration, belongsToMany, eager loading) | `database/migrations/*`, `Media::users()`, `User::media()`, `load('users')` |
| Form Request + 422 | `StoreMediaRequest`, `AddToCollectionRequest` |
| API Resource + whenLoaded | `MediaResource`, `UserResource` |
| Custom action attach/detach | `UserController::addToCollection / removeFromCollection` |
| Pengujian | skenario di atas + `tests/Feature/FlipPlayApiTest.php` |

## Catatan teknis (bahan jawaban saat tanya-jawab)

- `Route::apiResource('media', ...)` menghasilkan parameter `{medium}` (singular dari "media"), maka dipaksa
  `->parameters(['media' => 'media'])` supaya Route Model Binding berjalan.
- Duplikasi koleksi dicegah dua lapis: pengecekan `exists()` → 409, dan `unique(media_id, user_id)` di pivot
  sebagai pengaman bila dua request bersamaan (konsep race condition di Bab 4.4).
- Perubahan koleksi memakai JWT role `user` dan hanya boleh mengubah koleksi milik pemegang token.
- Upload thumbnail memakai endpoint POST multipart tersendiri agar file dapat diterima dengan benar.
- Unique judul saat PATCH memakai `Rule::unique()->ignore($this->route('media'))` agar baris sendiri tidak dianggap duplikat.
