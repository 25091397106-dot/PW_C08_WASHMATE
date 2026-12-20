# WashMate — UAS Pemrograman Web (login dua role)

Versi pengembangan UTS dan WashMate UAS awal. PHP native, MySQL, HTML, CSS, JavaScript/AJAX; class dimuat dengan require_once.

## Cara menjalankan di XAMPP
1. Cadangkan folder proyek lama. Salin seluruh isi folder WashMate-Native ke C:\xampp\htdocs\PW_C08_WASHMATE. Pilih replace file yang sama.
2. Jalankan Apache dan MySQL pada XAMPP.
3. Buka http://localhost/phpmyadmin dan impor washmate.sql. File membuat database baru **washmate_uas_login**. Database lama tidak dihapus dan pesanan lama tidak disalin otomatis. Jika sudah memiliki database dengan nama ini dari percobaan sebelumnya, selalu cadangkan sebelum mengubah struktur.
4. Buka http://localhost/PW_C08_WASHMATE/. Halaman login pertama akan muncul.
5. Pilih **Pelanggan** dan **Daftar sekarang**. Buat akun dengan nama, nomor HP, username, password minimal 8 karakter.
6. Untuk admin, logout dahulu lalu pilih **Admin** di halaman login. Saat pertama kali pilih admin, buat username dan password admin sendiri. Kemudian login.
7. Login pelanggan, buat pesanan, cek riwayat. Logout, masuk admin, ubah status pesanan. Kembali sebagai pelanggan untuk mengecek pembaruan.
8. Jika login menampilkan database belum siap, cek MySQL aktif, database washmate_uas_login sudah terimpor, dan konfigurasi di config.php. PHP versi 8.0+ dan ekstensi PDO MySQL diperlukan.

## Fitur
- Halaman login tunggal dengan pilihan pelanggan dan admin, registrasi pelanggan, pembuatan akun admin pertama, login/logout berbasis session dan hash password.
- Pelanggan: beranda, layanan dan tarif, kalkulator harga, pesan laundry atas nama akun, antar-jemput, tunai atau QRIS simulasi, riwayat pesanan sendiri, cek status berdasarkan kode milik sendiri, jadwal. Akun pelanggan tidak boleh melihat order akun lain.
- Admin: dashboard, pengelolaan status dan berat pesanan, status pembayaran, tambah/edit/aktif-nonaktif layanan, daftar akun pelanggan.
- QRIS hanya simulasi akademik. Gambar QR memerlukan koneksi internet dan tidak memproses uang.
- Nomor WhatsApp usaha belum tersedia. Isi pada config.php bila diperlukan.
- Aplikasi lokal pembelajaran, bukan sistem publik siap produksi.
