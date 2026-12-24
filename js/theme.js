(() => {
  const root = document.documentElement;
  const clock = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Kolkata', hourCycle: 'h23', hour: '2-digit', minute: '2-digit'
  });
  const lightAt = 6 * 60 + 30;
  const darkAt = 18 * 60 + 30;
  const key = 'oshin-theme';
  let button;
  let timer;
  let override;

  // Older preferences have no expiry and must not override the daily schedule.
  try {
    override = JSON.parse(localStorage.getItem(key));
  } catch { /* Storage may be disabled or contain a legacy theme name. */ }

  function syncTheme(toggle = false) {
    const now = new Date();
    const [hour, minute] = clock.format(now).split(':').map(Number);
    const minutes = hour * 60 + minute;
    const daytime = minutes >= lightAt && minutes < darkAt;
    const next = [lightAt, darkAt, lightAt + 24 * 60].find(time => time > minutes);
    const delay = (next - minutes) * 60000 - now.getSeconds() * 1000 - now.getMilliseconds();
    const until = now.getTime() + delay;

    if (toggle) {
      override = { theme: root.dataset.theme === 'dark' ? 'light' : 'dark', until };
      try {
        localStorage.setItem(key, JSON.stringify(override));
      } catch { /* Keep the choice in this tab when storage is unavailable. */ }
    }

    let theme = daytime ? 'light' : 'dark';
    if (override?.until === until && ['light', 'dark'].includes(override.theme)) {
      theme = override.theme;
    }
    root.dataset.theme = theme;
    if (button) {
      button.title = theme === 'light' ? 'Switch to dark mode' : 'Switch to light mode';
      button.setAttribute('aria-label', button.title);
    }
    clearTimeout(timer);
    timer = setTimeout(syncTheme, delay);
  }

  syncTheme();
  document.addEventListener('DOMContentLoaded', () => {
    button = document.querySelector('.theme-switch');
    button.addEventListener('click', () => syncTheme(true));
    syncTheme();
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) syncTheme();
  });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) syncTheme();
  });
})();
