(() => {
  const lang = document.documentElement.lang.startsWith('zh') ? 'zh' : 'en';
  const text = (zh, en) => lang === 'zh' ? zh : en;
  const escape = luxEscapeCoreHtml;
  const pickerPrompt = text('添加产品（最多3款，建议同一分类对比）', 'Add products (max 3; comparing within the same category is recommended)');
  if (!document.querySelector('link[href*="product-compare.css"]')) {
    const styles = document.createElement('link');
    const source = new URL(document.currentScript.src);
    const url = new URL('../css/product-compare.css', source);
    url.search = source.search;
    styles.rel = 'stylesheet'; styles.href = url.href;
    document.head.append(styles);
  }
  const storageKey = 'lux-product-compare';
  const cleanIds = value => Array.isArray(value) ? [...new Set(value.filter(id => typeof id === 'string' && /^[a-z0-9-]+$/.test(id)).map(id => `${lang}-${id.replace(/^(?:zh|en)-/, '')}`))].slice(0, 3) : [];
  const sharedIds = () => {
    const value = new URLSearchParams(location.hash.slice(1)).get('compare');
    return value === null ? null : cleanIds(value.split(','));
  };
  const storedIds = () => {
    try {
      const saved = localStorage.getItem(storageKey);
      if (saved !== null) return cleanIds(JSON.parse(saved));
    } catch { /* Storage is optional. */ }
    try {
      return cleanIds(JSON.parse(sessionStorage.getItem(`lux-product-compare-${lang}`) || sessionStorage.getItem(`lux-product-compare-${lang === 'zh' ? 'en' : 'zh'}`) || '[]'));
    } catch { return []; }
  };
  let selected = sharedIds() ?? storedIds();
  const comparisonUrl = () => {
    const url = new URL(lang === 'zh' ? '/product/' : '/en/product/', location.href);
    url.hash = `compare=${selected.join(',')}`;
    return url.href;
  };
  let products, indexRequest, request = 0, controller;
  const tray = document.createElement('aside');
  tray.className = 'lux-compare-tray';
  tray.setAttribute('aria-label', text('已选对比产品', 'Selected products for comparison'));
  tray.innerHTML = `<span data-compare-count aria-live="polite"></span><button type="button" data-compare-open>${text('查看', 'View')}</button><button type="button" data-compare-clear>${text('清空', 'Clear')}</button><span class="lux-compare-status" role="status" data-compare-status></span>`;
  const dialog = document.createElement('dialog');
  dialog.className = 'lux-compare-dialog';
  dialog.setAttribute('aria-label', text('产品信息对比', 'Product Comparison'));
  dialog.innerHTML = `<header class="lux-compare-header" tabindex="-1"><div class="lux-compare-share" data-share-ui></div><div class="lux-compare-controls"><select id="lux-compare-picker" data-compare-picker aria-label="${escape(pickerPrompt)}"><option value="">${escape(pickerPrompt)}</option></select></div><button type="button" data-compare-close>${text('关闭', 'Close')}</button></header><div class="lux-compare-scroll" tabindex="0" role="region" aria-label="${text('产品对比表，可横向滚动', 'Product comparison table, scroll horizontally')}"><div data-compare-results aria-live="polite"></div></div>`;
  document.body.append(tray, dialog);
  const results = dialog.querySelector('[data-compare-results]');
  const picker = dialog.querySelector('[data-compare-picker]');
  const status = tray.querySelector('[data-compare-status]');
  window.luxInitReaderShare(dialog, results, lang, {getUrl: comparisonUrl, getTitle: () => text('产品信息对比', 'Product Comparison') + ' · LuxurEat'});
  const sync = (persist = true) => {
    tray.hidden = selected.length === 0;
    tray.querySelector('[data-compare-count]').textContent = text(`已选 ${selected.length} / 3 款产品`, `${selected.length} / 3 Products Selected`);
    document.querySelectorAll('[data-product-compare]').forEach(button => {
      const active = selected.includes(button.dataset.productCompare);
      button.setAttribute('aria-pressed', String(active));
      button.textContent = active ? text('已加入对比', 'Added to Compare') : text('加入对比', 'Add to Compare');
    });
    document.querySelectorAll('[data-compare-inline-open]').forEach(button => { button.hidden = selected.length === 0; });
    picker.disabled = selected.length >= 3 || !products;
    if (products) picker.innerHTML = `<option value="">${escape(pickerPrompt)}</option>` + Object.entries(products).filter(([id]) => !selected.includes(id)).map(([id, p]) => `<option value="${escape(id)}">${escape(p.title)}</option>`).join('');
    if (persist) try { localStorage.setItem(storageKey, JSON.stringify(selected.map(id => id.slice(3)))); } catch { /* Selection still works without storage. */ }
  };
  const loadIndex = async () => {
    if (products) return products;
    if (!indexRequest) indexRequest = (async () => {
      products = await luxLoadProductIndex(lang);
      selected = selected.filter(id => Object.hasOwn(products, id));
      sync();
      return products;
    })().catch(error => { indexRequest = null; throw error; });
    return indexRequest;
  };
  const normalize = value => value.replace(/\s+/g, ' ').trim();
  const overviewRows = html => {
    if (typeof html !== 'string') throw new Error('Missing overview table');
    const template = document.createElement('template');
    template.innerHTML = html;
    const rows = new Map();
    template.content.querySelectorAll('tbody tr').forEach(row => {
      const cells = row.querySelectorAll(':scope > th, :scope > td');
      if (cells.length !== 2) return;
      const label = normalize(cells[0].textContent);
      const cell = cells[1].cloneNode(true);
      const notes = [...cell.querySelectorAll('small')].map(note => { const value = normalize(note.textContent); note.remove(); return value; });
      if (!label) return;
      const key = label.normalize('NFKC').toLowerCase().replace(/\s*\/\s*/g, '/');
      const value = normalize(cell.textContent);
      const previous = rows.get(key);
      if (!previous) rows.set(key, {label, value, notes});
      else {
        if (value && previous.value !== value) previous.value = [previous.value, value].filter(Boolean).join(' · ');
        previous.notes = [...new Set([...previous.notes, ...notes])];
      }
    });
    if (!rows.size) throw new Error('Overview table unavailable');
    return rows;
  };
  const safeImage = value => {
    if (typeof value !== 'string' || !value) return '';
    try { const url = new URL(value, location.href); return /^https?:$/.test(url.protocol) ? url.href : ''; } catch { return ''; }
  };
  const loadProduct = async (id, signal) => {
    const base = products[id];
    try {
      const response = await (window.luxFetchProduct || fetch)(`${window.LUXUREAT_WP_CONTENT}product/${lang}/${encodeURIComponent(id)}`, {cache: 'no-store', signal});
      if (!response.ok) throw new Error('Product unavailable');
      const record = await response.json();
      if (record.source !== id || record.lang !== lang || record.kind !== 'product' || record.product?.id !== base.id || typeof record.product.title !== 'string') throw new Error('Product identity mismatch');
      const image = safeImage(record.product.gallery?.[0] || record.product.image);
      const imageSrcset = record.product.responsiveImages?.[image]?.srcset;
      return {id, title: record.product.title, imageAlt: record.product.galleryAlts?.[0] || record.product.imageAlt || record.product.title, image, imageSrcset: typeof imageSrcset === 'string' ? imageSrcset : '', rows: overviewRows(record.product.bodySlots?.summaryHtml)};
    } catch (error) {
      if (error.name === 'AbortError') throw error;
      return {id, title: base.title, image: '', rows: null};
    }
  };
  const renderTable = entries => {
    const labels = new Map();
    // Keep shared fields together, then show all product-specific details in authored order.
    const available = entries.filter(p => p.rows);
    const fields = new Map();
    available.forEach(p => p.rows.forEach((row, key) => { if (!fields.has(key)) fields.set(key, row.label); }));
    for (const [key, label] of fields) if (available.every(p => p.rows.has(key))) labels.set(key, label);
    for (const [key, label] of fields) if (!labels.has(key)) labels.set(key, label);
    if (!labels.size) labels.set('unavailable', text('产品信息', 'Product Information'));
    const failed = text('资料暂时无法加载，请重试。', 'Information is unavailable. Please retry.');
    const empty = text('未提供', 'Not Provided');
    results.innerHTML = `<table class="lux-compare-table" style="--lux-compare-count:${entries.length}"><caption class="screen-reader-text">${text('所选产品的信息对比', 'Overview Comparison of Selected Products')}</caption><thead><tr><th scope="col" aria-label="${text('对比项目', 'Overview')}"></th>${entries.map(p => `<th scope="col"><div class="lux-compare-product-image">${p.image ? `<img width="112" height="112" src="${escape(p.image)}" ${p.imageSrcset ? `srcset="${escape(p.imageSrcset)}" sizes="(max-width: 640px) 84px, 112px"` : ''} alt="${escape(p.imageAlt || p.title)}" decoding="async" draggable="false">` : ''}<button type="button" class="lux-compare-remove" data-compare-remove="${escape(p.id)}" aria-label="${escape(text('移除：', 'Remove: ') + p.title)}"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div><strong>${escape(p.title)}</strong>${!p.rows ? `<p role="status">${failed}</p><button type="button" data-compare-retry>${text('重试', 'Retry')}</button>` : ''}</th>`).join('')}</tr></thead><tbody>${[...labels].map(([key, label]) => `<tr><th scope="row">${escape(label)}</th>${entries.map(p => { const row = p.rows?.get(key); return `<td>${escape(!p.rows ? failed : row?.value || empty)}${row?.notes.map(note => `<small>${escape(note)}</small>`).join('') || ''}</td>`; }).join('')}</tr>`).join('')}</tbody></table>`;
  };
  const refresh = async () => {
    const current = ++request;
    controller?.abort();
    controller = new AbortController();
    results.innerHTML = `<p class="lux-compare-message" role="status">${text('正在读取产品信息…', 'Loading Product Information…')}</p>`;
    results.setAttribute('aria-busy', 'true');
    try {
      await loadIndex();
      if (current !== request || !dialog.open) return;
      if (!selected.length) { results.innerHTML = `<p class="lux-compare-message">${text('请选择要对比的产品。', 'Choose Products to Compare.')}</p>`; return; }
      const entries = await Promise.all(selected.map(id => loadProduct(id, controller.signal)));
      if (current === request && dialog.open) renderTable(entries);
    } catch (error) {
      if (current === request && error.name !== 'AbortError') results.innerHTML = `<p class="lux-compare-message" role="status">${text('产品资料暂时无法加载。', 'Product Information Is Temporarily Unavailable.')} <button type="button" data-compare-retry>${text('重试', 'Retry')}</button></p>`;
    } finally { if (current === request) results.removeAttribute('aria-busy'); }
  };
  const openComparison = () => {
    if (!dialog.open) dialog.showModal();
    dialog.querySelector('.lux-compare-header').focus({preventScroll: true});
    refresh();
  };
  const change = id => {
    status.textContent = '';
    if (selected.includes(id)) selected = selected.filter(key => key !== id);
    else if (!products || !Object.hasOwn(products, id)) return;
    else if (selected.length >= 3) { status.textContent = text('最多对比 3 款，请先移除一款。', 'Compare Up to 3 Products. Remove One First.'); return; }
    else selected.push(id);
    sync();
    if (dialog.open) refresh();
  };
  document.addEventListener('click', async event => {
    if (event.target.closest('[data-compare-open]')) { event.preventDefault(); openComparison(); return; }
    const button = event.target.closest('[data-product-compare]');
    if (!button) return;
    event.preventDefault();
    button.disabled = true;
    try { await loadIndex(); change(button.dataset.productCompare); }
    catch { tray.hidden = false; status.textContent = text('产品列表暂时无法加载，请重试。', 'The Product List Is Unavailable. Please Retry.'); }
    finally { button.disabled = false; }
  });
  tray.querySelector('[data-compare-clear]').addEventListener('click', () => { selected = []; status.textContent = ''; sync(); if (dialog.open) refresh(); });
  picker.addEventListener('change', () => { if (picker.value) change(picker.value); });
  dialog.addEventListener('click', event => {
    const remove = event.target.closest('[data-compare-remove]');
    if (remove) { change(remove.dataset.compareRemove); picker.focus(); }
    else if (event.target.closest('[data-compare-retry]')) refresh();
    else if (event.target === dialog || event.target.closest('[data-compare-close]')) dialog.close();
  });
  const enableCompareDrag = scroller => {
    let drag;
    const end = event => {
      if (!drag || (event && event.pointerId !== drag.id)) return;
      const id = drag.id;
      drag = null;
      scroller.classList.remove('is-dragging');
      if (scroller.hasPointerCapture(id)) scroller.releasePointerCapture(id);
    };
    scroller.addEventListener('pointerdown', event => {
      // Touch and pen retain the browser's native scrolling and momentum.
      if (event.pointerType !== 'mouse' || !event.isPrimary || event.button !== 0 || event.target.closest('button, a, input, select')) return;
      drag = {id: event.pointerId, x: event.clientX, y: event.clientY, left: scroller.scrollLeft, active: false};
    });
    scroller.addEventListener('pointermove', event => {
      if (!drag || event.pointerId !== drag.id) return;
      const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
      if (!drag.active && Math.abs(dy) > 8 && Math.abs(dy) >= Math.abs(dx)) { drag = null; return; }
      if (!drag.active && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(dy)) {
        drag.active = true;
        scroller.setPointerCapture(event.pointerId);
        scroller.classList.add('is-dragging');
      }
      if (!drag.active) return;
      event.preventDefault();
      scroller.scrollLeft = drag.left - dx;
    }, {passive: false});
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(type => scroller.addEventListener(type, end));
    scroller.addEventListener('pointerleave', event => { if (!drag?.active) end(event); });
  };
  enableCompareDrag(dialog.querySelector('.lux-compare-scroll'));
  dialog.addEventListener('keydown', event => { if (event.key === 'Escape') event.stopPropagation(); });
  dialog.addEventListener('cancel', event => {
    const qr = dialog.querySelector('[data-share-qr]');
    if (qr && !qr.hidden) { event.preventDefault(); qr.hidden = true; }
  });
  dialog.addEventListener('close', () => {
    request++; controller?.abort();
    dialog.querySelector('[data-share-qr]').hidden = true;
  });
  window.addEventListener('hashchange', () => {
    const ids = sharedIds();
    if (ids === null) return;
    selected = ids;
    sync();
    openComparison();
  });
  const restoreSelection = () => {
    selected = storedIds();
    if (products) selected = selected.filter(id => Object.hasOwn(products, id));
    sync(false);
    if (dialog.open) refresh();
  };
  window.addEventListener('storage', event => { if (event.key === storageKey || event.key === null) restoreSelection(); });
  window.addEventListener('pageshow', event => { if (event.persisted) restoreSelection(); });
  window.addEventListener('lux:product-rendered', () => sync());
  document.addEventListener('DOMContentLoaded', () => sync(), {once: true});
  sync();
  if (sharedIds() !== null) openComparison();
})();
