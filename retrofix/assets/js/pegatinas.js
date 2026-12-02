// RetroFix · animaciones del sistema de stickers.
// El contenido es visible por defecto: solo si el navegador permite movimiento se oculta
// lo que está fuera de la pantalla y se muestra con una entrada escalonada al llegar a él.
(() => {
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const selectores = '.section-title, .service-grid > *, .steps > article, .product-grid > *, .plan-grid > *, .grid > *, .metrics > div, .admin-priorities > *, .admin-tools > *, .record-list > *, .trade-banner, .about h2, .about > p, .about .platforms, .detail-main > *, .detail-side > *, .admin-request, .table-wrap, .quick-links';
  const elementos = [...document.querySelectorAll(selectores)].filter(el => el.getBoundingClientRect().top > window.innerHeight * 0.92);
  if (!elementos.length) return;
  document.documentElement.classList.add('anim');
  const visto = new IntersectionObserver(entradas => {
    entradas.filter(e => e.isIntersecting).forEach(e => {
      const hermanos = [...e.target.parentElement.children].filter(h => h.classList.contains('reveal'));
      const orden = Math.max(0, hermanos.indexOf(e.target));
      e.target.style.transitionDelay = Math.min(orden, 6) * 70 + 'ms';
      e.target.classList.add('is-visible');
      visto.unobserve(e.target);
    });
  }, { rootMargin: '0px 0px -4% 0px', threshold: 0 });
  elementos.forEach(el => { el.classList.add('reveal'); visto.observe(el); });
})();
