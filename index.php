<?php
require __DIR__ . '/config.php';
$buckets = array_values(array_filter(scandir(STORAGE_DIR), fn($x) => $x !== '.' && $x !== '..' && is_dir(STORAGE_DIR . '/' . $x)));
sort($buckets);
$selected = $_GET['bucket'] ?? ($buckets[0] ?? '');
if (!in_array($selected, $buckets, true)) $selected = $buckets[0] ?? '';
$folder = $_GET['folder'] ?? '';
$folderPath = $selected !== '' ? valid_folder_path($selected, $folder) : null;
if ($folder !== '' && !$folderPath) { $folder = ''; $folderPath = null; }
$displayPath = $selected !== '' ? STORAGE_DIR . '/' . $selected . ($folder ? '/' . $folder : '') : '';
$entries = [];
if ($displayPath && is_dir($displayPath)) {
    foreach (scandir($displayPath) as $item) {
        if ($item === '.' || $item === '..') continue;
        $full = $displayPath . '/' . $item;
        $entries[] = ['name'=>$item, 'dir'=>is_dir($full), 'size'=>is_file($full) ? filesize($full) : folder_size($full), 'time'=>is_dir($full) ? latest_modified($full) : filemtime($full)];
    }
}
usort($entries, fn($a,$b) => ($b['dir'] <=> $a['dir']) ?: strcasecmp($a['name'],$b['name']));
$selectedBucketSize = $selected !== '' ? folder_size(STORAGE_DIR . '/' . $selected) : 0;
function human_size($bytes) { if ($bytes < 1024) return $bytes . ' B'; if ($bytes < 1048576) return round($bytes/1024,1) . ' KB'; if ($bytes < 1073741824) return round($bytes/1048576,1) . ' MB'; return round($bytes/1073741824,2) . ' GB'; }
function folder_size($path) { $total=0; if (!is_dir($path)) return 0; $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)); foreach($it as $f) if($f->isFile()) $total += $f->getSize(); return $total; }
function latest_modified($path) { $latest = filemtime($path) ?: time(); if (is_dir($path)) { $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)); foreach($it as $f) if($f->isFile()) $latest=max($latest,$f->getMTime()); } return $latest; }
function count_files($path) { $n=0; if (!is_dir($path)) return 0; $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)); foreach($it as $f) if($f->isFile()) $n++; return $n; }
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars(APP_NAME) ?></title><link rel="stylesheet" href="assets/style.css"></head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><div class="brand-icon">☁</div><div><strong>EduBucket</strong><small>Cloud Storage</small></div></div>
    <div class="side-label">PENYIMPANAN</div>
    <button class="new-bucket" id="newBucketBtn">＋ Buat bucket</button>
    <nav class="bucket-list">
      <?php foreach($buckets as $b): ?><a class="bucket-link <?= $b===$selected?'active':'' ?>" href="?bucket=<?= urlencode($b) ?>"><span>▣ <?= htmlspecialchars($b) ?></span><small><?= count_files(STORAGE_DIR.'/'.$b) ?> · <?= human_size(folder_size(STORAGE_DIR.'/'.$b)) ?></small></a><?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom"><span class="status-dot"></span> Penyimpanan aktif <strong><?= count($buckets) ?> bucket</strong></div>
  </aside>
  <main class="main">
    <header class="topbar"><div><span class="eyebrow">CLOUD STORAGE / INSTITUSI PENDIDIKAN</span><h1>Bucket Storage</h1><p>Kelola dokumen akademik dalam satu tempat.</p></div><div class="top-actions"><span class="admin-pill">● Administrator</span></div></header>
    <section class="content">
      <?php if(isset($_GET['msg'])): ?><div class="notice success"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>
      <div class="toolbar"><div><div class="crumb"><a href="?bucket=<?= urlencode($selected) ?>"><?= htmlspecialchars($selected) ?></a><?php if($folder): ?> <span>/</span> <?= htmlspecialchars($folder) ?><?php endif; ?></div><div class="subinfo">Penyimpanan dokumen dan folder · Ukuran bucket: <strong><?= human_size($selectedBucketSize) ?></strong></div></div>
        <div class="toolbar-actions"><button class="btn btn-light" id="newFolderBtn">＋ Folder Baru</button><button class="btn btn-primary" id="uploadBtn">↑ Unggah File</button><button class="btn btn-danger-outline" id="deleteBucketBtn">Hapus Bucket</button></div></div>
      <div class="dropzone" id="dropzone"><div class="upload-symbol">↑</div><div><strong>Seret file ke sini untuk mengunggah</strong><p>atau klik tombol Unggah File · PDF, DOCX, XLSX, JPG · Maksimal 10 MB per file</p></div><input type="file" id="fileInput" hidden multiple accept=".pdf,.docx,.xlsx,.jpg,.jpeg"></div>
      <div class="panel"><div class="panel-heading"><div><h2>Isi penyimpanan</h2><p><?= count($entries) ?> item pada lokasi ini</p></div><div class="search-wrap"><span>⌕</span><input id="searchInput" type="search" placeholder="Cari nama file atau folder..."></div></div>
        <div class="table-wrap"><table><thead><tr><th>NAMA</th><th>JENIS</th><th>UKURAN</th><th>TERAKHIR DIUBAH</th><th>AKSI</th></tr></thead><tbody id="fileTable">
        <?php foreach($entries as $e): $rel=trim($folder . '/' . $e['name'],'/'); ?>
          <tr data-name="<?= htmlspecialchars(strtolower($e['name'])) ?>"><td><div class="file-name"><span class="file-icon <?= $e['dir']?'folder-icon':'' ?>"><?= $e['dir']?'▰':'▤' ?></span><?php if($e['dir']): ?><a href="?bucket=<?= urlencode($selected) ?>&folder=<?= urlencode($rel) ?>"><?= htmlspecialchars($e['name']) ?></a><?php else: ?><span><?= htmlspecialchars($e['name']) ?></span><?php endif; ?></div></td><td><?= $e['dir']?'Folder':strtoupper(pathinfo($e['name'],PATHINFO_EXTENSION)) ?></td><td><?= human_size($e['size']) ?></td><td><?= date('d/m/Y H:i',$e['time']) ?></td><td><?php if(!$e['dir']): ?><a class="action-link" href="api/file.php?bucket=<?= urlencode($selected) ?>&path=<?= urlencode($rel) ?>">Unduh</a><?php endif; ?><button class="icon-button delete-item" data-name="<?= htmlspecialchars($e['name']) ?>" data-dir="<?= $e['dir']?'1':'0' ?>">Hapus</button></td></tr>
        <?php endforeach; ?>
        <?php if(!$entries): ?><tr id="emptyRow"><td colspan="5" class="empty-state">Folder ini masih kosong. Unggah file atau buat folder baru.</td></tr><?php endif; ?>
        </tbody></table></div>
      </div>
      <div class="footer-note">EduBucket Storage <span>•</span> Simulasi Cloud Bucket Storage</div>
    </section>
  </main>
</div>
<div class="modal-backdrop" id="modal"><div class="modal"><button class="modal-close" id="closeModal">×</button><div class="modal-icon">✦</div><h3 id="modalTitle">Buat bucket baru</h3><p id="modalDesc">Masukkan nama bucket yang ingin dibuat.</p><input id="modalInput" type="text" placeholder="contoh: bucket-penelitian"><div class="modal-actions"><button class="btn btn-light" id="cancelModal">Batal</button><button class="btn btn-primary" id="confirmModal">Simpan</button></div></div></div>
<div class="toast" id="toast"></div>
<script>window.APP_CONFIG={bucket:<?= json_encode($selected) ?>,folder:<?= json_encode($folder) ?>};</script><script src="assets/app.js"></script>
</body></html>
