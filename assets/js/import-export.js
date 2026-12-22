(() => {
  const reducedMotion = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const touchMode = matchMedia("(hover: none), (pointer: coarse)");
  const deferredBackgrounds = document.querySelectorAll([
    "#import-into-china .lux-ms-process article",
    ".lux-flip-orbit-front",
    "#sourcing-export .lux-ms-card",
    "#brand-digital .lux-ms-card",
    "#business-development .lux-ms-card",
  ].join(","));
  const serviceLinks = [...document.querySelectorAll(".lux-service-group > a")];
  const revealBackground = (element) => element.classList.add("is-media-ready");
  if ("IntersectionObserver" in window) {
    const observeBackgrounds = (elements, ahead) => {
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          revealBackground(entry.target);
          observer.unobserve(entry.target);
        });
      }, { rootMargin: `420px 0px ${ahead}px` });
      elements.forEach((element) => observer.observe(element));
    };
    // Keep the initial card requests small, then warm deeper sections before their reveal.
    const phone = typeof luxPhoneLookahead !== "undefined" && luxPhoneLookahead;
    const saveData = navigator.connection?.saveData;
    observeBackgrounds(serviceLinks, phone ? 1200 : 420);
    observeBackgrounds(deferredBackgrounds, saveData ? 420 : phone ? 2400 : 1200);
  } else {
    serviceLinks.forEach(revealBackground);
    deferredBackgrounds.forEach(revealBackground);
  }
  const tapCards = [...document.querySelectorAll(".lux-import-export-page .lux-ms-card, #import-into-china .lux-ms-process article")]
    .filter((card) => !card.closest("#sourcing-export, #brand-digital"));
  tapCards.forEach((card) => {
    card.tabIndex = 0;
    card.addEventListener("click", () => {
      if (!touchMode.matches) return;
      tapCards.forEach((item) => item !== card && item.classList.remove("is-tapped"));
      card.classList.toggle("is-tapped");
    });
  });
  const expandableServiceLinks = touchMode.matches && !matchMedia("(max-width: 640px)").matches;
  if (expandableServiceLinks) serviceLinks.forEach((link) => link.addEventListener("click", (event) => {
    if (link.classList.contains("is-tapped")) return;
    event.preventDefault();
    serviceLinks.forEach((item) => item.classList.remove("is-tapped"));
    link.classList.add("is-tapped");
  }));
  if (expandableServiceLinks && "IntersectionObserver" in window) {
    const visibleServiceLinks = new Map();
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => entry.isIntersecting
        ? visibleServiceLinks.set(entry.target, entry.intersectionRatio)
        : visibleServiceLinks.delete(entry.target));
      const active = [...visibleServiceLinks].sort((a, b) => b[1] - a[1])[0]?.[0];
      serviceLinks.forEach((link) => link.classList.toggle("is-tapped", link === active));
    }, { threshold: [.45, .7], rootMargin: "-18% 0px -18%" });
    serviceLinks.forEach((link) => observer.observe(link));
  }
  document.querySelectorAll(".lux-service-media").forEach((media) => {
    media.tabIndex = 0;
    media.addEventListener("click", () => touchMode.matches && media.classList.toggle("is-tapped"));
  });
  if (("IntersectionObserver" in window) && !reducedMotion) document.querySelectorAll("#sourcing-export .lux-ms-card-grid, #brand-digital .lux-ms-card-grid").forEach((group) => {
    const cards = [...group.querySelectorAll(".lux-ms-card")];
    let autoRevealed = false;
    let timers = [];
    const reset = () => {
      timers.forEach(clearTimeout);
      timers = [];
      cards.forEach((card) => card.classList.remove("is-auto-revealed"));
    };

    const revealObserver = new IntersectionObserver(([entry]) => {
      reset();
      if (!entry.isIntersecting || autoRevealed) return;
      autoRevealed = true;
      cards.forEach((card, index) => {
        timers.push(setTimeout(() => card.classList.add("is-auto-revealed"), index * 140));
        timers.push(setTimeout(() => card.classList.remove("is-auto-revealed"), 1050 + index * 140));
      });
    }, { threshold: .22 });
    revealObserver.observe(group);
    addEventListener("pageshow", (event) => {
      if (!event.persisted) return;
      autoRevealed = false;
      reset();
      revealObserver.unobserve(group);
      revealObserver.observe(group);
    });
  });

  document.querySelectorAll(".lux-flip-orbit").forEach((button) => {
    button.setAttribute("aria-pressed", "false");
    button.addEventListener("click", () => {
      const flipped = button.classList.toggle("is-flipped");
      button.setAttribute("aria-pressed", String(flipped));
    });
  });

  const catalogueReaders = [...document.querySelectorAll(".lux-catalogue-reader")];
  const loadCatalogueFrame = (reader) => {
    const frame = reader.querySelector("iframe");
    if (!frame?.dataset.src) return;
    frame.loading = "eager";
    frame.addEventListener("load", () => {
      reader.classList.add("is-ready");
      reader.classList.remove("is-loading");
      reader.setAttribute("aria-busy", "false");
    }, { once: true });
    frame.src = frame.dataset.src;
    delete frame.dataset.src;
  };
  const warmedCatalogues = new Set();
  const warmCatalogue = (reader) => {
    const frame = reader.querySelector("iframe");
    const source = frame?.dataset.src || frame?.getAttribute("src");
    if (!source) return;
    const url = new URL(source, location.href);
    url.hash = "";
    if (url.origin !== location.origin || warmedCatalogues.has(url.href)) return;
    warmedCatalogues.add(url.href);
    if (!touchMode.matches) {
      // Warm the actual viewer so clicking does not start a second PDF load.
      loadCatalogueFrame(reader);
      return;
    }
    fetch(url.href, { priority: "low", cache: "force-cache" }).then((response) => {
      if (!response.ok) throw new Error("PDF prefetch unavailable");
      return response.arrayBuffer();
    }).catch(() => warmedCatalogues.delete(url.href));
  };
  if ("IntersectionObserver" in window && !navigator.connection?.saveData) {
    // A scroll through the catalogues should not queue every PDF ahead of the next images.
    const pending = new Map();
    const warmObserver = new IntersectionObserver((entries) => {
      entries.forEach(({ target, intersectionRatio }) => {
        clearTimeout(pending.get(target));
        pending.delete(target);
        if (intersectionRatio < .25) return;
        pending.set(target, setTimeout(() => {
          pending.delete(target);
          warmObserver.unobserve(target);
          warmCatalogue(target);
        }, 1200));
      });
    }, { threshold: .25 });
    catalogueReaders.forEach((reader) => warmObserver.observe(reader));
  }
  catalogueReaders.forEach((reader) => {
    if (!touchMode.matches) reader.addEventListener("pointermove", () => warmCatalogue(reader), { once: true });
    reader.addEventListener("focusin", () => warmCatalogue(reader), { once: true });
  });
  const activateCatalogueReader = (reader) => {
    const toggle = reader.querySelector("[data-catalogue-toggle]");
    const frame = reader.querySelector("iframe");
    const pdfUrl = frame?.dataset.src || frame?.src;
    if (touchMode.matches && pdfUrl) {
      window.open(pdfUrl, "_blank", "noopener");
      return;
    }
    if (!reader.classList.contains("is-ready")) {
      reader.classList.add("is-loading");
      reader.setAttribute("aria-busy", "true");
    }
    loadCatalogueFrame(reader);
    reader.classList.add("is-active");
    if (frame) frame.tabIndex = 0;
    toggle?.setAttribute("aria-pressed", "true");
  };
  catalogueReaders.forEach((reader) => {
    const toggle = reader.querySelector("[data-catalogue-toggle]");
    toggle?.addEventListener("click", () => activateCatalogueReader(reader));
  });
  if (touchMode.matches && "IntersectionObserver" in window) {
    const catalogueObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => entry.target.classList.toggle("is-prompt-visible", entry.isIntersecting));
    }, { threshold: .4, rootMargin: "-12% 0px" });
    catalogueReaders.forEach((reader) => catalogueObserver.observe(reader));
  }

  const orbitGroup = document.querySelector(".lux-market-entry-orbits");
  if (orbitGroup && ("IntersectionObserver" in window) && !reducedMotion) {
    const orbits = [...orbitGroup.querySelectorAll(".lux-flip-orbit")];
    let orbitTimers = [];
    const resetOrbits = () => {
      orbitTimers.forEach(clearTimeout);
      orbitTimers = [];
      orbits.forEach((orbit) => orbit.classList.remove("is-auto-flipped"));
    };
    new IntersectionObserver(([entry]) => {
      resetOrbits();
      if (!entry.isIntersecting) return;
      orbits.forEach((orbit, index) => {
        orbitTimers.push(setTimeout(() => orbit.classList.add("is-auto-flipped"), 120 + index * 180));
        orbitTimers.push(setTimeout(() => orbit.classList.remove("is-auto-flipped"), 820 + index * 180));
      });
    }, { threshold: .5 }).observe(orbitGroup);
  }

  const faq = document.querySelector("#faq");
  const faqVisual = faq?.querySelector(".lux-faq-scroll-visual img");
  if (faqVisual && !reducedMotion) {
    let queued = false;
    const updateFaqVisual = () => {
      const rect = faq.getBoundingClientRect();
      const travel = rect.height + innerHeight;
      const progress = Math.max(0, Math.min(1, (innerHeight - rect.top) / travel));
      const overflow = Math.max(0, faqVisual.offsetHeight - faqVisual.parentElement.clientHeight);
      faqVisual.style.setProperty("--faq-image-shift", `${-overflow * progress}px`);
      queued = false;
    };
    const requestFaqVisualUpdate = () => {
      if (queued) return;
      queued = true;
      requestAnimationFrame(updateFaqVisual);
    };
    addEventListener("scroll", requestFaqVisualUpdate, { passive: true });
    addEventListener("resize", requestFaqVisualUpdate);
    updateFaqVisual();
  }

  const input = faq?.querySelector("[data-faq-search]");
  const clear = faq?.querySelector("[data-faq-clear]");
  const popular = faq?.querySelector("[data-faq-popular]");
  const suggestion = faq?.querySelector("[data-faq-suggestion]");
  const suggestionButton = faq?.querySelector("[data-faq-suggestion-button]");
  const status = faq?.querySelector("[data-faq-status]");
  const details = [...(faq?.querySelectorAll(".lux-ms-faq details") || [])];
  if (!input || !clear || !popular || !suggestion || !suggestionButton || !status || !details.length) return;

  const isZh = document.documentElement.lang.startsWith("zh");
  const normalize = (value) => value.normalize("NFKC").toLocaleLowerCase().replace(/\s+/g, " ").trim();
  const units = (value) => {
    const text = normalize(value);
    return /[\u3400-\u9fff]/u.test(text)
      ? [...text].filter((character) => /[\p{L}\p{N}]/u.test(character))
      : text.split(/[^\p{L}\p{N}]+/u).filter(Boolean);
  };
  const similarity = (query, question) => {
    const queryUnits = new Set(units(query));
    const questionUnits = new Set(units(question));
    const overlap = [...queryUnits].filter((unit) => questionUnits.has(unit)).length;
    return queryUnits.size ? (2 * overlap) / (queryUnits.size + questionUnits.size) : 0;
  };
  const question = (detail) => detail.querySelector("summary")?.textContent.trim() || "";
  // When the list shrinks, keep the sticky field still and put the first
  // match below it, even if the visitor was reading well down the list.
  const tools = input.closest(".lux-faq-tools");
  const content = tools?.closest(".lux-faq-content");
  const alignMobileResults = () => {
    if (!content || !matchMedia("(max-width: 900px)").matches) return;
    const offset = content.getBoundingClientRect().top - tools.getBoundingClientRect().top;
    if (offset < -1) window.scrollBy({ top: offset, behavior: "instant" });
  };
  const showOne = (detail) => {
    alignMobileResults();
    details.forEach((item) => {
      item.hidden = item !== detail;
      item.open = item === detail;
    });
    suggestion.hidden = true;
    clear.hidden = false;
    status.textContent = isZh ? "已显示推荐问题" : "Showing the recommended question";
  };
  const search = () => {
    alignMobileResults();
    const query = normalize(input.value);
    clear.hidden = !query;
    suggestion.hidden = true;
    details.forEach((detail) => { detail.open = false; });
    if (!query) {
      details.forEach((detail) => { detail.hidden = false; });
      status.textContent = "";
      return;
    }
    const matches = details.filter((detail) => normalize(detail.textContent).includes(query));
    details.forEach((detail) => { detail.hidden = !matches.includes(detail); });
    if (matches.length) {
      status.textContent = isZh ? `找到 ${matches.length} 个相关问题` : `${matches.length} related question${matches.length === 1 ? "" : "s"} found`;
      return;
    }
    const nearest = details.reduce((best, detail) => similarity(query, question(detail)) > similarity(query, question(best)) ? detail : best, details[0]);
    suggestionButton.textContent = question(nearest);
    suggestionButton.onclick = () => showOne(nearest);
    suggestion.hidden = false;
    status.textContent = isZh ? "没有直接匹配，已推荐最接近的问题" : "No direct match; the closest question is suggested";
  };

  details.slice(0, 3).forEach((detail) => {
    const button = document.createElement("button");
    button.type = "button";
    button.textContent = question(detail);
    button.addEventListener("click", () => {
      input.value = question(detail);
      showOne(detail);
    });
    popular.append(button);
  });
  input.addEventListener("input", search);
  clear.addEventListener("click", () => {
    input.value = "";
    search();
    input.focus();
  });
})();
