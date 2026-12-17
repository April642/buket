const $ = s => document.querySelector(s);
const modal = $('#modal'), modalTitle = $('#modalTitle'), modalDesc = $('#modalDesc'), modalInput = $('#modalInput'), confirmModal = $('#confirmModal');
let modalAction = null;

function toast(msg, bad = false) {
  const t = $('#toast');
  t.textContent = msg;
  t.className = 'toast show' + (bad ? ' error' : '');
  setTimeout(() => t.className = 'toast', 3500);
}

function openModal(title, desc, placeholder, action) {
  modalTitle.textContent = title;
  modalDesc.textContent = desc;
  modalInput.placeholder = placeholder;
  modalInput.value = '';
  modalAction = action;
  modal.classList.add('open');
  modalInput.focus();
}

function closeModal() {
  modal.classList.remove('open');
  modalAction = null;
}

$('#closeModal').onclick = closeModal;
$('#cancelModal').onclick = closeModal;
modal.onclick = e => { if (e.target === modal) closeModal(); };

async function post(data) {
  const fd = new FormData();
  Object.entries(data).forEach(([k, v]) => fd.append(k, v));
  const r = await fetch('api/action.php', { method: 'POST', body: fd });
  return r.json();
}

$('#newBucketBtn').onclick = () => openModal('Buat bucket baru', 'Nama bucket harus diawali dengan bucket-.', 'bucket-penelitian', async name => {
  const r = await post({ action: 'create_bucket', name });
  if (r.success) location.href = '?bucket=' + encodeURIComponent(name);
  else toast(r.message, true);
});

$('#newFolderBtn').onclick = () => openModal('Buat folder baru', 'Folder akan dibuat pada lokasi yang sedang dibuka.', 'Nama folder', async name => {
  const r = await post({ action: 'create_folder', bucket: APP_CONFIG.bucket, folder: APP_CONFIG.folder, name });
  if (r.success) location.reload();
  else toast(r.message, true);
});

confirmModal.onclick = async () => {
  const name = modalInput.value.trim();
  if (!name) { toast('Nama tidak boleh kosong.', true); return; }
  const action = modalAction;
  closeModal();
  await action(name);
};

$('#deleteBucketBtn').onclick = async () => {
  if (!confirm('Yakin ingin menghapus bucket ' + APP_CONFIG.bucket + ' beserta seluruh folder dan file di dalamnya?')) return;
  const r = await post({ action: 'delete_bucket', bucket: APP_CONFIG.bucket });
  if (r.success) { toast(r.message); setTimeout(() => location.href = 'index.php', 700); }
  else toast(r.message, true);
};

$('#uploadBtn').onclick = () => $('#fileInput').click();

async function upload(files) {
  if (!files.length) return;
  const fd = new FormData();
  fd.append('action', 'upload');
  fd.append('bucket', APP_CONFIG.bucket);
  fd.append('folder', APP_CONFIG.folder);
  [...files].forEach(f => fd.append('files[]', f));
  try {
    const r = await fetch('api/action.php', { method: 'POST', body: fd }).then(x => x.json());
    toast(r.message, !r.success);
    if (r.uploaded?.length) setTimeout(() => location.reload(), 900);
  } catch (e) {
    toast('Terjadi kesalahan saat mengunggah.', true);
  }
}

$('#fileInput').addEventListener('change', e => { upload(e.target.files); e.target.value = ''; });

const dz = $('#dropzone');
['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('dragover'); }));
['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.remove('dragover'); }));
dz.addEventListener('drop', e => upload(e.dataTransfer.files));

document.querySelectorAll('.delete-item').forEach(btn => btn.onclick = async () => {
  if (!confirm('Hapus ' + btn.dataset.name + '?')) return;
  const r = await post({ action: 'delete_item', bucket: APP_CONFIG.bucket, folder: APP_CONFIG.folder, name: btn.dataset.name, is_dir: btn.dataset.dir });
  toast(r.message, !r.success);
  if (r.success) setTimeout(() => location.reload(), 600);
});

$('#searchInput').addEventListener('input', async e => {
  const q = e.target.value.trim();
  if (!q) { document.querySelectorAll('#fileTable tr').forEach(tr => tr.style.display = ''); return; }
  try {
    const data = await fetch('api/search.php?q=' + encodeURIComponent(q)).then(r => r.json());
    const body = $('#fileTable');
    body.innerHTML = '';
    const matches = data.results;
    if (!matches.length) {
      body.innerHTML = '<tr><td colspan="5" class="empty-state">Tidak ada file yang cocok dengan kata kunci.</td></tr>';
      return;
    }
    matches.forEach(x => {
      const tr = document.createElement('tr');
      const td = document.createElement('td'); td.textContent = '▤ ' + x.name;
      const t2 = document.createElement('td'); t2.textContent = x.bucket;
      const t3 = document.createElement('td'); t3.textContent = x.size < 1024 ? x.size + ' B' : (x.size / 1024).toFixed(1) + ' KB';
      const t4 = document.createElement('td'); t4.textContent = x.path;
      const t5 = document.createElement('td');
      const a = document.createElement('a');
      a.className = 'action-link';
      a.textContent = 'Unduh';
      a.href = 'api/file.php?bucket=' + encodeURIComponent(x.bucket) + '&path=' + encodeURIComponent(x.path);
      t5.append(a);
      [td, t2, t3, t4, t5].forEach(t => tr.append(t));
      body.append(tr);
    });
  } catch (err) {
    toast('Pencarian gagal.', true);
  }
});

// Format waktu relatif untuk kolom TERAKHIR DIUBAH.
function formatRelativeWIB(unixSeconds) {
  const ts = Number(unixSeconds);
  if (!ts) return '-';
  const diffSec = Math.max(0, Math.floor(Date.now() / 1000) - ts);
  if (diffSec < 60) return 'Baru saja';
  const diffMin = Math.floor(diffSec / 60);
  if (diffMin < 60) return diffMin + ' menit lalu';
  const diffHour = Math.floor(diffMin / 60);
  if (diffHour < 24) return diffHour + ' jam lalu';
  const diffDay = Math.floor(diffHour / 24);
  if (diffDay < 7) return diffDay + ' hari lalu';

  return new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false
  }).format(new Date(ts * 1000)).replace(',', '');
}

function updateModifiedTimes() {
  document.querySelectorAll('.modified-time[data-timestamp]').forEach(td => {
    td.textContent = formatRelativeWIB(td.dataset.timestamp);
  });
}

// Jam real-time WIB dengan lock agar interval tidak ganda.
let liveClockTimer = null;
function startLiveClock() {
  if (liveClockTimer) return;
  const render = () => {
    const el = $('#liveClock');
    if (el) {
      el.textContent = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
      }).format(new Date()) + ' WIB';
    }
    updateModifiedTimes();
  };
  render();
  liveClockTimer = setInterval(render, 1000);
}
startLiveClock();
