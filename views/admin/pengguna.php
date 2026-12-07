<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Pengguna & Hak Akses (RBAC)</h4>
  <?php if (\App\Core\Rbac::can('pengguna.create')): ?>
    <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-person-plus me-1"></i>Tambah Pengguna</button>
  <?php endif; ?>
</div>

<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-users">Daftar Pengguna</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-rbac">Matriks Role & Permission</a></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="tab-users">
    <div class="card">
      <div class="card-body table-responsive">
        <table id="tblUsers" class="table table-hover table-sm align-middle w-100">
          <thead>
            <tr>
              <th>Nama Lengkap</th>
              <th>Username / Email</th>
              <th>Instansi PMI</th>
              <th>Role</th>
              <th>Status</th>
              <th>Login Terakhir</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-rbac">
    <div class="row g-3">
      <?php foreach ($roles as $role): ?>
        <?php $assigned = $rolePerms[(int) $role['id']] ?? []; ?>
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span><?= e($role['nama']) ?> <code class="small text-muted">(<?= e($role['slug']) ?>)</code></span>
              <span class="badge bg-secondary"><?= count($assigned) ?> izin</span>
            </div>
            <div class="card-body">
              <p class="small text-muted mb-2"><?= e($role['deskripsi'] ?? '') ?></p>
              <form method="POST" action="<?= e(url('/pengguna/role-permissions')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="role_id" value="<?= (int) $role['id'] ?>">
                <div class="border rounded p-2 mb-2" style="max-height:220px;overflow:auto;">
                  <div class="row g-1">
                    <?php foreach ($permissions as $perm): ?>
                      <div class="col-6">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="permission_ids[]" value="<?= (int) $perm['id'] ?>" <?= in_array((int) $perm['id'], $assigned, true) ? 'checked' : '' ?>>
                          <label class="form-check-label" style="font-size:0.75rem;"><?= e($perm['slug']) ?></label>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
                <?php if (\App\Core\Rbac::can('pengguna.edit')): ?>
                  <button type="submit" class="btn btn-sm btn-outline-pmi">Simpan Permission <?= e($role['nama']) ?></button>
                <?php endif; ?>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php if (\App\Core\Rbac::can('pengguna.create')): ?>
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/pengguna/store')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Pengguna Baru</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label small">Nama Lengkap *</label><input type="text" name="nama_lengkap" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small">Username *</label><input type="text" name="username" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small">No. HP</label><input type="text" name="no_hp" class="form-control form-control-sm"></div>
          <div class="mb-2">
            <label class="form-label small">Instansi PMI (Wajib untuk Admin PMI Kab/Kota)</label>
            <select name="pmi_kabupaten_id" class="form-select form-select-sm">
              <option value="">-- Pilih PMI --</option>
              <?php foreach ($pmiList as $pmi): ?>
                <option value="<?= (int) $pmi['id'] ?>"><?= e($pmi['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small">Role *</label>
            <div class="border rounded p-2" style="max-height:150px;overflow:auto;">
              <?php foreach ($roles as $r): ?>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>">
                  <label class="form-check-label small"><?= e($r['nama']) ?></label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="mb-2"><label class="form-label small">Password (min. 6 karakter) *</label><input type="password" name="password" class="form-control form-control-sm" minlength="6" required></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label small">Aktifkan Akun</label></div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan Pengguna</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('pengguna.edit')): ?>
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" id="formEditUser" action="">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Edit Pengguna: <span id="euTitle"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label small">Nama Lengkap</label><input type="text" name="nama_lengkap" id="euNama" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" id="euEmail" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small">No. HP</label><input type="text" name="no_hp" id="euHp" class="form-control form-control-sm"></div>
          <div class="mb-2">
            <label class="form-label small">Instansi PMI</label>
            <select name="pmi_kabupaten_id" id="euPmi" class="form-select form-select-sm">
              <option value="">-- Tidak terikat --</option>
              <?php foreach ($pmiList as $pmi): ?>
                <option value="<?= (int) $pmi['id'] ?>"><?= e($pmi['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small">Role (dapat pilih lebih dari satu)</label>
            <div class="border rounded p-2" style="max-height:160px;overflow:auto;">
              <?php foreach ($roles as $r): ?>
                <div class="form-check">
                  <input class="form-check-input eu-role-chk" type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>" id="euRole<?= (int) $r['id'] ?>">
                  <label class="form-check-label small" for="euRole<?= (int) $r['id'] ?>"><?= e($r['nama']) ?></label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="mb-2"><label class="form-label small">Reset Password (kosongkan jika tidak ubah)</label><input type="password" name="password" class="form-control form-control-sm"></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="euActive" value="1"><label class="form-check-label small" for="euActive">Akun Aktif</label></div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
$usrDtUrl = url('/api/pengguna/datatables');
$usrUpdBase = url('/pengguna/');
$canUsrEdit = \App\Core\Rbac::can('pengguna.edit') ? 'true' : 'false';
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  window._userRows = {};
  window.openEditUser = function(id) {
    const u = window._userRows[id];
    if (!u) return;
    document.getElementById("formEditUser").action = ' . json_encode($usrUpdBase) . ' + id + "/update";
    document.getElementById("euTitle").textContent = u.username || "";
    document.getElementById("euNama").value = u.nama_lengkap || "";
    document.getElementById("euEmail").value = u.email || "";
    document.getElementById("euHp").value = u.no_hp || "";
    document.getElementById("euPmi").value = u.pmi_kabupaten_id || "";
    document.getElementById("euActive").checked = Number(u.is_active) === 1;
    const roleSet = new Set(String(u.role_ids || "").split(",").filter(Boolean));
    document.querySelectorAll(".eu-role-chk").forEach(chk => { chk.checked = roleSet.has(chk.value); });
    new bootstrap.Modal(document.getElementById("editUserModal")).show();
  };

  SimPmi.serverTable("#tblUsers", {
    url: ' . json_encode($usrDtUrl) . ',
    columns: [
      { data: "nama_lengkap", render: v => `<span class="fw-semibold">${SimPmi.esc(v)}</span>` },
      { data: "username", render: (v, t, r) => `<code>${SimPmi.esc(v)}</code><br><small class="text-muted">${SimPmi.esc(r.email)}</small>` },
      { data: "pmi_nama", render: v => SimPmi.esc(v || "-") },
      { data: "role_names", orderable: false, render: v => `<span class="badge bg-pmi-soft text-pmi">${SimPmi.esc(v || "-")}</span>` },
      { data: "is_active", render: v => `<span class="badge ${Number(v) === 1 ? "bg-success" : "bg-secondary"}">${Number(v) === 1 ? "Aktif" : "Nonaktif"}</span>` },
      { data: "last_login_at", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: null, orderable: false, render: r => {
        window._userRows[r.id] = r;
        return ' . $canUsrEdit . ' ? `<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="openEditUser(${Number(r.id)})"><i class="bi bi-pencil"></i></button>` : "-";
      }}
    ]
  });
});
</script>';
?>
