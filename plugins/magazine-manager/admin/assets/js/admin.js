/**
 * Magazine Manager — Custom Admin JavaScript v2.0
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  /* ══════════════════════════════════
     MOBILE SIDEBAR TOGGLE
  ══════════════════════════════════ */
  var sidebar        = document.getElementById('am-sidebar');
  var overlay        = document.getElementById('am-sidebar-overlay');
  var mobileMenuBtn  = document.getElementById('am-mobile-menu-btn');

  function openSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('is-open');
    overlay && overlay.classList.add('is-open');
    mobileMenuBtn && mobileMenuBtn.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('is-open');
    overlay && overlay.classList.remove('is-open');
    mobileMenuBtn && mobileMenuBtn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  mobileMenuBtn && mobileMenuBtn.addEventListener('click', function () {
    sidebar.classList.contains('is-open') ? closeSidebar() : openSidebar();
  });

  overlay && overlay.addEventListener('click', closeSidebar);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeSidebar();
      // Also close any open modals
      document.querySelectorAll('.am-modal.is-open').forEach(function (modal) {
        modal.classList.remove('is-open');
      });
    }
  });

  /* ══════════════════════════════════
     MODAL HANDLERS
  ══════════════════════════════════ */
  document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var modalId = btn.getAttribute('data-open-modal');
      var modal   = document.getElementById(modalId);
      if (!modal) return;
      modal.classList.add('is-open');

      // Pre-fill subscription ID
      var subId = btn.getAttribute('data-sub-id');
      if (subId) {
        var input = modal.querySelector('input[name="subscription_id"]');
        if (input) input.value = subId;
      }

      // Pre-fill payment ID
      var payId = btn.getAttribute('data-payment-id');
      if (payId) {
        var payInput = modal.querySelector('input[name="payment_id"]');
        if (payInput) payInput.value = payId;
      }

      // Pre-fill issue ID
      var issueId = btn.getAttribute('data-issue-id');
      if (issueId) {
        var issueInput = modal.querySelector('input[name="issue_id"]');
        if (issueInput) issueInput.value = issueId;
      }

      // Pre-fill submission ID
      var submissionId = btn.getAttribute('data-submission-id');
      if (submissionId) {
        var subInput = modal.querySelector('input[name="submission_id"]');
        if (subInput) subInput.value = submissionId;
      }

      // Focus first input
      setTimeout(function () {
        var firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) firstInput.focus();
      }, 60);
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var modal = btn.closest('.am-modal');
      if (modal) modal.classList.remove('is-open');
    });
  });

  // Close modal on backdrop click
  document.querySelectorAll('.am-modal').forEach(function (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) modal.classList.remove('is-open');
    });
  });

  /* ══════════════════════════════════
     TABLE FILTER AUTO-SUBMIT
  ══════════════════════════════════ */
  document.querySelectorAll('.am-table-filter select').forEach(function (select) {
    select.addEventListener('change', function () {
      select.form && select.form.submit();
    });
  });

  /* ══════════════════════════════════
     ALERT AUTO-DISMISS (8 seconds)
  ══════════════════════════════════ */
  var alerts = document.querySelectorAll('.am-alert-banner');
  alerts.forEach(function (alert) {
    setTimeout(function () {
      if (alert && alert.parentNode) {
        alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        alert.style.opacity    = '0';
        alert.style.transform  = 'translateY(-8px)';
        setTimeout(function () {
          if (alert.parentNode) alert.parentNode.removeChild(alert);
        }, 400);
      }
    }, 8000);
  });

  /* ══════════════════════════════════
     PROGRESS BARS — ANIMATE IN
  ══════════════════════════════════ */
  var progressFills = document.querySelectorAll('.am-progress__fill');
  if (progressFills.length) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var fill   = entry.target;
          var target = fill.getAttribute('data-width') || fill.style.width;
          fill.style.width = '0';
          requestAnimationFrame(function () {
            setTimeout(function () { fill.style.width = target; }, 50);
          });
          observer.unobserve(fill);
        }
      });
    }, { threshold: 0.2 });

    progressFills.forEach(function (fill) {
      var w = fill.style.width;
      fill.setAttribute('data-width', w);
      fill.style.width = '0';
      observer.observe(fill);
    });
  }

  /* ══════════════════════════════════
     KPI CARDS — COUNT-UP ANIMATION
  ══════════════════════════════════ */
  function animateNumber(el, end, duration) {
    var start     = 0;
    var startTime = null;
    var prefix    = '';
    var suffix    = '';
    var text      = el.textContent.trim();

    // Detect prefix/suffix (₹, %, L, etc.)
    var match = text.match(/^([^0-9,]*)([0-9,.]+)(.*)$/);
    if (match) {
      prefix = match[1];
      suffix = match[3];
      end    = parseFloat( match[2].replace(/,/g, '') );
    }

    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      var progress = Math.min((timestamp - startTime) / duration, 1);
      var eased    = 1 - Math.pow(1 - progress, 3); // ease-out cubic
      var current  = Math.floor(eased * end);
      el.textContent = prefix + current.toLocaleString('en-IN') + suffix;
      if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  document.querySelectorAll('.am-kpi-card__val').forEach(function (el) {
    if (/[0-9]/.test(el.textContent)) {
      animateNumber(el, 0, 900);
    }
  });

});

/* Private admin interface for the independent public article publisher. */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('am-public-article-form');
    if (!form || typeof document.execCommand !== 'function') return;
    const wrapper = document.getElementById('am-article-rich-editor');
    const editor = document.getElementById('am-article-visual');
    const source = document.getElementById('article-content');
    const toolbar = wrapper.querySelector('.am-format-toolbar');
    let dirty = false;
    let selection = null;
    wrapper.hidden = false;
    source.hidden = true;

    function remember() {
        const sel = window.getSelection();
        if (sel && sel.rangeCount && editor.contains(sel.anchorNode) && editor.contains(sel.focusNode)) selection = sel.getRangeAt(0).cloneRange();
    }
    function sync() {
        if (dirty) source.value = editor.innerHTML;
    }
    editor.addEventListener('focus', function () {
        document.execCommand('defaultParagraphSeparator', false, 'p');
    });
    editor.addEventListener('input', function () { dirty = true; sync(); remember(); });
    document.addEventListener('selectionchange', remember);
    // Pasted text preserves line breaks; avoids copying unwanted third-party styles.
    editor.addEventListener('paste', function (event) {
        if (!event.clipboardData) return;
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        dirty = true; sync();
    });
    toolbar.querySelectorAll('[data-format]').forEach(function (button) {
        button.addEventListener('mousedown', function (event) { event.preventDefault(); });
        button.addEventListener('click', function () {
            const command = button.dataset.format;
            let value = button.dataset.value || null;
            if (command === 'createLink') {
                value = window.prompt('Enter an https:// or http:// link');
                if (!value || !/^https?:\/\//i.test(value)) return;
            }
            editor.focus();
            if (selection) {
                const sel = window.getSelection();
                sel.removeAllRanges(); sel.addRange(selection);
            }
            document.execCommand(command, false, value);
            dirty = true; sync(); remember();
        });
    });
    form.addEventListener('submit', function () { sync(); });

    const input = document.getElementById('article-image');
    const preview = document.getElementById('am-article-image-preview');
    let objectUrl = null;
    const initialPreview = Array.from(preview.childNodes).map(function (child) { return child.cloneNode(true); });
    input.addEventListener('change', function () {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        if (!input.files.length) { preview.replaceChildren(...initialPreview.map(function (child) { return child.cloneNode(true); })); return; }
        objectUrl = URL.createObjectURL(input.files[0]);
        const image = document.createElement('img');
        image.src = objectUrl;
        image.alt = 'Selected cover image';
        preview.replaceChildren(image);
    });
});

/* Distribution filters, selection and print. Never send hidden selections. */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('am-distribution-form');
    if (!form) return;
    const rows = Array.from(form.querySelectorAll('.am-distribution-row'));
    const filters = document.querySelectorAll('[data-dist-filter]');
    const search = document.getElementById('am-dist-search');
    const type = document.getElementById('am-dist-type');
    const master = document.getElementById('am-dist-select-all');
    const count = document.getElementById('am-dist-selection-count');
    const status = document.getElementById('am-dist-bulk-status');
    const apply = document.getElementById('am-dist-apply');
    const print = document.getElementById('am-dist-print');
    const result = document.getElementById('am-dist-results');
    const empty = document.getElementById('am-dist-no-results');
    const ids = document.getElementById('am-dist-selected-ids');
    const activeField = document.getElementById('am-dist-active-filter');
    const typeField = document.getElementById('am-dist-active-type');
    let active = activeField.value || 'all';
    type.value = typeField.value || 'all';
    filters.forEach(button => {
        const current = button.dataset.distFilter === active;
        button.classList.toggle('is-active', current);
        button.setAttribute('aria-pressed', current ? 'true' : 'false');
    });

    function visible() { return rows.filter(row => !row.hidden); }
    function selected() { return visible().filter(row => row.querySelector('.am-dist-checkbox').checked); }
    function updateSelection() {
        const checked = selected();
        const total = visible().length;
        rows.forEach(row => row.classList.toggle('is-selected', !row.hidden && row.querySelector('.am-dist-checkbox').checked));
        count.textContent = checked.length + ' selected';
        master.checked = total > 0 && checked.length === total;
        master.indeterminate = checked.length > 0 && checked.length < total;
        master.disabled = total === 0;
        apply.disabled = !checked.length || !status.value;
        print.disabled = !checked.length;
    }
    function filter() {
        const term = search.value.trim().toLowerCase();
        rows.forEach(row => {
            const searchable = Array.from(row.querySelectorAll('.am-dist-recipient-cell, .am-dist-address-cell')).map(cell => cell.textContent).join(' ').toLowerCase();
            row.hidden = (active !== 'all' && row.dataset.status !== active) ||
                (type.value !== 'all' && row.dataset.type !== type.value) ||
                (term !== '' && !searchable.includes(term));
            if (row.hidden) row.querySelector('.am-dist-checkbox').checked = false;
        });
        activeField.value = active;
        typeField.value = type.value;
        const shown = visible();
        const copies = shown.reduce((sum, row) => sum + Number(row.dataset.copies || 0), 0);
        result.textContent = shown.length + ' recipients · ' + copies + ' copies';
        empty.hidden = shown.length !== 0;
        updateSelection();
    }
    filters.forEach(button => button.addEventListener('click', function () {
        active = button.dataset.distFilter;
        filters.forEach(item => {
            const current = item === button;
            item.classList.toggle('is-active', current);
            item.setAttribute('aria-pressed', current ? 'true' : 'false');
        });
        filter();
    }));
    search.addEventListener('input', filter);
    type.addEventListener('change', filter);
    master.addEventListener('change', function () {
        visible().forEach(row => { row.querySelector('.am-dist-checkbox').checked = master.checked; });
        updateSelection();
    });
    rows.forEach(row => row.querySelector('.am-dist-checkbox').addEventListener('change', updateSelection));
    status.addEventListener('change', updateSelection);
    form.addEventListener('submit', function (event) {
        const rowAction = event.submitter && event.submitter.name === 'row_action';
        if (!rowAction && (!selected().length || !status.value)) {
            event.preventDefault();
            return;
        }
        // One compact field avoids PHP's max_input_vars limit for large batches.
        ids.value = rowAction ? '' : selected().map(row => row.querySelector('.am-dist-checkbox').value).join(',');
        rows.forEach(row => { row.querySelector('.am-dist-checkbox').disabled = true; });
    });
    window.addEventListener('pageshow', function () {
        rows.forEach(row => { row.querySelector('.am-dist-checkbox').disabled = false; });
        updateSelection();
    });
    // Build a separate print sheet from checked, visible recipients only.
    // One address label per recipient, regardless of the number of copies.
    function clearPrintSheet() {
        const oldSheet = document.getElementById('am-dist-print-sheet');
        if (oldSheet) oldSheet.remove();
        document.body.classList.remove('am-print-addresses');
    }
    window.addEventListener('afterprint', clearPrintSheet);
    print.addEventListener('click', function () {
        const checked = selected();
        if (!checked.length) return;
        clearPrintSheet();

        const sheet = document.createElement('section');
        sheet.id = 'am-dist-print-sheet';
        sheet.setAttribute('aria-label', 'Selected recipient addresses');
        let line;
        checked.forEach((row, index) => {
            if (index % 2 === 0) {
                line = document.createElement('div');
                line.className = 'am-dist-print-row';
                sheet.appendChild(line);
            }
            const label = document.createElement('div');
            label.className = 'am-dist-print-label';
            [
                ['am-dist-print-name', row.dataset.printName || 'Subscriber unavailable'],
                ['am-dist-print-phone', row.dataset.printPhone || 'No phone number'],
                ['am-dist-print-address', row.dataset.printAddress || 'No address']
            ].forEach(([className, value]) => {
                const field = document.createElement('div');
                field.className = className;
                field.dir = 'auto';
                field.textContent = value;
                label.appendChild(field);
            });
            line.appendChild(label);
        });
        document.body.appendChild(sheet);
        document.body.classList.add('am-print-addresses');
        try {
            window.print();
        } catch (error) {
            clearPrintSheet();
            throw error;
        }
    });
    filter();
});
