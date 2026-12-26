/**
 * ICT MANZA — Landing Page Interactions
 * - Header scroll state & active nav highlight
 * - Mobile nav toggle (<= 767px)
 * - Smooth JS parallax fallback for Lab Komputer section
 * - Scroll-driven 3D flip for white Lenovo IdeaCentre 3 AIO (Belakang 180° → Depan 0°)
 * - FAQ 4-row single accordion with chevron rotation
 * - Modals
 */
(function () {
  // Header scroll state
  const header = document.getElementById('siteHeader');
  const onScrollHeader = () => {
    if (!header) return;
    header.classList.toggle('scrolled', window.scrollY > 36);
  };
  window.addEventListener('scroll', onScrollHeader, { passive: true });
  onScrollHeader();

  // Mobile nav toggle (<= 767px)
  const navToggle = document.getElementById('navToggle');
  const pillNav = document.getElementById('pillNav');
  if (navToggle && pillNav) {
    navToggle.addEventListener('click', () => {
      const open = pillNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    pillNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => pillNav.classList.remove('open'));
    });
  }

  // Active nav highlight on scroll
  const sections = document.querySelectorAll('main section[id]');
  const navItems = document.querySelectorAll('.nav-links a[href^="#"]');
  const highlightNav = () => {
    const scrollPos = window.scrollY + 150;
    sections.forEach((sec) => {
      const top = sec.offsetTop;
      const height = sec.offsetHeight;
      if (scrollPos >= top && scrollPos < top + height) {
        const id = sec.getAttribute('id');
        navItems.forEach((a) => {
          a.classList.toggle('active', a.getAttribute('href') === '#' + id);
        });
      }
    });
  };
  window.addEventListener('scroll', highlightNav, { passive: true });

  // Animasi kartu masuk dari samping kanan (Section 2)
  const revealCards = document.querySelectorAll('.reveal-from-right');
  if (revealCards.length) {
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.18 }
      );
      revealCards.forEach((card) => observer.observe(card));
    } else {
      revealCards.forEach((card) => card.classList.add('is-visible'));
    }
  }

  // Smooth JS Parallax fallback for Tentang Lab section
  const parallaxBg = document.getElementById('labParallaxBg');
  const parallaxSection = document.getElementById('tentang');
  if (parallaxBg && parallaxSection) {
    let ticking = false;
    const updateParallax = () => {
      const rect = parallaxSection.getBoundingClientRect();
      const winH = window.innerHeight;
      if (rect.bottom > 0 && rect.top < winH) {
        const progress = (winH - rect.top) / (winH + rect.height);
        const offset = (progress - 0.5) * 52;
        parallaxBg.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0) scale(1.06)`;
      }
      ticking = false;
    };
    window.addEventListener('scroll', () => {
      if (!ticking) {
        requestAnimationFrame(updateParallax);
        ticking = true;
      }
    }, { passive: true });
    updateParallax();
  }

  // Scroll-Driven 3D Flip for White AIO PC (Desktop & Tablet)
  // Mobile (<= 767px) selalu 2D datar menghadap depan agar embed YouTube tidak pernah error/terpotong
  const aioSection = document.getElementById('pengurus');
  const aioInner = document.getElementById('aioFlipInner');
  if (aioSection && aioInner) {
    const aioFront = aioInner.querySelector('.aio-front');
    const aioBack = aioInner.querySelector('.aio-back');
    let flipping = false;

    const updateAioFlip = () => {
      if (window.innerWidth <= 767) {
        aioInner.style.transform = 'none';
        if (aioFront) aioFront.style.pointerEvents = 'auto';
        if (aioBack) aioBack.style.pointerEvents = 'none';
        flipping = false;
        return;
      }

      const rect = aioSection.getBoundingClientRect();
      const winH = window.innerHeight;
      const startY = winH * 0.92;
      const endY = winH * 0.28;
      const raw = (startY - rect.top) / Math.max(1, startY - endY);
      const clamped = Math.max(0, Math.min(1, raw));
      const eased = clamped * clamped * (3 - 2 * clamped);
      const rotY = 180 * (1 - eased);
      const tiltX = 5 * (1 - eased);
      aioInner.style.transform = `rotateY(${rotY.toFixed(2)}deg) rotateX(${tiltX.toFixed(2)}deg)`;

      const facingFront = rotY < 90;
      if (aioFront) aioFront.style.pointerEvents = facingFront ? 'auto' : 'none';
      if (aioBack) aioBack.style.pointerEvents = facingFront ? 'none' : 'auto';
      flipping = false;
    };
    window.addEventListener('scroll', () => {
      if (!flipping) {
        requestAnimationFrame(updateAioFlip);
        flipping = true;
      }
    }, { passive: true });
    window.addEventListener('resize', updateAioFlip);
    updateAioFlip();
  }

  // FAQ Single-Column Accordion (4 baris)
  document.querySelectorAll('.faq-item').forEach((item) => {
    const btn = item.querySelector('.faq-question');
    const answer = item.querySelector('.faq-answer');
    if (!btn || !answer) return;

    btn.addEventListener('click', () => {
      const isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach((other) => {
        if (other !== item) {
          other.classList.remove('open');
          other.querySelector('.faq-question')?.setAttribute('aria-expanded', 'false');
          const oa = other.querySelector('.faq-answer');
          if (oa) oa.style.maxHeight = null;
        }
      });

      if (isOpen) {
        item.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
        answer.style.maxHeight = null;
      } else {
        item.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        answer.style.maxHeight = answer.scrollHeight + 'px';
      }
    });
  });

  // Modals
  document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const id = trigger.getAttribute('data-open-modal');
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('open');
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      btn.closest('.modal-backdrop')?.classList.remove('open');
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
    }
  });
})();
