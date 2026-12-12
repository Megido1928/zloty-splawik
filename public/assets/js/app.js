// Proste potwierdzenia akcji destrukcyjnych w panelu sprzedawcy i koszyku
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('submit', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Czy na pewno wykonać tę operację?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
});
