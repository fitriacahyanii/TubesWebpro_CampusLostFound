# Campus Lost & Found

Sistem informasi barang hilang & ditemukan di kampus (Tubes Pemrograman Web). Laravel 12 + Blade + Tailwind.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # DB_CONNECTION=sqlite (default)
php artisan migrate --seed            # buat tabel + data demo
php artisan storage:link              # supaya foto barang tampil
npm install && npm run dev            # terminal 1
php artisan serve                     # terminal 2
```

Akun demo (password: `password`): `admin@campus.test` (admin), `mahasiswa@campus.test`, `sari@campus.test`.

Tes: `php artisan test`

## Alur & aturan bisnis

1. Mahasiswa membuat laporan (hilang / ditemukan) → status `menunggu`.
2. Admin memverifikasi (`terverifikasi`) atau menolak dengan alasan (`ditolak`).
3. Katalog publik hanya menampilkan laporan `terverifikasi` dan `dikembalikan`.
4. Untuk barang **ditemukan** yang sudah terverifikasi, mahasiswa lain bisa mengajukan klaim (teks ciri + foto bukti).
5. Admin mencocokkan bukti dengan "ciri rahasia" pelapor → klaim `disetujui` / `ditolak`.
6. Admin konfirmasi pengembalian → barang `dikembalikan`, klaim lain yang menunggu otomatis ditolak.

Catatan keamanan: `ciri_rahasia` tidak pernah tampil di halaman publik; foto bukti klaim disimpan di disk privat dan hanya bisa dibuka admin; `role` tidak bisa diisi dari request. Pilihan role **Admin** di form registrasi ditolak kecuali `ALLOW_ADMIN_REGISTRATION=true` di `.env` (khusus demo lokal).

## Struktur backend

| Bagian | File |
|---|---|
| Tabel | `users` (+`nim`,`role`), `items`, `claims` — lihat `database/migrations` |
| Model | `User`, `Item`, `Claim` |
| Controller | `AuthController`, `ItemController`, `ClaimController`, `Admin\{Dashboard,ItemVerification,ClaimReview}Controller` |
| Akses | middleware `auth` + `role:mahasiswa` / `role:admin` (`EnsureRole`) |
| Route | `routes/web.php` |
