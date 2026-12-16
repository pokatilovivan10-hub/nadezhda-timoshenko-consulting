(() => {
  const endpoint = window.PAYMENT_API_URL;
  document.querySelectorAll('[data-payment-package]').forEach((button) => {
    button.addEventListener('click', async (event) => {
      event.preventDefault();
      if (button.dataset.busy === '1') return;
      if (!endpoint) { alert('Приём оплаты подключается.'); return; }
      const email = window.prompt('Укажите e-mail для кассового чека');
      if (!email) return;
      button.dataset.busy = '1';
      button.setAttribute('aria-busy', 'true');
      button.setAttribute('disabled', 'disabled');
      try {
        const response = await fetch(endpoint, { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({package: button.dataset.paymentPackage, email}) });
        const data = await response.json();
        if (!response.ok || !data.paymentUrl) throw new Error(data.error || 'payment_init_failed');
        window.location.assign(data.paymentUrl);
      } catch (error) {
        alert('Не удалось открыть форму оплаты. Попробуйте позже или свяжитесь с Надеждой.');
      } finally { button.dataset.busy = ''; button.removeAttribute('aria-busy'); button.removeAttribute('disabled'); }
    });
  });
})();
