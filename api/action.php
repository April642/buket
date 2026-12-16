<?php
require dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
function reply($ok,$message,$extra=[]) { echo json_encode(array_merge(['success'=>$ok,'message'=>$message],$extra)); exit; }
$action=$_POST['action']??'';
if($action==='create_bucket') {
  $name=strtolower(trim($_POST['name']??''));
  if(!preg_match('/^bucket-[a-z0-9-]{2,40}$/',$name)) reply(false,'Nama harus diawali bucket- dan hanya boleh berisi huruf kecil, angka, atau tanda hubung.');
  $path=STORAGE_DIR.'/'.$name; if(is_dir($path)) reply(false,'Bucket sudah tersedia.');
  if(!mkdir($path,0755,true)) reply(false,'Bucket gagal dibuat. Periksa izin folder storage.');
  reply(true,'Bucket berhasil dibuat.');
}
if($action==='create_folder') {
  $bucket=$_POST['bucket']??''; $parent=trim($_POST['folder']??''); $name=trim($_POST['name']??'');
  if(!valid_bucket($bucket)) reply(false,'Bucket tidak valid.');
  if($name==='' || preg_match('/[\\\/]/',$name) || $name==='.' || $name==='..') reply(false,'Nama folder tidak valid.');
  $base=STORAGE_DIR.'/'.$bucket.($parent?'/'.$parent:'');
  $real=realpath($base); $root=realpath(STORAGE_DIR.'/'.$bucket);
  if(!$real || !$root || !str_starts_with($real,$root)) reply(false,'Lokasi folder tidak valid.');
  if(is_dir($real.'/'.$name)) reply(false,'Folder sudah ada.');
  if(!mkdir($real.'/'.$name,0755)) reply(false,'Folder gagal dibuat.');
  reply(true,'Folder berhasil dibuat.');
}
if($action==='upload') {
  $bucket=$_POST['bucket']??''; $folder=trim($_POST['folder']??'');
  if(!valid_bucket($bucket)) reply(false,'Bucket tidak valid.');
  $dest=$folder===''?realpath(STORAGE_DIR.'/'.$bucket):valid_folder_path($bucket,$folder);
  if(!$dest) reply(false,'Folder tujuan tidak valid.');
  if(empty($_FILES['files'])) reply(false,'Pilih file terlebih dahulu.');
  $files=$_FILES['files']; $done=[]; $errors=[];
  for($i=0;$i<count($files['name']);$i++) {
    if($files['error'][$i]!==UPLOAD_ERR_OK) { $errors[]=$files['name'][$i].': gagal diunggah.'; continue; }
    if($files['size'][$i]>MAX_UPLOAD_SIZE) { $errors[]=$files['name'][$i].': ukuran melebihi 10 MB.'; continue; }
    $ext=strtolower(pathinfo($files['name'][$i],PATHINFO_EXTENSION));
    if(!in_array($ext,ALLOWED_EXTENSIONS,true)) { $errors[]=$files['name'][$i].': format tidak diizinkan.'; continue; }
    $safe=clean_name(pathinfo($files['name'][$i],PATHINFO_FILENAME)).'.'.$ext;
    $target=$dest.'/'.$safe; $base=pathinfo($safe,PATHINFO_FILENAME); $n=1;
    while(file_exists($target)) { $target=$dest.'/'.$base.'_'.$n.'.'.$ext; $n++; }
    if(move_uploaded_file($files['tmp_name'][$i],$target)) $done[]=basename($target); else $errors[]=$files['name'][$i].': gagal menyimpan file.';
  }
  reply(count($done)>0,count($done).' file berhasil diunggah.'.(count($errors)?' '.implode(' ',$errors):''),['uploaded'=>$done,'errors'=>$errors]);
}
if($action==='delete_item') {
  $bucket=$_POST['bucket']??''; $folder=trim($_POST['folder']??''); $name=$_POST['name']??''; $isDir=($_POST['is_dir']??'0')==='1';
  if(!valid_bucket($bucket) || $name==='' || str_contains($name,'/') || str_contains($name,'..')) reply(false,'Data tidak valid.');
  $parent=$folder===''?realpath(STORAGE_DIR.'/'.$bucket):valid_folder_path($bucket,$folder);
  if(!$parent) reply(false,'Lokasi tidak valid.');
  $target=$parent.'/'.$name;
  if($isDir && is_dir($target)) { $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST); foreach($it as $f) $f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname()); rmdir($target); }
  elseif(is_file($target)) unlink($target); else reply(false,'Item tidak ditemukan.');
  reply(true,'Item berhasil dihapus.');
}
if($action==='delete_bucket') {
  $bucket=$_POST['bucket']??''; if(!valid_bucket($bucket)) reply(false,'Bucket tidak valid.');
  $target=STORAGE_DIR.'/'.$bucket; $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST); foreach($it as $f) $f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname()); rmdir($target);
  reply(true,'Bucket dan seluruh isinya berhasil dihapus.');
}
reply(false,'Aksi tidak dikenali.');
