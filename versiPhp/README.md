# Perpustakaan SMA GLITZ (PHP & MySQL/MariaDB)

Sistem peminjaman perpustakaan SMA GLITZ. Versi PHP memakai MySQL/MariaDB sebagai database aktif agar perubahan dari aplikasi tersimpan langsung ke database yang sudah di-import.

## Menyiapkan versi PHP

1. Jalankan MySQL dari Laragon.
2. Import `bookify_mysql.sql` melalui phpMyAdmin. File tersebut membuat database `bookify` dan tabel-tabel aplikasinya.
3. Buka `http://localhost/Bookify/versiPhp/index.php` (sesuaikan nama folder proyek bila berbeda).

Koneksi default: host `127.0.0.1`, port `3306`, database `bookify`, user `root`, tanpa password. Atur koneksi melalui environment variable `BOOKIFY_DB_HOST`, `BOOKIFY_DB_PORT`, `BOOKIFY_DB_NAME`, `BOOKIFY_DB_USER`, dan `BOOKIFY_DB_PASSWORD` bila konfigurasi Laragon berbeda. Pastikan ekstensi PHP `pdo_mysql` aktif.

Setelah SQL di-import, penambahan, perubahan, dan penghapusan melalui versi PHP langsung mengubah database MySQL aktif. MySQL adalah driver default; jika `BOOKIFY_DB_DRIVER=sqlite` disetel, aplikasi memakai `storage/bookify.sqlite` dan perubahan tidak akan tampak di MySQL/phpMyAdmin.

File `.sql` adalah snapshot, bukan database hidup. Import dump menghapus lalu membuat ulang tabel, termasuk `announcements` dan `deleted_records`; karena itu data pengumuman lama maupun arsip penghapusan dapat hilang. Jangan import ulang untuk menyinkronkan perubahan. Jalankan `php export_db.php` dari folder `versiPhp` untuk membuat snapshot terbaru.

Konfigurasi ini berlaku untuk versi PHP. Aplikasi Next.js di folder utama masih menggunakan database Prisma/SQLite yang terpisah.

Untuk memakai SQLite lokal sebagai gantinya, set `BOOKIFY_DB_DRIVER=sqlite`; perubahan saat itu hanya tersimpan di `storage/bookify.sqlite`, bukan di MySQL.

## Pengumuman dan arsip penghapusan

Pengumuman disimpan pada tabel `announcements` dan ditampilkan pada dashboard siswa. Ekspor database menyertakan tabel tersebut.

Tabel `deleted_records` menyimpan salinan JSON data sebelum penghapusan, nama tabel asal, ID data, waktu, serta ID dan peran akun yang menghapus. Penghapusan buku, penerbit, dan pengumuman melalui aplikasi menggunakan arsip ini. Data siswa saat ini hanya dapat dinonaktifkan, bukan dihapus permanen.

## Akun demo

- **Petugas / Admin**: `ADMIN001` / `admin123`
- **Siswa SMA GLITZ**: NIM `20241001` / `member123`. Akun siswa demo yang dibuat oleh seed awal menggunakan password demo yang sama; ubah satu per satu melalui menu Data Siswa untuk mengatur password berbeda.

ID anggota siswa disimpan menggunakan NIM. File SQL berisi data demo untuk peminjaman, review, denda, pengantaran, dan kunjungan perpustakaan.

## Fitur utama

1. Identitas dan alamat siswa terisi otomatis dari data sekolah.
2. Direktori Data Siswa menjaga data master sekolah; admin dapat mengubah profil, password, dan status aktif/nonaktif.
3. Peminjaman buku sekolah terintegrasi dengan masa pinjam standar tujuh hari.
