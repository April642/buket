<?php
require dirname(__DIR__) . '/config.php';
$bucket=$_GET['bucket']??''; $path=trim($_GET['path']??'');
if(!valid_bucket($bucket)||$path===''||str_contains($path,'..')) { http_response_code(400); exit('Permintaan tidak valid.'); }
$base=realpath(STORAGE_DIR.'/'.$bucket); $file=realpath($base.'/'.$path);
if(!$file||!str_starts_with($file,$base.DIRECTORY_SEPARATOR)||!is_file($file)) { http_response_code(404); exit('File tidak ditemukan.'); }
header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="'.basename($file).'"'); header('Content-Length: '.filesize($file)); readfile($file);
