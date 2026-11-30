'use strict';

document.addEventListener('DOMContentLoaded', () => {
  // Confirm irreversible actions before allowing a form or link to proceed.
  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      const message = element.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  // Auto-submit only controls explicitly marked by the page.
  document.querySelectorAll('[data-filter-form]').forEach((form) => {
    form.querySelectorAll('[data-auto-submit]').forEach((control) => {
      control.addEventListener('change', () => form.requestSubmit());
    });
    const reset = form.querySelector('[data-reset-filters]');
    if (reset) {
      reset.addEventListener('click', () => {
        window.location.assign(window.location.pathname);
      });
    }
  });

  // Prevent accidental double submission of data-changing forms.
  document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
      const submit = form.querySelector('button[type="submit"],button:not([type])');
      if (submit) {
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        submit.dataset.originalText = submit.textContent;
        submit.textContent = 'Please wait…';
      }
    });
  });
});
