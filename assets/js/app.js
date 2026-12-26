/**
 * ICT MANZA — Internal Application JS
 * - Jam Realtime Bahasa Indonesia (Hari, Tanggal Bulan Tahun & HH:MM:SS WIB)
 * - Sidebar Responsif (Desktop wide / Tablet mini rail + optional expand / Mobile hamburger drawer)
 * - Modal Bantuan, Izin, Tugas, Legal
 * - Scroll-to-top button
 */
(function () {
  // ==========================================================================
  // 1. REALTIME CLOCK (Bahasa Indonesia)
  // ==========================================================================
  const dateEl = document.getElementById('realtimeDate');
  const timeEl = document.getElementById('realtimeTime');
  const tzEl = document.getElementById('realtimeTimezone');

  const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
  const MONTHS_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  function getIndonesianTzName(date) {
    const offsetHours = -date.getTimezoneOffset() / 60;
    if (offsetHours === 7) return 'Waktu Indonesia Barat';
    if (offsetHours === 8) return 'Waktu Indonesia Tengah';
    if (offsetHours === 9) return 'Waktu Indonesia Timur';
    const sign = offsetHours >= 0 ? '+' : '';
    return `GMT${sign}${offsetHours}`;
  }

  function updateClock() {
    if (!dateEl && !timeEl && !tzEl) return;
    const now = new Date();
    const dayName = DAYS_ID[now.getDay()];
    const dateNum = pad(now.getDate());
    const monthName = MONTHS_ID[now.getMonth()];
    const year = now.getFullYear();

    if (dateEl) {
      dateEl.textContent = `${dayName} ${dateNum} ${monthName} ${year}`;
    }
    if (timeEl) {
      timeEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    }
    if (tzEl) {
      tzEl.textContent = getIndonesianTzName(now);
    }
  }

  updateClock();
  setInterval(updateClock, 1000);

  // ==========================================================================
  // 2. RESPONSIVE SIDEBAR (Mobile Drawer & Tablet Expand Toggle)
  // ==========================================================================
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const hamburgerBtn = document.getElementById('mobileHamburgerBtn');
  const closeBtn = document.getElementById('sidebarCloseBtn');
  const tabletToggleBtn = document.getElementById('tabletRailToggle');

  function openMobileSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('mobile-open');
    backdrop?.classList.add('open');
    hamburgerBtn?.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  }

  function closeMobileSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('mobile-open');
    backdrop?.classList.remove('open');
    hamburgerBtn?.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  hamburgerBtn?.addEventListener('click', openMobileSidebar);
  closeBtn?.addEventListener('click', closeMobileSidebar);
  backdrop?.addEventListener('click', closeMobileSidebar);

  tabletToggleBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('tablet-expanded');
    const expanded = sidebar?.classList.contains('tablet-expanded');
    tabletToggleBtn.setAttribute('aria-label', expanded ? 'Perkecil bar samping' : 'Perluas bar samping');
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 767) {
      closeMobileSidebar();
    }
    if (window.innerWidth > 1024) {
      sidebar?.classList.remove('tablet-expanded');
    }
  });

  // ==========================================================================
  // 2B. GLOBAL SEARCH (Materi, Tugas, Anggota, Pengumuman, Halaman)
  // ==========================================================================
  const gWrap = document.getElementById('globalSearchWrap');
  const gInput = document.getElementById('globalSearchInput');
  const gResults = document.getElementById('globalSearchResults');
  let gTimer = null;

  function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (ch) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
  }

  function hideSearchResults() {
    if (gResults) {
      gResults.hidden = true;
      gResults.innerHTML = '';
    }
  }

  gInput?.addEventListener('input', () => {
    clearTimeout(gTimer);
    const q = gInput.value.trim();
    if (q.length < 2) {
      hideSearchResults();
      return;
    }
    gTimer = setTimeout(async () => {
      try {
        const res = await fetch('actions/api_action.php?action=global_search&q=' + encodeURIComponent(q), {
          credentials: 'same-origin'
        });
        const data = await res.json();
        if (!data.ok || !Array.isArray(data.items) || data.items.length === 0) {
          gResults.innerHTML = '<div class="search-empty">Tidak ditemukan hasil untuk "' + escapeHtml(q) + '".</div>';
          gResults.hidden = false;
          return;
        }
        gResults.innerHTML = data.items.map((item) =>
          '<a href="' + escapeHtml(item.url) + '" class="search-result-item">' +
            '<i class="' + escapeHtml(item.icon) + '" aria-hidden="true"></i>' +
            '<div>' +
              '<strong>' + escapeHtml(item.title) + '</strong>' +
              '<small>' + escapeHtml(item.type) + (item.subtitle ? ' • ' + escapeHtml(item.subtitle) : '') + '</small>' +
            '</div>' +
          '</a>'
        ).join('');
        gResults.hidden = false;
      } catch (e) {
        hideSearchResults();
      }
    }, 220);
  });

  document.addEventListener('click', (e) => {
    if (gWrap && !gWrap.contains(e.target)) {
      hideSearchResults();
    }
  });

  // ==========================================================================
  // 3. MODALS
  // ==========================================================================
  document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-open-modal');
      const modal = document.getElementById(targetId);
      if (modal) {
        modal.classList.add('open');
        const tugasId = btn.getAttribute('data-tugas-id');
        const tugasTitle = btn.getAttribute('data-tugas-title');
        if (tugasId) {
          const idInput = modal.querySelector('input[name="tugas_id"]');
          if (idInput) idInput.value = tugasId;
        }
        if (tugasTitle) {
          const titleTarget = modal.querySelector('#submitTugasTitle');
          if (titleTarget) titleTarget.textContent = tugasTitle;
        }
      }
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      btn.closest('.modal-backdrop')?.classList.remove('open');
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((backdropEl) => {
    backdropEl.addEventListener('click', (e) => {
      if (e.target === backdropEl) backdropEl.classList.remove('open');
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeMobileSidebar();
      document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
    }
  });

  // ==========================================================================
  // 4. CATEGORY FILTER (Materi & Tugas)
  // ==========================================================================
  document.querySelectorAll('[data-filter-group]').forEach((group) => {
    const groupName = group.getAttribute('data-filter-group');
    const items = document.querySelectorAll(`[data-filter-item="${groupName}"]`);
    group.querySelectorAll('[data-filter]').forEach((pill) => {
      pill.addEventListener('click', () => {
        const val = pill.getAttribute('data-filter');
        group.querySelectorAll('[data-filter]').forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');

        items.forEach((card) => {
          const cat = card.getAttribute('data-category') || '';
          const status = card.getAttribute('data-status') || '';
          const show = val === 'all' || cat === val || status === val;
          card.style.display = show ? '' : 'none';
        });
      });
    });
  });

  // Search box for Materi
  const searchInput = document.getElementById('materiSearch');
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim().toLowerCase();
      document.querySelectorAll('[data-filter-item="materi"]').forEach((card) => {
        const text = card.textContent.toLowerCase();
        card.style.display = text.includes(q) ? '' : 'none';
      });
    });
  }

  // ==========================================================================
  // 5. STAR RATING (Kritik & Saran)
  // ==========================================================================
  const ratingInput = document.getElementById('ratingValue');
  const starBtns = document.querySelectorAll('.star-btn');
  if (ratingInput && starBtns.length) {
    const paintStars = (val) => {
      starBtns.forEach((b) => {
        const bVal = Number(b.getAttribute('data-star'));
        b.classList.toggle('active', bVal <= val);
      });
    };
    paintStars(Number(ratingInput.value || 5));
    starBtns.forEach((b) => {
      b.addEventListener('click', () => {
        const v = Number(b.getAttribute('data-star'));
        ratingInput.value = String(v);
        paintStars(v);
      });
    });
  }

  // ==========================================================================
  // 6. SCROLL TO TOP
  // ==========================================================================
  const topBtn = document.getElementById('scrollTopBtn');
  if (topBtn) {
    window.addEventListener('scroll', () => {
      topBtn.classList.toggle('visible', window.scrollY > 320);
    }, { passive: true });
    topBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }
})();
