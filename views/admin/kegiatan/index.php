<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Manajemen Kegiatan (Multi-Event)</h4>
  <?php if (\App\Core\Rbac::can('kegiatan.create')): ?>
    <a href="<?= e(url('/kegiatan/create')) ?>" class="btn btn-pmi btn-sm"><i class="bi bi-plus-circle me-1"></i>Buat Kegiatan Baru</a>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table id="tblKegiatan" class="table table-hover align-middle w-100">
      <thead>
        <tr>
          <th>Kode &amp; Nama Kegiatan</th>
          <th>Tanggal &amp; Lokasi</th>
          <th>Kuota / Peserta</th>
          <th>Status</th>
          <th>Halaman Publik</th>
          <th width="180">Aksi</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php
$kegDtUrl = url('/api/kegiatan/datatables');
$kegBase = url('/kegiatan/');
$dashBase = url('/dashboard?kegiatan_id=');
$eventBase = url('/event/');
$canKegEdit = \App\Core\Rbac::can('kegiatan.edit') ? 'true' : 'false';
$canKegDelete = \App\Core\Rbac::can('kegiatan.delete') ? 'true' : 'false';
$statusJson = json_encode($statusList);
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const statusMap = ' . $statusJson . ';
  SimPmi.serverTable("#tblKegiatan", {
    url: ' . json_encode($kegDtUrl) . ',
    order: [[1, "desc"]],
    columns: [
      { data: null, render: r => `<span class="badge bg-light text-dark border">${SimPmi.esc(r.kode_kegiatan)}</span><div class="fw-bold mt-1">${SimPmi.esc(r.nama_kegiatan)}</div><small class="text-muted">${SimPmi.esc(r.jenis_kegiatan)}</small>` },
      { data: "tanggal_mulai", render: (v, t, r) => `<div class="small">${SimPmi.esc(r.tanggal_mulai)} s.d. ${SimPmi.esc(r.tanggal_selesai)}<br><i class="bi bi-geo-alt text-pmi"></i> ${SimPmi.esc(r.lokasi)}</div>` },
      { data: "kuota_peserta", render: (v, t, r) => `<strong>${Number(r.total_peserta || 0)}</strong> / ${Number(r.kuota_peserta) > 0 ? Number(r.kuota_peserta) : "&infin;"}` },
      { data: "status", render: (v, t, r) => {
        let html = `<span class="badge ${SimPmi.statusBadgeClass(v)}">${SimPmi.esc(statusMap[v] || v)}</span>`;
        if (' . $canKegEdit . ') {
          const opts = Object.entries(statusMap).map(([k, lbl]) => `<option value="${SimPmi.esc(k)}" ${k === v ? "selected" : ""}>${SimPmi.esc(lbl)}</option>`).join("");
          html += `<select class="form-select form-select-sm py-0 mt-1" style="font-size:0.75rem;" onchange="SimPmi.submitPostForm(\'' . e($kegBase) . '${Number(r.id)}/status\', { status: this.value })">${opts}</select>`;
        }
        return html;
      }},
      { data: "slug", orderable: false, render: v => `<a href="' . e($eventBase) . '${encodeURIComponent(v)}" target="_blank" class="small text-decoration-none"><i class="bi bi-box-arrow-up-right"></i> /event/${SimPmi.esc(v)}</a>` },
      { data: null, orderable: false, render: r => {
        let btns = `<a href="' . e($dashBase) . '${Number(r.id)}" class="btn btn-sm btn-outline-success py-0 px-2" title="Aktifkan Kegiatan"><i class="bi bi-check2-square"></i> Pilih</a>`;
        if (' . $canKegEdit . ') {
          btns += ` <a href="' . e($kegBase) . '${Number(r.id)}/edit" class="btn btn-sm btn-outline-primary py-0 px-2" title="Edit"><i class="bi bi-pencil"></i></a>`;
        }
        if (' . $canKegDelete . ') {
          btns += ` <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($kegBase) . '${Number(r.id)}/delete\', {}, \'Hapus kegiatan beserta seluruh datanya?\')"><i class="bi bi-trash"></i></button>`;
        }
        return `<div class="d-flex flex-wrap gap-1">${btns}</div>`;
      }}
    ]
  });
});
</script>';
?>
