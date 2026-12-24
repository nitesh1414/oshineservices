// Run with node --test tests/homepage-theme.test.js
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { runInNewContext } = require('node:vm');

const script = readFileSync(join(__dirname, '../js/theme.js'), 'utf8');

// Run the pre-paint script without a browser or a dependency on the machine's time zone.
function visit(time, stored = null) {
  let now = Date.parse('2026-12-24T' + time + '+05:30');
  let timer;
  const root = { dataset: {} };
  runInNewContext(script, {
    Date: class extends Date { constructor() { super(now); } },
    document: { documentElement: root, addEventListener() {} },
    window: { addEventListener() {} },
    localStorage: { getItem: () => stored },
    setTimeout(callback, delay) { timer = { callback, delay }; },
    clearTimeout() {}
  });
  return {
    get theme() { return root.dataset.theme; },
    advanceToSwitch() {
      now += timer.delay;
      timer.callback();
      return new Date(now).toISOString();
    }
  };
}

test('a fresh daytime visit uses light mode even with a legacy dark preference', () => {
  assert.equal(visit('12:00:00').theme, 'light');
  assert.equal(visit('12:00:00', 'dark').theme, 'light');
  assert.equal(visit('00:00:00', 'light').theme, 'dark');
});

test('an open homepage switches at 18:30 and 06:30 IST across midnight', () => {
  const page = visit('18:29:59.999');
  assert.equal(page.theme, 'light');
  assert.equal(page.advanceToSwitch(), '2026-12-24T13:00:00.000Z');
  assert.equal(page.theme, 'dark');
  assert.equal(page.advanceToSwitch(), '2026-12-25T01:00:00.000Z');
  assert.equal(page.theme, 'light');
});
