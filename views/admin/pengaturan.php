<?php
$settingMap = [];
$generalSettings = [];
foreach ($settings as $st) {
    $settingMap[$st['setting_key']] = (string) ($st['setting_value'] ?? '');
    if (!in_array((string) ($st['setting_group'] ?? 'umum'), ['branding', 'notifikasi'], true)) {
        $generalSettings[] = $st;
    }
}
$canEdit = \App\Core\Rbac::can('pengaturan.edit');
$logoUrl = \App\Core\App::logoUrl();
$faviconUrl = \App\Core\App::faviconUrl();
$hasCustomLogo = trim($settingMap['app_logo_path'] ?? '') !== '';
$hasCustomFavicon = trim($settingMap['app_favicon_path'] ?? '') !== '';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Pengaturan Sistem, Branding, Notifikasi & Audit</h4>
</div>

<ul class="nav nav-tabs mb-3" id="pengaturanTabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-config"><i class="bi bi-sliders me-1"></i>Umum &amp; Upload</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-branding"><i class="bi bi-image me-1"></i>Logo &amp; Favicon</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-notif"><i class="bi bi-bell me-1"></i>Notifikasi (WA, Telegram, Email)</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-audit"><i class="bi bi-journal-text me-1"></i>Audit Log Sistem</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-backup"><i class="bi bi-database me-1"></i>Backup &amp; Restore</a></li>
</ul>

<div class="tab-content">
  <!-- TAB 1: UMUM & UPLOAD -->
  <div class="tab-pane fade show active" id="tab-config">
    <div class="card">
      <div class="card-body">
        <form method="POST" action="<?= e(url('/pengaturan/save')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect_tab" value="#tab-config">
          <div class="row g-3">
            <?php foreach ($generalSettings as $st): ?>
              <div class="col-md-6">
                <label class="form-label fw-semibold small"><?= e($st['deskripsi'] ?? $st['setting_key']) ?> <code class="text-muted">(<?= e($st['setting_key']) ?>)</code></label>
                <input type="text" name="settings[<?= e($st['setting_key']) ?>]" class="form-control form-control-sm" value="<?= e($st['setting_value']) ?>" <?= $canEdit ? '' : 'readonly' ?>>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if ($canEdit): ?>
            <div class="mt-3">
              <button type="submit" class="btn btn-pmi btn-sm"><i class="bi bi-save me-1"></i>Simpan Pengaturan Umum</button>
            </div>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <!-- TAB 2: LOGO & FAVICON -->
  <div class="tab-pane fade" id="tab-branding">
    <div class="card">
      <div class="card-body">
        <form method="POST" action="<?= e(url('/pengaturan/save')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect_tab" value="#tab-branding">
          <div class="row g-4">
            <div class="col-md-6">
              <div class="border rounded p-3 h-100 bg-light bg-opacity-50">
                <h6 class="fw-bold mb-2"><i class="bi bi-building me-1 text-danger"></i>Logo Aplikasi</h6>
                <p class="small text-muted mb-3">Digunakan pada Sidebar Admin, Navbar Portal, Halaman Publik, Halaman Login, dan Kop Surat PDF. Format: PNG, JPG, WEBP, atau SVG (maks. 2 MB).</p>
                <div class="d-flex align-items-center gap-3 mb-3 p-3 bg-white border rounded">
                  <img src="<?= e($logoUrl) ?>" alt="Preview Logo" id="previewLogoImg" style="width: 64px; height: 64px; object-fit: contain; border-radius: 10px; background: #fff;">
                  <div class="small">
                    <div class="fw-semibold"><?= $hasCustomLogo ? 'Logo Kustom Aktif' : 'Logo Default PMI' ?></div>
                    <div class="text-muted text-break"><?= e($hasCustomLogo ? $settingMap['app_logo_path'] : 'assets/images/logo-pmi.svg') ?></div>
                  </div>
                </div>
                <?php if ($canEdit): ?>
                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Unggah Logo Baru</label>
                    <input type="file" name="app_logo_file" accept=".png,.jpg,.jpeg,.webp,.svg" class="form-control form-control-sm" onchange="previewBrandFile(this, 'previewLogoImg')">
                  </div>
                  <?php if ($hasCustomLogo): ?>
                    <div class="form-check mt-2">
                      <input class="form-check-input" type="checkbox" name="reset_logo" value="1" id="chkResetLogo">
                      <label class="form-check-label small text-danger" for="chkResetLogo">Kembalikan ke logo default PMI</label>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>

            <div class="col-md-6">
              <div class="border rounded p-3 h-100 bg-light bg-opacity-50">
                <h6 class="fw-bold mb-2"><i class="bi bi-window me-1 text-danger"></i>Favicon Browser</h6>
                <p class="small text-muted mb-3">Ikon kecil yang tampil pada tab browser dan bookmark. Disarankan gambar persegi 64&times;64 px. Format: PNG, ICO, SVG, JPG, WEBP (maks. 1 MB).</p>
                <div class="d-flex align-items-center gap-3 mb-3 p-3 bg-white border rounded">
                  <img src="<?= e($faviconUrl) ?>" alt="Preview Favicon" id="previewFavImg" style="width: 48px; height: 48px; object-fit: contain; border-radius: 8px; background: #fff;">
                  <div class="small">
                    <div class="fw-semibold"><?= $hasCustomFavicon ? 'Favicon Kustom Aktif' : 'Mengikuti Logo Default' ?></div>
                    <div class="text-muted text-break"><?= e($hasCustomFavicon ? $settingMap['app_favicon_path'] : ($hasCustomLogo ? $settingMap['app_logo_path'] : 'assets/images/logo-pmi.svg')) ?></div>
                  </div>
                </div>
                <?php if ($canEdit): ?>
                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Unggah Favicon Baru</label>
                    <input type="file" name="app_favicon_file" accept=".png,.ico,.svg,.jpg,.jpeg,.webp" class="form-control form-control-sm" onchange="previewBrandFile(this, 'previewFavImg')">
                  </div>
                  <?php if ($hasCustomFavicon): ?>
                    <div class="form-check mt-2">
                      <input class="form-check-input" type="checkbox" name="reset_favicon" value="1" id="chkResetFav">
                      <label class="form-check-label small text-danger" for="chkResetFav">Hapus favicon kustom (ikuti logo aplikasi)</label>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <?php if ($canEdit): ?>
            <div class="mt-3">
              <button type="submit" class="btn btn-pmi btn-sm"><i class="bi bi-save me-1"></i>Simpan Logo &amp; Favicon</button>
            </div>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <!-- TAB 3: NOTIFIKASI -->
  <div class="tab-pane fade" id="tab-notif">
    <form method="POST" action="<?= e(url('/pengaturan/save')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect_tab" value="#tab-notif">
      <input type="hidden" name="notif_form" value="1">

      <div class="card mb-3">
        <div class="card-header fw-bold small"><i class="bi bi-lightning-charge me-1 text-warning"></i>Pemicu Notifikasi Otomatis</div>
        <div class="card-body d-flex flex-wrap gap-4">
          <div class="form-check form-switch">
            <input type="hidden" name="settings[notif_on_register]" value="0">
            <input class="form-check-input" type="checkbox" name="settings[notif_on_register]" value="1" id="chkNotifReg" <?= ($settingMap['notif_on_register'] ?? '1') === '1' ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
            <label class="form-check-label small fw-semibold" for="chkNotifReg">Kirim notifikasi saat peserta baru mendaftar</label>
          </div>
          <div class="form-check form-switch">
            <input type="hidden" name="settings[notif_on_verify]" value="0">
            <input class="form-check-input" type="checkbox" name="settings[notif_on_verify]" value="1" id="chkNotifVerify" <?= ($settingMap['notif_on_verify'] ?? '1') === '1' ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
            <label class="form-check-label small fw-semibold" for="chkNotifVerify">Kirim notifikasi saat verifikasi / perbaikan / penolakan dokumen</label>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <!-- WhatsApp -->
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span class="fw-bold small"><i class="bi bi-whatsapp text-success me-1"></i>WhatsApp Gateway</span>
              <div class="form-check form-switch mb-0">
                <input type="hidden" name="settings[notif_wa_enabled]" value="0">
                <input class="form-check-input" type="checkbox" name="settings[notif_wa_enabled]" value="1" id="chkWaEnabled" <?= ($settingMap['notif_wa_enabled'] ?? '0') === '1' ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                <label class="form-check-label small" for="chkWaEnabled">Aktif</label>
              </div>
            </div>
            <div class="card-body">
              <div class="mb-2">
                <label class="form-label small fw-semibold">Provider Gateway</label>
                <?php $waProv = $settingMap['notif_wa_provider'] ?? 'fonnte'; ?>
                <select name="settings[notif_wa_provider]" class="form-select form-select-sm" <?= $canEdit ? '' : 'disabled' ?>>
                  <option value="fonnte" <?= $waProv === 'fonnte' ? 'selected' : '' ?>>Fonnte</option>
                  <option value="wablas" <?= $waProv === 'wablas' ? 'selected' : '' ?>>Wablas</option>
                  <option value="webhook" <?= $waProv === 'webhook' ? 'selected' : '' ?>>Webhook JSON Kustom</option>
                </select>
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold">URL Endpoint API</label>
                <input type="url" name="settings[notif_wa_api_url]" class="form-control form-control-sm" value="<?= e($settingMap['notif_wa_api_url'] ?? 'https://api.fonnte.com/send') ?>" placeholder="https://api.fonnte.com/send" <?= $canEdit ? '' : 'readonly' ?>>
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold">API Token / Key</label>
                <input type="password" name="settings[notif_wa_api_token]" class="form-control form-control-sm" value="<?= e($settingMap['notif_wa_api_token'] ?? '') ?>" placeholder="Masukkan token gateway" autocomplete="off" <?= $canEdit ? '' : 'readonly' ?>>
              </div>
            </div>
          </div>
        </div>

        <!-- Telegram -->
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span class="fw-bold small"><i class="bi bi-telegram text-primary me-1"></i>Telegram Bot</span>
              <div class="form-check form-switch mb-0">
                <input type="hidden" name="settings[notif_tg_enabled]" value="0">
                <input class="form-check-input" type="checkbox" name="settings[notif_tg_enabled]" value="1" id="chkTgEnabled" <?= ($settingMap['notif_tg_enabled'] ?? '0') === '1' ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                <label class="form-check-label small" for="chkTgEnabled">Aktif</label>
              </div>
            </div>
            <div class="card-body">
              <div class="mb-2">
                <label class="form-label small fw-semibold">Bot Token (@BotFather)</label>
                <input type="password" name="settings[notif_tg_bot_token]" class="form-control form-control-sm" value="<?= e($settingMap['notif_tg_bot_token'] ?? '') ?>" placeholder="123456:ABC-DEF..." autocomplete="off" <?= $canEdit ? '' : 'readonly' ?>>
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Default Chat ID / Group ID</label>
                <input type="text" name="settings[notif_tg_chat_id]" class="form-control form-control-sm" value="<?= e($settingMap['notif_tg_chat_id'] ?? '') ?>" placeholder="-100xxxxxxxxxx atau ID user" <?= $canEdit ? '' : 'readonly' ?>>
              </div>
              <div class="small text-muted mt-2">
                Notifikasi Telegram mengirim ringkasan pendaftaran &amp; verifikasi ke grup/channel admin panitia.
              </div>
            </div>
          </div>
        </div>

        <!-- Email SMTP -->
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span class="fw-bold small"><i class="bi bi-envelope-fill text-danger me-1"></i>Email (SMTP)</span>
              <div class="form-check form-switch mb-0">
                <input type="hidden" name="settings[notif_email_enabled]" value="0">
                <input class="form-check-input" type="checkbox" name="settings[notif_email_enabled]" value="1" id="chkEmailEnabled" <?= ($settingMap['notif_email_enabled'] ?? '0') === '1' ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                <label class="form-check-label small" for="chkEmailEnabled">Aktif</label>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-2">
                <div class="col-12">
                  <label class="form-label small fw-semibold">Nama Pengirim</label>
                  <input type="text" name="settings[notif_email_from_name]" class="form-control form-control-sm" value="<?= e($settingMap['notif_email_from_name'] ?? 'SIM-KEGIATAN PMI') ?>" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Email Pengirim</label>
                  <input type="email" name="settings[notif_email_from_address]" class="form-control form-control-sm" value="<?= e($settingMap['notif_email_from_address'] ?? '') ?>" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
                <div class="col-7">
                  <label class="form-label small fw-semibold">Host SMTP</label>
                  <input type="text" name="settings[notif_email_smtp_host]" class="form-control form-control-sm" value="<?= e($settingMap['notif_email_smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
                <div class="col-2">
                  <label class="form-label small fw-semibold">Port</label>
                  <input type="text" name="settings[notif_email_smtp_port]" class="form-control form-control-sm" value="<?= e($settingMap['notif_email_smtp_port'] ?? '587') ?>" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
                <div class="col-3">
                  <label class="form-label small fw-semibold">Enkripsi</label>
                  <?php $enc = $settingMap['notif_email_smtp_encryption'] ?? 'tls'; ?>
                  <select name="settings[notif_email_smtp_encryption]" class="form-select form-select-sm" <?= $canEdit ? '' : 'disabled' ?>>
                    <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS</option>
                    <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL</option>
                    <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>None</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label small fw-semibold">Username SMTP</label>
                  <input type="text" name="settings[notif_email_smtp_user]" class="form-control form-control-sm" value="<?= e($settingMap['notif_email_smtp_user'] ?? '') ?>" autocomplete="off" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
                <div class="col-6">
                  <label class="form-label small fw-semibold">Password SMTP</label>
                  <input type="password" name="settings[notif_email_smtp_pass]" class="form-control form-control-sm" value="<?= e($settingMap['notif_email_smtp_pass'] ?? '') ?>" autocomplete="off" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php if ($canEdit): ?>
        <div class="mt-3">
          <button type="submit" class="btn btn-pmi btn-sm"><i class="bi bi-save me-1"></i>Simpan Pengaturan Notifikasi</button>
        </div>
      <?php endif; ?>
    </form>

    <?php if ($canEdit): ?>
      <div class="card mt-3">
        <div class="card-header fw-bold small"><i class="bi bi-send-check me-1 text-primary"></i>Uji Kirim Notifikasi</div>
        <div class="card-body">
          <p class="small text-muted mb-2">Simpan dan aktifkan kanal terlebih dahulu sebelum menguji pengiriman pesan.</p>
          <form method="POST" action="<?= e(url('/pengaturan/test-notif')) ?>" id="formTestNotif" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Kanal</label>
              <select name="channel" id="testNotifChannel" class="form-select form-select-sm">
                <option value="wa">WhatsApp</option>
                <option value="telegram">Telegram</option>
                <option value="email">Email</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold" id="testNotifTargetLabel">No. HP / Chat ID / Email Tujuan</label>
              <input type="text" name="target" id="testNotifTarget" class="form-control form-control-sm" placeholder="0812xxx / Chat ID / email@domain.com">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Pesan Uji (Opsional)</label>
              <input type="text" name="message" class="form-control form-control-sm" placeholder="Pesan uji coba...">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-send me-1"></i>Kirim Tes</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- TAB 4: AUDIT LOG -->
  <div class="tab-pane fade" id="tab-audit">
    <div class="card">
      <div class="card-body table-responsive">
        <table id="tblAuditLog" class="table table-hover table-sm align-middle w-100">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Pengguna</th>
              <th>Modul / Aksi</th>
              <th>Entitas</th>
              <th>Keterangan</th>
              <th>IP</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-backup">
    <div class="row g-3">
      <div class="col-md-6">
        <div class="card">
          <div class="card-header">Backup Database SQL</div>
          <div class="card-body">
            <p class="small text-muted">Buat cadangan penuh seluruh tabel dan data SIM-KEGIATAN PMI dalam format SQL.</p>
            <?php if (\App\Core\Rbac::can('pengaturan.edit')): ?>
              <form method="POST" action="<?= e(url('/pengaturan/backup')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-pmi btn-sm"><i class="bi bi-download me-1"></i>Buat Backup Sekarang</button>
              </form>
            <?php endif; ?>
            <hr>
            <h6 class="small fw-bold">Daftar File Backup</h6>
            <?php if (empty($backups)): ?>
              <div class="small text-muted">Belum ada file backup.</div>
            <?php else: ?>
              <ul class="list-group list-group-flush small">
                <?php foreach ($backups as $b): ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <div>
                      <strong><?= e($b['filename']) ?></strong><br>
                      <span class="text-muted"><?= number_format($b['size'] / 1024, 1) ?> KB — <?= e($b['created_at']) ?></span>
                    </div>
                    <a href="<?= e(url('/pengaturan/backup/download/' . $b['filename'])) ?>" class="btn btn-sm btn-outline-primary">Unduh</a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card">
          <div class="card-header">Restore Database</div>
          <div class="card-body">
            <div class="alert alert-warning small">
              <i class="bi bi-exclamation-triangle me-1"></i> Restore akan menimpa data saat ini. Pastikan Anda sudah membuat backup terbaru sebelum melakukan restore.
            </div>
            <?php if (\App\Core\Rbac::can('pengaturan.edit')): ?>
              <form method="POST" action="<?= e(url('/pengaturan/restore')) ?>" enctype="multipart/form-data" onsubmit="return SimPmi.confirmAction(this, 'Yakin melakukan restore database?')">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <input type="file" name="sql_file" accept=".sql" class="form-control form-control-sm" required>
                </div>
                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore Database</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function previewBrandFile(input, imgId) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = function (e) {
    const img = document.getElementById(imgId);
    if (img) img.src = e.target.result;
  };
  reader.readAsDataURL(input.files[0]);
}

document.addEventListener('DOMContentLoaded', function () {
  if (window.location.hash) {
    const tabTrigger = document.querySelector('#pengaturanTabs a[href="' + window.location.hash + '"]');
    if (tabTrigger && typeof bootstrap !== 'undefined') {
      new bootstrap.Tab(tabTrigger).show();
    }
  }
  document.querySelectorAll('#pengaturanTabs a[data-bs-toggle="tab"]').forEach(function (el) {
    el.addEventListener('shown.bs.tab', function (e) {
      if (history.replaceState) {
        history.replaceState(null, '', e.target.getAttribute('href'));
      }
    });
  });

  const chSel = document.getElementById('testNotifChannel');
  const tgtIn = document.getElementById('testNotifTarget');
  if (chSel && tgtIn) {
    const syncPlaceholder = () => {
      if (chSel.value === 'wa') tgtIn.placeholder = 'Contoh: 081234567890';
      else if (chSel.value === 'telegram') tgtIn.placeholder = 'Kosongkan untuk default Chat ID';
      else tgtIn.placeholder = 'Contoh: admin@pmi-jateng.or.id';
    };
    chSel.addEventListener('change', syncPlaceholder);
    syncPlaceholder();
  }

  SimPmi.serverTable('#tblAuditLog', {
    url: <?= json_encode(url('/api/pengaturan/audit-datatables')) ?>,
    order: [[0, 'desc']],
    columns: [
      { data: 'created_at', render: v => `<span class="small text-nowrap">${SimPmi.esc(v)}</span>` },
      { data: 'user_nama', render: v => `<span class="small">${SimPmi.esc(v || 'Publik/Sistem')}</span>` },
      { data: 'modul', render: (v, t, r) => `<span class="badge bg-light text-dark border">${SimPmi.esc(v)}</span> <code>${SimPmi.esc(r.aksi)}</code>` },
      { data: 'entitas', render: (v, t, r) => `<span class="small">${SimPmi.esc(v)} #${SimPmi.esc(r.entitas_id || '-')}</span>` },
      { data: 'keterangan', render: v => `<span class="small">${SimPmi.esc(v || '-')}</span>` },
      { data: 'ip_address', render: v => `<code class="small">${SimPmi.esc(v || '')}</code>` }
    ]
  });
});
</script>
