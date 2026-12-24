(() => {
    const { lightAt, darkAt, timeZone } = document.currentScript.dataset;
    function minutesSinceMidnight(time) {
        const [hour, minute] = time.split(':').map(Number);
        return hour * 60 + minute;
    }
    const lightMinutes = minutesSinceMidnight(lightAt);
    const darkMinutes = minutesSinceMidnight(darkAt);
    const clock = new Intl.DateTimeFormat('en-GB', {
        timeZone, hourCycle: 'h23', hour: '2-digit', minute: '2-digit',
        year: 'numeric', month: '2-digit', day: '2-digit'
    });
    const calendar = document.querySelector('.dashboard-heading time');
    const themeColor = document.querySelector('meta[name="theme-color"]');
    let timer;

    function syncDashboard() {
        const now = new Date();
        const local = Object.fromEntries(clock.formatToParts(now).map(part => [part.type, part.value]));
        const minutes = Number(local.hour) * 60 + Number(local.minute);
        const dark = minutes < lightMinutes || minutes >= darkMinutes;
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        themeColor.content = getComputedStyle(document.body).getPropertyValue('--surface').trim();

        const today = [local.year, local.month, local.day].join('-');
        if (calendar.dateTime !== today) {
            calendar.dateTime = today;
            calendar.querySelector('span').textContent = now.toLocaleDateString('en-IN', { timeZone, dateStyle: 'full' });
        }

        // Midnight updates the calendar while the overnight theme stays dark.
        const next = [lightMinutes, darkMinutes, 24 * 60].find(time => time > minutes);
        const delay = (next - minutes) * 60000 - now.getSeconds() * 1000 - now.getMilliseconds();
        clearTimeout(timer);
        timer = setTimeout(syncDashboard, delay);
    }

    syncDashboard();
    window.addEventListener('pageshow', event => {
        if (event.persisted) syncDashboard();
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncDashboard();
    });
})();
