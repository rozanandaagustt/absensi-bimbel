if ('serviceWorker' in navigator) {
  // Skrip ini ada di assets/js/, jadi sw.js berada dua tingkat di atasnya.
  const sw = new URL('../../sw.js', document.currentScript.src);
  window.addEventListener('load', () => navigator.serviceWorker.register(sw).catch(() => {}));
}
