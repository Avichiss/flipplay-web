# FlipPlay Frontend

Frontend JavaScript murni untuk FlipPlay API.

## Menjalankan
1. Jalankan backend dulu (setup awal ada di `README.md` folder utama):
   ```bash
   cd flipplay-api
   php artisan serve
   ```
2. Di terminal lain, jalankan frontend:
   ```bash
   cd flipplay-frontend
   php -S 127.0.0.1:5500
   ```
   Atau pakai ekstensi **Live Server** di VS Code.
3. Buka http://127.0.0.1:5500

Alamat API diatur di `js/config.js`.

## Akun demo
| Role | Email | Password |
|---|---|---|
| creator | creator@flipplay.test | creator123 |
| user | ram@flipplay.test | password |

## Struktur
- `*.html` halaman
- `js/api.js` fungsi `apiFetch` dan sesi login
- `js/ui.js` komponen tampilan, menu, route guard
- `css/style.css` tampilan