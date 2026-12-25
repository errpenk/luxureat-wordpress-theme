// srcset errors do not automatically retry src. Restore the original
// responsive candidates once, including for dynamically inserted cards.
document.addEventListener('error', event => {
  const img = event.target;
  const prefix = '__LUXUREAT_CDN__';
  if (!(img instanceof HTMLImageElement) || !img.currentSrc.startsWith(prefix) ||
      !img.srcset.includes(prefix)) return;
  img.srcset = img.srcset.split(prefix).join('').replace(/%3Fv%3D\d+(?=\s)/gi, '');
}, true);
