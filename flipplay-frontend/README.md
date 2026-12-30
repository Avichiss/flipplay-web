# FlipPlay Frontend

Frontend JavaScript murni untuk FlipPlay API.

## Menjalankan
1. Jalankan backend dulu (lihat README di `flipplay-api`): `php artisan serve`
2. Di folder ini: `php -S 127.0.0.1:5500 / Live Server Langsung`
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
