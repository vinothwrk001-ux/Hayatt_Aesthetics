/* Hayatt Aesthetics — Vanilla JS Animations & Interactions (Zero Dependencies) */
(function () {
  'use strict';

  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Gold Scroll Progress Bar
  const progressBar = document.createElement('div');
  progressBar.className = 'scroll-progress';
  document.body.prepend(progressBar);

  // 2. Header Scroll State + Progress Bar Update
  const header = document.querySelector('.site-header');
  const onScroll = () => {
    const y = window.scrollY || document.documentElement.scrollTop;
    const docH = document.documentElement.scrollHeight - window.innerHeight;
    if (docH > 0) {
      progressBar.style.width = Math.min(100, (y / docH) * 100).toFixed(2) + '%';
    }
    if (header) {
      header.classList.toggle('scrolled', y > 24);
    }
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // 3. Scroll-Reveal Animations (with subtle stagger on grids)
  const revealSelectors = [
    '.section-header',
    '.split > *',
    '.card',
    '.stat-item',
    '.doctor-card',
    '.doctor-detail-card',
    '.review-card',
    '.faq-item',
    '.gallery-item',
    '.contact-info-item',
    '.contact-form-card',
    '.cta-banner .container',
  ];
  const revealEls = document.querySelectorAll(revealSelectors.join(','));
  if (!prefersReduced && 'IntersectionObserver' in window) {
    revealEls.forEach((el) => {
      el.classList.add('reveal');
      const parent = el.parentElement;
      if (parent && (parent.classList.contains('grid-3') || parent.classList.contains('stats-grid') || parent.classList.contains('gallery-grid'))) {
        const idx = Array.from(parent.children).indexOf(el) % 3;
        if (idx > 0) el.classList.add('reveal-delay-' + idx);
      }
    });
    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
    revealEls.forEach((el) => observer.observe(el));
  }

  // 4. Animated Stat Counters (7+, 25K+, 4.9★, 99%)
  const statNums = document.querySelectorAll('.stat-num');
  if (!prefersReduced && statNums.length && 'IntersectionObserver' in window) {
    const animateCounter = (el) => {
      const raw = el.textContent.trim();
      const match = raw.match(/^([\d.]+)(.*)$/);
      if (!match) return;
      const target = parseFloat(match[1]);
      const suffix = match[2] || '';
      const isFloat = match[1].includes('.');
      const duration = 1200;
      const start = performance.now();
      const tick = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = target * eased;
        el.textContent = (isFloat ? val.toFixed(1) : Math.round(val)) + suffix;
        if (p < 1) requestAnimationFrame(tick);
        else el.textContent = raw;
      };
      requestAnimationFrame(tick);
    };
    const statObs = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          animateCounter(entry.target);
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.4 });
    statNums.forEach((el) => statObs.observe(el));
  }

  // Mobile Menu Toggle + outside click / link close
  const menuToggle = document.querySelector('.menu-toggle');
  const mainNav = document.querySelector('.main-nav');
  if (menuToggle && mainNav) {
    const closeMenu = () => {
      mainNav.classList.remove('open');
      menuToggle.setAttribute('aria-expanded', 'false');
    };
    menuToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = mainNav.classList.toggle('open');
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
      if (mainNav.classList.contains('open') && !mainNav.contains(e.target) && !menuToggle.contains(e.target)) {
        closeMenu();
      }
    });
    mainNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', closeMenu);
    });
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && mainNav.classList.contains('open')) closeMenu();
    });
  }

  // Mobile Dropdown Toggle
  document.querySelectorAll('.nav-dropdown-toggle').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const li = btn.closest('.has-dropdown');
      if (li) li.classList.toggle('open');
    });
  });

  // Hero Slideshow
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  if (slides.length > 1) {
    let idx = 0;
    const show = (n) => {
      idx = (n + slides.length) % slides.length;
      slides.forEach((s, i) => {
        const active = i === idx;
        s.classList.toggle('active', active);
        if (active && !prefersReduced) {
          s.style.animation = 'none';
          void s.offsetWidth;
          s.style.animation = '';
        }
      });
      dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    };
    let timer = setInterval(() => show(idx + 1), 5000);
    dots.forEach((d, i) => {
      d.addEventListener('click', () => {
        show(i);
        clearInterval(timer);
        timer = setInterval(() => show(idx + 1), 5000);
      });
    });
  }

  // Horizontal Doctors Carousel (< > buttons on mobile)
  const doctorsTrack = document.querySelector('.doctors-track');
  if (doctorsTrack) {
    const dPrev = document.querySelector('.doctors-prev');
    const dNext = document.querySelector('.doctors-next');
    const dStep = () => {
      const card = doctorsTrack.querySelector('.doctor-card');
      return card ? card.offsetWidth + 16 : 320;
    };
    const dMove = (dir) => {
      const max = doctorsTrack.scrollWidth - doctorsTrack.clientWidth;
      if (dir > 0 && doctorsTrack.scrollLeft >= max - 8) {
        doctorsTrack.scrollTo({ left: 0, behavior: 'smooth' });
      } else if (dir < 0 && doctorsTrack.scrollLeft <= 8) {
        doctorsTrack.scrollTo({ left: max, behavior: 'smooth' });
      } else {
        doctorsTrack.scrollBy({ left: dir * dStep(), behavior: 'smooth' });
      }
    };
    if (dPrev) dPrev.addEventListener('click', () => dMove(-1));
    if (dNext) dNext.addEventListener('click', () => dMove(1));
  }

  // Scrollable Reviews Carousel (arrows + pagination dots + gentle auto-scroll)
  const reviewsTrack = document.querySelector('.reviews-track');
  if (reviewsTrack) {
    const carousel = reviewsTrack.closest('.reviews-carousel');
    const prevBtn = document.querySelector('.reviews-prev');
    const nextBtn = document.querySelector('.reviews-next');
    const cards = Array.from(reviewsTrack.querySelectorAll('.review-card'));

    const stepSize = () => {
      const card = cards[0];
      return card ? card.offsetWidth + 24 : 340;
    };

    // Build clickable dots matching the hero slider style
    const dotsWrap = document.createElement('div');
    dotsWrap.className = 'reviews-dots';
    dotsWrap.setAttribute('aria-label', 'Review slide controls');
    let dotsList = [];

    const buildDots = () => {
      dotsWrap.innerHTML = '';
      dotsList = [];
      const maxScroll = Math.max(0, reviewsTrack.scrollWidth - reviewsTrack.clientWidth);
      const step = stepSize();
      const total = Math.max(1, Math.round(maxScroll / step) + 1);
      for (let i = 0; i < total; i++) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'reviews-dot' + (i === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Go to review slide ' + (i + 1));
        dot.addEventListener('click', () => {
          reviewsTrack.scrollTo({ left: Math.min(maxScroll, i * step), behavior: 'smooth' });
        });
        dotsWrap.appendChild(dot);
        dotsList.push(dot);
      }
      updateActiveDot();
    };

    const updateActiveDot = () => {
      if (!dotsList.length) return;
      const step = stepSize();
      const idx = Math.min(dotsList.length - 1, Math.max(0, Math.round(reviewsTrack.scrollLeft / step)));
      dotsList.forEach((d, i) => d.classList.toggle('active', i === idx));
    };

    if (carousel && carousel.parentNode) {
      carousel.parentNode.insertBefore(dotsWrap, carousel.nextSibling);
    }

    let lastTrackWidth = reviewsTrack.clientWidth;
    buildDots();
    reviewsTrack.addEventListener('scroll', updateActiveDot, { passive: true });
    window.addEventListener('resize', () => {
      // Ignore mobile browser URL-bar height changes; only rebuild on real width changes
      if (reviewsTrack.clientWidth !== lastTrackWidth) {
        lastTrackWidth = reviewsTrack.clientWidth;
        buildDots();
      }
    });

    const scrollByDir = (dir) => {
      const maxScroll = reviewsTrack.scrollWidth - reviewsTrack.clientWidth;
      if (dir > 0 && reviewsTrack.scrollLeft >= maxScroll - 8) {
        reviewsTrack.scrollTo({ left: 0, behavior: 'smooth' });
      } else if (dir < 0 && reviewsTrack.scrollLeft <= 8) {
        reviewsTrack.scrollTo({ left: maxScroll, behavior: 'smooth' });
      } else {
        reviewsTrack.scrollBy({ left: dir * stepSize(), behavior: 'smooth' });
      }
    };
    if (prevBtn) prevBtn.addEventListener('click', () => scrollByDir(-1));
    if (nextBtn) nextBtn.addEventListener('click', () => scrollByDir(1));

    if (!prefersReduced) {
      let paused = false;
      reviewsTrack.addEventListener('mouseenter', () => { paused = true; });
      reviewsTrack.addEventListener('mouseleave', () => { paused = false; });
      reviewsTrack.addEventListener('touchstart', () => { paused = true; }, { passive: true });
      reviewsTrack.addEventListener('touchend', () => { paused = false; }, { passive: true });
      setInterval(() => {
        if (!paused) scrollByDir(1);
      }, 4000);
    }
  }

  // Apple-style Footer Accordion (mobile <= 768px)
  document.querySelectorAll('.footer-col-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (window.innerWidth > 768) return;
      const col = btn.closest('.footer-col');
      const isOpen = col.classList.toggle('open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  });

  // FAQ Accordion
  document.querySelectorAll('.faq-question').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.faq-item');
      const isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach((el) => el.classList.remove('open'));
      if (!isOpen) item.classList.add('open');
    });
  });

  // Gallery Lightbox
  const galleryImgs = Array.from(document.querySelectorAll('.gallery-item img'));
  const lightbox = document.getElementById('lightbox');
  if (galleryImgs.length && lightbox) {
    const lbImg = lightbox.querySelector('img');
    let cur = 0;
    const openAt = (i) => {
      cur = (i + galleryImgs.length) % galleryImgs.length;
      lbImg.src = galleryImgs[cur].src;
      lbImg.alt = galleryImgs[cur].alt || 'Gallery Image';
      lightbox.classList.add('open');
    };
    galleryImgs.forEach((img, i) => {
      img.closest('.gallery-item').addEventListener('click', () => openAt(i));
    });
    lightbox.querySelector('.lightbox-close').addEventListener('click', () => lightbox.classList.remove('open'));
    lightbox.querySelector('.lightbox-prev').addEventListener('click', () => openAt(cur - 1));
    lightbox.querySelector('.lightbox-next').addEventListener('click', () => openAt(cur + 1));
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) lightbox.classList.remove('open');
    });
    // Touch swipe left/right inside lightbox (Android & iOS)
    let lbTouchX = 0;
    lightbox.addEventListener('touchstart', (e) => {
      lbTouchX = e.changedTouches[0].clientX;
    }, { passive: true });
    lightbox.addEventListener('touchend', (e) => {
      const dx = e.changedTouches[0].clientX - lbTouchX;
      if (Math.abs(dx) > 50) {
        openAt(dx < 0 ? cur + 1 : cur - 1);
      }
    }, { passive: true });
    document.addEventListener('keydown', (e) => {
      if (!lightbox.classList.contains('open')) return;
      if (e.key === 'Escape') lightbox.classList.remove('open');
      if (e.key === 'ArrowLeft') openAt(cur - 1);
      if (e.key === 'ArrowRight') openAt(cur + 1);
    });
  }

  // Contact Form Submission (AJAX -> api/contact.php)
  const form = document.getElementById('contactForm');
  if (form) {
    const startedInput = form.querySelector('input[name="form_started"]');
    if (startedInput) startedInput.value = Math.floor(Date.now() / 1000).toString();
    const status = document.getElementById('formStatus');
    const submitBtn = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      status.className = 'form-status';
      status.textContent = '';
      submitBtn.disabled = true;
      const origText = submitBtn.textContent;
      submitBtn.textContent = 'Sending...';
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (res.ok && data.ok) {
          status.className = 'form-status success';
          status.textContent = data.message || 'Thank you! Your message has been received.';
          form.reset();
          if (startedInput) startedInput.value = Math.floor(Date.now() / 1000).toString();
        } else {
          status.className = 'form-status error';
          status.textContent = data.message || 'Could not send your message. Please try again.';
        }
      } catch (err) {
        status.className = 'form-status error';
        status.textContent = 'Network error. Please call us at +91-9790523939 or message us on WhatsApp.';
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = origText;
      }
    });
  }
})();
