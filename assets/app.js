function bindDeleteButtons() {
  document.querySelectorAll('.delete-item').forEach(btn => btn.onclick = async () => {
    if (!confirm('Hapus ' + btn.dataset.name + '?')) return;
    const r = await post({ action: 'delete_item', bucket: APP_CONFIG.bucket, folder: APP_CONFIG.folder, name: btn.dataset.name, is_dir: btn.dataset.dir });
    toast(r.message, !r.success);
    if (r.success) setTimeout(() => location.reload(), 600);
  });
}
bindDeleteButtons();

const fileTableBody = $('#fileTable');
const initialTableHTML = fileTableBody ? fileTableBody.innerHTML : '';

async function handleSearch(e) {
  const q = e.target.value.trim();
  if (!fileTableBody) return;

  if (!q) {
    fileTableBody.innerHTML = initialTableHTML;
    bindDeleteButtons();
    return;
  }

  try {
    const data = await fetch('api/search.php?q=' + encodeURIComponent(q)).then(r => r.json());
    fileTableBody.innerHTML = '';
    const matches = data.results || [];
    if (!matches.length) {
      fileTableBody.innerHTML = '<tr><td colspan="5" class="empty-state">Tidak ada file yang cocok dengan kata kunci.</td></tr>';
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
      fileTableBody.append(tr);
    });
  } catch (err) {
    toast('Pencarian gagal.', true);
  }
}

$('#searchInput').addEventListener('input', handleSearch);
$('#searchInput').addEventListener('search', handleSearch);

// Jam real-time WIB dengan lock agar interval tidak ganda.
let liveClockTimer = null;
function startLiveClock() {
  if (liveClockTimer) return;
  const render = () => {
    const el = $('#liveClock');
    if (!el) return;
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
  };
  render();
  liveClockTimer = setInterval(render, 1000);
}
startLiveClock();
