<?php
// Konfigurasi dasar aplikasi Bucket Storage
date_default_timezone_set('Asia/Jakarta'); // Zona waktu WIB

const APP_NAME = 'EduBucket Storage';
const STORAGE_DIR = __DIR__ . '/storage';
const MAX_UPLOAD_SIZE = 10 * 1024 * 1024; // 10 MB
const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg'];

function initial_buckets(): array {
    return [
        'bucket-akademik' => ['Data_Mahasiswa', 'Data_Nilai', 'Kartu_Rencana_Studi', 'Transkrip_Nilai'],
        'bucket-dosen' => ['Data_Dosen', 'RPS', 'Materi_Pengajaran'],
        'bucket-materi' => ['Materi_Pertemuan', 'Modul_Kuliah', 'Presentasi'],
        'bucket-administrasi' => ['Surat_Menyurat', 'Dokumen_Keuangan', 'Dokumen_Kegiatan'],
        'bucket-arsip' => ['Arsip_Akademik', 'Arsip_Mahasiswa', 'Arsip_Dosen'],
    ];
}

function ensure_storage(): void {
    if (!is_dir(STORAGE_DIR)) mkdir(STORAGE_DIR, 0755, true);
    $buckets = initial_buckets();
    foreach ($buckets as $bucket => $folders) {
        $base = STORAGE_DIR . '/' . $bucket;
        if (!is_dir($base)) mkdir($base, 0755, true);
        foreach ($folders as $folder) {
            $path = $base . '/' . $folder;
            if (!is_dir($path)) mkdir($path, 0755, true);
        }
    }
}

function clean_name(string $name): string {
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    return trim($name, '._-') ?: 'file';
}

function valid_bucket(string $bucket): bool {
    return (bool)preg_match('/^bucket-[a-z0-9-]+$/', $bucket) && is_dir(STORAGE_DIR . '/' . $bucket);
}

function valid_folder_path(string $bucket, string $folder): ?string {
    if (!valid_bucket($bucket)) return null;
    $folder = trim(str_replace('\\', '/', $folder), '/');
    if ($folder === '' || str_contains($folder, '..')) return null;
    $full = STORAGE_DIR . '/' . $bucket . '/' . $folder;
    $base = realpath(STORAGE_DIR . '/' . $bucket);
    $parent = realpath($full);
    if ($parent === false || $base === false || !str_starts_with($parent, $base . DIRECTORY_SEPARATOR)) return null;
    return $parent;
}

ensure_storage();
