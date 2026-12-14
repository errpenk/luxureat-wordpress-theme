const market = document.querySelector('.lux-home-page .lux-home-market-system');
const initHomeMarquee = (section) => {
  const set = section.querySelector('[data-marquee-set], .lux-home-testimonials-set');
  if (!set || section.dataset.marqueeReady) return;
  section.dataset.marqueeReady = 'true';
  const clone = () => {
    const copy = set.cloneNode(true);
    copy.setAttribute('aria-hidden', 'true');
    copy.querySelectorAll('a, button').forEach((item) => { item.tabIndex = -1; });
    return copy;
  };
  set.before(clone());
  set.after(clone());
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  let size = 0;
  const measure = () => {
    const next = set.getBoundingClientRect().width;
    if (!next) return;
    const offset = size ? ((section.scrollLeft - size) % size + size) % size : 0;
    size = next;
    section.scrollLeft = size + offset % size;
    if (section.matches('.lux-home-exhibitions')) {
      const card = set.querySelector('.lux-home-exhibition-card');
      if (card) document.documentElement.style.setProperty('--lux-exhibition-overlap', `${parseFloat(getComputedStyle(section).paddingTop) + card.getBoundingClientRect().height / 2}px`);
    }
  };
  new ResizeObserver(measure).observe(set);
  measure();
  const wrap = () => {
    if (size && (section.scrollLeft < size || section.scrollLeft >= size * 2)) {
      section.scrollLeft = size + ((section.scrollLeft - size) % size + size) % size;
    }
  };
  let last = 0;
  let inView = true;
  new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; last = 0; }).observe(section);
  let remainder = 0;
  let pointer = null;
  let startX = 0;
  let startY = 0;
  let lastX = 0;
  let moved = false;
  // Keep the source link still while a reader aims at it or tabs through reviews.
  let hoveringSource = false;
  let focusedSource = false;
  if (set.querySelector('.lux-home-testimonial-source')) {
    section.addEventListener('pointerover', (event) => {
      hoveringSource = event.pointerType === 'mouse' && !!event.target.closest('.lux-home-testimonial-source');
    });
    section.addEventListener('pointerout', () => { hoveringSource = false; });
    section.addEventListener('focusin', (event) => { focusedSource = event.target.matches('.lux-home-testimonial-source:focus-visible'); });
    section.addEventListener('focusout', () => { focusedSource = false; });
  }
  const tick = (now) => {
    if (inView && last && !hoveringSource && !focusedSource && !reducedMotion.matches && !document.hidden && pointer === null) {
      remainder += Math.min(now - last, 50) * .045;
      const step = Math.trunc(remainder);
      if (step) { section.scrollLeft += step; wrap(); }
      remainder -= step;
    }
    last = now;
    requestAnimationFrame(tick);
  };
  section.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'touch' || pointer !== null || !event.isPrimary || (event.pointerType === 'mouse' && event.button !== 0)) return;
    pointer = event.pointerId;
    moved = false;
    startX = lastX = event.clientX;
    startY = event.clientY;
  });
  // Own horizontal dragging so Safari inertia never races with loop recentering.
  section.addEventListener('pointermove', (event) => {
    if (event.pointerId !== pointer) return;
    if (!moved && Math.abs(event.clientY - startY) > Math.abs(event.clientX - startX)) return;
    moved ||= Math.abs(event.clientX - startX) > 5;
    if (!moved) return;
    if (!section.hasPointerCapture(event.pointerId)) section.setPointerCapture(event.pointerId);
    section.scrollLeft -= event.clientX - lastX;
    lastX = event.clientX;
    wrap();
  });
  const release = (event) => {
    if (event.pointerId !== pointer) return;
    pointer = null;
    last = 0;
    wrap();
  };
  document.addEventListener('pointerup', release);
  section.addEventListener('pointercancel', release);
  section.addEventListener('lostpointercapture', (event) => { if (event.target === section) release(event); });
  section.addEventListener('touchstart', (event) => {
    if (event.touches.length !== 1 || pointer !== null) return;
    pointer = 'touch'; moved = false;
    startX = lastX = event.touches[0].clientX; startY = event.touches[0].clientY;
  }, {passive:true});
  section.addEventListener('touchmove', (event) => {
    if (pointer !== 'touch' || event.touches.length !== 1) return;
    const touch = event.touches[0];
    if (!moved && Math.abs(touch.clientY - startY) > Math.abs(touch.clientX - startX)) return;
    moved ||= Math.abs(touch.clientX - startX) > 5;
    if (!moved) return;
    event.preventDefault();
    section.scrollLeft -= touch.clientX - lastX; lastX = touch.clientX; wrap();
  }, {passive:false});
  const endTouch = () => { if (pointer === 'touch') { pointer = null; last = 0; wrap(); } };
  section.addEventListener('touchend', endTouch, {passive:true});
  section.addEventListener('touchcancel', endTouch, {passive:true});
  document.addEventListener('visibilitychange', () => { pointer = null; last = 0; });
  section.addEventListener('click', (event) => {
    if (!moved || event.detail === 0) return;
    event.preventDefault();
    event.stopPropagation();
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
