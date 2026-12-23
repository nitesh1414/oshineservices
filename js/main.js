const menu = document.querySelector('.menu');
const nav = document.querySelector('nav');
const header = document.querySelector('header');
const themeSwitch = document.querySelector('.theme-switch');
const root = document.documentElement;

function updateThemeLabel() {
  const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
  themeSwitch.title = 'Switch to ' + next + ' mode';
  themeSwitch.setAttribute('aria-label', themeSwitch.title);
}

updateThemeLabel();
themeSwitch.addEventListener('click', () => {
  root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
  updateThemeLabel();
  try {
    localStorage.setItem('oshin-theme', root.dataset.theme);
  } catch { /* The switch still works when storage is disabled. */ }
});

function setMenu(open) {
  menu.setAttribute('aria-expanded', String(open));
  nav.classList.toggle('open', open);
}

menu.addEventListener('click', () => {
  setMenu(!nav.classList.contains('open'));
  if (nav.classList.contains('open')) nav.querySelector('a').focus();
});
document.addEventListener('click', event => {
  if (!menu.contains(event.target) && nav.classList.contains('open')) setMenu(false);
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && nav.classList.contains('open')) {
    setMenu(false);
    menu.focus();
  }
});
document.addEventListener('focusin', event => {
  if (nav.classList.contains('open') && !header.contains(event.target)) setMenu(false);
});

const sections = document.querySelectorAll('main, main section[id], footer');
function updateNavigation() {
  const atEnd = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 1;
  let current = 'home';
  const top = header.offsetHeight + 8;
  for (const section of sections) {
    if (section.getBoundingClientRect().top <= top) current = section.id;
  }
  if (atEnd) {
    // On tall screens both the studio and footer can fit in the final viewport.
    current = location.hash === '#about' && document.querySelector('#about').getBoundingClientRect().top >= header.offsetHeight - 1
      ? 'about' : 'contact';
  }
  const active = nav.querySelector('[aria-current]');
  if (active.hash !== '#' + current) {
    active.removeAttribute('aria-current');
    nav.querySelector('a[href="#' + current + '"]').setAttribute('aria-current', 'location');
  }
}
window.addEventListener('scroll', updateNavigation, { passive: true });
window.addEventListener('resize', updateNavigation);
window.addEventListener('hashchange', updateNavigation);
updateNavigation();

const quote = document.querySelector('#quote');
const service = document.querySelector('#service');
const details = document.querySelector('#details');
document.querySelectorAll('[data-quote]').forEach(link => {
  link.addEventListener('click', event => {
    event.preventDefault();
    service.value = link.dataset.quote || 'General enquiry';
    quote.showModal();
    (link.dataset.quote ? details : service).focus();
  });
});

document.querySelector('#quote-form').addEventListener('submit', event => {
  event.preventDefault();
  const subject = encodeURIComponent('Quote request — ' + service.value);
  const body = encodeURIComponent('Hello Oshin Services,\n\n' + details.value.trim());
  window.location.href = 'mailto:admin@oshinservices.in?subject=' + subject + '&body=' + body;
});

document.querySelector('.map-link').addEventListener('click', event => {
  event.preventDefault();
  document.querySelector('#map').showModal();
});

const login = document.querySelector('#popup');
const loginError = document.querySelector('#loginError');
document.querySelector('#admin').addEventListener('click', event => {
  event.preventDefault();
  login.showModal();
});

// The document portal redirects failed sign-ins to ?login=failed#popup.
function openLinkedDialog() {
  const url = new URL(location.href);
  const failed = url.searchParams.get('login') === 'failed';
  if (failed || url.hash === '#popup') {
    loginError.hidden = !failed;
    login.showModal();
    url.searchParams.delete('login');
  } else if (url.hash === '#quote') {
    quote.showModal();
  } else {
    return;
  }
  url.hash = '';
  history.replaceState(null, '', url);
}
openLinkedDialog();
window.addEventListener('hashchange', openLinkedDialog);
login.addEventListener('close', () => {
  login.querySelector('form').reset();
  loginError.hidden = true;
});

document.querySelectorAll('dialog').forEach(dialog => {
  dialog.querySelector('.dismiss').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) return;
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right ||
        event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
  });
});
