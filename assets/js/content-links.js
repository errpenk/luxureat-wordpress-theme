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
document.addEventListener('click', (event) => {
  const link = event.target.closest('a[href]');
  if (event.defaultPrevented || !link || event.button > 0) return;
  const href = luxArticleReaderHref(link.href);
  if (!href) return;
  if (link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) { link.href = href; return; }
  event.preventDefault();
  location.assign(href);
});
