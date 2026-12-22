(function () {
  const carousel = document.querySelector("[data-latest-event] .lux-latest-event-carousel");
  if (!carousel) return;
  const track = carousel.querySelector(".lux-latest-event-track");
  const slides = [...track.children];
  if (slides.length < 2) return;
  const counter = carousel.querySelector(".lux-event-carousel-controls b");
  const thumbnails = [...carousel.querySelectorAll("[data-event-carousel-index]")];
  const reduceMotion = matchMedia("(prefers-reduced-motion: reduce)").matches;
  let index = 0;
  let timer;
  const show = (next) => {
    index = (next + slides.length) % slides.length;
    track.style.transform = `translateX(-${index * 100}%)`;
    slides.forEach((slide, slideIndex) => {
      slide.inert = slideIndex !== index;
      slide.setAttribute("aria-hidden", slideIndex === index ? "false" : "true");
    });
    thumbnails.forEach((thumbnail, thumbnailIndex) => {
      const active = thumbnailIndex === index;
      thumbnail.classList.toggle("is-active", active);
      thumbnail.setAttribute("aria-selected", String(active));
      thumbnail.tabIndex = active ? 0 : -1;
    });
    counter.textContent = index + 1;
  };
  const stop = () => clearInterval(timer);
  const start = () => {
    stop();
    if (!reduceMotion && !document.hidden && !matchMedia("(max-width: 767px)").matches) timer = setInterval(() => show(index + 1), 2500);
  };
  carousel.addEventListener("click", (event) => {
    const thumbnail = event.target.closest("[data-event-carousel-index]");
    if (thumbnail) {
      show(Number(thumbnail.dataset.eventCarouselIndex));
      start();
      return;
    }
    const button = event.target.closest("[data-event-carousel-step]");
    if (!button) return;
    show(index + Number(button.dataset.eventCarouselStep));
    start();
  });
  carousel.addEventListener("mouseenter", stop);
  carousel.addEventListener("mouseleave", start);
  carousel.addEventListener("focusin", stop);
  carousel.addEventListener("focusout", (event) => {
    if (!carousel.contains(event.relatedTarget)) start();
  });
  document.addEventListener("visibilitychange", start);
  show(0);
  start();
})();
