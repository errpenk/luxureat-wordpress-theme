// Start the current reader's WordPress requests while its deferred scripts load.
(() => {
  const {kind, source, lang, url, index} = __LUXUREAT_ENTRY__;
  if (typeof fetch !== "function" || navigator.connection?.saveData || /(^|-)2g$/.test(navigator.connection?.effectiveType || "")) return;
  if (!["blog", "recipe", "news"].includes(kind) || !["zh", "en"].includes(lang) || !/^[a-z0-9-]+$/.test(source || "")) return;
  if (kind !== "news" && !source.startsWith(lang + (kind === "blog" ? "-academy-" : "-recipe-"))) return;
  if (location.hash && location.hash !== (kind === "news" ? "#news-" : "#reader-") + source) return;

  const requests = new Map();
  const start = (href, cache) => {
    if (!href?.startsWith(location.origin + "/")) return;
    const request = fetch(href, {cache}).catch(() => null);
    const entry = {request, expires: Date.now() + 30000};
    requests.set(href, entry);
    setTimeout(() => { if (requests.get(href) === entry) requests.delete(href); }, 30000);
  };
  start(url, "no-store");
  if (kind === "blog") start(index, "no-cache");
  window.luxEntryPrefetch = requests;
})();
