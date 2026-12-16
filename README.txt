EDUBUCKET STORAGE - PETUNJUK INSTALASI

KEBUTUHAN
- PHP 8.0 atau lebih baru
- Ekstensi PHP fileinfo (disarankan)
- Web server Apache/Nginx yang mendukung PHP
- Izin tulis pada direktori storage

MENJALANKAN DI KOMPUTER (XAMPP/LARAGON)
1. Ekstrak folder bucket-storage.
2. Pindahkan folder ke htdocs (XAMPP) atau www (Laragon).
3. Jalankan Apache.
4. Buka http://localhost/bucket-storage/ di browser.
5. Lima bucket dan folder awal dibuat otomatis oleh config.php.

FITUR
- Lima bucket awal sesuai soal.
- Membuat bucket tambahan dengan awalan bucket-.
- Membuat folder pada bucket/lokasi aktif.
- Upload multi-file dan drag-and-drop (PDF, DOCX, XLSX, JPG/JPEG; maksimal 10 MB/file).
- Pencarian nama file di semua bucket (hasil ditampilkan untuk bucket aktif).
- Unduh file dan hapus file/folder/bucket.
- Folder storage dilindungi dari akses HTTP langsung; unduhan melalui api/file.php.

DEPLOY
1. Pastikan hosting mendukung PHP 8+ dan Apache.
2. Upload isi folder bucket-storage ke direktori web publik (umumnya public_html).
3. Pastikan folder storage dapat ditulis oleh PHP (permission 755 atau sesuai ketentuan hosting).
4. Buka URL domain dan uji semua fitur.
5. Jangan menghapus .htaccess di storage. Jika hosting memakai Nginx, tambahkan aturan deny akses langsung ke /storage/ pada konfigurasi server.
6. Ubah batas upload PHP pada hosting bila diperlukan: upload_max_filesize=10M, post_max_size=20M, max_file_uploads=20.

CATATAN
Aplikasi ini adalah simulasi bucket storage berbasis direktori server. Ini bukan koneksi langsung ke AWS S3, Azure Blob Storage, atau object storage lain. Untuk produksi, tambahkan autentikasi administrator, HTTPS, backup, batas kuota, validasi MIME, dan kebijakan retensi.
