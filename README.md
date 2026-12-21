# WashMate — Website Layanan Laundry

WashMate adalah website layanan laundry yang dikembangkan untuk memenuhi tugas Ujian Akhir Semester (UAS) mata kuliah Pemrograman Web.

## Fitur Website

- Registrasi dan login pelanggan serta login admin.
- Daftar layanan dan kalkulator estimasi biaya laundry.
- Pemesanan laundry dengan pilihan antar-jemput.
- Pelacakan status dan riwayat pesanan.
- Pembayaran tunai dan simulasi QRIS.
- Pengaturan profil, cetak nota, dan ulasan pelanggan.
- CS Center melalui WhatsApp.
- Dashboard admin, grafik pendapatan, serta pengelolaan pesanan, layanan, dan data pelanggan.
- Tampilan responsif untuk desktop dan HP.

## Teknologi

- HTML
- CSS
- JavaScript dan AJAX
- PHP Native (OOP)
- MySQL
- XAMPP / Laragon

## Cara Menjalankan Website

1. Clone atau download repository ini.
2. Aktifkan Apache dan MySQL.
3. Simpan folder proyek `PW_C08_WASHMATE` di dalam folder `htdocs` (XAMPP) atau `www` (Laragon).
4. Buka phpMyAdmin melalui `http://localhost/phpmyadmin/` atau gunakan HeidiSQL pada Laragon.
5. Buat database bernama `washmate_uas`.
6. Impor file database `washmate.sql` dan pastikan seluruh tabel tersedia.
7. Pastikan pengaturan koneksi pada `config.php` sesuai dengan MySQL lokal.
8. Buka website melalui:

   `http://localhost/PW_C08_WASHMATE/login.php`

   Pilih login sebagai pelanggan atau admin pada halaman login.

## Catatan Pembayaran

Fitur QRIS pada website ini merupakan simulasi untuk keperluan pembelajaran, bukan sistem pembayaran sungguhan.

## Catatan

Website membutuhkan PHP 8.0 atau lebih baru dan MySQL. Versi ini menggunakan PHP Native tanpa framework dan tidak memerlukan Composer. GitHub digunakan untuk menyimpan kode sumber proyek.
