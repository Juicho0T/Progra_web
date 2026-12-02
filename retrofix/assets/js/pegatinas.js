// RetroFix · animaciones del sistema de stickers.
// El contenido es visible por defecto: solo si el navegador permite movimiento se oculta
// lo que está fuera de la pantalla y se muestra con una entrada escalonada al llegar a él.
(() => {
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const selectores = '.section-title, .service-grid > *, .steps > article, .product-grid > *, .plan-grid > *, .grid > *, .metrics > div, .admin-priorities > *, .admin-tools > *, .record-list > *, .trade-banner, .about h2, .about > p, .about .platforms, .detail-main > *, .detail-side > *, .admin-request, .table-wrap, .quick-links';
  let pendientes = [...document.querySelectorAll(selectores)].filter(el => el.getBoundingClientRect().top > window.innerHeight * 0.92);
  if (!pendientes.length) return;
  document.documentElement.classList.add('anim');

  const mostrar = el => {
    if (el.classList.contains('is-visible')) return;
    const hermanos = [...el.parentElement.children].filter(h => h.classList.contains('reveal') && !h.classList.contains('is-visible'));
    el.style.transitionDelay = Math.min(Math.max(0, hermanos.indexOf(el)), 6) * 70 + 'ms';
    el.classList.add('is-visible');
    pendientes = pendientes.filter(p => p !== el);
    visto.unobserve(el);
  };
  const visto = new IntersectionObserver(entradas => entradas.forEach(e => { if (e.isIntersecting) mostrar(e.target); }), { rootMargin: '0px 0px -4% 0px', threshold: 0 });

  // Respaldo: si el usuario salta de golpe (tecla Fin, enlace interno) un elemento puede pasar de
  // abajo a arriba sin llegar a "verse"; cualquier elemento ya alcanzado se muestra igual.
  let programado = false;
  const revisar = () => {
    programado = false;
    pendientes.filter(el => el.getBoundingClientRect().top < window.innerHeight).forEach(mostrar);
    if (!pendientes.length) window.removeEventListener('scroll', alDesplazar);
  };
  const alDesplazar = () => { if (!programado) { programado = true; requestAnimationFrame(revisar); } };
  window.addEventListener('scroll', alDesplazar, { passive: true });

  pendientes.forEach(el => { el.classList.add('reveal'); visto.observe(el); });
  // Al imprimir, todo el contenido se muestra de inmediato.
  window.addEventListener('beforeprint', () => [...pendientes].forEach(mostrar));
})();
