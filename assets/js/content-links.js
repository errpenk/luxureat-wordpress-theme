// Editorial links share one treatment; navigation and purchase controls keep their own UI.
const luxEditorialLinkSelector = 'p a[href], li a[href], blockquote a[href], .lux-cms-prose a[href], .lux-brand-news-source[href], .lux-brand-news-copy a[href], .lux-reader-copy a[href], .lux-reader-article-links a[href], .lux-recipe-product-link[href], .lux-product-downloads a[href]';
const styleLuxEditorialLinks = (root = document) => {
  const referenceParagraphs = '.lux-brand-news-copy p, .lux-reader-copy p, .lux-cms-prose p, .lux-event-reader-copy p';
  [...(root.matches?.(referenceParagraphs) ? [root] : []), ...root.querySelectorAll(referenceParagraphs)].forEach((paragraph) => {
    paragraph.classList.toggle('lux-further-reading', /^(?:延伸阅读|Further reading)\s*[:：]/i.test(paragraph.textContent.trim()));
  });
  const links = [...(root.matches?.(luxEditorialLinkSelector) ? [root] : []), ...root.querySelectorAll(luxEditorialLinkSelector)];
  links.forEach((link) => {
    if (link.classList.contains('lux-content-link') || link.closest('#wpadminbar, footer, .lux-header, .lux-footer, .lux-product-purchase, .lux-home-process-card-link, .lux-academy-card, .lux-product-recent-card, .lux-home-core-brand-nav') || link.querySelector('img, picture, video, figure') || !/^https?:$/.test(link.protocol)) return;
    if (link.closest('nav') && !link.closest('.lux-reader-article-links, .lux-product-downloads')) return;
    link.classList.add('lux-content-link');
    link.querySelectorAll('svg').forEach((icon) => icon.remove());
    for (const text of link.childNodes) if (text.nodeType === 3) text.textContent = text.textContent.replace(/\s*↗\s*$/, '');
    const arrow = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    arrow.setAttribute('class', 'lux-lucide lux-content-link-arrow');
    arrow.setAttribute('viewBox', '0 0 24 24');
    arrow.setAttribute('aria-hidden', 'true');
    arrow.innerHTML = '<path d="M7 17 17 7M7 7h10v10"/>';
    const text = [...link.childNodes].reverse().find(node => node.nodeType === 3 && node.textContent.trim());
    const ending = text?.textContent.match(/([A-Za-z0-9][A-Za-z0-9?!.:’'‑-]*|[^\s])\s*$/u);
    if (ending) {
      const tail = document.createElement('span');
      tail.className = 'lux-content-link-end';
      tail.textContent = ending[0];
      text.textContent = text.textContent.slice(0, ending.index);
      tail.appendChild(arrow);
      link.appendChild(tail);
    } else link.appendChild(arrow);
  });
};
styleLuxEditorialLinks();
new MutationObserver((records) => records.forEach(({addedNodes}) => addedNodes.forEach((node) => {
  if (node instanceof Element) styleLuxEditorialLinks(node);
}))).observe(document.body, {childList:true, subtree:true});

// Keep indexable article URLs in markup; ordinary clicks arrive at their reading dialog.
const luxArticleReaderHref = (href) => {
  const url = new URL(href, location.href);
  if (url.origin !== location.origin) return null;
  const match = url.pathname.match(/^\/(en\/)?(blog|recipe|news)\/([a-z0-9-]+)\/?$/);
  if (!match) return null;
  const [, english, kind, slug] = match;
  const prefix = english ? '/en' : '';
  const lang = english ? 'en' : 'zh';
  if (kind === 'blog' && slug === 'tartare') return `${prefix}/blog/#tartare`;
  return kind === 'news' ? `${prefix}/brand/#news-${slug}` : `${prefix}/${kind}/#reader-${lang}-${kind === 'blog' ? 'academy' : 'recipe'}-${slug}`;
};
// Carry the source through a real document navigation. Once claimed, it belongs
// to this history entry (including reload/Forward), not to a tab-wide URL stack.
(() => {
  const transferKey = 'luxureat.link-arrival';
  const documentUrl = (url) => url.origin + url.pathname.replace(/\/$/, '') + url.search;
  const panelFor = (url) => {
    if (/^\/(?:en\/)?product\/[^/]+\/?$/.test(url.pathname) || /^#product-(?:zh|en)-/.test(url.hash) || url.searchParams.has('product')) return 'product';
    if (/^#(?:reader|news)-/.test(url.hash) || url.searchParams.has('article') || url.searchParams.has('recipe')) return 'reader';
    if (url.hash.startsWith('#event-') && !/\/gallery\/$/.test(url.pathname)) return 'reader';
    return '';
  };
  let arrival = history.state?.luxLinkArrival;
  try {
    const pending = JSON.parse(sessionStorage.getItem(transferKey));
    sessionStorage.removeItem(transferKey);
    const target = pending && new URL(pending.to);
    const from = window.navigation?.activation?.from;
    if (target && documentUrl(target) === documentUrl(location) && target.hash === location.hash &&
        ((from?.key && from.key === pending.sourceKey) || new URL(pending.from).origin === location.origin &&
          (!document.referrer || document.referrer === location.origin + '/' || documentUrl(new URL(pending.from)) === documentUrl(new URL(document.referrer))))) {
      arrival = { ...pending, to: location.href };
      history.replaceState({ ...history.state, luxLinkArrival: arrival }, '');
    }
  } catch { /* Native links also work without session storage. */ }

  let readerTrigger;
  const anchorPosition = (scope, link) => {
    if (!link || !scope.contains(link)) return {};
    if (link.dataset.readerRelated) {
      const related = link.dataset.readerRelated;
      const peers = [...scope.querySelectorAll('[data-reader-related]')].filter(node => node.dataset.readerRelated === related);
      return { related, occurrence: peers.indexOf(link), offset: link.getBoundingClientRect().top };
    }
    const peers = [...scope.querySelectorAll('a[href]')].filter(a => a.href === link.href);
    return { link: link.href, occurrence: peers.indexOf(link), offset: link.getBoundingClientRect().top };
  };
  window.luxReaderPosition = panel => ({ top: panel.scrollTop, ...anchorPosition(panel, readerTrigger) });

  // Images and web fonts can move the tapped link after the WordPress body mounts.
  // Keep that link at its previous viewport offset until the reader interacts again.
  let stopAligning;
  const alignAnchor = (scope, saved) => {
    stopAligning?.();
    if (!saved.link && !saved.related) return;
    const link = saved.related
      ? [...scope.querySelectorAll('[data-reader-related]')].filter(node => node.dataset.readerRelated === saved.related)[saved.occurrence]
      : [...scope.querySelectorAll('a[href]')].filter(a => a.href === saved.link)[saved.occurrence];
    if (!link) return;
    const url = location.href;
    const controller = new AbortController();
    const align = () => {
      if (controller.signal.aborted) return;
      if (!link.isConnected || location.href !== url) { stop(); return; }
      if (!link.getClientRects().length) return;
      const delta = link.getBoundingClientRect().top - saved.offset;
      if (Math.abs(delta) > 0.5) (scope === document ? window : scope).scrollBy({ top: delta, behavior: 'instant' });
    };
    const observer = new ResizeObserver(align);
    // History restoration and text wrapping can move a link without resizing the page.
    // Recheck the offset briefly, but yield immediately to any new reading input.
    const rechecks = [150, 500].map(delay => setTimeout(align, delay));
    const stop = () => {
      observer.disconnect();
      controller.abort();
      clearTimeout(timer);
      rechecks.forEach(id => clearTimeout(id));
    };
    const timer = setTimeout(stop, 8000);
    stopAligning = stop;
    for (const type of ['pointerdown', 'touchstart', 'wheel', 'keydown', 'pagehide']) {
      window.addEventListener(type, stop, { capture: true, passive: true, signal: controller.signal });
    }
    observer.observe(scope === document ? document.body : scope.firstElementChild || scope);
    scope.addEventListener('load', align, { capture: true, signal: controller.signal });
    document.fonts?.ready.then(align);
    align();
    requestAnimationFrame(align);
  };
  window.luxRestoreReaderPosition = (panel, saved) => {
    panel.scrollTo({ top: saved.top, behavior: 'instant' });
    alignAnchor(panel, saved);
  };

  let departing;
  document.addEventListener('click', (event) => {
    // Product links in the guide's shadow root need the same return path as cards.
    const targetNode = event.target.id === 'purchase-tab' ? event.composedPath()[0] : event.target;
    const link = targetNode.closest?.('a[href]');
    // Related article cards are buttons. Save their visual offset before
    // the reader replaces the previous article with its loading state.
    readerTrigger = event.target.closest?.('[data-reader-related]') || link;
    if (!link || link.hasAttribute('data-product-category') || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
        (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    if (link.closest('[data-product-page-dismiss], #wpadminbar, [data-reader-open], [data-product-open], [data-event-open], [data-news-open]')) return;
    const url = new URL(link.href);
    if (url.origin !== location.origin ||
        /\/(?:wp-(?:admin|content|includes|json)|feed)(?:\/|$)|\/[^/]+\.[a-z0-9]+$/i.test(url.pathname)) return;

    const readerHref = luxArticleReaderHref(url.href);
    const isArticle = readerHref && !readerHref.endsWith('#tartare');
    let target = isArticle && !url.search && !url.hash ? new URL(readerHref, location.href) : url;
    const panel = link.closest('.lux-reader-body, .lux-product-body');
    if (documentUrl(target) === documentUrl(location)) {
      if (panelFor(target) === 'reader' && window.luxOpenTextFragment?.(target.hash, Boolean(panel?.classList.contains('lux-reader-body')))) {
        event.preventDefault();
        return;
      }
      if (!isArticle || documentUrl(url) === documentUrl(location)) return;
      target = url;
    }
    const destinationPanel = isArticle ? 'reader' : panelFor(target);
    const inContent = link.closest('main, [role="main"], .lux-cms-prose, .lux-reader-copy, .lux-brand-news-copy');
    const navigation = link.closest('nav, [role="navigation"], .lux-header, .lux-footer, #wpadminbar, [role="menu"]');
    const readingLink = Boolean(panel || (inContent && !navigation && url.pathname !== location.pathname));
    if (!destinationPanel && !readingLink) return;
    const scope = panel || document;
    const saved = {
      url: location.href, windowY: scrollY, top: panel?.scrollTop || 0,
      panel: panel?.classList.contains('lux-product-body') ? 'product' : panel ? 'reader' : '',
      ...anchorPosition(scope, link),
    };
    departing = {
      from: location.href, to: target.href, panel: destinationPanel, fromReader: Boolean(panel),
      readingLink, depth: readingLink ? Number(panel?.dataset.linkDepth || 0) + 1 : 0,
      sourceKey: window.navigation?.currentEntry?.key,
    };
    history.replaceState({ ...history.state, luxLinkScroll: saved }, '');
    event.preventDefault();
    location.assign(target.href);
  }, true);
  addEventListener('pagehide', () => {
    if (!departing) return;
    try { sessionStorage.setItem(transferKey, JSON.stringify(departing)); } catch {}
    departing = null;
  });

  // Older open articles may have recorded the canonical product as an ordinary page.
  if (arrival && document.querySelector('[data-product-page-reader]')) arrival.panel = 'product';
  window.luxUpdateReaderBack = (body, button, kind, localSteps = 0) => {
    const source = arrival?.panel === kind ? arrival : null;
    // Entries created by older themes only know that one reader link was followed.
    const depth = (source?.depth ?? Number(Boolean(source?.fromReader))) + localSteps;
    body.dataset.linkDepth = String(depth);
    button.hidden = depth < 1 || !(localSteps || source?.fromReader);
  };
  let closing = false;
  window.luxCloseLinkedPage = (panel = '') => {
    if (!arrival || (panel && arrival.panel !== panel)) return false;
    const original = new URL(arrival.to);
    if (documentUrl(original) !== documentUrl(location)) return false;
    if (closing) return true;
    closing = true;
    const nav = window.navigation;
    if (arrival.sourceKey && nav?.entries().some(entry => entry.key === arrival.sourceKey)) {
      nav.traverseTo(arrival.sourceKey).committed.catch(() => { closing = false; });
    } else history.back();
    return true;
  };

  const pageContent = document.querySelector('main, [role="main"]') || document.querySelector('body > section');
  if (arrival?.readingLink && !arrival.panel && pageContent && !document.querySelector('[data-text-entry], [data-product-page-reader]')) {
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'lux-content-dismiss';
    close.textContent = document.documentElement.lang.startsWith('zh') ? '关闭' : 'Close';
    close.addEventListener('click', () => window.luxCloseLinkedPage());
    pageContent.prepend(close);
  }

  let restore;
  window.luxRestoreLinkPosition = (panel) => {
    if (!restore || restore.url !== location.href) return;
    if (restore.panel && !panel?.classList.contains('lux-' + restore.panel + '-body')) return;
    const saved = restore;
    restore = null;
    const scope = panel || document;
    window.scrollTo({ top: saved.windowY, behavior: 'instant' });
    if (panel) window.luxRestoreReaderPosition(panel, saved);
    else alignAnchor(scope, saved);
  };
  addEventListener('pageshow', (event) => {
    closing = false;
    if (!event.persisted && performance.getEntriesByType('navigation')[0]?.type !== 'back_forward') return;
    restore = history.state?.luxLinkScroll;
    if (!restore) return;
    requestAnimationFrame(() => {
      if (!restore) return;
      const panel = restore.panel && document.querySelector('.lux-' + restore.panel + '-body');
      if (panel && (!panel.clientHeight || panel.querySelector('.lux-reader-loading'))) return;
      window.luxRestoreLinkPosition(panel || null);
    });
  });
})();
