const market = document.querySelector('.lux-home-page .lux-home-market-system');
const initHomeMarquee = (section) => {
  const set = section.querySelector('[data-marquee-set], .lux-home-testimonials-set');
  if (!set || section.dataset.marqueeReady) return;
  section.dataset.marqueeReady = 'true';
  if (section.matches('.lux-home-exhibitions')) {
    const updateBackground = () => {
      const card = set.querySelector('.lux-home-exhibition-card');
      if (card) document.documentElement.style.setProperty('--lux-exhibition-overlap', `${parseFloat(getComputedStyle(section).paddingTop) + card.getBoundingClientRect().height / 2}px`);
    };
    new ResizeObserver(updateBackground).observe(set);
    updateBackground();
  }
  const clone = () => {
    const copy = set.cloneNode(true);
    copy.setAttribute('aria-hidden', 'true');
    copy.querySelectorAll('a, button').forEach((item) => { item.tabIndex = -1; });
    copy.querySelectorAll('img').forEach((item) => { item.loading = 'eager'; });
    return copy;
  };
  set.before(clone());
  set.after(clone());
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const width = () => set.getBoundingClientRect().width;
  const wrap = () => {
    const size = width();
    if (!size) return;
    if (section.scrollLeft < size) section.scrollLeft += size;
    else if (section.scrollLeft >= size * 2) section.scrollLeft -= size;
  };
  section.scrollLeft = width();
  let last = 0;
  let remainder = 0;
  let dragging = false;
  let startX = 0;
  let lastX = 0;
  let moved = false;
  let touching = false;
  const tick = (now) => {
    if (last && !reducedMotion.matches && !document.hidden && !dragging) {
      remainder += Math.min(now - last, 50) * .045;
      const step = Math.trunc(remainder);
      section.scrollLeft += step;
      remainder -= step;
    }
    wrap();
    last = now;
    requestAnimationFrame(tick);
  };
  section.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'mouse' && event.button !== 0) return;
    dragging = true;
    moved = false;
    startX = lastX = event.clientX;
  });
  section.addEventListener('pointermove', (event) => {
    if (!dragging) return;
    const distance = event.clientX - lastX;
    moved ||= Math.abs(event.clientX - startX) > 5;
    if (moved && !touching) section.setPointerCapture(event.pointerId);
    if (!touching) section.scrollLeft -= distance;
    lastX = event.clientX;
    wrap();
  });
  section.addEventListener('touchstart', () => { touching = dragging = true; moved = false; }, { passive: true });
  const endTouch = () => { touching = dragging = false; last = 0; wrap(); };
  section.addEventListener('touchend', endTouch, { passive: true });
  section.addEventListener('touchcancel', endTouch, { passive: true });
  document.addEventListener('pointerup', () => { if (!touching) dragging = false; });
  section.addEventListener('pointercancel', () => { if (!touching) dragging = false; });
  section.addEventListener('lostpointercapture', () => { if (!touching) dragging = false; });
  document.addEventListener('visibilitychange', () => { touching = dragging = false; last = 0; });
  section.addEventListener('click', (event) => {
    if (!moved) return;
    event.preventDefault();
    moved = false;
  }, true);
  requestAnimationFrame(tick);
};
document.querySelectorAll('.lux-home-testimonials, .lux-home-exhibitions').forEach(initHomeMarquee);
document.addEventListener('lux:exhibitions-ready', (event) => initHomeMarquee(event.target));
if (market) {
  const slides = [...market.querySelectorAll('.lux-market-slide')];
  const controls = [...market.querySelectorAll('[data-market-slide-to]')];
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  let active = 0;
  let timer;
  let inView = false;

  const show = (index) => {
    active = (index + slides.length) % slides.length;
    slides.forEach((slide, slideIndex) => slide.classList.toggle('is-active', slideIndex === active));
    controls.forEach((control) => control.setAttribute('aria-pressed', String(Number(control.dataset.marketSlideTo) === active)));
  };
  const stop = () => { clearInterval(timer); timer = undefined; };
  const start = () => {
    stop();
    if (slides.length < 2 || !inView || document.hidden || reducedMotion.matches) return;
    timer = setInterval(() => show(active + 1), 5500);
  };

  controls.forEach((control) => {
    const activate = () => {
      show(Number(control.dataset.marketSlideTo));
      start();
    };
    control.addEventListener('click', activate);
    if (control.tagName !== 'BUTTON') control.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      activate();
    });
  });
  document.addEventListener('visibilitychange', start);
  reducedMotion.addEventListener?.('change', start);
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
      inView = entry.isIntersecting;
      start();
    }, { threshold: .2 }).observe(market);
  } else {
    inView = true;
    start();
  }
}

const advantageCards = [...document.querySelectorAll('.lux-home-page [data-advantage-flip]')];
const flipTimers = new WeakMap();
const flip = (card, delay = 80) => {
  clearTimeout(flipTimers.get(card));
  card.classList.remove('is-flipped');
  card.setAttribute('aria-pressed', 'false');
  const timer = setTimeout(() => {
    card.classList.add('is-flipped');
    card.setAttribute('aria-pressed', 'true');
  }, delay);
  flipTimers.set(card, timer);
};
const reset = (card) => {
  clearTimeout(flipTimers.get(card));
  card.classList.remove('is-flipped');
  card.setAttribute('aria-pressed', 'false');
};

advantageCards.forEach((card) => {
  card.addEventListener('pointerenter', (event) => { if (event.pointerType === 'mouse') reset(card); });
  card.addEventListener('pointerleave', (event) => { if (event.pointerType === 'mouse') flip(card); });
  card.addEventListener('focus', () => reset(card));
  card.addEventListener('blur', () => flip(card));
  card.addEventListener('click', () => card.classList.contains('is-flipped') ? reset(card) : flip(card));
});
if ('IntersectionObserver' in window) {
  const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
    if (entry.isIntersecting && !entry.target.matches(':hover, :focus-visible')) {
      flip(entry.target, 260 + advantageCards.indexOf(entry.target) * 130);
    } else if (!entry.isIntersecting) reset(entry.target);
  }), { threshold: .5 });
  advantageCards.forEach((card) => observer.observe(card));
} else {
  advantageCards.forEach(flip);
}
