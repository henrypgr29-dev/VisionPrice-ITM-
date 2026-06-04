document.addEventListener('click', (e) => {
  const t = e.target.closest('[data-confirm]');
  if (t && !confirm(t.getAttribute('data-confirm') || '¿Continuar?')) e.preventDefault();
});
