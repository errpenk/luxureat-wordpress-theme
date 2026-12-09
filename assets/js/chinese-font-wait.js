(() => {
  if (!document.fonts?.load) return;
  const root = document.documentElement;
  const release = () => root.classList.remove('lux-font-pending');
  root.classList.add('lux-font-pending');
  // Only the first heading waits, and never for more than a quarter of a second.
  const timer = setTimeout(release, 250);
  try {
    Promise.all(__LUXUREAT_FONT_REQUESTS__.map(([font, text]) => document.fonts.load(font, text)))
      .then(() => { clearTimeout(timer); release(); }, release);
  } catch { release(); }
})();
