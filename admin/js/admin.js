(function () {
  'use strict';
  var root = document.querySelector('.gfb');
  if (!root || !window.gfbaleAdmin) return;
  var $ = function (id) { return document.getElementById(id); };
  var form = $('gfb-form');
  var fa = function (n) { return Number(n).toLocaleString('fa-IR'); };
  var dirty = false, dirtyOther = false;

  function markDirty(e) {
    dirty = true;
    // پیام آزمایشی موفق، توکن و گروه را ذخیره می‌کند؛ بقیه تغییرات باید جدا دنبال شوند.
    if (!e || !e.target || ['gfb-token', 'gfb-chat'].indexOf(e.target.id) < 0) dirtyOther = true;
    $('gfb-dirty').hidden = false;
  }

  /* تب‌ها */
  var tabs = Array.prototype.slice.call(root.querySelectorAll('[role=tab]'));
  function openTab(tab, focus) {
    tabs.forEach(function (t) {
      var on = t === tab;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      $('gfb-panel-' + t.dataset.tab).hidden = !on;
    });
    $('gfb-work').hidden = tab.dataset.tab === 'log' || tab.dataset.tab === 'guide';
    $('gfb-current-tab').value = tab.dataset.tab;
    var url = new URL(location.href);
    url.searchParams.set('tab', tab.dataset.tab);
    history.replaceState(null, '', url);
    if (focus) tab.focus();
  }
  tabs.forEach(function (tab, i) {
    tab.addEventListener('click', function () { openTab(tab); });
    tab.addEventListener('keydown', function (e) {
      var step = e.key === 'ArrowLeft' ? 1 : e.key === 'ArrowRight' ? -1 : 0; // راست‌چین
      if (step) { e.preventDefault(); openTab(tabs[(i + step + tabs.length) % tabs.length], true); }
    });
  });

  /* فرم‌ها و فیلدها */
  var samples = {
    name: 'سارا احمدی', phone: '۰۹۱۲ ۰۰۰ ۰۰۰۰', email: 'sara@example.com', website: 'https://example.com',
    textarea: 'سلام، برای مشاوره با من تماس بگیرید.', number: '۲', date: '۱۴۰۵/۱۰/۰۹', time: '۱۰:۳۰',
    address: 'مشهد، بلوار سجاد', fileupload: 'https://example.com/file.pdf', checkbox: 'گزینه اول، گزینه دوم',
    select: 'گزینه اول', radio: 'گزینه اول', multiselect: 'گزینه اول، گزینه دوم', consent: 'موافقم'
  };
  var boxes = Array.prototype.slice.call(root.querySelectorAll('.gfb-formbox'));
  var previewBox = null;

  function picked(box) { return Array.prototype.slice.call(box.querySelectorAll('.gfb-chip input:checked')); }

  function syncBox(box) {
    var on = box.querySelector('.gfb-switch').checked;
    var chosen = picked(box);
    var total = box.querySelectorAll('.gfb-chip').length;
    box.classList.toggle('is-on', on);
    box.querySelector('.gfb-formbox__body').hidden = !on;
    box.querySelector('.gfb-count').textContent = on && total ? fa(chosen.length) + ' از ' + fa(total) + ' فیلد' : (on ? '' : 'خاموش');
    box.querySelector('.gfb-fieldlist').value = chosen.map(function (c) { return c.value; }).join(',');
    var none = box.querySelector('.gfb-none');
    if (none) none.hidden = chosen.length > 0;
  }

  function preview() {
    var box = previewBox && previewBox.classList.contains('is-on') ? previewBox
      : boxes.filter(function (b) { return b.classList.contains('is-on'); })[0];
    var lines = [];
    var title = $('gfb-title').value.trim();
    if (title) lines.push(title, '');
    if (box) {
      picked(box).forEach(function (c) { lines.push(c.dataset.label + ': ' + (samples[c.dataset.type] || 'پاسخ کاربر')); });
    } else {
      lines.push('نام: ' + samples.name, 'شماره تماس: ' + samples.phone);
    }
    lines.push('', 'منبع: ' + (box ? box.dataset.title : 'نام فرم'), 'شماره ثبت: ' + fa(128));
    $('gfb-pv-text').textContent = lines.join('\n');
  }

  boxes.forEach(function (box) {
    syncBox(box);
    box.addEventListener('change', function () { previewBox = box; syncBox(box); preview(); });
    box.querySelectorAll('[data-all]').forEach(function (button) {
      button.addEventListener('click', function () {
        box.querySelectorAll('.gfb-chip input').forEach(function (c) { c.checked = button.dataset.all === '1'; });
        previewBox = box; syncBox(box); preview(); markDirty();
      });
    });
  });
  $('gfb-title').addEventListener('input', preview);
  preview();

  /* ذخیره */
  form.addEventListener('input', markDirty);
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  var remove = $('gfb-token-remove');
  if (remove) remove.addEventListener('click', function () {
    // تأیید دومرحله‌ای بدون پنجره مرورگر
    if (!remove.dataset.armed) {
      remove.dataset.armed = '1';
      remove.textContent = 'حذف شود؟';
      setTimeout(function () { delete remove.dataset.armed; remove.textContent = 'حذف توکن'; }, 4000);
      return;
    }
    $('gfb-remove-token').value = '1';
    form.requestSubmit();
  });

  /* درخواست‌ها */
  function post(action, data) {
    var body = new FormData();
    body.append('action', action);
    body.append('nonce', gfbaleAdmin.nonce);
    Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
    return fetch(gfbaleAdmin.ajax, { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (!r || !r.success) throw new Error(r && typeof r.data === 'string' ? r.data : 'پاسخ سایت معتبر نبود؛ صفحه را تازه کنید.');
        return r.data;
      }, function () { throw new Error('ارتباط با سایت برقرار نشد؛ دوباره امتحان کنید.'); });
  }
  function busy(button, text, run) {
    var old = button.textContent;
    button.disabled = true; button.textContent = text;
    run().catch(function (e) { result(e.message, false); }).then(function () { button.disabled = false; button.textContent = old; });
  }
  function result(text, ok) {
    var box = $('gfb-result');
    box.textContent = text;
    box.className = 'gfb-msg ' + (ok ? 'is-ok' : 'is-bad');
    box.hidden = false;
  }
  function step(id, text) {
    var li = $(id);
    li.className = 'is-ok';
    li.querySelector('span').textContent = text;
  }

  $('gfb-test').addEventListener('click', function () {
    busy(this, 'در حال ارسال…', function () {
      return post('gfbale_test', { token: $('gfb-token').value, chat: $('gfb-chat').value, title: $('gfb-title').value }).then(function (d) {
        step('gfb-step-bot', d.bot); step('gfb-step-group', d.group);
        $('gfb-pv-bot').textContent = d.bot; $('gfb-pv-group').textContent = d.group;
        $('gfb-token').value = ''; $('gfb-token').placeholder = '••••••••••••••••';
        if (!dirtyOther) { dirty = false; $('gfb-dirty').hidden = true; }
        result('پیام آزمایشی به «' + d.group + '» رسید و اتصال ذخیره شد.', true);
      });
    });
  });

  $('gfb-find').addEventListener('click', function () {
    busy(this, 'در حال جست‌وجو…', function () {
      return post('gfbale_groups', { token: $('gfb-token').value }).then(function (groups) {
        var list = $('gfb-groups');
        list.textContent = '';
        list.hidden = !groups.length;
        $('gfb-result').hidden = true;
        if (!groups.length) throw new Error('گروهی پیدا نشد. بازو را عضو گروه کنید، یک پیام در گروه بفرستید و دوباره امتحان کنید.');
        groups.forEach(function (g) {
          var b = document.createElement('button'), name = document.createElement('span'), id = document.createElement('bdi');
          b.type = 'button'; name.textContent = g.title; id.textContent = g.id; id.dir = 'ltr';
          b.setAttribute('aria-pressed', g.id === $('gfb-chat').value ? 'true' : 'false');
          b.append(name, id);
          b.addEventListener('click', function () {
            $('gfb-chat').value = g.id;
            list.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            markDirty({ target: $('gfb-chat') });
          });
          list.appendChild(b);
        });
      });
    });
  });

  var clear = $('gfb-log-clear');
  if (clear) clear.addEventListener('click', function () {
    clear.disabled = true;
    post('gfbale_clear_log').then(function () { location.reload(); }, function (e) { clear.disabled = false; clear.textContent = e.message; });
  });
})();
