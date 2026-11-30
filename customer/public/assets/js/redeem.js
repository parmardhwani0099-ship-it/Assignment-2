'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('redeemForm');
  if (!form) return;

  const codeInput = document.getElementById('code');
  const submitButton = document.getElementById('redeemButton');
  const messageBox = document.getElementById('redemptionMessage');
  const balanceElement = document.getElementById('pointsBalance');

  const showMessage = (message, type) => {
    messageBox.textContent = message;
    messageBox.className = `message ${type}`;
    messageBox.hidden = false;
  };

  codeInput.addEventListener('input', () => {
    codeInput.value = codeInput.value.toUpperCase().replace(/[^A-Z0-9-\s]/g, '');
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!codeInput.value.trim()) {
      showMessage('Please enter a reward code.', 'error');
      codeInput.focus();
      return;
    }

    submitButton.disabled = true;
    submitButton.textContent = 'Checking code…';
    messageBox.hidden = true;

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(form),
        credentials: 'same-origin'
      });
      const result = await response.json();

      if (response.ok && result.ok === true) {
        balanceElement.textContent = Number(result.balance).toLocaleString();
        showMessage(`Success! You earned ${result.points} points. Your new balance is ${Number(result.balance).toLocaleString()}.`, 'success');
        codeInput.value = '';

        let historyBody = document.getElementById('historyBody');
        if (!historyBody) {
          const historyTable = document.querySelector('.history-table');
          if (historyTable) {
            historyBody = document.createElement('tbody');
            historyBody.id = 'historyBody';
            historyTable.appendChild(historyBody);
          }
        }
        if (historyBody) {
          const row = document.createElement('tr');
          const date = document.createElement('td');
          const activity = document.createElement('td');
          const points = document.createElement('td');
          date.textContent = new Date().toLocaleString();
          activity.textContent = 'code redeem';
          points.textContent = `+${result.points}`;
          points.className = 'points-positive';
          row.append(date, activity, points);
          historyBody.prepend(row);
        }
      } else {
        showMessage(result.error || 'Invalid or already used code.', 'error');
      }
    } catch (error) {
      showMessage('Unable to contact the server. Please try again.', 'error');
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = 'Redeem code';
    }
  });
});
