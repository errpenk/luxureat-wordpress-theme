(() => {
  const links = document.querySelector('template[data-lux-product-font-links]');
  const faces = document.querySelector('style[data-lux-product-font-faces]');
  const enable = resources => {
    faces.removeAttribute('media');
    links.replaceWith(resources);
  };
  if (typeof window.luxAfterProductHero === 'function') {
    // At hero completion the page can request matching glyphs directly.
    // Late preloads can duplicate those requests on a cold phone visit.
    window.luxAfterProductHero(() => enable(links.content.querySelector('link[rel="stylesheet"]')));
  } else {
    enable(links.content);
  }
})();
