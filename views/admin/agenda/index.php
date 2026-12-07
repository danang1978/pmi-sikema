<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h4 class="fw-bold mb-0">Agenda &amp; Rundown Kegiatan</h4>
    <small class="text-muted">Alur kegiatan terstruktur: Registrasi Ulang &rarr; Pembukaan &rarr; Materi-1, Materi-2, ... &rarr; Penutupan.</small>
  </div>
  <?php if (\App\Core\Rbac::can('agenda.create') && $kegiatanId): ?>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#generateRundownModal">
        <i class="bi bi-magic me-1"></i>Buat Rundown Standar
      </button>
      <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addAgendaModal">
        <i class="bi bi-plus-circle me-1"></i>Tambah Agenda
      </button>
    </div>
  <?php endif; ?>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
<div class="card">
  <div class="card-body table-responsive">
    <table class="table table-hover table-sm align-middle">
      <thead>
        <tr>
          <th width="65">Urut</th>
          <th>Sesi / Tahap</th>
          <th>Waktu &amp; Ruang</th>
          <th>Nama Agenda</th>
          <th>Narasumber / Moderator</th>
          <th>Presensi</th>
          <th>Status</th>
          <th>QR</th>
          <th width="110">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($agendas)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">Belum ada agenda. Klik <strong>Buat Rundown Standar</strong> untuk membuat urutan Registrasi Ulang, Pembukaan, Materi-1..N, dan Penutupan secara otomatis.</td></tr>
        <?php else: foreach ($agendas as $ag): ?>
          <?php
            $sesiLabel = $ag['kode_sesi'] ?: ($ag['jenis_nama'] ?? 'Sesi');
            $sesiBadge = match (strtoupper((string) ($ag['jenis_kode'] ?? ''))) {
                'REGISTRASI' => 'bg-info text-dark',
                'PEMBUKAAN' => 'bg-primary',
                'MATERI' => 'bg-pmi',
                'PENUTUPAN' => 'bg-dark',
                default => 'bg-secondary',
            };
          ?>
          <tr>
            <td><span class="badge bg-light text-dark border fw-bold">#<?= (int) $ag['urutan'] ?></span></td>
            <td><span class="badge <?= $sesiBadge ?>"><?= e($sesiLabel) ?></span></td>
            <td class="small text-nowrap">
              <strong><?= format_tanggal($ag['tanggal']) ?></strong><br>
              <?= e(substr($ag['jam_mulai'], 0, 5)) ?> - <?= e(substr($ag['jam_selesai'], 0, 5)) ?> WIB<br>
              <span class="text-muted"><?= e($ag['ruang'] ?: $ag['lokasi'] ?: '-') ?></span>
            </td>
            <td>
              <div class="fw-bold"><?= e($ag['nama_agenda']) ?></div>
              <small class="text-muted"><?= e($ag['jenis_nama'] ?? '') ?></small>
            </td>
            <td class="small">
              <?= e($ag['narasumber_list'] ?: '-') ?><br>
              <span class="text-muted">Mod: <?= e($ag['moderator'] ?: '-') ?></span>
            </td>
            <td>
              <a href="<?= e(url('/presensi?agenda_id=' . (int) $ag['id'])) ?>" class="badge bg-success text-decoration-none">
                <?= (int) $ag['total_hadir'] ?> Hadir
              </a>
            </td>
            <td>
              <form method="POST" action="<?= e(url('/agenda/' . (int) $ag['id'] . '/status')) ?>">
                <?= csrf_field() ?>
                <select name="status" class="form-select form-select-sm py-0" onchange="this.form.submit()">
                  <?php foreach (['terjadwal' => 'Terjadwal', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'batal' => 'Batal'] as $sk => $sl): ?>
                    <option value="<?= e($sk) ?>" <?= $ag['status'] === $sk ? 'selected' : '' ?>><?= e($sl) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
            <td>
              <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2" data-bs-toggle="modal" data-bs-target="#qrAg<?= (int) $ag['id'] ?>" title="Tampilkan / Cetak QR Presensi Mandiri">
                <i class="bi bi-qr-code"></i>
              </button>
              <div class="modal fade" id="qrAg<?= (int) $ag['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered text-center" style="max-width:380px;">
                  <div class="modal-content p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="badge bg-pmi-soft text-pmi"><i class="bi bi-phone me-1"></i>QR Presensi Mandiri</span>
                      <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <h6 class="fw-bold mb-1"><?= e($ag['nama_agenda']) ?></h6>
                    <div class="small text-muted mb-2"><?= format_tanggal($ag['tanggal']) ?> &bull; <?= e(substr($ag['jam_mulai'], 0, 5)) ?> - <?= e(substr($ag['jam_selesai'], 0, 5)) ?> WIB &bull; <?= e($ag['ruang'] ?: $ag['lokasi'] ?: '-') ?></div>
                    <img src="<?= e($ag['qr_uri']) ?>" class="mx-auto my-2 border rounded-3 p-2 bg-white" width="220" height="220" alt="QR Presensi <?= e($ag['nama_agenda']) ?>">
                    <div class="small text-muted mb-2">Peserta memindai QR ini melalui menu <strong>Scan Presensi</strong> di Portal Peserta untuk mencatat kehadiran mandiri.</div>
                    <div class="input-group input-group-sm mb-2">
                      <input type="text" class="form-control font-monospace small" value="<?= e($ag['qr_token']) ?>" id="tokAg<?= (int) $ag['id'] ?>" readonly>
                      <button type="button" class="btn btn-outline-secondary" onclick="copyAgendaToken('tokAg<?= (int) $ag['id'] ?>')"><i class="bi bi-clipboard"></i></button>
                    </div>
                    <button type="button" class="btn btn-pmi btn-sm w-100"
                            onclick="printAgendaQrPoster(<?= e(json_encode($ag['nama_agenda'])) ?>, <?= e(json_encode(format_tanggal($ag['tanggal']) . ' | ' . substr($ag['jam_mulai'], 0, 5) . ' - ' . substr($ag['jam_selesai'], 0, 5) . ' WIB')) ?>, <?= e(json_encode($ag['ruang'] ?: $ag['lokasi'] ?: '-')) ?>, <?= e(json_encode($ag['qr_uri'])) ?>, <?= e(json_encode($ag['qr_token'])) ?>)">
                      <i class="bi bi-printer me-1"></i>Cetak Poster QR Sesi
                    </button>
                  </div>
                </div>
              </div>
            </td>
            <td>
              <div class="d-flex gap-1">
                <?php if (\App\Core\Rbac::can('agenda.edit')): ?>
                  <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editAg<?= (int) $ag['id'] ?>"><i class="bi bi-pencil"></i></button>
                <?php endif; ?>
                <?php if (\App\Core\Rbac::can('agenda.delete')): ?>
                  <form method="POST" action="<?= e(url('/agenda/' . (int) $ag['id'] . '/delete')) ?>" onsubmit="return SimPmi.confirmAction(this, 'Hapus agenda ini?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-trash"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>

          <?php if (\App\Core\Rbac::can('agenda.edit')): ?>
          <?php $agNarIds = array_map('intval', array_filter(explode(',', (string) ($ag['narasumber_ids'] ?? '')))); ?>
          <div class="modal fade" id="editAg<?= (int) $ag['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <form method="POST" action="<?= e(url('/agenda/' . (int) $ag['id'] . '/update')) ?>" enctype="multipart/form-data">
                  <?= csrf_field() ?>
                  <div class="modal-header"><h6 class="modal-title fw-bold">Ubah Agenda #<?= (int) $ag['urutan'] ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <div class="row g-2">
                      <div class="col-md-2"><label class="form-label small fw-semibold">Urutan *</label><input type="number" name="urutan" class="form-control form-control-sm" value="<?= (int) $ag['urutan'] ?>" min="1" required></div>
                      <div class="col-md-3"><label class="form-label small fw-semibold">Kode Sesi</label><input type="text" name="kode_sesi" class="form-control form-control-sm" value="<?= e($ag['kode_sesi'] ?? '') ?>" placeholder="Materi-1"></div>
                      <div class="col-md-3"><label class="form-label small fw-semibold">Jenis Agenda</label><select name="jenis_agenda_id" class="form-select form-select-sm"><option value="">-- Pilih --</option><?php foreach ($jenisList as $jn): ?><option value="<?= (int) $jn['id'] ?>" <?= (int) $ag['jenis_agenda_id'] === (int) $jn['id'] ? 'selected' : '' ?>><?= e($jn['nama']) ?></option><?php endforeach; ?></select></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><?php foreach (['terjadwal'=>'Terjadwal','berlangsung'=>'Berlangsung','selesai'=>'Selesai','batal'=>'Batal'] as $sk=>$sl): ?><option value="<?= e($sk) ?>" <?= $ag['status']===$sk?'selected':'' ?>><?= e($sl) ?></option><?php endforeach; ?></select></div>
                      <div class="col-12"><label class="form-label small fw-semibold">Nama Agenda *</label><input type="text" name="nama_agenda" class="form-control form-control-sm" value="<?= e($ag['nama_agenda']) ?>" required></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal *</label><input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($ag['tanggal']) ?>" required></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Jam Mulai *</label><input type="time" name="jam_mulai" class="form-control form-control-sm" value="<?= e(substr($ag['jam_mulai'],0,5)) ?>" required></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Jam Selesai *</label><input type="time" name="jam_selesai" class="form-control form-control-sm" value="<?= e(substr($ag['jam_selesai'],0,5)) ?>" required></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Ruang</label><input type="text" name="ruang" class="form-control form-control-sm" value="<?= e($ag['ruang'] ?? '') ?>"></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Moderator</label><input type="text" name="moderator" class="form-control form-control-sm" value="<?= e($ag['moderator'] ?? '') ?>"></div>
                      <div class="col-md-4"><label class="form-label small fw-semibold">Foto Tempat/Ruang</label><input type="file" name="foto_agenda" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm"></div>
                      <div class="col-12"><label class="form-label small fw-semibold">Narasumber</label><select name="narasumber_ids[]" class="form-select form-select-sm" multiple size="3"><?php foreach ($narasumberList as $nar): ?><option value="<?= (int) $nar['id'] ?>" <?= in_array((int)$nar['id'], $agNarIds, true) ? 'selected' : '' ?>><?= e($nar['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
                      <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea name="deskripsi" class="form-control form-control-sm" rows="2"><?= e($ag['deskripsi'] ?? '') ?></textarea></div>
                    </div>
                  </div>
                  <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan Perubahan</button></div>
                </form>
              </div>
            </div>
          </div>
          <?php endif; ?>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('agenda.create') && $kegiatanId): ?>
<!-- Modal Generate Rundown Standar -->
<div class="modal fade" id="generateRundownModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/agenda/generate-rundown')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header bg-pmi text-white"><h6 class="modal-title fw-bold">Buat Rundown Agenda Standar</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body small">
          <p class="text-muted">Membuat rangkaian agenda otomatis berurutan: <strong>Registrasi Ulang &rarr; Pembukaan &rarr; Materi-1, Materi-2, ... &rarr; Penutupan</strong> lengkap dengan QR Code presensi masing-masing.</p>
          <div class="mb-2"><label class="form-label fw-semibold">Jumlah Sesi Materi *</label><input type="number" name="jumlah_materi" class="form-control form-control-sm" value="3" min="1" max="15" required></div>
          <div class="mb-2"><label class="form-label fw-semibold">Tanggal Mulai Rundown</label><input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($activeKegiatan['tanggal_mulai'] ?? date('Y-m-d')) ?>" required></div>
          <div class="mb-2"><label class="form-label fw-semibold">Ruang Utama</label><input type="text" name="ruang" class="form-control form-control-sm" value="Aula Utama"></div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Buat Rundown Sekarang</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tambah Agenda Satuan dengan Preset -->
<div class="modal fade" id="addAgendaModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/agenda/store')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Agenda Kegiatan</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3 d-flex flex-wrap gap-1 align-items-center">
            <span class="small fw-semibold text-muted me-1">Preset Cepat:</span>
            <button type="button" class="btn btn-sm btn-outline-info py-0" onclick="presetAgenda('REGISTRASI','Registrasi Ulang','Registrasi Ulang & Check-In Peserta','07:30','08:30')">Registrasi Ulang</button>
            <button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="presetAgenda('PEMBUKAAN','Pembukaan','Upacara Pembukaan Kegiatan','08:30','09:30')">Pembukaan</button>
            <button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="presetAgenda('MATERI','Materi-<?= (int) $nextMateriNum ?>','Materi-<?= (int) $nextMateriNum ?>: ','09:30','11:00')">+ Materi-<?= (int) $nextMateriNum ?></button>
            <button type="button" class="btn btn-sm btn-outline-dark py-0" onclick="presetAgenda('PENUTUPAN','Penutupan','Upacara Penutupan Kegiatan','15:30','16:30')">Penutupan</button>
          </div>
          <div class="row g-2">
            <div class="col-md-2"><label class="form-label small fw-semibold">Urutan *</label><input type="number" id="agUrutan" name="urutan" class="form-control form-control-sm" value="<?= (int) $nextUrutan ?>" min="1" required></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Kode Sesi</label><input type="text" id="agKodeSesi" name="kode_sesi" class="form-control form-control-sm" placeholder="Materi-<?= (int) $nextMateriNum ?>"></div>
            <div class="col-md-7"><label class="form-label small fw-semibold">Jenis Agenda</label><select id="agJenis" name="jenis_agenda_id" class="form-select form-select-sm"><option value="">-- Pilih --</option><?php foreach ($jenisList as $jn): ?><option value="<?= (int) $jn['id'] ?>" data-kode="<?= e($jn['kode']) ?>"><?= e($jn['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label small fw-semibold">Nama Agenda *</label><input type="text" id="agNama" name="nama_agenda" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal *</label><input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($activeKegiatan['tanggal_mulai'] ?? date('Y-m-d')) ?>" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Jam Mulai *</label><input type="time" id="agMulai" name="jam_mulai" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Jam Selesai *</label><input type="time" id="agSelesai" name="jam_selesai" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Lokasi</label><input type="text" name="lokasi" class="form-control form-control-sm" value="<?= e($activeKegiatan['lokasi'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Ruang</label><input type="text" name="ruang" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Foto Tempat/Ruang (Opsional)</label><input type="file" name="foto_agenda" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Moderator</label><input type="text" name="moderator" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Penanggung Jawab</label><input type="text" name="penanggung_jawab" class="form-control form-control-sm"></div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Narasumber</label>
              <select name="narasumber_ids[]" class="form-select form-select-sm" multiple size="3">
                <?php foreach ($narasumberList as $nar): ?><option value="<?= (int) $nar['id'] ?>"><?= e($nar['nama_lengkap']) ?> (<?= e($nar['instansi'] ?? '-') ?>)</option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea name="deskripsi" class="form-control form-control-sm" rows="2"></textarea></div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan Agenda</button></div>
      </form>
    </div>
  </div>
</div>
<?php
$extraScripts = <<<'SCRIPT'
<script>
function presetAgenda(kodeJenis, kodeSesi, nama, mulai, selesai) {
  document.getElementById("agKodeSesi").value = kodeSesi;
  document.getElementById("agNama").value = nama;
  document.getElementById("agMulai").value = mulai;
  document.getElementById("agSelesai").value = selesai;
  const sel = document.getElementById("agJenis");
  for (const opt of sel.options) {
    if (opt.dataset.kode === kodeJenis) { sel.value = opt.value; break; }
  }
  document.getElementById("agNama").focus();
}
function copyAgendaToken(inputId) {
  const el = document.getElementById(inputId);
  if (!el) return;
  navigator.clipboard?.writeText(el.value).then(() => SimPmi?.toast?.("Token QR disalin", "success"));
}
function printAgendaQrPoster(judul, waktu, ruang, qrUri, token) {
  const w = window.open("", "_blank", "width=700,height=850");
  if (!w) return;
  const esc = (s) => String(s ?? "").replace(/[&<>"]/g, c => ({ "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;" }[c]));
  w.document.write(`<!doctype html><html><head><title>Poster QR Presensi</title>
  <style>
    body{font-family:Arial,sans-serif;text-align:center;padding:36px;color:#111827;}
    .box{border:3px solid #C8102E;border-radius:18px;padding:32px;max-width:520px;margin:0 auto;}
    .tag{display:inline-block;background:#C8102E;color:#fff;padding:6px 14px;border-radius:999px;font-weight:700;font-size:13px;margin-bottom:14px;}
    h1{font-size:24px;margin:6px 0 8px;}
    .meta{color:#4B5563;font-size:14px;margin-bottom:18px;}
    img{width:300px;height:300px;border:1px solid #E5E7EB;padding:12px;border-radius:14px;background:#fff;}
    .hint{margin-top:16px;font-size:14px;color:#374151;}
    .tok{margin-top:10px;font-family:monospace;font-size:11px;color:#6B7280;word-break:break-all;}
  </style></head><body><div class="box">
    <div class="tag">PRESENSI MANDIRI PESERTA PMI</div>
    <h1>${esc(judul)}</h1>
    <div class="meta">${esc(waktu)}<br>Lokasi / Ruang: <strong>${esc(ruang)}</strong></div>
    <img src="${qrUri}" alt="QR Agenda">
    <div class="hint">Buka <strong>Portal Peserta &rarr; Scan Presensi</strong> dari HP Anda, lalu arahkan kamera ke QR Code ini.</div>
    <div class="tok">Token: ${esc(token)}</div>
  </div><script>window.onload=()=>setTimeout(()=>window.print(),250);<\/script></body></html>`);
  w.document.close();
}
</script>
SCRIPT;
endif;
?>
