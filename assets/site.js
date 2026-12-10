document.addEventListener('DOMContentLoaded', () => {
  const menu = document.getElementById('menu');
  const button = document.querySelector('.menu-btn');
  if (menu && button) {
    const toggle = (open) => { menu.hidden = !open; button.setAttribute('aria-expanded', String(open)); button.classList.toggle('is-open', open); };
    button.addEventListener('click', () => toggle(menu.hidden));
    menu.addEventListener('click', (event) => { if (event.target.closest('a')) toggle(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') toggle(false); });
    document.addEventListener('click', (event) => { if (!menu.hidden && !menu.contains(event.target) && !button.contains(event.target)) toggle(false); });
  }
  const icon = document.querySelector('.menu-icon');
  if (icon) {
    const nav = document.createElement('nav');
    nav.className = 'site-mobile-nav'; nav.hidden = true; nav.id = 'site-menu';
    const services = new Set();
    document.querySelectorAll('.site-service-card').forEach(link => {
      if (!services.has(link.getAttribute('href'))) { services.add(link.getAttribute('href')); nav.appendChild(link.cloneNode(true)); }
    });
    const home = document.createElement('a'); home.href = 'index.php'; home.textContent = 'الرئيسية'; nav.prepend(home);
    icon.closest('header').appendChild(nav);
    icon.setAttribute('aria-controls','site-menu'); icon.setAttribute('aria-expanded','false');
    const toggle = () => { nav.hidden = !nav.hidden; icon.setAttribute('aria-expanded',String(!nav.hidden)); };
    icon.addEventListener('click',toggle);
    icon.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();toggle();}});
  }
  // Preview does not launch phone apps or record clicks.
  if (document.body.dataset.preview === 'true') document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (link && /^(tel:|https:\/\/wa\.me\/)/.test(link.getAttribute('href'))) event.preventDefault();
    if (link && link.hasAttribute('data-preview-group')) {
      event.preventDefault();
      window.parent.postMessage({type:'site-preview-group',group:link.dataset.previewGroup},new URL(document.baseURI).origin);
    } else if(link && /^(?:(?:khadimat|amilat|shghalat|tabakhat)-(?:month|hour)|index|privacy)\.php$/.test(link.getAttribute('href'))) {
      event.preventDefault();
      window.parent.postMessage({type:'site-preview-group',group:link.getAttribute('href').replace(/\.php$/,'')},new URL(document.baseURI).origin);
    }
  });
});
