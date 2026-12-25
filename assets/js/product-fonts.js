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
    window.luxAfterProductHero(() => {
      // Changing print to all after load can trigger a second fetch in WebKit.
      const sheet = links.content.querySelector('link[rel="stylesheet"]');
      sheet.removeAttribute('onload');
      sheet.media = 'all';
      enable(sheet);
    });
  } else {
    enable(links.content);
  }
})();
