<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Master Data Organisasi & Referensi</h4>
</div>

<ul class="nav nav-pills mb-3 flex-wrap gap-1">
  <?php foreach ($entities as $key => $item): ?>
    <li class="nav-item">
      <a class="nav-link <?= $activeTab === $key ? 'active bg-pmi' : 'bg-white border text-dark' ?> small" href="<?= e(url('/master?tab=' . $key)) ?>">
        <?= e($item['label']) ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="row g-3">
  <?php if (\App\Core\Rbac::can('master.create')): ?>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Tambah <?= e($meta['label']) ?></div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/master/' . $activeTab . '/store')) ?>">
          <?= csrf_field() ?>
          <?php foreach ($meta['fields'] as $field): ?>
            <?php if ($field === 'is_active'): ?>
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="add_active" checked>
                <label class="form-check-label" for="add_active">Aktif</label>
              </div>
            <?php elseif ($field === 'tipe'): ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Tipe Unit</label>
                <select name="tipe" class="form-select form-select-sm">
                  <option value="kabupaten">PMI Kabupaten</option>
                  <option value="kota">PMI Kota</option>
                  <option value="provinsi">PMI Provinsi</option>
                </select>
              </div>
            <?php elseif (in_array($field, ['alamat', 'biodata'], true)): ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold text-capitalize"><?= e(str_replace('_', ' ', $field)) ?></label>
                <textarea name="<?= e($field) ?>" class="form-control form-control-sm" rows="2"></textarea>
              </div>
            <?php elseif ($field === 'warna_badge'): ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Warna Badge</label>
                <input type="color" name="warna_badge" class="form-control form-control-color form-control-sm" value="#C8102E">
              </div>
            <?php else: ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold text-capitalize"><?= e(str_replace('_', ' ', $field)) ?></label>
                <input type="<?= in_array($field, ['urutan', 'kapasitas_default'], true) ? 'number' : 'text' ?>" name="<?= e($field) ?>" class="form-control form-control-sm" <?= in_array($field, ['kode', 'nama', 'nama_lengkap', 'nama_hotel'], true) ? 'required' : '' ?>>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
          <button type="submit" class="btn btn-pmi btn-sm w-100"><i class="bi bi-plus-circle me-1"></i>Simpan Data</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="<?= \App\Core\Rbac::can('master.create') ? 'col-lg-8' : 'col-12' ?>">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Daftar <?= e($meta['label']) ?></span>
        <span class="badge bg-secondary"><?= (int) ($totalRows ?? 0) ?> data</span>
      </div>
      <div class="card-body table-responsive">
        <table id="tblMaster" class="table table-hover table-sm align-middle w-100">
          <thead>
            <tr>
              <th width="45">#</th>
              <?php foreach ($meta['fields'] as $field): ?>
                <?php if (!in_array($field, ['alamat', 'biodata'], true)): ?>
                  <th class="text-capitalize"><?= e(str_replace('_', ' ', $field)) ?></th>
                <?php endif; ?>
              <?php endforeach; ?>
              <th width="110">Aksi</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if (\App\Core\Rbac::can('master.edit')): ?>
<div class="modal fade" id="editMasterModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" id="formEditMaster" action="">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Ubah <?= e($meta['label']) ?></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <?php foreach ($meta['fields'] as $field): ?>
            <?php if ($field === 'is_active'): ?>
              <div class="form-check mb-2">
                <input class="form-check-input em-field" type="checkbox" name="is_active" data-field="is_active" value="1" id="em_is_active">
                <label class="form-check-label" for="em_is_active">Aktif</label>
              </div>
            <?php elseif ($field === 'tipe'): ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Tipe</label>
                <select name="tipe" data-field="tipe" class="form-select form-select-sm em-field">
                  <option value="kabupaten">PMI Kabupaten</option>
                  <option value="kota">PMI Kota</option>
                  <option value="provinsi">PMI Provinsi</option>
                </select>
              </div>
            <?php elseif (in_array($field, ['alamat', 'biodata'], true)): ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold text-capitalize"><?= e(str_replace('_', ' ', $field)) ?></label>
                <textarea name="<?= e($field) ?>" data-field="<?= e($field) ?>" class="form-control form-control-sm em-field" rows="2"></textarea>
              </div>
            <?php elseif ($field === 'warna_badge'): ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Warna Badge</label>
                <input type="color" name="warna_badge" data-field="warna_badge" class="form-control form-control-color form-control-sm em-field" value="#C8102E">
              </div>
            <?php else: ?>
              <div class="mb-2">
                <label class="form-label small fw-semibold text-capitalize"><?= e(str_replace('_', ' ', $field)) ?></label>
                <input type="<?= in_array($field, ['urutan', 'kapasitas_default'], true) ? 'number' : 'text' ?>" name="<?= e($field) ?>" data-field="<?= e($field) ?>" class="form-control form-control-sm em-field">
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-pmi btn-sm">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
$mstDtUrl = url('/api/master/datatables?tab=' . urlencode($activeTab));
$mstActBase = url('/master/' . $activeTab . '/');
$canMstEdit = \App\Core\Rbac::can('master.edit') ? 'true' : 'false';
$canMstDel = \App\Core\Rbac::can('master.delete') ? 'true' : 'false';
$visFields = array_values(array_filter($meta['fields'], fn($f) => !in_array($f, ['alamat', 'biodata'], true)));
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  window._masterRows = {};
  window.openEditMaster = function(id) {
    const r = window._masterRows[id];
    if (!r) return;
    document.getElementById("formEditMaster").action = ' . json_encode($mstActBase) . ' + id + "/update";
    document.querySelectorAll("#formEditMaster .em-field").forEach(el => {
      const f = el.dataset.field;
      if (el.type === "checkbox") el.checked = Number(r[f]) === 1;
      else el.value = r[f] ?? (f === "warna_badge" ? "#C8102E" : "");
    });
    new bootstrap.Modal(document.getElementById("editMasterModal")).show();
  };

  const visibleFields = ' . json_encode($visFields) . ';
  const cols = [
    { data: null, render: (d, t, r, meta) => meta.row + meta.settings._iDisplayStart + 1 }
  ];
  visibleFields.forEach(f => {
    if (f === "is_active") {
      cols.push({ data: f, render: v => `<span class="badge ${Number(v) === 1 ? "bg-success" : "bg-secondary"}">${Number(v) === 1 ? "Aktif" : "Nonaktif"}</span>` });
    } else if (f === "warna_badge") {
      cols.push({ data: f, render: v => `<span class="badge" style="background:${SimPmi.esc(v || "#C8102E")}">${SimPmi.esc(v || "-")}</span>` });
    } else {
      cols.push({ data: f, render: v => SimPmi.esc(v ?? "-") });
    }
  });
  cols.push({ data: null, orderable: false, render: r => {
    window._masterRows[r.id] = r;
    let btns = "";
    if (' . $canMstEdit . ') {
      btns += `<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="openEditMaster(${Number(r.id)})"><i class="bi bi-pencil"></i></button> `;
    }
    if (' . $canMstDel . ') {
      btns += `<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($mstActBase) . '${Number(r.id)}/delete\', {}, \'Hapus data ini?\')"><i class="bi bi-trash"></i></button>`;
    }
    return `<div class="d-flex gap-1">${btns}</div>`;
  }});

  SimPmi.serverTable("#tblMaster", {
    url: ' . json_encode($mstDtUrl) . ',
    order: [],
    columns: cols
  });
});
</script>';
?>
