// SIM-KEGIATAN PMI Global JS Helpers
window.SimPmi = {
  csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  },
  showLoading(show = true) {
    const el = document.getElementById('globalLoading');
    if (el) el.style.display = show ? 'flex' : 'none';
  },
  toast(title, icon = 'success') {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title,
        showConfirmButton: false,
        timer: 3200,
        timerProgressBar: true
      });
    } else {
      alert(title);
    }
  },
  confirmAction(formOrCallback, message = 'Apakah Anda yakin melanjutkan tindakan ini?') {
    if (typeof Swal === 'undefined') {
      if (confirm(message)) {
        typeof formOrCallback === 'function' ? formOrCallback() : formOrCallback.submit();
      }
      return false;
    }
    Swal.fire({
      title: 'Konfirmasi',
      text: message,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#C8102E',
      cancelButtonColor: '#6B7280',
      confirmButtonText: 'Ya, Lanjutkan',
      cancelButtonText: 'Batal'
    }).then((res) => {
      if (res.isConfirmed) {
        typeof formOrCallback === 'function' ? formOrCallback() : formOrCallback.submit();
      }
    });
    return false;
  },
  async apiFetch(url, options = {}) {
    const headers = Object.assign({
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-Token': this.csrfToken()
    }, options.headers || {});
    const res = await fetch(url, Object.assign({}, options, { headers }));
    const data = await res.json().catch(() => ({ success: false, message: 'Respon server tidak valid' }));
    if (!res.ok) {
      throw new Error(data.message || 'Terjadi kesalahan server');
    }
    return data;
  },
  esc(val) {
    if (val === null || val === undefined) return '';
    return String(val)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  },
  statusBadgeClass(status) {
    const map = {
      draft: 'bg-secondary',
      persiapan: 'bg-info text-dark',
      pendaftaran_dibuka: 'bg-success',
      pendaftaran_ditutup: 'bg-warning text-dark',
      berlangsung: 'bg-primary',
      selesai: 'bg-dark',
      diarsipkan: 'bg-secondary',
      menunggu: 'bg-warning text-dark',
      terverifikasi: 'bg-success',
      disetujui: 'bg-success',
      perlu_perbaikan: 'bg-info text-dark',
      ditolak: 'bg-danger',
      batal: 'bg-secondary',
      belum_lengkap: 'bg-secondary',
      menunggu_verifikasi: 'bg-warning text-dark',
      belum_hadir: 'bg-warning text-dark',
      sudah_hadir: 'bg-success',
      dibatalkan: 'bg-danger',
      hadir: 'bg-success',
      tidak_hadir: 'bg-danger',
      terlambat: 'bg-info text-dark',
      izin: 'bg-warning text-dark',
      sakit: 'bg-secondary',
      tersedia: 'bg-success',
      penuh: 'bg-danger',
      perbaikan: 'bg-warning text-dark',
      terjadwal: 'bg-primary',
      checkin: 'bg-success',
      checkout: 'bg-secondary',
      published: 'bg-success',
      archived: 'bg-secondary',
      aktif: 'bg-success',
      dicabut: 'bg-danger'
    };
    return map[String(status || '')] || 'bg-secondary';
  },
  dtLang: {
    processing: 'Memuat data...',
    search: 'Cari:',
    lengthMenu: 'Tampilkan _MENU_ data',
    info: 'Menampilkan _START_ s.d. _END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    infoFiltered: '(disaring dari _MAX_ total data)',
    zeroRecords: 'Data tidak ditemukan',
    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
  },
  serverTable(selector, opts) {
    if (typeof jQuery === 'undefined' || !jQuery.fn.DataTable) return null;
    const el = document.querySelector(selector);
    if (!el) return null;
    return jQuery(el).DataTable({
      processing: true,
      serverSide: true,
      deferRender: true,
      searchDelay: 350,
      pageLength: opts.pageLength || 25,
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      language: this.dtLang,
      order: opts.order || [],
      ajax: {
        url: opts.url,
        data: opts.extraData || undefined
      },
      columns: opts.columns
    });
  },
  submitPostForm(actionUrl, fields = {}, confirmMsg = '') {
    const run = () => {
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = actionUrl;
      const csrfIn = document.createElement('input');
      csrfIn.type = 'hidden';
      csrfIn.name = '_csrf_token';
      csrfIn.value = this.csrfToken();
      form.appendChild(csrfIn);
      Object.entries(fields).forEach(([k, v]) => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = k;
        inp.value = v;
        form.appendChild(inp);
      });
      document.body.appendChild(form);
      form.submit();
    };
    if (confirmMsg) {
      return this.confirmAction(run, confirmMsg);
    }
    run();
    return false;
  }
};

document.addEventListener('DOMContentLoaded', () => {
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');

  if (toggleBtn && sidebar && backdrop) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', () => {
      sidebar.classList.remove('show');
      backdrop.classList.remove('show');
    });
  }

  // Auto-init static DataTables with .dt-table (fallback only)
  if (typeof jQuery !== 'undefined' && jQuery.fn.DataTable) {
    jQuery('.dt-table').each(function () {
      if (!jQuery.fn.DataTable.isDataTable(this)) {
        jQuery(this).DataTable({
          language: window.SimPmi.dtLang,
          pageLength: 25
        });
      }
    });
  }
});
