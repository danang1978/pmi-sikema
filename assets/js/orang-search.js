// Reusable NIK/Name Search & Duplicate Detection Controller for all Registration Forms
window.OrangSearch = {
  init(config) {
    this.searchUrl = config.searchUrl;
    this.dupCheckUrl = config.dupCheckUrl;
    this.formSelector = config.formSelector;
    this.onSelect = config.onSelect || null;

    const btnRun = document.getElementById('btnRunOrangSearch');
    const btnNew = document.getElementById('btnRegisterNewOrang');
    const modalEl = document.getElementById('modalCariOrang');

    if (btnRun) {
      btnRun.addEventListener('click', () => this.search());
    }
    ['orangSearchNik', 'orangSearchNama', 'orangSearchHp'].forEach(id => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') {
            e.preventDefault();
            this.search();
          }
        });
        let t = null;
        el.addEventListener('input', () => {
          clearTimeout(t);
          if (el.value.trim().length >= 3) {
            t = setTimeout(() => this.search(), 320);
          }
        });
      }
    });
    if (btnNew) {
      btnNew.addEventListener('click', () => this.resetToNew());
    }
    if (modalEl) {
      modalEl.addEventListener('shown.bs.modal', () => {
        document.getElementById('orangSearchNama')?.focus();
      });
    }

    // Bind duplicate warning on new registration form submit
    const form = document.querySelector(this.formSelector);
    if (form && this.dupCheckUrl) {
      form.addEventListener('submit', async (e) => {
        const orangId = form.querySelector('[name="orang_id"]')?.value;
        if (orangId || form.dataset.dupConfirmed === '1') {
          return;
        }
        e.preventDefault();
        const nik = form.querySelector('[name="nik"]')?.value || '';
        const nama = form.querySelector('[name="nama_lengkap"]')?.value || '';
        const tgl = form.querySelector('[name="tanggal_lahir"]')?.value || '';
        const hp = form.querySelector('[name="no_hp"]')?.value || '';
        const kab = form.querySelector('[name="pmi_kabupaten_id"]')?.value || '';
        try {
          const qs = new URLSearchParams({ nik, nama_lengkap: nama, tanggal_lahir: tgl, no_hp: hp, pmi_kabupaten_id: kab });
          const res = await SimPmi.apiFetch(this.dupCheckUrl + '?' + qs.toString());
          if (res.duplicates && res.duplicates.length > 0) {
            const first = res.duplicates[0];
            const choice = await Swal.fire({
              title: 'Kemungkinan Data Peserta Sudah Ada!',
              html: `<div class="text-start small">Ditemukan profil mirip di Database Induk:<br><strong>${first.nama_lengkap}</strong><br>NIK: <code>${first.nik_masked || first.nik}</code><br>Asal PMI: ${first.pmi_nama || '-'}<br>HP: ${first.no_hp_masked || '-'}</div>`,
              icon: 'warning',
              showDenyButton: true,
              showCancelButton: true,
              confirmButtonText: 'Gunakan Data Ini',
              denyButtonText: 'Tetap Buat Baru',
              cancelButtonText: 'Batal',
              confirmButtonColor: '#C8102E'
            });
            if (choice.isConfirmed) {
              this.applyPerson(first);
              return;
            } else if (choice.isDenied) {
              form.dataset.dupConfirmed = '1';
              form.submit();
              return;
            }
            return;
          }
        } catch (err) {
          // Lanjutkan submit jika gagal cek duplikat
        }
        form.dataset.dupConfirmed = '1';
        form.submit();
      });
    }
  },

  async search() {
    const area = document.getElementById('orangSearchResultArea');
    if (!area) return;
    area.innerHTML = '<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-danger"></div> Mencari di Database Induk...</div>';

    const params = new URLSearchParams({
      nik: document.getElementById('orangSearchNik')?.value || '',
      nama_lengkap: document.getElementById('orangSearchNama')?.value || '',
      pmi_kabupaten_id: document.getElementById('orangSearchKab')?.value || '',
      jenis_kelamin: document.getElementById('orangSearchJk')?.value || '',
      no_hp: document.getElementById('orangSearchHp')?.value || ''
    });

    try {
      const res = await SimPmi.apiFetch(this.searchUrl + '?' + params.toString());
      const rows = res.data || [];
      if (!rows.length) {
        area.innerHTML = `<div class="alert alert-warning small mb-0">${res.message || 'Data peserta tidak ditemukan. Anda dapat klik tombol <strong>DAFTARKAN PESERTA BARU</strong> di bawah.'}</div>`;
        return;
      }
      let html = '<div class="list-group">';
      rows.forEach((p, idx) => {
        html += `
          <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
              <img src="${p.foto_url}" alt="Foto" width="44" height="44" class="rounded object-fit-cover border">
              <div>
                <div class="fw-bold">${this.escapeHtml(p.nama_lengkap)} <span class="badge bg-pmi-soft text-pmi">NIK: ${this.escapeHtml(p.nik_masked || p.nik)}</span></div>
                <div class="small text-muted">
                  ${this.escapeHtml(p.pmi_nama || '-')} | JK: ${this.escapeHtml(p.jenis_kelamin)} | HP: ${this.escapeHtml(p.no_hp_masked || '-')}
                  ${p.jabatan_teks ? ' | ' + this.escapeHtml(p.jabatan_teks) : ''}
                </div>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-pmi btn-use-orang" data-idx="${idx}">
              <i class="bi bi-check2-circle me-1"></i>GUNAKAN DATA INI
            </button>
          </div>`;
      });
      html += '</div>';
      area.innerHTML = html;

      area.querySelectorAll('.btn-use-orang').forEach(btn => {
        btn.addEventListener('click', () => {
          const person = rows[Number(btn.dataset.idx)];
          this.applyPerson(person);
          const modal = bootstrap.Modal.getInstance(document.getElementById('modalCariOrang'));
          if (modal) modal.hide();
        });
      });
    } catch (e) {
      area.innerHTML = `<div class="alert alert-danger small">${this.escapeHtml(e.message)}</div>`;
    }
  },

  applyPerson(p) {
    const form = document.querySelector(this.formSelector);
    if (!form) return;
    const setVal = (name, val) => {
      const el = form.querySelector(`[name="${name}"]`);
      if (el && val !== undefined && val !== null) el.value = val;
    };
    setVal('orang_id', p.id);
    setVal('nik', p.nik);
    setVal('nama_lengkap', p.nama_lengkap);
    setVal('pmi_kabupaten_id', p.pmi_kabupaten_id || '');
    setVal('jenis_kelamin', p.jenis_kelamin || 'L');
    setVal('tempat_lahir', p.tempat_lahir || '');
    setVal('tanggal_lahir', p.tanggal_lahir || '');
    setVal('jabatan_id', p.jabatan_id || '');
    setVal('jabatan_teks', p.jabatan_teks || p.jabatan_nama || '');
    setVal('no_hp', p.no_hp || '');
    setVal('email', p.email || '');
    setVal('alamat', p.alamat || '');

    const banner = document.getElementById('selectedOrangBanner');
    if (banner) {
      banner.classList.remove('d-none');
      banner.innerHTML = `
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
          <div class="d-flex align-items-center gap-2">
            <img src="${p.foto_url}" width="42" height="42" class="rounded border object-fit-cover">
            <div>
              <strong>Menggunakan Data Induk NIK: ${this.escapeHtml(p.nik_masked || p.nik)}</strong> — ${this.escapeHtml(p.nama_lengkap)}<br>
              <small class="text-muted">${this.escapeHtml(p.pmi_nama || '-')} | Lengkapi data khusus kegiatan di bawah.</small>
            </div>
          </div>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="OrangSearch.resetToNew()">Ganti / Peserta Baru</button>
        </div>`;
    }
    if (this.onSelect) this.onSelect(p);
  },

  resetToNew() {
    const form = document.querySelector(this.formSelector);
    if (!form) return;
    const oid = form.querySelector('[name="orang_id"]');
    if (oid) oid.value = '';
    form.dataset.dupConfirmed = '';
    const banner = document.getElementById('selectedOrangBanner');
    if (banner) banner.classList.add('d-none');
  },

  escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
  }
};
