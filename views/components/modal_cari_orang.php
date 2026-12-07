<!-- Modal & Komponen Cari Database Induk Peserta (NIK) -->
<div class="modal fade" id="modalCariOrang" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-pmi text-white">
        <h6 class="modal-title fw-bold"><i class="bi bi-search me-2"></i>CARI DATABASE PESERTA (NIK)</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-3">
          Cari peserta yang sudah pernah terdaftar pada kegiatan PMI sebelumnya menggunakan <strong>NIK</strong> atau <strong>Nama Lengkap</strong>. Jika ditemukan, klik <strong>GUNAKAN DATA INI</strong> agar identitas induk otomatis terisi tanpa duplikasi.
        </p>
        <div class="row g-2 mb-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">NIK</label>
            <input type="text" id="orangSearchNik" class="form-control form-control-sm" placeholder="Contoh: 337401...">
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Nama Lengkap (sebagian/kata)</label>
            <input type="text" id="orangSearchNama" class="form-control form-control-sm" placeholder="Ketik minimal 3 huruf nama">
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <button type="button" id="btnRunOrangSearch" class="btn btn-pmi btn-sm w-100">
              <i class="bi bi-search me-1"></i>Cari
            </button>
          </div>
          <div class="col-md-5">
            <select id="orangSearchKab" class="form-select form-select-sm">
              <option value="">-- Filter PMI Kab/Kota (Opsional) --</option>
              <?php foreach (($pmiList ?? []) as $pmi): ?>
                <option value="<?= (int) $pmi['id'] ?>"><?= e($pmi['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <select id="orangSearchJk" class="form-select form-select-sm">
              <option value="">-- JK (Opsional) --</option>
              <option value="L">Laki-laki</option>
              <option value="P">Perempuan</option>
            </select>
          </div>
          <div class="col-md-4">
            <input type="text" id="orangSearchHp" class="form-control form-control-sm" placeholder="Filter No. HP (Opsional)">
          </div>
        </div>

        <div id="orangSearchResultArea">
          <div class="text-center text-muted py-4 small">
            Masukkan NIK atau Nama Lengkap lalu klik <strong>Cari</strong>.
          </div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <button type="button" id="btnRegisterNewOrang" class="btn btn-outline-danger btn-sm" data-bs-dismiss="modal">
          <i class="bi bi-person-plus me-1"></i>DAFTARKAN PESERTA BARU
        </button>
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
