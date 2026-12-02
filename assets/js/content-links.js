// Editorial links share one treatment; navigation and purchase controls keep their own UI.
const luxEditorialLinkSelector = 'p a[href], li a[href], blockquote a[href], .lux-cms-prose a[href], .lux-reader-copy a[href], .lux-reader-article-links a[href], .lux-recipe-product-link[href], .lux-product-downloads a[href]';
const styleLuxEditorialLinks = (root = document) => {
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
    link.appendChild(arrow);
  });
};
styleLuxEditorialLinks();
new MutationObserver((records) => records.forEach(({addedNodes}) => addedNodes.forEach((node) => {
  if (node instanceof Element) styleLuxEditorialLinks(node);
}))).observe(document.body, {childList:true, subtree:true});
