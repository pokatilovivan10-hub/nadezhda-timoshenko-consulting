(() => {
  const target=document.getElementById('payment-status'); const order=new URLSearchParams(location.search).get('order');
  if (!order || !window.PAYMENT_STATUS_API_URL) { target.textContent='Статус оплаты уточняется. Если деньги были списаны, Надежда свяжется с вами после подтверждения банка.'; return; }
  fetch(`${window.PAYMENT_STATUS_API_URL}?order=${encodeURIComponent(order)}`).then(r=>r.json()).then(data=>{
    target.textContent=data.paid ? 'Оплата подтверждена банком.' : 'Оплата пока не подтверждена банком. Если деньги были списаны, статус обновится после обработки.';
  }).catch(()=>{ target.textContent='Статус оплаты уточняется. Не повторяйте оплату, если деньги были списаны.'; });
})();
