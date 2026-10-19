/**
 * Arabic Magazine — Main JavaScript
 * Handles: mobile nav, search bar, dropdowns, lazy loading,
 *          subscription form steps, file upload UX, scroll-to-top
 */

(function () {
  'use strict';

  // ── Helpers ────────────────────────────────────────────────────────────────
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  function on(el, event, fn, opts) {
    if (el) el.addEventListener(event, fn, opts);
  }

  function toggle(el, cls) {
    if (el) el.classList.toggle(cls);
  }

  function trapFocus(el) {
    const focusable = $$('a,button,input,select,textarea,[tabindex]:not([tabindex="-1"])', el)
      .filter(n => !n.disabled && n.offsetParent !== null);
    if (!focusable.length) return;
    const first = focusable[0];
    const last  = focusable[focusable.length - 1];
    on(el, 'keydown', (e) => {
      if (e.key !== 'Tab') return;
      if (e.shiftKey) {
        if (document.activeElement === first) { e.preventDefault(); last.focus(); }
      } else {
        if (document.activeElement === last)  { e.preventDefault(); first.focus(); }
      }
    });
  }

  // ── Mobile navigation ───────────────────────────────────────────────────────
  const mobileNav   = $('.am-mobile-nav');
  const menuBtn     = $('.am-menu-btn');
  const closeBtn    = $('.am-mobile-nav__close');
  const overlay     = $('.am-mobile-nav__overlay');

  function openMobileNav() {
    if (!mobileNav) return;
    mobileNav.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    menuBtn && menuBtn.setAttribute('aria-expanded', 'true');
    trapFocus(mobileNav);
    setTimeout(() => closeBtn && closeBtn.focus(), 50);
  }

  function closeMobileNav() {
    if (!mobileNav) return;
    mobileNav.classList.remove('is-open');
    document.body.style.overflow = '';
    menuBtn && menuBtn.setAttribute('aria-expanded', 'false');
    menuBtn && menuBtn.focus();
  }

  on(menuBtn,  'click', openMobileNav);
  on(closeBtn, 'click', closeMobileNav);
  on(overlay,  'click', closeMobileNav);

  on(document, 'keydown', (e) => {
    if (e.key === 'Escape' && mobileNav && mobileNav.classList.contains('is-open')) {
      closeMobileNav();
    }
  });

  // Mobile sub-menu accordion
  $$('.am-mobile-nav__list .menu-item-has-children > a').forEach(link => {
    const toggle_btn = document.createElement('button');
    toggle_btn.setAttribute('aria-label', 'فتح القائمة الفرعية');
    toggle_btn.className = 'am-mobile-submenu-toggle';
    toggle_btn.innerHTML = '&#8964;';
    toggle_btn.style.cssText = 'margin-inline-start:auto;background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--clr-text-3);padding:0 8px';
    link.parentNode.insertBefore(toggle_btn, link.nextSibling);

    on(toggle_btn, 'click', () => {
      const sub = link.nextElementSibling && link.nextElementSibling.nextElementSibling;
      const realSub = link.parentNode.querySelector('.sub-menu');
      if (realSub) {
        realSub.style.display = realSub.style.display === 'flex' ? 'none' : 'flex';
        realSub.style.flexDirection = 'column';
        toggle_btn.setAttribute('aria-expanded', realSub.style.display === 'flex' ? 'true' : 'false');
      }
    });
  });

  // ── Search toggle ────────────────────────────────────────────────────────────
  const searchBtn = $('.am-search-btn');
  const searchBar = $('.am-search-bar');

  on(searchBtn, 'click', () => {
    if (!searchBar) return;
    const isOpen = searchBar.classList.toggle('is-open');
    searchBtn.setAttribute('aria-expanded', String(isOpen));
    if (isOpen) {
      const input = searchBar.querySelector('input[type="search"]');
      setTimeout(() => input && input.focus(), 300);
    }
  });

  // Close search on Escape
  on(document, 'keydown', (e) => {
    if (e.key === 'Escape' && searchBar && searchBar.classList.contains('is-open')) {
      searchBar.classList.remove('is-open');
      searchBtn && searchBtn.setAttribute('aria-expanded', 'false');
      searchBtn && searchBtn.focus();
    }
  });

  // ── Sticky header shadow on scroll ─────────────────────────────────────────
  const header = $('.am-header');
  let lastScrollY = 0;

  function onScroll() {
    if (!header) return;
    const y = window.scrollY;
    if (y > 10) {
      header.classList.add('is-scrolled');
    } else {
      header.classList.remove('is-scrolled');
    }
    lastScrollY = y;
  }

  window.addEventListener('scroll', onScroll, { passive: true });

  // ── Subscription form: subscriber type toggle ────────────────────────────────
  const subTypeInputs = $$('[name="subscriber_type"]');
  const studentFields = $('#student-fields');
  const institutionFields = $('#institution-fields');

  function updateSubType() {
    const val = (document.querySelector('[name="subscriber_type"]:checked') || {}).value;
    if (studentFields) studentFields.style.display = val === 'student' ? '' : 'none';
    if (institutionFields) institutionFields.style.display = val === 'institution' ? '' : 'none';

    // Toggle required attributes
    $$('#student-fields [required]').forEach(f => {
      f.required = val === 'student';
    });
    $$('#institution-fields [required]').forEach(f => {
      f.required = val === 'institution';
    });
  }

  subTypeInputs.forEach(inp => on(inp, 'change', updateSubType));
  updateSubType(); // run on load

  // ── Plan selection ───────────────────────────────────────────────────────────
  $$('.am-plan-card').forEach(card => {
    const radio = card.querySelector('input[type="radio"]');
    if (!radio) return;

    function updateCard() {
      $$('.am-plan-card').forEach(c => c.classList.remove('is-selected'));
      if (radio.checked) card.classList.add('is-selected');
    }

    on(card, 'click', () => {
      radio.checked = true;
      radio.dispatchEvent(new Event('change', { bubbles: true }));
      updateCard();
    });

    on(radio, 'change', updateCard);
    if (radio.checked) card.classList.add('is-selected');
  });

  // ── File upload drag-and-drop UX ─────────────────────────────────────────────
  $$('.am-file-upload').forEach(zone => {
    const input = zone.querySelector('input[type="file"]');
    const label = zone.querySelector('.am-file-upload__text');

    if (!input) return;

    on(zone, 'dragover', (e) => {
      e.preventDefault();
      zone.classList.add('is-drag-over');
    });

    on(zone, 'dragleave', () => zone.classList.remove('is-drag-over'));

    on(zone, 'drop', (e) => {
      e.preventDefault();
      zone.classList.remove('is-drag-over');
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
      }
    });

    on(input, 'change', () => {
      if (input.files.length && label) {
        const name = input.files[0].name;
        label.textContent = name;
      }
    });
  });

  // ── Subscription form: same-address toggle ───────────────────────────────────
  const sameAddressCheck = $('#same-address');
  const deliveryAddrBlock = $('#delivery-address-block');

  function updateAddress() {
    if (!deliveryAddrBlock) return;
    deliveryAddrBlock.style.display = sameAddressCheck && sameAddressCheck.checked ? 'none' : '';
  }

  on(sameAddressCheck, 'change', updateAddress);
  updateAddress();

  // ── Form: live validation ────────────────────────────────────────────────────
  function validateRequired(form) {
    let valid = true;
    $$('[required]', form).forEach(field => {
      const err = form.querySelector(`[data-error="${field.name}"]`);
      if (!field.value.trim()) {
        field.classList.add('is-error');
        if (err) err.textContent = 'هذا الحقل مطلوب';
        valid = false;
      } else {
        field.classList.remove('is-error');
        if (err) err.textContent = '';
      }
    });
    return valid;
  }

  $$('.am-subscription-form, .am-submit-article-form').forEach(form => {
    on(form, 'submit', (e) => {
      if (!validateRequired(form)) {
        e.preventDefault();
        const firstErr = form.querySelector('.is-error');
        firstErr && firstErr.focus();
      }
    });

    $$('[required]', form).forEach(field => {
      on(field, 'blur', () => {
        const err = form.querySelector(`[data-error="${field.name}"]`);
        if (!field.value.trim()) {
          field.classList.add('is-error');
          if (err) err.textContent = 'هذا الحقل مطلوب';
        } else {
          field.classList.remove('is-error');
          if (err) err.textContent = '';
        }
      });
    });
  });

  // ── Smooth reveal on scroll (Intersection Observer) ─────────────────────────
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('am-fadein');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }
    );

    $$('.am-card, .am-event-card, .am-update-item, .am-plan-card').forEach(el => {
      el.style.opacity = '0';
      observer.observe(el);
    });
  }

  // ── Image lazy loading polyfill ──────────────────────────────────────────────
  if ('loading' in HTMLImageElement.prototype) {
    $$('img[data-src]').forEach(img => {
      img.src = img.dataset.src;
    });
  } else {
    // Fallback: IntersectionObserver
    if ('IntersectionObserver' in window) {
      const imgObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const img = entry.target;
            img.src = img.dataset.src;
            imgObserver.unobserve(img);
          }
        });
      });
      $$('img[data-src]').forEach(img => imgObserver.observe(img));
    }
  }

  // ── Back to top ──────────────────────────────────────────────────────────────
  const backToTop = $('#back-to-top');
  if (backToTop) {
    window.addEventListener('scroll', () => {
      backToTop.style.opacity = window.scrollY > 400 ? '1' : '0';
      backToTop.style.pointerEvents = window.scrollY > 400 ? 'auto' : 'none';
    }, { passive: true });

    on(backToTop, 'click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  // ── Category filter (archive page) ──────────────────────────────────────────
  const catFilter = $('#filter-category');
  if (catFilter) {
    on(catFilter, 'change', () => {
      const url = new URL(window.location.href);
      if (catFilter.value) {
        url.searchParams.set('cat', catFilter.value);
      } else {
        url.searchParams.delete('cat');
      }
      url.searchParams.delete('paged');
      window.location.href = url.toString();
    });
  }

  // ── Events filter tabs ───────────────────────────────────────────────────────
  $$('.am-events-tab').forEach(tab => {
    on(tab, 'click', () => {
      $$('.am-events-tab').forEach(t => {
        t.classList.remove('is-active');
        t.setAttribute('aria-selected', 'false');
      });
      tab.classList.add('is-active');
      tab.setAttribute('aria-selected', 'true');

      const target = tab.dataset.tab;
      $$('.am-events-panel').forEach(panel => {
        panel.hidden = panel.id !== target;
      });
    });
  });

  // ── AJAX search (real-time suggestions) — progressive enhancement ────────────
  const searchInput = $('.am-search-bar input[type="search"]');
  let searchTimeout;

  if (searchInput && typeof amData !== 'undefined') {
    on(searchInput, 'input', () => {
      clearTimeout(searchTimeout);
      const q = searchInput.value.trim();
      if (q.length < 3) return;
      searchTimeout = setTimeout(async () => {
        try {
          const res = await fetch(`${amData.ajaxUrl}?action=am_quick_search&q=${encodeURIComponent(q)}&nonce=${amData.nonce}`);
          if (res.ok) {
            // Suggestions handled by PHP response (progressive enhancement)
          }
        } catch (_) {}
      }, 350);
    });
  }

  // ── Notification / alert dismissal ──────────────────────────────────────────
  $$('.am-alert__close').forEach(btn => {
    on(btn, 'click', () => {
      const alert = btn.closest('.am-alert');
      if (alert) {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
      }
    });
  });

})();
