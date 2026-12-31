# Panduan presentasi (lokal)

Butuh PHP 8.4, Composer, Node.js, PostgreSQL (atau SQLite), dan internet (Midtrans/Fonnte).

## .env (salin dari .env.example, lalu ubah)
    APP_ENV=local
    APP_DEBUG=false
    APP_URL=http://localhost:8000
    DB_CONNECTION=sqlite        # hapus baris DB_HOST s.d. DB_PASSWORD; atau tetap pgsql
    QUEUE_CONNECTION=database   # tidak perlu Redis
    JAVATEKNO_DEMO_MODE=false
    SUPER_ADMIN_PASSWORD=buat_password_sendiri
    MIDTRANS_SERVER_KEY=...     # key Sandbox
    MIDTRANS_CLIENT_KEY=...
    MIDTRANS_IS_PRODUCTION=false
    FONNTE_TOKEN=...            # token device (scan QR di dashboard Fonnte)

## Pasang (sekali)
    composer install
    npm install
    npm run build
    php artisan key:generate
    php artisan migrate --seed

## Jalankan (3 terminal)
    php artisan serve
    php artisan queue:work       # mengirim WhatsApp
    php artisan schedule:work    # booking kedaluwarsa

Jadwal demo dibuat 14 hari ke depan; jalankan `php artisan db:seed` lagi bila habis.

## Alur demo
1. Cari Bandung - Jakarta (pilih jadwal lebih dari 24 jam lagi bila ingin DP), pilih kursi.
2. Minta OTP (masuk ke WhatsApp), lalu verifikasi.
3. Proses pembayaran, buka halaman Midtrans, bayar lewat simulator Sandbox.
4. Kembali ke halaman pembayaran (atau muat ulang): status dicek ke Midtrans, tiket terbit, WhatsApp terkirim.

Tanpa internet: set JAVATEKNO_DEMO_MODE=true (OTP tampil di layar, pembayaran disimulasikan).

## Catatan tambahan
- Jeda 60 detik antar permintaan OTP; OTP lama yang tertunda di antrean otomatis dilewati.
- Klik "Proses pembayaran" berulang memakai transaksi Midtrans yang sama (10 menit).
- Halaman pembayaran menampilkan "Menunggu pembayaran" dengan tombol lanjut dan periksa status.
- Gangguan jaringan ke Midtrans menampilkan pesan koneksi, bukan "belum dikonfigurasi".

## Fitur: DP, tunai, pembatalan
- **Pelunasan DP**: booking DP terkonfirmasi menampilkan Total/Terbayar/Sisa dan tombol bayar sisa
  (gateway atau tunai). Batas pelunasan 24 jam sebelum berangkat; lewat batas, booking batal
  otomatis dan DP dikembalikan penuh (butuh `php artisan schedule:work`). Check-in booking DP
  ditolak sampai lunas.
- **Konfirmasi tunai**: pelanggan memilih "Bayar tunai" -> admin buka menu **Tunai** -> klik
  "Terima tunai". Nominal harus sama dengan tagihan; tidak bisa dikonfirmasi dua kali atau
  setelah booking kedaluwarsa/dibatalkan. Tunai penuh harus dikonfirmasi dalam 1 jam.
- **Pembatalan**: tombol "Batalkan booking" di halaman pembayaran, sampai 2 jam sebelum berangkat.
  Refund = dibayar - 30% total (ubah dengan `JAVATEKNO_CANCEL_PENALTY`). Kursi dilepas, tiket
  dibatalkan, WhatsApp terkirim, refund tercatat di menu Refund.
- **Cek booking** (`/cek-booking`): kode booking + nomor WhatsApp untuk membuka kembali booking
  (pelunasan/pembatalan di hari lain).

## Sesuai juknis: katalog, form, tiket, transfer manual
Setelah menimpa file: `php artisan migrate`, lalu `php artisan db:seed` (menambah fasilitas dan 1 bus demo).
PERHATIAN: `db:seed` mengatur ulang email/password super admin dari `.env`
(SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD) - isi dulu sebelum menjalankannya.
Foto kendaraan tidak butuh `storage:link`. Aset CSS sudah dibangun ulang (public/build).
- `/armada` : daftar layanan (travel dan bus) + filter; `/armada/{id}` : detail, foto, fasilitas, harga, jadwal.
- Form pemesan: nama, KTP (16 digit, terenkripsi), WhatsApp, email opsional, alamat jemput/tujuan, catatan.
- Kursi terisi ditandai abu-abu dan tidak bisa dipilih; hasil pencarian menampilkan sisa kursi.
- Halaman status: tahapan, riwayat pembayaran, tiket digital berkode QR, invoice (cetak/simpan PDF).
- Transfer manual: rekening diatur di `.env` (JAVATEKNO_BANK_*); pelanggan unggah bukti; admin memverifikasi
  atau menolak (dengan alasan) di menu "Tunai & transfer". Data penumpang di menu "Pemesanan".
