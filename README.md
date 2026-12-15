# RentalGo

RentalGo adalah aplikasi rental mobil dan motor berbasis Laravel 13, Blade, dan MySQL/MariaDB.

## Menjalankan aplikasi

1. Pastikan PHP 8.3+ dan Node.js 22.12+ tersedia.
2. Buat database MySQL/MariaDB bernama `rentalgo`, lalu sesuaikan `DB_*` di `.env`.
3. Jalankan `composer install`, `npm install`, dan `php artisan key:generate`.
4. Jalankan `php artisan migrate --seed`, `php artisan storage:link`, dan `npm run build`.
5. Jalankan aplikasi dengan `php artisan serve`.

Akun demo yang diisi oleh seeder (kata sandi semua akun: `password`):

| Role | Email |
| --- | --- |
| Admin | `admin@rentalgo.test` |
| Petugas | `staff@rentalgo.test` |
| Pelanggan | `customer@rentalgo.test` |

Jangan gunakan kredensial demo ini di lingkungan produksi.

## Fitur web

- Katalog kendaraan dengan pencarian, kategori, dan pagination.
- Login, registrasi, dan akses berbasis role admin/petugas/pelanggan.
- CRUD kendaraan dan kategori serta pengelolaan status unit.
- Pemesanan dengan validasi bentrok jadwal, snapshot tarif, pembayaran, verifikasi, dan inspeksi pengembalian/denda.
- Foto kendaraan pada disk `public`; dokumen identitas, SIM, dan bukti pembayaran di disk privat `local`.

## ERD

Sumber diagram Mermaid tersedia di [docs/erd.mmd](docs/erd.mmd). Ekspor PNG dari root proyek bila Mermaid CLI tersedia:

```sh
npx --yes @mermaid-js/mermaid-cli -i docs/erd.mmd -o docs/erd.png
```

## REST API

API versi pertama tersedia di prefix `/api/v1`:

- `GET /api/v1/vehicles?q=Toyota&per_page=10`
- `GET /api/v1/vehicles/availability?starts_on=2026-12-20&ends_on=2026-12-22`
- `GET /api/v1/vehicles/estimate?vehicle_id=1&starts_on=2026-12-20&ends_on=2026-12-22`
- `GET /api/v1/vehicles/{id}`
- CRUD kendaraan memerlukan token Sanctum dan role admin.

Buat token melalui `POST /api/v1/tokens` dengan `email`, `password`, dan `device_name`; kirim token berikutnya sebagai `Authorization: Bearer ...`. Cabut token saat ini melalui `DELETE /api/v1/tokens/current`.

Jalankan pengujian dengan `php artisan test`.
