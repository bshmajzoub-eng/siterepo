document.addEventListener('click', function (event) {
  if (event.defaultPrevented || document.body?.dataset.preview === 'true') return;
  const link = event.target.closest('a[href]');
  if (!link) return;
  const href = link.getAttribute('href');
  const isCall = href.startsWith('tel:');
  const isWhatsApp = href.startsWith('https://wa.me/');
  if (link.hasAttribute && link.hasAttribute('data-provider')) {
    // A visit to a finance company's own site: recorded, but it is not a contact with the advertiser.
    const record = new URL('set_counter_hour.php', window.location.href);
    record.searchParams.set('button_type', 'provider');
    record.searchParams.set('design', document.body?.dataset.reportDesign || '');
    fetch(record, {method: 'GET', keepalive: true, cache: 'no-store'}).catch(() => {});
    return;
  }
  if (!isCall && !isWhatsApp) return;
  const floating = link.matches('.floating-btn, .fab--call, .fab--wa, .fab-circle, .dock__btn');
  const type = isCall ? (floating ? 'call_fab' : 'call_normal') : (floating ? 'whatsapp_fab' : 'whatsapp_normal');
  const url = new URL('set_counter_hour.php', window.location.href);
  url.searchParams.set('button_type', type);
  const page = new URL(window.location.href);
  const query = new URLSearchParams();
  for (const key of ['activity', 'group']) if (page.searchParams.has(key)) query.set(key, page.searchParams.get(key));
  const path = page.pathname.endsWith('/') ? page.pathname + 'index.php' : page.pathname;
  url.searchParams.set('page_path', path + (query.size ? '?' + query.toString() : ''));
  url.searchParams.set('button_location', link.closest?.('.site-request-form') ? 'request_form' : (floating ? 'floating' : 'inline'));
  url.searchParams.set('design', document.body?.dataset.reportDesign || '');
  const trafficView = document.body?.dataset.trafficView;
  if (typeof trafficView === 'string' && /^[a-f0-9]{64}$/.test(trafficView)) url.searchParams.set('traffic_view', trafficView);
  fetch(url, {method: 'GET', keepalive: true, cache: 'no-store'}).catch(() => {});
  // Explicitly enabled only after production container/privacy review. Never send href or message.
  if (document.body?.dataset.measurementEnabled !== 'true') return;
  let context;
  try { context = JSON.parse(document.body.dataset.measurementContext || '{}'); } catch { return; }
  const safeId = value => typeof value === 'string' && /^[a-z][a-z0-9_]{0,63}$/.test(value);
  if (!safeId(context.activity_type) || !safeId(context.page_group)) return;
  const measurement = {
    event: 'contact_click',
    contact_method: isCall ? 'phone' : 'whatsapp',
    button_location: link.closest?.('.site-request-form') ? 'request_form' : (floating ? 'floating' : 'inline'),
    number_slot: link.hasAttribute?.('data-secondary') ? 'secondary' : 'primary',
    activity_type: context.activity_type,
    page_group: context.page_group,
    service_city: 'unspecified'
  };
  if (typeof context.page_path === 'string' && /^\/[a-z0-9_/-]+\.php$/.test(context.page_path)) measurement.page_path = context.page_path;
  const form = link.closest?.('.site-request-form');
  if (form) {
    const service = form.querySelector?.('[name="service"]')?.value;
    const selected = context.services && Object.prototype.hasOwnProperty.call(context.services, service) ? context.services[service] : null;
    if (selected && safeId(selected.group)) measurement.requested_group = selected.group;
    if (selected && ['month', 'hour'].includes(selected.period)) measurement.service_period = selected.period;
    const city = form.querySelector?.('[name="city"]')?.value;
    if (Array.isArray(context.cities) && context.cities.includes(city)) measurement.service_city = city;
  }
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push(measurement);
});
