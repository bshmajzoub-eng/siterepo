document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.site-request-form').forEach(form => {
    form.querySelector('fieldset').disabled = false;
    const message = form.elements.message;
    const links = [...form.querySelectorAll('[data-request-number]')];
    const status = form.querySelector('.site-request-status');
    const clean = value => value.trim().replace(/[\r\n\u0000-\u001f\u007f]/g, ' ');
    const update = () => {
      const city = clean(form.elements.city.value);
      const service = clean(form.elements.service.value);
      const lines = ['السلام عليكم، أود الاستفسار عن ' + service + '.', 'المدينة: ' + city];
      form.querySelectorAll('[data-request-label]').forEach(input => {
        if (clean(input.value)) lines.push(input.dataset.requestLabel + ': ' + clean(input.value));
      });
      lines.push('أرجو توضيح التوفر والمقابل والشروط قبل الاتفاق.');
      message.value = city ? lines.join('\n') : '';
      links.forEach(link => {
        link.setAttribute('aria-disabled', String(!city || !service));
        if (city && service) link.href = 'https://wa.me/' + link.dataset.requestNumber + '?text=' + encodeURIComponent(message.value);
        else link.removeAttribute('href');
      });
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', event => event.preventDefault());
    form.addEventListener('reset', () => { setTimeout(update, 0); status.textContent = ''; });
    links.forEach(link => link.addEventListener('click', event => {
      update();
      if (!form.reportValidity() || document.body.dataset.preview === 'true') {
        event.preventDefault(); event.stopImmediatePropagation();
        status.textContent = document.body.dataset.preview === 'true' ? 'هذه معاينة: يمكنك مراجعة الرسالة دون فتح واتساب أو تسجيل نقرة.' : 'اختر الخدمة وأدخل المدينة أولاً.';
      }
    }));
    links.forEach(link => link.addEventListener('keydown', event => {
      if (event.key === 'Enter' && !link.hasAttribute('href')) { event.preventDefault(); link.click(); }
    }));
    update();
  });
});
