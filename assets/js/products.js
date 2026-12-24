const luxEscapeProductHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
  "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
}[char]));



window.luxResponsiveData?.(window.LUXUREAT_PRODUCT_DATA);

const luxQuoteDetails = (product = {}) => {
  const format = product.formats?.find((item) => item.id === product.defaultFormat)?.label || product.unit;
  const suffix = format ? " · " + format.replace(/\s+/g, " ") : "";
  let title = (product.title || "").replace(/\s+/g, " ");
  const sku = product.sku ? " · SKU: " + product.sku : "";
  const hasFormat = suffix && title.endsWith(suffix);
  if (hasFormat && Array.from(title + sku + suffix).length > 120) {
    title = title.replace(/ \([^()]+\)(?= · )/, "");
  }
  return { name: title + sku, context: title + sku + (hasFormat ? "" : suffix), format };
};
const luxQuoteHref = (product) => {
  const url = new URL(document.querySelector('.lux-nav a[href$="/cooperation/"], .lux-nav a[href$="cooperation.html"]')?.href || (document.documentElement.lang?.startsWith("zh") ? "/cooperation/" : "/en/cooperation/"), location.href);
  const { context, format } = luxQuoteDetails(product);
  url.search = "";
  url.hash = context ? `inquiry&product=${encodeURIComponent(context)}` : "inquiry";
  if (product?.sku) url.hash += `&sku=${encodeURIComponent(product.sku)}`;
  if (format) url.hash += `&format=${encodeURIComponent(format)}`;
  return url.href;
};
function renderLuxProductCatalog() {
  const grid = document.querySelector("[data-caviar-grid]");
  const data = window.LUXUREAT_PRODUCT_DATA;
  if (!grid || !data?.products) return;

  const lang = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const labels = lang === "zh"
    ? { add: "立即购买", unavailable: "暂时无货", inStock: "有货", stock: "库存", detail: "查看详情" }
    : { add: "Buy Now", unavailable: "Out of Stock", inStock: "In Stock", stock: "in stock", detail: "View Details" };
  const formatMoney = (product) => product.priceLabel || `${product.currency || ""}${Math.round(Number(product.amount) || 0)}`;
  const formatPreviewPrice = (product) => product.catalogOnly
    ? (lang === "zh" ? "价格请询价" : "Price on request")
    : `${formatMoney(product)} / ${product.unit}`;
  const stockLabel = (product) => product.available === false
    ? labels.unavailable
    : Number.isFinite(product.stockQuantity) ? `${product.stockQuantity} ${labels.stock}` : "";
  const speciesFor = (key) => {
    if (key.includes("beluga")) return "beluga";
    if (key.includes("oscetra")) return "oscetra";
    if (key.includes("champagne") || key.includes("truffle")) return "pairing";
    return "service";
  };
  const group = document.querySelector('a[data-product-category][aria-current="page"]')?.dataset?.productCategory;
  const entries = Object.entries(data.products).filter(([key, item]) =>
    key.startsWith(`${lang}-`) && (!group || group === "all" || (item.categories || [item.category]).includes(group)));
  if (!entries.length) return;
  const productHref = (product) => location.pathname.endsWith(".html")
    ? `product.html?product=${encodeURIComponent(product.id)}`
    : `${lang === "zh" ? "/" : "/en/"}product/${encodeURIComponent(product.id)}/`;

  grid.innerHTML = entries.map(([key, product], index) => `
    <article class="group cursor-pointer flex flex-col gap-6${product.catalogOnly ? " is-catalog-only" : ""}" data-caviar-item data-brand="${luxEscapeProductHtml(product.brand || "")}" data-species="${luxEscapeProductHtml((product.categories || [product.category || speciesFor(key)]).join(" "))}" data-product-type="${luxEscapeProductHtml(product.typeKey || "")}" data-price="${Number(product.amount) || 0}" data-recommendation="${index + 1}" data-title="${luxEscapeProductHtml(product.title)}">
      <div class="relative w-full aspect-[4/3] overflow-hidden bg-surface-container-low" data-product-open="${luxEscapeProductHtml(key)}" role="button" tabindex="0" aria-label="${luxEscapeProductHtml(labels.detail)}: ${luxEscapeProductHtml(product.title)}">
        <img class="absolute inset-0 w-full h-full object-contain transition-transform duration-700 group-hover:scale-105" width="720" height="540" loading="lazy" decoding="async" ${product.imageSrcset ? `srcset="${luxEscapeProductHtml(product.imageSrcset)}" sizes="auto, (max-width: 767px) calc(100vw - 48px), (max-width: 1023px) 50vw, 33vw"` : ""} src="${luxEscapeProductHtml(window.luxImageSource(product.thumbnail || product.image, true))}" alt="${luxEscapeProductHtml(product.imageAlt || product.title)}">
      </div>
      <div class="flex flex-col gap-2 border-t border-secondary/20 pt-4">
        <div class="flex justify-between items-start">
          <h2 class="font-headline-md text-headline-sm md:text-headline-md text-on-surface"><a href="${productHref(product)}" data-product-open="${luxEscapeProductHtml(key)}">${luxEscapeProductHtml(product.title)}</a></h2>
          <span class="font-body-lg text-body-lg text-secondary${product.catalogOnly ? " lux-product-price is-inquiry" : ""}">${luxEscapeProductHtml(formatPreviewPrice(product))}</span>
        </div>
        <p class="lux-product-card-description font-body-md text-body-md text-on-surface-variant">${luxEscapeProductHtml(product.cardDesc || product.desc)}</p>
        ${product.mainIngredients ? `<small class="lux-product-registration-line font-label-sm text-label-sm"><strong>${luxEscapeProductHtml(product.eyebrow)}</strong><b aria-hidden="true">/</b><span>${luxEscapeProductHtml(product.mainIngredients)}</span></small>` : ""}
        ${stockLabel(product) ? `<small class="font-label-sm text-label-sm uppercase tracking-widest ${product.available === false ? "text-error" : "text-primary"}">${luxEscapeProductHtml(stockLabel(product))}</small>` : ""}
        <div class="mt-4 flex items-center gap-4">
          ${product.available === false ? `<button class="border border-primary text-primary px-6 py-2 uppercase tracking-widest font-label-sm text-label-sm w-full md:w-auto" type="button" disabled>${labels.unavailable}</button>` : `<button type="button" data-buy-soon class="lux-product-quote-link flex items-center justify-center border border-primary text-primary px-6 py-2 uppercase tracking-widest font-label-sm text-label-sm hover:bg-primary hover:text-surface-container-lowest transition-all duration-300 w-full md:w-auto">${labels.add}</button>`}
          <button class="flex items-center justify-center border border-primary text-primary px-6 py-2 uppercase tracking-widest font-label-sm text-label-sm hover:bg-primary hover:text-surface-container-lowest transition-all duration-300 w-full md:w-auto" data-product-open="${luxEscapeProductHtml(key)}" type="button">${labels.detail}</button>
        </div>
        <button type="button" class="lux-compare-toggle" data-product-compare="${luxEscapeProductHtml(key)}" aria-pressed="false">${lang === "zh" ? "加入对比" : "Add to Compare"}</button>
      </div>
    </article>`).join("");
  window.dispatchEvent(new Event('lux:product-rendered'));
}

function syncLuxProductBindings() {
  const products = window.LUXUREAT_PRODUCT_DATA?.products;
  if (!products) return;

  const formatMoney = (product) => `${product.currency || ""}${Math.round(Number(product.amount) || 0)} / ${product.unit || ""}`;
  const fields = {
    title: (product) => product.title,
    desc: (product) => product.desc,
    eyebrow: (product) => product.eyebrow,
    price: formatMoney,
  };

  document.querySelectorAll("[data-product-bind]").forEach((root) => {
    const product = products[root.dataset.productBind];
    if (!product) return;

    root.querySelectorAll("[data-product-field]").forEach((node) => {
      const value = fields[node.dataset.productField]?.(product);
      if (value) node.textContent = value;
    });
  });
}

function initLuxCaviarControls() {
  const controls = document.querySelector("[data-lux-caviar-controls]");
  const grid = document.querySelector("[data-caviar-grid]");
  const items = grid ? Array.from(grid.querySelectorAll("[data-caviar-item]")) : [];

  if (!controls || !grid || !items.length) {
    return;
  }
  if (items.every((item) => item.classList.contains("is-catalog-only"))) controls.querySelector(".lux-sort-wrap")?.remove();

  const filterButtons = Array.from(document.querySelectorAll("[data-caviar-filter]"));
  const viewButtons = Array.from(controls.querySelectorAll("[data-caviar-view]"));
  const sortButton = controls.querySelector("[data-caviar-sort]");
  const sortLabel = controls.querySelector("[data-caviar-sort-label]");
  const sortMenu = controls.querySelector("[data-caviar-sort-menu]");
  const sortItems = Array.from(controls.querySelectorAll("[data-caviar-sort-option]"));
  const search = controls.querySelector("[data-caviar-search]");
  const searchClear = controls.querySelector("[data-caviar-search-clear]");
  const clearAll = document.querySelector("[data-caviar-clear]");
  const filterPanel = document.querySelector(".lux-product-filter-panel");
  const filterToggle = document.querySelector("[data-caviar-filter-toggle]");
  const count = document.querySelector("[data-caviar-count]");
  const lang = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const empty = document.createElement("p");
  empty.className = "lux-caviar-empty";
  empty.innerHTML = lang === "zh"
    ? `<strong>暂无可浏览的相关产品</strong><a href="${luxEscapeProductHtml(luxQuoteHref())}">咨询产品供应</a>`
    : `<strong>No matching products are listed</strong><a href="${luxEscapeProductHtml(luxQuoteHref())}">Ask about availability</a>`;
  empty.hidden = true;
  grid.insertAdjacentElement("afterend", empty);
  const pageNav = document.createElement("nav");
  grid.closest(".lux-product-browser").insertAdjacentElement("afterend", pageNav);

  const activeButtonClasses = ["border-primary", "text-primary", "bg-primary/10"];
  const inactiveButtonClasses = ["border-outline-variant", "text-on-surface-variant"];
  const activeIconClasses = ["text-primary"];
  const inactiveIconClasses = ["text-on-surface-variant"];
  const sortOptions = [
    {
      key: "recommended",
      label: lang === "zh" ? "推荐排列" : "Recommended",
      compare: (a, b) => Number(a.dataset.recommendation) - Number(b.dataset.recommendation),
    },
    {
      key: "price-asc",
      label: lang === "zh" ? "价格低到高" : "Price: Low to High",
      compare: (a, b) => Number(a.dataset.price) - Number(b.dataset.price),
    },
    {
      key: "price-desc",
      label: lang === "zh" ? "价格高到低" : "Price: High to Low",
      compare: (a, b) => Number(b.dataset.price) - Number(a.dataset.price),
    },
  ];

  const activeFilters = { category: new Set(), type: new Set() };
  let activeView = "grid";
  const categoryLinks = Array.from(document.querySelectorAll("a[data-product-category]"));
  if (categoryLinks.length) {
    try {
      if (sessionStorage.getItem("luxCatalogueView") === "list") activeView = "list";
    } catch { /* Optional preference. */ }
  }
  let activeSortKey = "recommended";
  let searchTerm = "";
  let matchingItems = items;
  const pagination = luxCreatePagination(pageNav, { total: () => matchingItems.length, scrollTarget: grid, onChange: (page, size) => {
    const start = (page - 1) * size;
    items.forEach((item) => { item.hidden = true; });
    matchingItems.forEach((item, index) => { item.hidden = index < start || index >= start + size; });
  } });
  const mobileFilters = matchMedia("(max-width: 767px)");

  const syncMobileFilterPanel = () => {
    if (!filterPanel || !filterToggle || !mobileFilters.matches || filterPanel.hidden) return;

    const toggleRect = filterToggle.getBoundingClientRect();
    filterPanel.style.setProperty("--lux-filter-panel-top", `${Math.round(toggleRect.bottom + 12)}px`);
    filterPanel.style.setProperty("--lux-filter-panel-left", `${Math.round(toggleRect.left)}px`);
    filterPanel.style.setProperty("--lux-filter-panel-width", `${Math.round(toggleRect.width)}px`);
  };

  const setFiltersOpen = (open) => {
    if (!filterPanel || !filterToggle) return;
    filterPanel.hidden = !open;
    filterToggle.setAttribute("aria-expanded", String(open));
    if (open) requestAnimationFrame(syncMobileFilterPanel);
  };

  filterToggle?.addEventListener("click", () => {
    setFiltersOpen(filterToggle.getAttribute("aria-expanded") !== "true");
  });
  if (mobileFilters.matches) setFiltersOpen(false);
  mobileFilters.addEventListener("change", (event) => setFiltersOpen(!event.matches));
  addEventListener("scroll", syncMobileFilterPanel, { passive: true });
  addEventListener("resize", syncMobileFilterPanel);

  const setPressed = (buttons, activeButton, activeClasses, inactiveClasses) => {
    buttons.forEach((button) => {
      const isActive = button === activeButton;
      button.setAttribute("aria-pressed", String(isActive));
      button.classList.toggle("hover:text-primary", !isActive);
      activeClasses.forEach((className) => button.classList.toggle(className, isActive));
      inactiveClasses.forEach((className) => button.classList.toggle(className, !isActive));
    });
  };

  const applyFilter = () => {
    matchingItems = Array.from(grid.children).filter((item) => {
      const matchesSpecies = !activeFilters.category.size || item.dataset.species.split(" ").some((category) => activeFilters.category.has(category));
      const matchesType = !activeFilters.type.size || activeFilters.type.has(item.dataset.productType);
      const matchesSearch = !searchTerm || `${item.dataset.brand} ${item.textContent}`.toLocaleLowerCase(lang === "zh" ? "zh-CN" : "en").includes(searchTerm);
      const matchesFilter = matchesSpecies && matchesType && matchesSearch;
      return matchesFilter;
    });
    const visibleCount = matchingItems.length;
    pagination.reset();

    if (count) {
      count.textContent = String(visibleCount);
    }
    grid.dataset.visibleCount = String(visibleCount);
    const shouldCenterEmpty = visibleCount === 0 && empty.hidden;
    empty.hidden = visibleCount !== 0;
    if (shouldCenterEmpty) requestAnimationFrame(() => empty.scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "center" }));
  };

  const applyView = () => {
    grid.classList.toggle("is-list", activeView === "list");
    const activeButton = viewButtons.find((button) => button.dataset.caviarView === activeView);
    setPressed(viewButtons, activeButton, activeIconClasses, inactiveIconClasses);
  };

  const applySort = () => {
    const option = sortOptions.find((item) => item.key === activeSortKey) || sortOptions[0];
    if (sortButton) {
      sortButton.dataset.caviarSort = option.key;
      sortButton.setAttribute("aria-expanded", "false");
      sortButton.setAttribute("aria-label", `${lang === "zh" ? "排序方式" : "Sort by"}: ${option.label}`);
    }
    if (sortLabel) {
      sortLabel.textContent = option.label;
    }
    sortItems.forEach((item) => {
      const selected = item.dataset.caviarSortOption === option.key;
      item.setAttribute("aria-selected", String(selected));
      item.classList.toggle("is-selected", selected);
      item.querySelector(".lux-sort-selected-icon")?.remove();
      if (selected) item.insertAdjacentHTML("beforeend", '<svg class="lux-lucide lux-sort-selected-icon" viewBox="0 0 24 24" aria-hidden="true" translate="no"><path d="M20 6 9 17l-5-5"/></svg>');
    });

    items
      .slice()
      .sort(option.compare)
      .forEach((item) => grid.appendChild(item));
    matchingItems = Array.from(grid.children).filter((item) => matchingItems.includes(item));
    pagination.reset();
  };

  const setSortOpen = (open) => {
    if (!sortButton || !sortMenu) return;
    sortButton.setAttribute("aria-expanded", String(open));
    sortMenu.hidden = !open;
  };

  filterButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const filter = button.dataset.caviarFilter || "all";
      const group = button.dataset.caviarFilterGroup === "type" ? "type" : "category";
      const selected = activeFilters[group];
      if (filter === "all") selected.clear();
      else if (group === "category") { selected.clear(); selected.add(filter); }
      else if (selected.has(filter)) selected.delete(filter);
      else selected.add(filter);
      filterButtons.forEach((item) => {
        const itemGroup = item.dataset.caviarFilterGroup === "type" ? "type" : "category";
        if (itemGroup !== group) return;
        const itemFilter = item.dataset.caviarFilter || "all";
        const isActive = itemFilter === "all" ? !selected.size : selected.has(itemFilter);
        item.setAttribute("aria-pressed", String(isActive));
        activeButtonClasses.forEach((className) => item.classList.toggle(className, isActive));
        inactiveButtonClasses.forEach((className) => item.classList.toggle(className, !isActive));
      });
      applyFilter();
      if (mobileFilters.matches) setFiltersOpen(false);
      if (matchingItems.length) requestAnimationFrame(() => {
        grid.style.scrollMarginTop = `${(document.querySelector(".lux-header")?.getBoundingClientRect().bottom || 0) + controls.getBoundingClientRect().height + 16}px`;
        grid.scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "start" });
      });
    });
  });

  search?.addEventListener("input", () => {
    searchTerm = search.value.trim().toLocaleLowerCase(lang === "zh" ? "zh-CN" : "en");
    searchClear?.classList.toggle("is-visible", Boolean(search.value));
    applyFilter();
  });
  searchClear?.addEventListener("click", () => {
    if (!search) return;
    search.value = "";
    searchTerm = "";
    searchClear.classList.remove("is-visible");
    search.focus();
    applyFilter();
  });
  clearAll?.addEventListener("click", () => {
    const all = document.querySelector('a[data-product-category="all"]');
    if (all && (all.pathname !== location.pathname || location.search)) {
      location.assign(all.href);
      return;
    }
    activeFilters.category.clear();
    activeFilters.type.clear();
    searchTerm = "";
    if (search) search.value = "";
    searchClear?.classList.remove("is-visible");
    filterButtons.forEach((button) => button.setAttribute("aria-pressed", String(button.dataset.caviarFilter === "all")));
    applyFilter();
  });

  viewButtons.forEach((button) => {
    button.addEventListener("click", () => {
      activeView = button.dataset.caviarView || "grid";
      try { sessionStorage.setItem("luxCatalogueView", activeView); } catch { /* Optional. */ }
      applyView();
    });
  });

  if (sortButton) {
    sortButton.addEventListener("click", () => {
      setSortOpen(sortMenu?.hidden ?? true);
    });
  }

  sortItems.forEach((item) => {
    item.addEventListener("click", () => {
      activeSortKey = item.dataset.caviarSortOption || "recommended";
      applySort();
      setSortOpen(false);
    });
  });

  document.addEventListener("click", (event) => {
    if (!controls.contains(event.target)) setSortOpen(false);
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") setSortOpen(false);
  });

  const params = new URLSearchParams(location.search);
  const brand = params.get("brand")?.trim();
  if (brand && search) {
    search.value = brand;
    search.dispatchEvent(new Event("input"));
  }
  const legacyCategory = params.get("category");
  if (brand && legacyCategory && categoryLinks.some(link => link.dataset.productCategory === legacyCategory)) {
    activeFilters.category.add(legacyCategory);
    categoryLinks.forEach(link => {
      if (link.dataset.productCategory === legacyCategory) link.setAttribute("aria-current", "page");
      else link.removeAttribute("aria-current");
    });
  }
  const requestedCategories = params.getAll("category")
    .flatMap((value) => value.split(","))
    .map((value) => value.trim())
    .filter(Boolean);
  const requestedCategory = requestedCategories.map((category) => filterButtons.find((button) => button.dataset.caviarFilterGroup === "category" && button.dataset.caviarFilter === category)).find(Boolean);
  requestedCategory?.click();
  categoryLinks.forEach(link => link.addEventListener("click", () => {
    if (mobileFilters.matches) setFiltersOpen(false);
  }));
  applyFilter();
  applyView();
  applySort();
}

renderLuxProductCatalog();
syncLuxProductBindings();
initLuxCaviarControls();

function luxProductBodyHtml(html) {
  const source = document.createElement('div');
  source.innerHTML = html;
  if (![...source.children].some(node => node.tagName === 'H2')) return source.innerHTML;
  const result = document.createElement('div');
  result.className = 'lux-caviar-description';
  let section;
  for (const node of [...source.childNodes]) {
    if (node.nodeName === 'H2') {
      section = document.createElement('section');
      const heading = document.createElement('h4');
      for (const attribute of node.attributes) heading.setAttribute(attribute.name, attribute.value);
      heading.innerHTML = node.innerHTML;
      section.append(heading);
      result.append(section);
    } else (section || result).append(node);
  }
  return result.outerHTML;
}

// Bind the same controls to the WordPress permalink and the catalogue dialog.
function luxCollectionPlayer(container, lang) {
  const film = container.querySelector("video");
  const zh = lang === "zh";
  const controls = document.createElement("div");
  controls.className = "lux-film-controls";
  const action = (label, path, handler) => {
    const button = document.createElement("button");
    button.type = "button";
    const set = (text, icon) => {
      button.setAttribute("aria-label", text);
      button.title = text;
      button.innerHTML = `<svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="${icon}"/></svg>`;
    };
    set(label, path);
    button.addEventListener("click", handler);
    controls.append(button);
    return set;
  };
  let visible = false;
  let automatic = !matchMedia("(prefers-reduced-motion: reduce)").matches && !navigator.connection?.saveData;
  const play = () => film.play().catch(() => { /* Keep the play button available on low-power devices. */ });
  const toggle = () => {
    automatic = film.paused;
    if (film.paused) play();
    else film.pause();
  };
  const playIcon = "M6 4l13 8-13 8z";
  const setPlay = action(zh ? "播放" : "Play", playIcon, toggle);
  film.addEventListener("playing", () => setPlay(zh ? "暂停" : "Pause", "M8 5v14M16 5v14"));
  film.addEventListener("pause", () => setPlay(zh ? "播放" : "Play", playIcon));
  const speaker = "M3 9h4l5-4v14l-5-4H3z";
  const mute = speaker + "M16 10l5 5m0-5-5 5";
  const setSound = action(zh ? "开启声音" : "Unmute", mute, () => { film.muted = !film.muted; });
  film.addEventListener("volumechange", () => {
    if (film.muted) setSound(zh ? "开启声音" : "Unmute", mute);
    else setSound(zh ? "静音" : "Mute", speaker + "M16 8q4 4 0 8M19 5q7 7 0 14");
  });
  const expand = "M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5";
  // Keep the same video node and playback position when a webview denies fullscreen.
  const exitIcon = "M4 9h5V4m6 0v5h5M4 15h5v5m6 0v-5h5";
  const setScreen = action(zh ? "全屏" : "Fullscreen", expand, async () => {
    if (container.hasAttribute("popover")) return container.hidePopover();
    if (document.fullscreenElement === container) return document.exitFullscreen();
    try {
      if (document.fullscreenEnabled) return await container.requestFullscreen();
      if (film.webkitEnterFullscreen) return film.webkitEnterFullscreen();
    } catch { /* Use the viewport below. */ }
    if (!container.showPopover) {
      film.controls = true;
      return;
    }
    container.setAttribute("popover", "auto");
    container.showPopover();
  });
  const syncScreen = () => {
    if (document.fullscreenElement === container || container.hasAttribute("popover")) {
      setScreen(zh ? "退出全屏" : "Exit fullscreen", exitIcon);
    } else setScreen(zh ? "全屏" : "Fullscreen", expand);
  };
  container.addEventListener("fullscreenchange", syncScreen);
  container.addEventListener("toggle", event => {
    if (event.newState === "closed") container.removeAttribute("popover");
    syncScreen();
  });
  film.controls = false;
  film.muted = true;
  film.addEventListener("click", toggle);
  container.append(controls);
  const sync = () => {
    if (!visible || document.hidden || document.querySelector("dialog.lux-welcome[open], .lux-product-detail:not([hidden])")) film.pause();
    else if (automatic && film.paused) play();
  };
  document.addEventListener("visibilitychange", sync);
  document.querySelector("dialog.lux-welcome")?.addEventListener("close", sync);
  new MutationObserver(sync).observe(document.body, { attributes: true, attributeFilter: ["class"] });
  if ("IntersectionObserver" in window) {
    new IntersectionObserver(([entry]) => {
      visible = entry.intersectionRatio >= .25;
      sync();
    }, { threshold: .25 }).observe(container);
  } else visible = true;
}

function luxBindProductGallery(detail, body, lang) {
  const imageLightbox = document.createElement("dialog");
  imageLightbox.className = "lux-product-image-lightbox";
  imageLightbox.setAttribute("aria-label", lang === "zh" ? "产品影像放大预览" : "Enlarged product media");
  imageLightbox.innerHTML = `<button type="button" aria-label="${lang === "zh" ? "关闭放大预览" : "Close preview"}">×</button><img alt=""><video muted controls playsinline loop hidden></video>`;
  document.body.appendChild(imageLightbox);
  const image = imageLightbox.querySelector("img");
  const player = imageLightbox.querySelector("video");
  const openPreview = (button) => {
    const photo = button.querySelector("img");
    const clip = button.querySelector("video");
    image.hidden = !photo;
    player.hidden = !!photo;
    if (photo) {
      image.src = photo.src;
      image.alt = photo.alt;
    } else if (clip) {
      const source = clip.querySelector("source");
      const src = clip.currentSrc || source?.dataset.src || source?.src;
      if (!src) return;
      player.setAttribute("aria-label", clip.getAttribute("aria-label") || button.getAttribute("aria-label"));
      player.poster = clip.poster || clip.dataset.luxPoster || "";
      player.src = src;
      player.muted = true;
      player.play().catch(() => {}); // Playback controls remain available.
    } else return;
    imageLightbox.showModal();
  };
  imageLightbox.addEventListener("close", () => {
    image.removeAttribute("src");
    if (player.hasAttribute("src")) {
      player.pause();
      player.removeAttribute("src");
      player.removeAttribute("poster");
      player.load();
    }
  });
  imageLightbox.querySelector("button").addEventListener("click", () => imageLightbox.close());
  imageLightbox.addEventListener("click", (event) => {
    if (event.target === imageLightbox || event.target === image) imageLightbox.close();
  });
  const galleryObserver = new ResizeObserver(() => luxCenterProductGallery(body));
  // The reader scrolls independently. Hidden slides cannot trigger native lazy loading.
  const warmGallery = typeof IntersectionObserver === "function" && new IntersectionObserver((entries, observer) => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting || !target.isConnected) continue;
      observer.unobserve(target);
      if (!matchMedia("(min-width: 721px)").matches || navigator.connection?.saveData) continue;
      const width = target.querySelector("picture.is-active img")?.clientWidth || target.clientWidth;
      target.querySelectorAll("picture img, .lux-product-storage-thumbs img").forEach(img => {
        const slide = img.closest("picture");
        if (slide) {
          img.fetchPriority = slide.classList.contains("is-active") ? "high" : "low";
          if (img.srcset) img.sizes = `${width}px`;
        }
        img.loading = "eager";
        img.decode?.().catch(() => {});
      });
    }
  }, { root: body, rootMargin: "1100px 0px" });
  const observeGallery = () => {
    if (warmGallery) warmGallery.disconnect();
    const storage = body.querySelector(".lux-product-storage-gallery");
    if (storage) {
      luxProductStorageControls(storage, lang);
      if (warmGallery && storage.classList.contains("is-caviar")) warmGallery.observe(storage);
    }
    galleryObserver.disconnect();
    const gallery = body.querySelector(".lux-product-gallery");
    if (gallery) luxProductGalleryControls(gallery, imageLightbox, lang);
    for (const element of [body, gallery, body.querySelector('.lux-product-image')]) {
      if (element) galleryObserver.observe(element);
    }
    luxCenterProductGallery(body);
  };
  detail.addEventListener("click", (event) => {
    const zoomButton = event.target.closest("[data-product-image-zoom]");
    if (zoomButton) {
      openPreview(zoomButton);
      return;
    }
  });
  return { imageLightbox, observeGallery };
}

function luxImageButton(name, title, path) {
  return `<button type="button" class="lux-product-${name}" aria-label="${title}">
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="${path}"/></svg>
  </button>`;
}

function luxImageNavigation(lang) {
  const label = (zh, en) => lang === "zh" ? zh : en;
  const nav = document.createElement("div");
  nav.className = "lux-product-image-nav";
  nav.innerHTML = luxImageButton("prev", label("上一张", "Previous image"), "m15 5-7 7 7 7")
    + luxImageButton("next", label("下一张", "Next image"), "m9 5 7 7-7 7")
    + '<span role="status" aria-atomic="true"></span>';
  return nav;
}

function luxImageSwipe(move) {
  let start;
  const onStart = (event) => { start = event.touches.length === 1 ? event.touches[0] : null; };
  const onEnd = (event) => {
    if (!start || event.touches.length) { start = null; return; }
    const dx = event.changedTouches[0].clientX - start.clientX;
    const dy = event.changedTouches[0].clientY - start.clientY;
    start = null;
    if (Math.abs(dx) > Math.max(40, Math.abs(dy) * 1.5)) {
      if (event.cancelable) event.preventDefault();
      move(dx < 0 ? 1 : -1);
    }
  };
  return { onStart, onEnd };
}

function luxProductStorageControls(gallery, lang) {
  const slides = [...gallery.querySelectorAll("[data-storage-image]")];
  const thumbs = [...gallery.querySelectorAll("[data-storage-index]")];
  if (slides.length < 2 || slides.length !== thumbs.length || gallery.querySelector(".lux-product-image-nav")) return;

  const nav = luxImageNavigation(lang);
  gallery.classList.add("has-navigation");
  gallery.querySelector(".lux-product-storage-thumbs").before(nav);
  const count = nav.querySelector("span");
  let requested = Math.max(0, slides.findIndex(slide => slide.classList.contains("is-active")));
  let request = 0;
  count.textContent = `${requested + 1}/${slides.length}`;
  const select = async index => {
    const current = ++request;
    requested = index;
    const image = slides[index].querySelector("img");
    // Leave the previous slide visible while the requested image decodes.
    if (image && !image.complete) {
      image.fetchPriority = "high";
      image.loading = "eager";
      try { await image.decode(); } catch { /* The responsive source may have changed. */ }
      if (!gallery.isConnected || current !== request) return;
    }
    slides.forEach((slide, i) => slide.classList.toggle("is-active", i === index));
    thumbs.forEach((thumb, i) => thumb.setAttribute("aria-pressed", String(i === index)));
    count.textContent = `${index + 1}/${slides.length}`;
  };
  const move = step => select((requested + step + slides.length) % slides.length);
  thumbs.forEach((thumb, i) => thumb.addEventListener("click", () => select(i)));
  nav.querySelector(".lux-product-prev").addEventListener("click", () => move(-1));
  nav.querySelector(".lux-product-next").addEventListener("click", () => move(1));
  gallery.addEventListener("keydown", event => {
    if (event.altKey || event.ctrlKey || event.metaKey || !["ArrowLeft", "ArrowRight"].includes(event.key)) return;
    event.preventDefault();
    move(event.key === "ArrowLeft" ? -1 : 1);
    if (thumbs.includes(event.target)) thumbs[requested].focus({ preventScroll: true });
  });
  const { onStart, onEnd } = luxImageSwipe(move);
  gallery.addEventListener("touchstart", onStart, { passive: true });
  gallery.addEventListener("touchend", onEnd, { passive: false });
}

// The catalogue replaces the entire gallery on each product change.
function luxProductGalleryControls(gallery, lightbox, lang) {
  const thumbs = [...gallery.querySelectorAll("[data-product-gallery]")];
  const main = gallery.querySelector(".lux-product-image");
  if (!thumbs.length || !main || gallery.querySelector(".lux-product-stage")) return;
  const clip = gallery.querySelector("[data-collection-clip]")?.dataset;
  let filmThumb;
  if (clip?.collectionClip) {
    filmThumb = document.createElement("button");
    filmThumb.type = "button";
    filmThumb.className = "lux-product-thumb lux-film-thumb";
    filmThumb.setAttribute("aria-label", lang === "zh" ? "播放系列视频" : "Play collection film");
    const cover = new Image();
    cover.src = clip.cover;
    cover.alt = "";
    filmThumb.append(cover);
    thumbs[0].after(filmThumb);
    thumbs.splice(1, 0, filmThumb);
    thumbs.forEach((thumb, i) => { thumb.dataset.productGallery = String(i); });
  }
  if (thumbs.length < 2) return;

  const stage = document.createElement("div");
  stage.className = "lux-product-stage";
  // Capture the cover ratio once, before slide changes replace the image dimensions.
  const mainImage = main.querySelector("[data-product-main-image]");
  const width = Number(mainImage.getAttribute("width")) || mainImage.naturalWidth;
  const height = Number(mainImage.getAttribute("height")) || mainImage.naturalHeight;
  if (width > 0 && height > 0) stage.style.aspectRatio = `${width} / ${height}`;
  main.before(stage);
  stage.append(main);
  stage.insertAdjacentHTML("beforeend", luxImageButton("expand", lang === "zh" ? "全屏查看" : "View fullscreen", "M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5"));
  const nav = luxImageNavigation(lang);
  stage.append(nav);
  const count = nav.querySelector("span");
  const rail = gallery.querySelector(".lux-product-thumbs");
  let player;
  const showFilm = (active) => {
    if (!filmThumb) return;
    if (player) player.pause();
    const modal = lightbox.open;
    const enlarged = lightbox.querySelector("img");
    if (modal) enlarged.hidden = active;
    stage.classList.toggle("showing-film", active);
    if (!active) {
      if (player) player.hidden = true;
      return;
    }
    const next = modal ? lightbox.querySelector("video") : stage.querySelector("video");
    player = next || document.createElement("video");
    if (!next) stage.append(player);
    player.controls = true;
    player.playsInline = true;
    player.loop = true;
    player.muted = true;
    player.hidden = false;
    player.poster = clip.cover;
    player.setAttribute("aria-label", filmThumb.getAttribute("aria-label"));
    if (player.src !== clip.collectionClip) player.src = clip.collectionClip;
    player.play().catch(() => {});
  };
  let index = 0;
  const update = (current) => {
    index = (current + thumbs.length) % thumbs.length;
    const photo = thumbs[index].querySelector("img");
    const isFilm = thumbs[index] === filmThumb;
    showFilm(isFilm);
    if (!isFilm && mainImage.src !== photo.src) {
      mainImage.srcset = photo.srcset;
      for (const name of ["width", "height"]) {
        if (photo.hasAttribute(name)) mainImage.setAttribute(name, photo.getAttribute(name));
        else mainImage.removeAttribute(name);
      }
      mainImage.src = photo.src;
      mainImage.alt = photo.alt;
    }
    count.textContent = `${index + 1}/${thumbs.length}`;
    thumbs.forEach((thumb, i) => {
      thumb.setAttribute("aria-current", String(i === index));
      thumb.classList.toggle("is-active", i === index);
    });
    // Scroll only the thumbnail rail, never the reader behind the preview.
    const box = rail.getBoundingClientRect();
    const item = thumbs[index].getBoundingClientRect();
    rail.scrollTop += Math.min(0, item.top - box.top) || Math.max(0, item.bottom - box.bottom);
    if (lightbox.open && !isFilm) {
      const enlarged = lightbox.querySelector("img");
      enlarged.src = photo.src;
      enlarged.alt = photo.alt;
    }
  };
  thumbs.forEach((thumb, i) => thumb.addEventListener("click", () => update(i)));
  update(0);
  const move = (step) => update(index + step);
  nav.querySelector(".lux-product-prev").addEventListener("click", () => move(-1));
  nav.querySelector(".lux-product-next").addEventListener("click", () => move(1));
  const onKey = (event) => {
    if (event.target?.tagName === "VIDEO") return;
    if (event.altKey || event.ctrlKey || event.metaKey || !["ArrowLeft", "ArrowRight"].includes(event.key)) return;
    event.preventDefault();
    move(event.key === "ArrowLeft" ? -1 : 1);
    if (thumbs.includes(event.target)) thumbs[index].focus({ preventScroll: true });
  };
  gallery.addEventListener("keydown", onKey);
  const { onStart, onEnd } = luxImageSwipe(move);
  stage.addEventListener("touchstart", onStart, { passive: true });
  stage.addEventListener("touchend", onEnd, { passive: false });

  // Share the controls with the existing modal only while viewing this product's main images.
  stage.querySelector(".lux-product-expand").addEventListener("click", () => main.click());
  main.addEventListener("click", () => {
    lightbox.classList.add("is-gallery");
    lightbox.append(nav);
    const session = new AbortController();
    lightbox.addEventListener("keydown", onKey, { signal: session.signal });
    lightbox.addEventListener("touchstart", onStart, { signal: session.signal, passive: true });
    lightbox.addEventListener("touchend", onEnd, { signal: session.signal, passive: false });
    lightbox.addEventListener("close", () => {
      session.abort();
      lightbox.classList.remove("is-gallery");
      stage.append(nav);
      if (thumbs[index] === filmThumb) showFilm(true);
    }, { once: true });
  });
}

function luxCenterProductGallery(body) {
  const gallery = body.querySelector('.lux-product-gallery');
  const image = gallery?.querySelector('.lux-product-image');
  if (!image || !body.clientHeight) return;
  // Measure only the image frame so the extra controls row cannot flip the breakpoint.
  const stage = image.closest('.lux-product-stage');
  if (stage) stage.classList.toggle('has-short-cover', image.getBoundingClientRect().height < 180);
  if (!matchMedia('(min-width: 721px)').matches) return;
  const header = Math.max(0, (parseFloat(getComputedStyle(body.closest('.lux-product-panel'), '::before').height) || 0) - body.offsetTop);
  const galleryHeight = gallery.getBoundingClientRect().height;
  const top = Math.max(header + 12, (body.clientHeight + header - galleryHeight) / 2);
  const padding = parseFloat(getComputedStyle(gallery.parentElement).paddingTop) || 0;
  gallery.style.setProperty('--lux-gallery-top', `${top}px`);
  gallery.style.setProperty('--lux-gallery-start', `${Math.max(0, top - padding)}px`);
}

// A permalink needs the same public index as Compare, never a request per card.
let luxProductIndexRequest;
function luxLoadProductIndex(lang) {
  return luxProductIndexRequest ||= (async () => {
    let value = window.LUXUREAT_PRODUCT_DATA?.products;
    if (!value) {
      const endpoint = window.LUXUREAT_SHARED?.catalogEndpoint;
      if (!endpoint) throw new Error("Missing product index");
      const response = await fetch(`${endpoint}products`, { cache: "no-store" });
      if (!response.ok) throw new Error("Product index unavailable");
      value = (await response.json()).products;
    }
    if (!value || typeof value !== "object" || Array.isArray(value)) throw new Error("Invalid product index");
    return Object.fromEntries(Object.entries(value).filter(([id, p]) =>
      typeof p?.id === "string" && /^[a-z0-9-]+$/.test(p.id) && id === `${lang}-${p.id}` && typeof p.title === "string"));
  })().catch(error => { luxProductIndexRequest = null; throw error; });
}

const luxProductMoney = (currency, amount) => `${currency}${Math.round(Number(amount) || 0)}`;

function luxProductRecommendations(products, id, product, lang, labels, standalone) {
  // Prefer an explicit series. Unlabelled products use their brand or type within the category.
  const sameSeries = (item) => {
    if (product.series) return item.series === product.series;
    if (!product.category || product.category !== item.category) return false;
    if (product.brand) return item.brand === product.brand;
    return !product.typeKey || item.typeKey === product.typeKey;
  };
  const preferred = [], others = [];
  for (const [key, item] of Object.entries(products)) {
    if (key === id || key !== `${lang}-${item.id}`) continue;
    (sameSeries(item) ? preferred : others).push([key, item]);
  }
  const shuffle = (items) => {
    for (let i = items.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [items[i], items[j]] = [items[j], items[i]];
    }
    return items;
  };
  const recommendations = shuffle(preferred).concat(shuffle(others)).slice(0, 10);
  if (!recommendations.length) return "";
  return `<section class="lux-product-recent">
    <div class="lux-product-recent-inner">
    <h3>${luxEscapeProductHtml(labels.recent)}</h3>
    <div class="lux-product-recent-grid">
      ${recommendations.map(([key, item]) => {
        const href = `${lang === "zh" ? "" : "/en"}/product/${encodeURIComponent(item.id)}/`;
        const link = `href="${href}"${standalone ? "" : ` data-product-open="${luxEscapeProductHtml(key)}"`}`;
        return `<article class="lux-product-recent-card">
        <a class="lux-product-recent-media" ${link}><img loading="lazy" decoding="async" ${item.imageSrcset ? `srcset="${luxEscapeProductHtml(item.imageSrcset)}" sizes="auto, 240px"` : ""} src="${luxEscapeProductHtml(item.thumbnail || item.image)}" alt="${luxEscapeProductHtml(item.imageAlt || item.title)}"></a>
        <strong><a ${link}>${luxEscapeProductHtml(item.title)}</a></strong>
        <small${item.catalogOnly ? ' class="lux-product-price is-inquiry"' : ""}>${item.catalogOnly ? (lang === "zh" ? "价格请询价" : "Price on request") : `${luxEscapeProductHtml(luxProductMoney(item.currency, item.amount))} / ${luxEscapeProductHtml(item.unit)}`}</small>
        <div class="lux-product-recent-actions">
          ${item.available === false ? `<button type="button" disabled>${labels.unavailable}</button>` : `<button type="button" data-buy-soon>${labels.add}</button>`}
          <a ${link}>${luxEscapeProductHtml(labels.detail)}</a>
        </div>
      </article>`;
      }).join("")}
    </div>
    <div class="lux-product-recent-nav">
      <button type="button" data-product-recent-scroll="-1" aria-label="${lang === "zh" ? "上一组推荐" : "Previous recommendations"}" disabled aria-disabled="true"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg></button>
      <button type="button" data-product-recent-scroll="1" aria-label="${lang === "zh" ? "下一组推荐" : "Next recommendations"}"><svg class="lux-lucide" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button>
    </div>
    </div>
  </section>`;
}

function luxBindRecentNav(detail) {
  const syncRecentNav = () => {
    const grid = detail.querySelector(".lux-product-recent-grid");
    const buttons = detail.querySelectorAll("[data-product-recent-scroll]");
    if (!grid || !buttons.length) return;
    const max = grid.scrollWidth - grid.clientWidth;
    buttons.forEach((button) => {
      const disabled = max <= 1 || (Number(button.dataset.productRecentScroll) < 0 ? grid.scrollLeft <= 1 : grid.scrollLeft >= max - 1);
      button.disabled = disabled;
      button.setAttribute("aria-disabled", String(disabled));
    });
  };

  detail.addEventListener("click", (event) => {
    const recentScroll = event.target.closest("[data-product-recent-scroll]");
    if (recentScroll) {
      if (recentScroll.disabled) return;
      const grid = detail.querySelector(".lux-product-recent-grid");
      grid?.scrollBy({ left: Number(recentScroll.dataset.productRecentScroll) * grid.clientWidth, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
      return;
    }
  });
  return syncRecentNav;
}

function luxPageRecommendations(page, body, lang, labels) {
  const id = page.dataset.productSource;
  const article = body.querySelector(":scope > article");
  if (!id || !article) return;
  const slot = document.createElement("div");
  slot.setAttribute("role", "status");
  article.append(slot);
  const load = async () => {
    slot.textContent = lang === "zh" ? "正在加载推荐…" : "Loading recommendations…";
    try {
      const products = await luxLoadProductIndex(lang);
      const html = luxProductRecommendations(products, id, products[id] || {}, lang, labels, true);
      if (!html) { slot.remove(); return; }
      slot.insertAdjacentHTML("beforebegin", html);
      slot.remove();
      const sync = luxBindRecentNav(page);
      page.querySelector(".lux-product-recent-grid").addEventListener("scroll", sync, { passive: true });
      window.addEventListener("resize", sync);
      requestAnimationFrame(sync);
    } catch {
      const retry = document.createElement("button");
      retry.type = "button";
      retry.textContent = lang === "zh" ? "推荐加载失败，点击重试" : "Recommendations unavailable. Retry";
      retry.addEventListener("click", load, { once: true });
      slot.replaceChildren(retry);
    }
  };
  if (!("IntersectionObserver" in window)) return load();
  const observer = new IntersectionObserver(entries => {
    if (!entries.some(entry => entry.isIntersecting)) return;
    observer.disconnect();
    load();
  }, { root: body, rootMargin: "900px 0px" });
  observer.observe(slot);
}

function luxBindProductOverview(body, lang) {
  const table = body.querySelector(".lux-product-summary-table > table");
  if (!table || typeof ResizeObserver === "undefined") return;
  const remaining = Array.from(table.querySelectorAll(":scope > tbody > tr")).slice(4);
  if (remaining.length < 2) return;

  const section = table.parentElement;
  const viewport = document.createElement("div");
  viewport.id = "lux-product-overview";
  viewport.className = "lux-product-overview";
  const toggle = document.createElement("button");
  toggle.type = "button";
  toggle.className = "lux-product-overview-toggle";
  toggle.setAttribute("aria-controls", viewport.id);
  toggle.innerHTML = '<svg class="lux-lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
  table.before(viewport, toggle);
  viewport.append(table);

  // Measure the fifth row after wrapping, font swaps and changes in reader width.
  const observer = new ResizeObserver(() => {
    if (!table.isConnected) return observer.disconnect();
    viewport.style.setProperty("--preview-height", remaining[0].offsetTop + "px");
  });
  observer.observe(table);

  const expand = lang === "zh" ? "展开产品信息表格" : "Expand product overview table";
  const collapse = lang === "zh" ? "收起产品信息表格" : "Collapse product overview table";
  const setExpanded = expanded => {
    viewport.classList.toggle("is-collapsed", !expanded);
    remaining.forEach(row => { row.inert = !expanded; });
    toggle.setAttribute("aria-expanded", String(expanded));
    toggle.setAttribute("aria-label", expanded ? collapse : expand);
  };
  setExpanded(location.hash === "#lux-product-information");
  toggle.addEventListener("click", () => {
    const opening = toggle.getAttribute("aria-expanded") === "false";
    setExpanded(opening);
    if (!opening) section.scrollIntoView({ block: "start", behavior: "instant" });
  });
  body.querySelector('.lux-product-jumps a[href="#lux-product-information"]')?.addEventListener("click", () => setExpanded(true));
}

function initLuxProductDetails() {
  const page = document.querySelector("[data-product-page-reader]");
  const lang = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const copy = () => document.documentElement.lang?.startsWith("zh")
    ? { back: "返回", close: "关闭", add: "立即购买", unavailable: "暂时无货", inStock: "有货", stock: "库存", detail: "查看详情", recent: "更多推荐", specs: ["生产企业", "中国注册号", "产品类别 / HS", "有效期至"], story: "产品说明" }
    : { back: "Back", close: "Close", add: "Buy Now", unavailable: "Out of Stock", inStock: "In Stock", stock: "in stock", detail: "View Details", recent: "More Recommendations", specs: ["Manufacturer", "China Registration", "Category / HS", "Valid Until"], story: "Product Information" };
  if (page) {
    const body = page.querySelector(".lux-product-body");
    if (body) {
      luxBindProductOverview(body, lang);
      luxBindProductGallery(page, body, lang).observeGallery();
      luxPageRecommendations(page, body, lang, copy());
    }
    return;
  }
  const feature = document.querySelector(".lux-collection-film");
  if (feature) luxCollectionPlayer(feature, lang);
  const productData = window.LUXUREAT_PRODUCT_DATA || {};
  const galleries = productData.galleries || {};
  const products = productData.products || {};
  const hash = location.hash || "";
  const requestedProduct = new URLSearchParams(location.search).get("product");
  const localized = (zh, en) => lang === "zh" ? zh : en;

  if (!Object.keys(products).length) return;
  const galleryFor = (product) => {
    if (product.gallery?.length) return product.gallery;
    if (!window.LUXUREAT_WP_CONTENT && product.id.includes("truffle")) return galleries.truffle;
    return [product.image];
  };

  const detail = document.createElement("div");
  detail.className = "lux-product-detail lux-reader";
  detail.hidden = true;
  detail.innerHTML = `<div class="lux-reader-backdrop" data-product-close></div>
    <section class="lux-reader-panel lux-product-panel" role="dialog" aria-modal="true" aria-labelledby="lux-product-title">
      <header class="lux-reader-header">
        <div class="lux-reader-header-share" data-share-ui></div>
        <button class="lux-reader-back" type="button" data-product-back hidden></button>
        <button class="lux-reader-close" type="button" data-product-close></button>
      </header>
      <div class="lux-reader-body lux-product-body" tabindex="-1"></div>
    </section>`;
  document.body.appendChild(detail);
  const body = detail.querySelector(".lux-product-body");
  const { imageLightbox, observeGallery } = luxBindProductGallery(detail, body, lang);
  window.luxInitReaderShare(detail, body, lang);
  const backButton = detail.querySelector("[data-product-back]");
  const closeButton = detail.querySelector("button[data-product-close]");
  let openedByPush = false;
  let currentProductId = "";
  const productStack = [];
  const syncRecentNav = luxBindRecentNav(detail);

  let detailRequest = 0;
  const luxProductHeading = title => luxEscapeProductHtml(title).replace(/\d+(?:[.,]\d+)?[\s\u00a0]*(?:kg|g|ml)\b/gi, '<span class="lux-quantity">$&</span>');
  let detailController;
  const showProductStatus = (product, id, failed = false) => {
    body.innerHTML = `<article class="lux-reader-loading"><h2 id="lux-product-title">${luxProductHeading(product.title)}</h2><p role="status">${localized(failed ? "内容暂时无法加载，请重试。" : "正在加载正文…", failed ? "Content is temporarily unavailable. Please retry." : "Loading product…")}</p>${failed ? `<button type="button" data-product-open="${luxEscapeProductHtml(id)}">${localized("重试", "Retry")}</button>` : ""}</article>`;
    window.luxUpdateReaderBack?.(body, backButton, "product", productStack.length);
    backButton.textContent = copy().back;
    closeButton.textContent = copy().close;
    detail.hidden = false;
    document.body.classList.add("lux-reader-open");
    body.focus();
    body.scrollTop = 0;
  };
  const render = async (id, push) => {
    const request = ++detailRequest;
    detailController?.abort();
    let product = Object.hasOwn(products, id) ? products[id] : undefined;
    if (!product) return;
    if (push && !detail.hidden && currentProductId && currentProductId !== id) {
      productStack.push({ id: currentProductId, position: window.luxReaderPosition(body) });
    }
    currentProductId = id;
    if (window.LUXUREAT_WP_CONTENT) {
      showProductStatus(product, id);
      try {
        detailController = new AbortController();
        const response = await (window.luxFetchProduct || fetch)(`${window.LUXUREAT_WP_CONTENT}product/${lang}/${encodeURIComponent(id)}`, { cache: "no-store", signal: detailController.signal });
        if (!response.ok) throw new Error("Product request failed");
        const record = await response.json();
        if (record.source !== id || record.lang !== lang || record.kind !== "product" || record.product?.id !== product.id || typeof record.product.bodySlots?.proseHtml !== "string" || !Array.isArray(record.product.bodySlots?.facts)) throw new Error("Product identity mismatch");
        if (request !== detailRequest) return;
        product = products[id] = { ...product, ...record.product };
      } catch {
        if (request === detailRequest) showProductStatus(product, id, true);
        return;
      }
    }
    if (request !== detailRequest) return;
    const labels = copy();
    const videos = product.videoUrls || [];
    const videoType = src => luxEscapeProductHtml(product.mediaMimeTypes?.[src] || "video/mp4");
    const caviar = product.category === "caviar";
    const renderMediaRow = (items, story = false) => {
      if (!items?.length) return "";
      const row = story ? "lux-product-videos lux-elixir-story-videos" : `lux-product-showcase-videos is-mixed-media${items.length === 5 ? " has-five" : ""}`;
      const mediaHtml = items.map((media, index) => {
        const photo = media.type === "image";
        const zoom = story ? photo : caviar;
        const label = luxEscapeProductHtml(media.alt || `${product.title} ${photo ? localized("风味示意", "flavour inspiration") : localized("视频", "video")} ${index + 1}`);
        const style = story ? "" : `--lux-media-ratio: ${media.ratio}; flex-grow: ${media.ratio}; aspect-ratio: ${media.ratio}`;
        const element = photo
          ? `<img style="${zoom ? "" : style}" src="${luxEscapeProductHtml(media.src)}" alt="${label}" loading="lazy" decoding="async">`
          : `<video style="${zoom ? "" : style}" data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="${luxEscapeProductHtml(media.poster)}" aria-label="${label}"><source data-src="${luxEscapeProductHtml(media.src)}" type="${videoType(media.src)}"></video>`;
        return zoom ? `<button type="button" class="${story ? "lux-product-story-image" : "lux-product-showcase-zoom"}" data-product-image-zoom style="${style}" aria-label="${localized("放大查看", "Enlarge")} ${label}">${element}</button>` : element;
      }).join("");
      return `<div class="${row}" aria-label="${localized("产品影像", "Product media")}">${mediaHtml}</div>`;
    };
    const mediaRow = renderMediaRow(product.showcaseMedia);
    const content = product.relatedContent;
    const galleryImages = Array.from(new Set(galleryFor(product).filter(Boolean)));
    const jump = (target, full, short) =>
      `<a href="#lux-product-${target}" data-product-summary-link><span>${full}</span><span>${short}</span></a>`;
    const jumps = [
      product.bodySlots?.summaryHtml && jump("information", localized("查看产品信息表格", "View Product Overview Table"), localized("信息表格", "Overview")),
      product.bodySlots?.summaryHtml?.includes('id="lux-product-label"') && jump("label", localized("查看产品标签", "View Product Label"), localized("产品标签", "Label")),
      product.bodySlots?.faqHtml && jump("faq", localized("产品常见问题", "Product FAQs"), localized("常见问题", "FAQs"))
    ].filter(Boolean).join("");
    const summaryLink = jumps ? `<div class="lux-product-jumps">${jumps}</div>` : "";
    const documentSuffix = (key) => {
      const language = product.documentLanguages?.[key];
      return !["zh", "en"].includes(language) || language === lang ? "" : localized("（英文）", " (Chinese)");
    };
    const storyAndLinks = `
          ${renderMediaRow(product.storyMedia, true)}
          ${content ? `<nav class="lux-reader-article-links" aria-label="${luxEscapeProductHtml(content.title)}">${content.links.map(([label, href]) => `<a class="lux-recipe-product-link" href="${luxEscapeProductHtml(href)}" data-lux-cta data-lux-cta-type="content" data-lux-cta-id="${luxEscapeProductHtml(product.id)}" data-lux-cta-location="product-story-related">${luxEscapeProductHtml(label)}<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a>`).join("")}</nav>` : ""}
          ${product.relatedLinks ? `<nav class="lux-reader-article-links">${product.relatedLinks.map((link) => `<a class="lux-recipe-product-link" href="${luxEscapeProductHtml(link.href)}">${luxEscapeProductHtml(link.label)} ↗</a>`).join("")}</nav>` : ""}
          ${product.brochure ? `<nav class="lux-reader-article-links"><a class="lux-recipe-product-link" href="${luxEscapeProductHtml(product.brochure)}" target="_blank" rel="noopener">${localized("阅读 LuxurEat 产品目录", "Read the LuxurEat product brochure")}${documentSuffix("brochure")}<svg class="lux-lucide" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></svg></a></nav>` : ""}`;
    const summaryBlock = [product.bodySlots?.summaryHtml, product.bodySlots?.faqHtml]
      .filter(Boolean)
      .map(html => `<hr class="lux-product-summary-rule"><section class="lux-product-summary-block">${html}</section>`).join("");
    const template = document.createElement('template');
    template.innerHTML = `
      <article data-inquiry-product="${luxEscapeProductHtml(product.id)}">
        <section class="lux-product-hero">
          ${product.trailHtml || ""}
          <div class="lux-product-gallery${product.series === "TrufflElixir" ? " is-elixir" : product.category === "caviar" ? " is-caviar" : ""}">
            ${product.collectionFilm ? `<span hidden data-collection-clip="${luxEscapeProductHtml(product.collectionFilm.src)}" data-cover="${luxEscapeProductHtml(product.collectionFilm.poster)}"></span>` : ""}
            <div class="lux-product-thumbs" aria-label="${luxEscapeProductHtml(product.title)} gallery">
              ${galleryImages.map((src, index) => `<button type="button" class="lux-product-thumb${index === 0 ? " is-active" : ""}" data-product-gallery="${index}" aria-label="${luxEscapeProductHtml(product.title)} ${index + 1}"><img loading="lazy" decoding="async" src="${luxEscapeProductHtml(src)}" alt="${luxEscapeProductHtml(product.galleryAlts?.[index] || `${product.title} ${index + 1}`)}"></button>`).join("")}
            </div>
            <button type="button" class="lux-product-image" data-product-image-zoom aria-label="${luxEscapeProductHtml(localized("放大查看", "Enlarge"))}：${luxEscapeProductHtml(product.title)}"><img loading="eager" fetchpriority="high" decoding="async" data-product-main-image src="${luxEscapeProductHtml(galleryImages[0] || product.image)}" alt="${luxEscapeProductHtml(product.galleryAlts?.[0] || product.imageAlt || product.title)}"></button>
          </div>
          <div class="lux-product-summary">
            <span>${[product.eyebrow, product.unit, product.manufacturer].filter(Boolean).map(luxEscapeProductHtml).join(" · ")}</span>
            <h2 id="lux-product-title">${luxProductHeading(product.title)}</h2>
            <p>${luxEscapeProductHtml(product.desc)}</p>
            <strong class="lux-product-price${product.catalogOnly ? " is-inquiry" : ""}">${product.catalogOnly ? luxEscapeProductHtml(localized("价格请询价", "Price on request")) : `${luxEscapeProductHtml(luxProductMoney(product.currency, product.amount))} <small>/ ${luxEscapeProductHtml(product.unit)}</small>`}</strong>
            ${product.formats ? `<div class="lux-product-formats" data-product-formats><label>${localized("规格", "Format")}<select data-product-format aria-label="${localized("选择包装规格", "Choose a packaging format")}">${product.formats.map((format) => `<option value="${format.id}" data-details="${luxEscapeProductHtml(format.details)}"${format.id === product.defaultFormat ? " selected" : ""}>${luxEscapeProductHtml(format.label)}</option>`).join("")}</select></label><p data-format-details>${luxEscapeProductHtml(product.formats.find((format) => format.id === product.defaultFormat).details)}</p></div>` : ""}
            ${product.available === false || Number.isFinite(product.stockQuantity) ? `<small class="lux-product-stock">${luxEscapeProductHtml(product.available === false ? labels.unavailable : `${product.stockQuantity} ${labels.stock}`)}</small>` : ""}
            <div class="lux-product-purchase">
              ${product.available === false ? `<button type="button" disabled>${luxEscapeProductHtml(labels.unavailable)}</button>` : `<button type="button" class="lux-product-buy-link" data-buy-soon>${luxEscapeProductHtml(localized("立即购买", "Buy Now"))}</button><a class="lux-product-quote-link" data-quote-location="product_dialog" data-product-quote="${luxEscapeProductHtml(luxQuoteDetails(product).name)}" href="${luxEscapeProductHtml(luxQuoteHref(product))}">${luxEscapeProductHtml(localized("企业报价", "Business Quote"))}</a>`}
            </div>
            ${product.specificationPdf && product.cataloguePdf ? `<nav class="lux-product-downloads"><a href="${luxEscapeProductHtml(product.specificationPdf)}" download>${localized("下载包装规格表 PDF", "Download the Packing Specification PDF")}${documentSuffix("specificationPdf")}</a><a href="${luxEscapeProductHtml(product.cataloguePdf)}" download>${localized("下载 TinCaviar 产品目录 PDF", "Download the TinCaviar Product Catalogue PDF")}${documentSuffix("cataloguePdf")}</a>${summaryLink}</nav>`
              : (product.cataloguePdf || summaryLink) ? `<nav class="lux-product-downloads">${product.cataloguePdf ? `<a href="${luxEscapeProductHtml(product.cataloguePdf)}" download>${localized("下载产品目录 PDF", "Download the Product Catalogue PDF")}${documentSuffix("cataloguePdf")}</a>` : ""}${summaryLink}</nav>` : ""}
          </div>
          <div class="lux-product-summary lux-product-after-purchase">
            ${product.bodySlots?.summaryHtml ? `<div class="lux-product-compare-action"><button type="button" class="lux-compare-toggle" data-product-compare="${luxEscapeProductHtml(id)}" aria-pressed="false">${localized("加入对比", "Add to Compare")}</button><button type="button" class="lux-compare-toggle" data-compare-open data-compare-inline-open hidden>${localized("查看", "View")}</button></div>` : ""}
            ${window.LUXUREAT_SHARED?.productWechatHtml || ""}
          </div>
        </section>
        ${mediaRow}
        ${product.showcaseVideoUrls?.length ? `<div class="lux-product-showcase-videos${product.showcaseVideoUrls.length === 5 ? " has-five" : ""}${product.showcaseLayout === "portrait" ? " is-portrait" : ""}" aria-label="${luxEscapeProductHtml(localized("产品视频", "Product videos"))}">${product.showcaseVideoUrls.map((videoId, index) => `<video style="--lux-media-ratio: ${product.showcaseVideoRatios[index]}; flex-grow: ${product.showcaseVideoRatios[index]}; aspect-ratio: ${product.showcaseVideoRatios[index]}" data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="${luxEscapeProductHtml(product.videoPosters?.[videoId] || "")}" aria-label="${luxEscapeProductHtml(product.title)} ${luxEscapeProductHtml(localized("视频", "video"))} ${index + 1}"><source data-src="${luxEscapeProductHtml(videoId)}" type="${videoType(videoId)}"></video>`).join("")}</div>` : ""}
        <section class="lux-product-specs${product.details ? " has-label-details" : ""}${product.series === "TrufflElixir" ? " is-elixir" : ""}">
          ${(product.bodySlots?.facts || product.details || product.specs.map((value, index) => ({ label: labels.specs[index], value }))).map((item) => `<div${item.values || item.nutrition ? ' class="lux-product-nutrition"' : ""}><span>${item.labelHtml ?? luxEscapeProductHtml(item.label)}</span>${item.values ? `<strong>${item.values.map(luxEscapeProductHtml).join(lang === "zh" ? "；" : "; ")}</strong>` : `<strong>${item.valueHtml ?? luxEscapeProductHtml(item.value)}</strong>`}</div>`).join("")}
        </section>
        <section class="lux-product-story${product.storageImages?.length && product.storageImages.every(image => image.thumbSrc === image.src) ? " has-uniform-gallery" : ""}">
          <h3>${labels.story}</h3>

          ${product.bodySlots ? luxProductBodyHtml(product.bodySlots.proseHtml) : product.descriptionSections ? `<div class="lux-caviar-description">${product.descriptionSections.map((section) => `<section><h4>${luxEscapeProductHtml(section.title)}</h4><ul>${section.items.map((item) => `<li>${luxEscapeProductHtml(item)}</li>`).join("")}</ul></section>`).join("")}</div>` : (product.detailDescription || product.desc).split(/\n\s*\n/).map((paragraph) => `<p>${luxEscapeProductHtml(paragraph)}</p>`).join("")}
          ${caviar ? "" : storyAndLinks}
          ${videos.length ? `<div class="lux-product-videos" aria-label="${luxEscapeProductHtml(localized("产品视频", "Product videos"))}">${videos.map((videoId, index) => `<video data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="${luxEscapeProductHtml(product.videoPosters?.[videoId] || "")}" aria-label="${luxEscapeProductHtml(product.title)} ${luxEscapeProductHtml(localized("视频", "video"))} ${index + 1}"><source data-src="${luxEscapeProductHtml(videoId)}" type="${videoType(videoId)}"></video>`).join("")}</div>` : ""}
          ${product.videoNotes ? `<div class="lux-product-video-notes">${product.videoNotes.split(/\n\s*\n/).map((paragraph) => `<p>${luxEscapeProductHtml(paragraph)}</p>`).join("")}</div>` : ""}
          ${product.storageImages?.length ? `<div class="lux-product-storage-gallery${product.category === "caviar" ? " is-caviar" : ""}${product.storageImages.some((image) => image.type === "video") ? " has-videos" : ""}" style="--lux-storage-count: ${product.storageImages.length}">${product.storageImages.map((image, index) => image.type === "video" ? `<div data-storage-image="${index}" class="${index === 0 ? "is-active" : ""}"><video data-lux-autoplay muted loop playsinline webkit-playsinline preload="none" poster="${luxEscapeProductHtml(image.poster)}" aria-label="${luxEscapeProductHtml(product.title)} ${index + 1}"><source data-src="${luxEscapeProductHtml(image.src)}" type="${videoType(image.src)}"></video></div>` : `<picture data-storage-image="${index}" class="${index === 0 ? 'is-active' : ''}"><source media="(max-width: 720px)" srcset="${luxEscapeProductHtml(image.mobileSrc)}"><img width="1200" height="675" loading="lazy" decoding="async" src="${luxEscapeProductHtml(image.src)}" alt="${luxEscapeProductHtml(image.alt ?? `${product.title} · ${localized("料理应用参考", "Serving inspiration")} ${index + 1}`)}"></picture>`).join("")}<div class="lux-product-storage-thumbs">${product.storageImages.map((image, index) => `<button type="button" data-storage-index="${index}" aria-pressed="${index === 0}" aria-label="${luxEscapeProductHtml(`${product.title} · ${localized("料理应用参考", "Serving inspiration")} ${index + 1}`)}"><img width="120" height="120" loading="lazy" decoding="async" src="${luxEscapeProductHtml(image.poster || image.thumbSrc || image.mobileSrc)}" alt="${luxEscapeProductHtml(image.alt || product.imageAlt || product.title)}"></button>`).join("")}</div></div>` : ""}
          ${product.storageNotes ? `<div class="lux-product-storage-notes">${product.storageNotes.split(/\n\s*\n/).map((paragraph) => `<p>${luxEscapeProductHtml(paragraph)}</p>`).join("")}</div>` : ""}
          ${caviar ? storyAndLinks : ""}
        </section>
        ${summaryBlock}
        ${luxProductRecommendations(products, id, product, lang, labels, false)}
      </article>`;
    // Keep the photo pair between sections, outside the next heading and its divider.
    if (caviar && product.storyMedia?.length === 2 && product.storyMedia.every(item => item.type === "image")) {
      const sections = template.content.querySelectorAll(".lux-product-story > .lux-caviar-description > section");
      const row = template.content.querySelector(".lux-product-story > .lux-elixir-story-videos");
      if (row && sections.length > 1) sections[Math.ceil(sections.length / 2)].before(row);
    }
    template.content.querySelectorAll('img').forEach(image => {
      const attributes = product.responsiveImages?.[image.getAttribute('src')];
      if (!attributes || image.srcset) return;
      Object.entries(attributes).forEach(([name, value]) => { if (value) image.setAttribute(name, value); });
      image.sizes = image.closest('.lux-product-thumbs') ? '90px' : image.closest('.lux-product-storage-thumbs') ? 'auto, 230px' : `${image.loading === 'lazy' ? 'auto, ' : ''}(max-width: 767px) calc(100vw - 56px), 50vw`;
    });
    template.content.querySelectorAll('video[poster]').forEach(video => {
      const poster = video.getAttribute('poster');
      if (!poster) return;
      video.dataset.luxPoster = poster;
      const attributes = product.responsiveImages?.[poster];
      if (attributes?.srcset) video.dataset.luxPosterSrcset = attributes.srcset;
      ['width', 'height'].forEach(name => { if (attributes?.[name] && !video.getAttribute(name)) video.setAttribute(name, attributes[name]); });
      video.removeAttribute('poster');
    });
    body.replaceChildren(template.content);
    window.luxPrioritizeReaderImages?.(body.firstElementChild, ".lux-product-thumbs img");
    window.dispatchEvent(new Event("lux:product-rendered"));
    window.luxTrack?.("view_item", {
      currency: product.currency,
      value: Number(product.amount) || 0,
      items: [{ item_id: product.id, item_name: product.title }],
    });
    backButton.textContent = labels.back;
    window.luxUpdateReaderBack?.(body, backButton, "product", productStack.length);
    closeButton.textContent = labels.close;
    const recentGrid = detail.querySelector(".lux-product-recent-grid");
    if (recentGrid) {
      recentGrid.addEventListener("scroll", syncRecentNav, { passive: true });
      requestAnimationFrame(syncRecentNav);
    }
    detail.hidden = false;
    luxBindProductOverview(body, lang);
    document.body.classList.add("lux-reader-open");
    body.focus();
    body.scrollTop = 0;
    if (push) {
      const state = { ...history.state, luxProduct: id, luxProductParents: productStack.slice() };
      // Keep linked product views in one entry so Close can return to the source page.
      if (state.luxLinkArrival?.panel === "product") history.replaceState(state, "", `#product-${id}`);
      else history.pushState(state, "", `#product-${id}`);
      openedByPush = true;
    }
    window.luxRestoreLinkPosition?.(body);
    observeGallery();
  };
  detail.addEventListener("click", (event) => {
    const summaryLink = event.target.closest("[data-product-summary-link]");
    if (summaryLink) {
      event.preventDefault();
      const target = summaryLink.getAttribute("href");
      if (!["#lux-product-information", "#lux-product-faq", "#lux-product-label"].includes(target)) return;
      const summary = body.querySelector(target);
      summary?.scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "start" });
      summary?.focus({ preventScroll: true });
      return;
    }
    const productBack = event.target.closest("[data-product-back]");
    if (productBack) {
      const previous = productStack.pop();
      if (previous) {
        history.replaceState({ ...history.state, luxProduct: previous.id, luxProductParents: productStack.slice() }, "", `#product-${previous.id}`);
        render(previous.id, false).then(() => {
          if (!detail.hidden && currentProductId === previous.id) window.luxRestoreReaderPosition(body, previous.position);
        });
      } else window.luxCloseLinkedPage?.("product");
      return;
    }
  });
  const close = () => {
    detailRequest++;
    detailController?.abort();
    detail.querySelector(".lux-product-stage video")?.pause();
    detail.hidden = true;
    detail.querySelector("[data-share-qr]").hidden = true;
    document.body.classList.remove("lux-reader-open");
    if (location.hash.startsWith("#product-")) history.replaceState(null, "", `${location.pathname}${location.search}`);
    openedByPush = false;
    currentProductId = "";
    productStack.length = 0;
  };

  const dismiss = () => { if (!window.luxCloseLinkedPage?.("product")) close(); };

  window.addEventListener("resize", syncRecentNav);

  document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-product-open]");
    if (!trigger) return;
    const productId = trigger.dataset.productOpen;
    if (!products[productId]) return;
    if (trigger.href && (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || new URL(trigger.href, location.href).origin !== location.origin)) return;
    event.preventDefault();
    render(productId, true);
  });
  document.addEventListener("keydown", (event) => {
    if (!["Enter", " "].includes(event.key)) return;
    const trigger = event.target.closest('[data-product-open][role="button"]');
    if (!trigger || !products[trigger.dataset.productOpen]) return;
    event.preventDefault();
    render(trigger.dataset.productOpen, true);
  });
  detail.querySelectorAll("[data-product-close]").forEach((button) => button.addEventListener("click", dismiss));
  window.addEventListener("popstate", () => {
    if (detail.hidden) detailRequest++;
    else close();
  });
  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    if (imageLightbox.open) {
      event.preventDefault();
      imageLightbox.close();
      return;
    }
    if (detail.hidden) detailRequest++;
    else dismiss();
  });

  const initialId = hash.replace(/^#product-/, "") || Object.keys(products).find((key) => key.startsWith(`${lang}-`) && products[key].id === requestedProduct) || "";
  if (products[initialId]) {
    const state = history.state;
    if (state?.luxProduct === initialId && Array.isArray(state.luxProductParents)) productStack.push(...state.luxProductParents);
    render(initialId, false);
  }
}



if (document.readyState === "complete") initLuxProductDetails();
else document.addEventListener("DOMContentLoaded", initLuxProductDetails, { once: true });
