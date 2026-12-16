<?php
require dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
$q=trim($_GET['q']??''); $results=[];
if($q!=='') {
 foreach(scandir(STORAGE_DIR) as $bucket) {
  if($bucket==='.'||$bucket==='..'||!is_dir(STORAGE_DIR.'/'.$bucket)) continue;
  $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(STORAGE_DIR.'/'.$bucket,FilesystemIterator::SKIP_DOTS));
  foreach($it as $file) if($file->isFile() && stripos($file->getFilename(),$q)!==false) {
   $relative=str_replace(STORAGE_DIR.'/'.$bucket.'/','',$file->getPathname());
   $results[]=['bucket'=>$bucket,'path'=>$relative,'name'=>$file->getFilename(),'size'=>$file->getSize()];
  }
 }
}
echo json_encode(['results'=>$results]);
