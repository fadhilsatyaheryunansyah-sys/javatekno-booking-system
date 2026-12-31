# Javatekno Booking System

Sistem pemesanan transportasi Travel dan Bus Reguler untuk satu operator,
dibangun dengan Laravel, PostgreSQL, dan Blade/Tailwind.

Dokumen baseline:

- BRD: ruang lingkup bisnis dan aturan bisnis.
- SAD: arsitektur, modul, data, keamanan, queue, dan scheduler.
- SRS: kebutuhan fungsional, status, use case, dan kriteria penerimaan.

## Stack utama

- PHP 8.4 dan Laravel 13
- PostgreSQL
- Blade, Tailwind CSS, dan JavaScript
- Laravel Queue dan Scheduler
- Google Maps, WhatsApp Business, dan payment gateway sebagai integrasi eksternal

## Development

Persyaratan: PHP 8.3+, Composer, Node.js/npm, PostgreSQL, dan Git.

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm run dev
php artisan serve
```

Untuk penggunaan produksi, seluruh secret dan kredensial provider harus disimpan
di environment dan tidak pernah ditulis ke source control.

## Alur booking inti

1. Guest memilih layanan, tanggal, rute/pickup, dan tujuan.
2. Sistem menampilkan jadwal dan kendaraan yang eligible.
3. Draft booking disimpan tanpa mengunci kursi.
4. Saat melanjutkan ke pembayaran, backend memvalidasi ulang kursi dalam transaksi.
5. Kursi ditahan satu jam bila masih tersedia.
6. Nomor WhatsApp diverifikasi melalui OTP.
7. Pembayaran penuh atau DP dikonfirmasi melalui gateway atau tunai.
8. Booking dikonfirmasi dan tiket QR dikirim melalui WhatsApp.
9. Super Admin melakukan check-in melalui scanner QR sebelum/dewasa keberangkatan.

## Status penting

Booking dipisahkan dari payment, seat, ticket, dan trip:

- Booking: `draft`, `pending_payment`, `confirmed`, `expired`, `cancelled`, `completed`
- Payment: `unpaid`, `pending`, `partially_paid`, `paid`, `overdue`, `failed`,
  `refunding`, `refunded`, `refund_failed`
- Seat: `available`, `held`, `booked`
- Trip: `scheduled`, `boarding`, `departed`, `delayed`, `completed`, `cancelled`

## Modul utama

- Customer Website
- Admin & Authentication
- Fleet Management
- Route & Service Area
- Schedule Management
- Tariff Management
- Booking Management
- Payment Management
- Ticket & Check-in
- Trip Management
- Notification
- Dashboard & Reports
- Audit & Backup

## Status implementasi

- Fondasi Laravel dan PostgreSQL: selesai.
- Autentikasi Super Admin dan master data: selesai.
- CRUD kendaraan, rute, tarif, dan jadwal Super Admin: tersedia.
- Pencarian jadwal Travel/Bus: tersedia sebagai alur MVP.
- Guest booking, seat hold satu jam, OTP demo, dan pembayaran: tersedia sebagai alur MVP.
- Ticket QR: dibuat setelah pembayaran gateway berhasil dikonfirmasi.
- Perjalanan, delay, pembatalan, check-in QR/kode booking, refund, laporan XLSX, audit, Trash, dan backup: tersedia.
- Payment gateway dan WhatsApp produksi memakai konfigurasi environment/adaptor; kredensial provider tidak disimpan di repository.
- Ketersediaan detail:
  - payment gateway produksi dan WhatsApp provider tetap menunggu keputusan TBD.
  - seat hold dan booking expiry memiliki test transaksi.
  - scheduler `app:expire-bookings` harus dijalankan melalui cron/scheduler produksi.

## Konfigurasi kebutuhan v1.1

- DP tetap: `JAVATEKNO_DP_PERCENTAGE=30`
- Masa hold: `JAVATEKNO_SEAT_HOLD_MINUTES=60`
- Masa OTP: `JAVATEKNO_OTP_EXPIRY_MINUTES=5`
- Waktu operasional: `Asia/Jakarta`
- Demo lokal (OTP tampil di layar, gateway langsung lunas): `JAVATEKNO_DEMO_MODE=true`,
  hanya berlaku saat `APP_ENV=local` atau `testing`.
- Webhook pembayaran wajib memakai `PAYMENT_WEBHOOK_SECRET`.
- Seat hold berakhir paling cepat: satu jam sejak hold atau waktu keberangkatan.
- Booking kurang dari 24 jam sebelum keberangkatan wajib dibayar penuh.

## Provider production

- Payment gateway: Midtrans Snap.
- WhatsApp: Fonnte.
- Production variables: `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`,
  `MIDTRANS_IS_PRODUCTION`, `FONNTE_TOKEN`, `APP_URL`, `APP_KEY`,
  PostgreSQL credentials, and Redis credentials.
- Demo mode remains blocked outside `APP_ENV=local` and `APP_ENV=testing`.

## Presentation commands

For the local owner presentation, keep `JAVATEKNO_DEMO_MODE=true`.
Midtrans and Fonnte adapters remain available for real integration tests.

Send a real Fonnte test message:

```powershell
php artisan app:fonnte-test 628123456789
```

Run provider integration tests:

```powershell
php artisan test --testsuite=Unit
```

## Quality

```powershell
php artisan test
vendor\bin\pint --test
npm run build
```

Pengujian wajib mencakup tarif, DP, expiry, seat hold, concurrency, webhook
duplikat, otorisasi, check-in, dan pemulihan backup.

## Tools AI yang digunakan

- ChatGTP (OpenAI): Menyusun fondasi alur kerja website dan desain awal
- Copilot (Github): Membuat kerangka awal website
- Claude (Anthropic): analisis dan perbaikan bug, penambahan fitur, penulisan test, dan panduan pemasangan.
