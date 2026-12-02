/* ============================================================
   Lubricantes Sapahaqueño · Interacciones de la página de inicio
   ============================================================ */
(() => {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const body = document.body;

  /* ---------- Encabezado con fondo al hacer scroll ---------- */
  const header = document.getElementById('header');
  const onScroll = () => {
    if (!header) return;
    header.classList.toggle('is-scrolled', window.scrollY > 24);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Menú móvil ---------- */
  const navToggle = document.getElementById('navToggle');
  const navMenu = document.getElementById('navMenu');

  const closeMenu = () => {
    if (!navToggle || !navMenu) return;
    navMenu.classList.remove('is-open');
    navToggle.setAttribute('aria-expanded', 'false');
    navToggle.setAttribute('aria-label', 'Abrir menú');
  };

  if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => {
      const open = navMenu.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', String(open));
      navToggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    });

    navMenu.addEventListener('click', (event) => {
      if (event.target.closest('a')) closeMenu();
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMenu();
    });

    document.addEventListener('click', (event) => {
      if (!navMenu.classList.contains('is-open')) return;
      if (navMenu.contains(event.target) || navToggle.contains(event.target)) return;
      closeMenu();
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth > 960) closeMenu();
    });
  }

  /* ---------- Animaciones de entrada ---------- */
  if (!reduceMotion && 'IntersectionObserver' in window) {
    body.classList.add('reveal-init');

    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.reveal').forEach((element) => {
      revealObserver.observe(element);
    });
  }

  /* ---------- Contadores del hero ---------- */
  const stats = document.querySelector('.hero-stats');
  if (stats && !reduceMotion && 'IntersectionObserver' in window) {
    const counters = [...stats.querySelectorAll('b[data-count]')];
    let done = false;

    const runCounters = () => {
      if (done) return;
      done = true;
      counters.forEach((element) => {
        const target = Number(element.dataset.count || 0);
        if (!Number.isFinite(target) || target <= 0) return;
        const start = performance.now();
        const duration = 1100;

        const tick = (now) => {
          const progress = Math.min((now - start) / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          element.textContent = String(Math.round(target * eased));
          if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
      });
    };

    const statsObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          runCounters();
          statsObserver.disconnect();
        }
      });
    }, { threshold: 0.35 });

    statsObserver.observe(stats);
  }

  /* ---------- Filtro de aceites ---------- */
  const filterButtons = [...document.querySelectorAll('.filter-btn')];
  const productCards = [...document.querySelectorAll('.product-card')];

  if (filterButtons.length && productCards.length) {
    filterButtons.forEach((button) => {
      button.setAttribute('aria-pressed', button.classList.contains('is-active') ? 'true' : 'false');

      button.addEventListener('click', () => {
        const filter = button.dataset.filter || 'Todos';

        filterButtons.forEach((other) => {
          const active = other === button;
          other.classList.toggle('is-active', active);
          other.setAttribute('aria-pressed', String(active));
        });

        productCards.forEach((card) => {
          const show = filter === 'Todos' || card.dataset.tipo === filter;
          card.classList.toggle('is-hidden', !show);
        });
      });
    });
  }

  /* ---------- Enlace activo en el menú ---------- */
  if ('IntersectionObserver' in window) {
    const navLinks = [...document.querySelectorAll('.nav-menu a[href^="#"]')];
    const sections = navLinks
      .map((link) => document.querySelector(link.getAttribute('href')))
      .filter(Boolean);

    if (sections.length) {
      const sectionObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          navLinks.forEach((link) => {
            const active = link.getAttribute('href') === '#' + entry.target.id;
            link.classList.toggle('is-active', active);
          });
        });
      }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });

      sections.forEach((section) => sectionObserver.observe(section));
    }
  }

  /* ---------- Validación nativa del formulario ---------- */
  const form = document.getElementById('contactForm');
  if (form) {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
      }
    });
  }
})();
