/* Hayatt Aesthetics — Vanilla JS (Zero Dependencies) */
(function () {
  'use strict';

  // Mobile Menu Toggle
  const menuToggle = document.querySelector('.menu-toggle');
  const mainNav = document.querySelector('.main-nav');
  if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', () => {
      const open = mainNav.classList.toggle('open');
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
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
      slides.forEach((s, i) => s.classList.toggle('active', i === idx));
      dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    };
    let timer = setInterval(() => show(idx + 1), 4500);
    dots.forEach((d, i) => {
      d.addEventListener('click', () => {
        show(i);
        clearInterval(timer);
        timer = setInterval(() => show(idx + 1), 4500);
      });
    });
  }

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
