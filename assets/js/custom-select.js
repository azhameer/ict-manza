/**
 * ICT MANZA — Modern Rounded Custom Dropdown Enhancer
 * Mengubah seluruh elemen <select> menjadi dropdown kaca rounded modern
 * sambil menjaga sinkronisasi penuh dengan <select> asli (form submit, validasi, & JS .value).
 */
(function () {
  if (window.__ictCustomSelectInit) return;
  window.__ictCustomSelectInit = true;

  const nativeValueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
  let openWrap = null;
  let openMenu = null;

  function closeOpen(except) {
    if (openWrap && openWrap !== except) {
      openWrap.classList.remove('open', 'open-up');
      const trig = openWrap.querySelector('.cs-trigger');
      if (trig) trig.setAttribute('aria-expanded', 'false');
      if (openMenu) {
        openMenu.classList.remove('open', 'open-up');
        openMenu.style.top = '';
        openMenu.style.bottom = '';
        openMenu.style.left = '';
        openMenu.style.width = '';
        openMenu = null;
      }
      openWrap = null;
    }
  }

  function positionMenu(trigger, menu, wrap) {
    const rect = trigger.getBoundingClientRect();
    const minW = Math.max(rect.width, 168);
    const maxH = 240;
    const spaceBelow = window.innerHeight - rect.bottom - 10;
    const openUp = spaceBelow < 180 && rect.top > 200;

    let left = rect.left;
    if (left + minW > window.innerWidth - 10) {
      left = Math.max(10, window.innerWidth - minW - 10);
    }

    menu.style.left = left + 'px';
    menu.style.width = minW + 'px';
    menu.style.maxHeight = Math.min(maxH, Math.max(120, openUp ? rect.top - 16 : spaceBelow)) + 'px';
    if (openUp) {
      menu.style.top = 'auto';
      menu.style.bottom = (window.innerHeight - rect.top + 6) + 'px';
    } else {
      menu.style.bottom = 'auto';
      menu.style.top = (rect.bottom + 6) + 'px';
    }
    wrap.classList.toggle('open-up', openUp);
    menu.classList.toggle('open-up', openUp);
  }

  function buildOptions(select, menu, triggerLabel, wrap) {
    menu.innerHTML = '';
    const opts = Array.from(select.options);
    let selectedText = '';

    opts.forEach((opt) => {
      if (opt.selected) selectedText = opt.textContent || opt.label || opt.value;
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'cs-option' + (opt.selected ? ' selected' : '');
      item.setAttribute('role', 'option');
      item.setAttribute('aria-selected', opt.selected ? 'true' : 'false');
      item.dataset.value = opt.value;
      if (opt.disabled) item.disabled = true;

      const labelSpan = document.createElement('span');
      labelSpan.textContent = opt.textContent || opt.label || opt.value;
      item.appendChild(labelSpan);

      const check = document.createElement('i');
      check.className = 'bx bx-check cs-check';
      check.setAttribute('aria-hidden', 'true');
      item.appendChild(check);

      item.addEventListener('click', (e) => {
        e.stopPropagation();
        if (opt.disabled) return;
        const changed = select.value !== opt.value;
        nativeValueDesc.set.call(select, opt.value);
        syncUI(select, menu, triggerLabel);
        closeOpen();
        if (changed) {
          select.dispatchEvent(new Event('change', { bubbles: true }));
          select.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });

      menu.appendChild(item);
    });

    triggerLabel.textContent = selectedText || (opts[0] ? opts[0].textContent : 'Pilih...');
    if (select.disabled) {
      wrap.classList.add('is-disabled');
    } else {
      wrap.classList.remove('is-disabled');
    }
  }

  function syncUI(select, menu, triggerLabel) {
    const val = select.value;
    let found = '';
    menu.querySelectorAll('.cs-option').forEach((btn) => {
      const isSel = btn.dataset.value === val;
      btn.classList.toggle('selected', isSel);
      btn.setAttribute('aria-selected', isSel ? 'true' : 'false');
      if (isSel) found = btn.querySelector('span')?.textContent || val;
    });
    if (!found && select.selectedOptions && select.selectedOptions[0]) {
      found = select.selectedOptions[0].textContent || val;
    }
    triggerLabel.textContent = found || 'Pilih...';
  }

  function enhanceSelect(select) {
    if (!select || select.dataset.csEnhanced === '1' || select.multiple || select.size > 1) return;
    if (select.hasAttribute('data-native-select')) return;
    select.dataset.csEnhanced = '1';

    const wrap = document.createElement('div');
    wrap.className = 'cs-wrap';
    if (select.style.width && select.style.width !== 'auto') {
      wrap.style.width = select.style.width;
    } else if (select.closest('form')?.style?.display === 'flex' || select.style.width === 'auto') {
      wrap.classList.add('cs-compact');
    }

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'cs-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const triggerLabel = document.createElement('span');
    triggerLabel.className = 'cs-trigger-label';
    const chevron = document.createElement('i');
    chevron.className = 'bx bx-chevron-down cs-chevron';
    chevron.setAttribute('aria-hidden', 'true');

    trigger.appendChild(triggerLabel);
    trigger.appendChild(chevron);

    const menu = document.createElement('div');
    menu.className = 'cs-menu';
    menu.setAttribute('role', 'listbox');

    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);
    select.classList.add('cs-native-hidden');
    select.setAttribute('tabindex', '-1');
    wrap.appendChild(trigger);
    document.body.appendChild(menu);

    buildOptions(select, menu, triggerLabel, wrap);

    // Sinkronisasi otomatis saat JS lain mengubah select.value = '...'
    if (nativeValueDesc) {
      Object.defineProperty(select, 'value', {
        configurable: true,
        get() {
          return nativeValueDesc.get.call(this);
        },
        set(v) {
          nativeValueDesc.set.call(this, v);
          syncUI(this, menu, triggerLabel);
        },
      });
    }

    select.addEventListener('change', () => syncUI(select, menu, triggerLabel));

    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (select.disabled) return;
      const isOpen = wrap.classList.contains('open');
      closeOpen(wrap);
      if (!isOpen) {
        positionMenu(trigger, menu, wrap);
        wrap.classList.add('open');
        menu.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
        openWrap = wrap;
        openMenu = menu;

        const selItem = menu.querySelector('.cs-option.selected');
        if (selItem) {
          selItem.scrollIntoView({ block: 'nearest' });
        }
      } else {
        closeOpen();
      }
    });

    // Tutup saat klik Escape
    trigger.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeOpen();
      }
    });
  }

  function enhanceAll(root) {
    (root || document).querySelectorAll('select').forEach(enhanceSelect);
  }

  document.addEventListener('click', (e) => {
    if (openWrap && !openWrap.contains(e.target) && (!openMenu || !openMenu.contains(e.target))) {
      closeOpen();
    }
  });

  window.addEventListener('resize', () => closeOpen());
  window.addEventListener('scroll', (e) => {
    if (openMenu && e.target !== openMenu) closeOpen();
  }, true);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeOpen();
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => enhanceAll(document));
  } else {
    enhanceAll(document);
  }

  window.ictEnhanceSelects = enhanceAll;
})();
