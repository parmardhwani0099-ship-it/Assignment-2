'use strict';
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      const message = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });
  document.querySelectorAll('[data-filter-form]').forEach((form) => {
    form.querySelectorAll('[data-auto-submit]').forEach((control) => {
      control.addEventListener('change', () => form.requestSubmit());
    });
    const reset = form.querySelector('[data-reset-filters]');
    if (reset) reset.addEventListener('click', () => { window.location.href = window.location.pathname; });
  });
});
