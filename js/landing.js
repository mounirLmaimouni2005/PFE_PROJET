/**
 * Rentora Landing Page — Interactions & Animations
 * Vanilla JS, no dependencies.
 */

(function () {
  'use strict';

  /* ─────────────────────────────────────────────
   * 1. Respect prefers-reduced-motion early
   * ───────────────────────────────────────────── */
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ─────────────────────────────────────────────
   * 2. Smooth scroll for anchor links
   * ───────────────────────────────────────────── */
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var target = document.querySelector(a.getAttribute('href'));
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth' });
    });
  });

  /* ─────────────────────────────────────────────
   * 3. Sticky header — add .rp-scrolled on scroll
   * ───────────────────────────────────────────── */
  var header = document.querySelector('.rp-header');
  if (header) {
    function onHeaderScroll() {
      header.classList.toggle('rp-scrolled', window.scrollY > 40);
    }
    window.addEventListener('scroll', onHeaderScroll, { passive: true });
    onHeaderScroll(); // run once on load
  }

  /* ─────────────────────────────────────────────
   * 4. Scroll reveal (IntersectionObserver)
   *    Elements: [data-rp-reveal]
   *    Optional: data-delay="1|2|3" (100ms steps)
   * ───────────────────────────────────────────── */
  var revealEls = document.querySelectorAll('[data-rp-reveal]');
  if (revealEls.length) {
    if (reducedMotion) {
      revealEls.forEach(function (el) { el.classList.add('rp-revealed'); });
    } else {
      var revealObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var delay = parseInt(entry.target.getAttribute('data-delay') || '0', 10);
            setTimeout(function () {
              entry.target.classList.add('rp-revealed');
            }, delay * 100);
            revealObs.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
      revealEls.forEach(function (el) { revealObs.observe(el); });
    }
  }

  /* ─────────────────────────────────────────────
   * 5. Image reveal on scroll (.rp-img-reveal)
   * ───────────────────────────────────────────── */
  var imgRevealEls = document.querySelectorAll('.rp-img-reveal');
  if (imgRevealEls.length && !reducedMotion) {
    var imgObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('rp-revealed');
          imgObs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });
    imgRevealEls.forEach(function (el) { imgObs.observe(el); });
  } else {
    imgRevealEls.forEach(function (el) { el.classList.add('rp-revealed'); });
  }

  /* ─────────────────────────────────────────────
   * 6. Parallax on .rp-parallax-img (max ~10% shift)
   * ───────────────────────────────────────────── */
  var parallaxEls = document.querySelectorAll('.rp-parallax-img');
  if (parallaxEls.length && !reducedMotion) {
    function doParallax() {
      parallaxEls.forEach(function (img) {
        var wrap = img.closest('.rp-parallax-wrap');
        if (!wrap) return;
        var rect = wrap.getBoundingClientRect();
        var center = rect.top + rect.height / 2 - window.innerHeight / 2;
        var pct = (center / window.innerHeight) * 0.1;
        // Clamp to ±6%
        pct = Math.max(-0.06, Math.min(0.06, pct));
        img.style.transform = 'scale(1.14) translateY(' + (pct * 100).toFixed(2) + '%)';
      });
    }
    window.addEventListener('scroll', doParallax, { passive: true });
    window.addEventListener('resize', doParallax, { passive: true });
    doParallax();
  }

  /* ─────────────────────────────────────────────
   * 7. Mobile nav toggle
   * ───────────────────────────────────────────── */
  var navToggle = document.querySelector('.rp-nav-toggle');
  var navMenu = document.querySelector('.rp-nav');
  if (navToggle && navMenu) {
    navToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = navMenu.classList.toggle('rp-open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      navToggle.querySelector('.rp-burger-line:nth-child(1)') &&
        navToggle.classList.toggle('rp-open', open);
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
      if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
        navMenu.classList.remove('rp-open');
        navToggle.setAttribute('aria-expanded', 'false');
        navToggle.classList.remove('rp-open');
      }
    });

    // Close on nav link click (mobile)
    navMenu.querySelectorAll('.rp-nav__link').forEach(function (link) {
      link.addEventListener('click', function () {
        navMenu.classList.remove('rp-open');
        navToggle.setAttribute('aria-expanded', 'false');
        navToggle.classList.remove('rp-open');
      });
    });
  }

  /* ─────────────────────────────────────────────
   * 8. Active nav link highlight based on scroll position
   * ───────────────────────────────────────────── */
  var sections = document.querySelectorAll('section[id]');
  var navLinks = document.querySelectorAll('.rp-nav__link[href^="#"]');
  if (sections.length && navLinks.length) {
    var sectionObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          navLinks.forEach(function (link) {
            link.classList.toggle(
              'rp-nav__link--active',
              link.getAttribute('href') === '#' + entry.target.id
            );
          });
        }
      });
    }, { threshold: 0.4 });
    sections.forEach(function (s) { sectionObs.observe(s); });
  }

  /* ─────────────────────────────────────────────
   * 9. Property card — subtle lift on hover (JS fallback for older browsers)
   * ───────────────────────────────────────────── */
  document.querySelectorAll('.rp-prop-card').forEach(function (card) {
    card.addEventListener('mouseenter', function () {
      card.style.willChange = 'transform, box-shadow';
    });
    card.addEventListener('mouseleave', function () {
      card.style.willChange = 'auto';
    });
  });

})();

