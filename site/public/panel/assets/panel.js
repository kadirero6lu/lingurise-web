// Lingurise CRM Paneli — Ön Yüz Uygulaması (sıfır bağımlılık + yerel Chart.js)
const body = document.body;
const CSRF = body.dataset.csrf || '';
const ROLE = body.dataset.role || 'danisman';

const STATUS_DOT = {
  yeni: 'blue',
  iletisimde: 'amber',
  teklif: 'navy',
  kayit_oldu: 'green',
  kayip: 'slate',
  spam: 'red',
};
const PALETTE = ['#1f305f', '#3876ff', '#0ea5e9', '#6366f1', '#10b981', '#f59e0b', '#94a3b8', '#e11d2e'];

const state = {
  view: 'dashboard',
  days: 30,
  meta: { statuses: {}, programs: [], countries: [], advisors: [] },
  entries: { q: '', tur: '', status: '', program: '', ulke: '', from: '', to: '', sort: 'created_at', dir: 'desc', per: 25, page: 1, selected: new Set(), rows: [] },
  nl: { q: '', from: '', to: '', page: 1 },
  drawer: { id: null, prevId: null, nextId: null, entry: null },
  charts: {},
};

// ===== Helpers =====
const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function fmtDate(s) {
  if (!s) return '—';
  const [d, t] = String(s).split(' ');
  if (!d) return s;
  const [y, m, day] = d.split('-');
  return `${day}.${m}.${y}${t ? ' ' + t.slice(0, 5) : ''}`;
}
function fullName(r) {
  return `${r.ad || ''} ${r.soyad || ''}`.trim() || 'İsimsiz';
}
function badgeHtml(status) {
  const label = state.meta.statuses[status] || status;
  const dot = STATUS_DOT[status] || 'slate';
  return `<span class="badge badge--${esc(status)}"><span class="dot dot--${dot}"></span>${esc(label)}</span>`;
}
function updateUnread(n) {
  const c = Number(n) || 0;
  const nav = $('#navUnread');
  if (nav) {
    nav.textContent = String(c);
    nav.classList.toggle('is-zero', c === 0);
  }
  const top = $('#topUnreadText');
  if (top) top.textContent = `${c} okunmamış`;
}

let toastTimer;
function toast(msg, isErr = false) {
  const el = $('#toast');
  el.textContent = msg;
  el.classList.toggle('is-err', isErr);
  el.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { el.hidden = true; }, 3200);
}

async function apiGet(params) {
  const url = '/panel/api.php?' + new URLSearchParams(params).toString();
  const res = await fetch(url, { credentials: 'same-origin' });
  if (res.status === 401) { location.href = '/panel/login.php?expired=1'; throw new Error('auth'); }
  const data = await res.json();
  if (!res.ok || !data.ok) throw new Error(data.message || 'İstek başarısız');
  return data;
}

async function apiPost(action, payload) {
  const res = await fetch('/panel/api.php?action=' + encodeURIComponent(action), {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
    body: JSON.stringify(payload),
  });
  if (res.status === 401) { location.href = '/panel/login.php?expired=1'; throw new Error('auth'); }
  const data = await res.json();
  if (!res.ok || !data.ok) throw new Error(data.message || 'İşlem başarısız');
  return data;
}

// ===== Navigation & Views =====
const VIEW_TITLES = {
  dashboard: 'Genel Bakış',
  entries: 'Başvurular',
  newsletter: 'Bülten Aboneleri',
  settings: 'Ayarlar',
};

function switchView(view) {
  if (!VIEW_TITLES[view]) view = 'dashboard';
  state.view = view;
  $$('.view').forEach((v) => { v.hidden = v.id !== `view-${view}`; });
  $$('.nav-item').forEach((a) => { a.classList.toggle('is-active', a.dataset.view === view); });
  $('#pageTitle').textContent = VIEW_TITLES[view];
  closeSidebar();
  if (location.hash !== `#${view}`) history.replaceState(null, '', `#${view}`);

  if (view === 'dashboard') loadDashboard();
  else if (view === 'entries') loadEntries();
  else if (view === 'newsletter') loadNewsletter();
  else if (view === 'settings') loadSettings();
}

function openSidebar() {
  $('#sidebar').classList.add('is-open');
  $('#sidebarScrim').hidden = false;
}
function closeSidebar() {
  $('#sidebar').classList.remove('is-open');
  $('#sidebarScrim').hidden = true;
}

// ===== Meta =====
async function loadMeta() {
  const data = await apiGet({ action: 'meta' });
  state.meta = data;
  updateUnread(data.unread);

  const stOpts = Object.entries(data.statuses).map(([k, v]) => `<option value="${esc(k)}">${esc(v)}</option>`).join('');
  $('#fStatus').innerHTML = `<option value="">Tüm durumlar</option>${stOpts}`;
  $('#bulkStatus').innerHTML = `<option value="">Durum değiştir…</option>${stOpts}`;
  $('#dStatus').innerHTML = stOpts;

  $('#fProgram').innerHTML = `<option value="">Tüm programlar</option>` + data.programs.map((p) => `<option value="${esc(p)}">${esc(p)}</option>`).join('');
  $('#fCountry').innerHTML = `<option value="">Tüm ülkeler</option>` + data.countries.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
  $('#dAssignee').innerHTML = `<option value="">Atanmadı</option>` + data.advisors.map((a) => `<option value="${esc(a.full_name)}">${esc(a.full_name)}</option>`).join('');
}

// ===== Dashboard =====
function destroyChart(name) {
  if (state.charts[name]) { state.charts[name].destroy(); delete state.charts[name]; }
}

function baseTooltip() {
  return {
    backgroundColor: '#ffffff',
    titleColor: '#111827',
    bodyColor: '#374151',
    borderColor: '#e5e7eb',
    borderWidth: 1,
    padding: 10,
    cornerRadius: 8,
    displayColors: true,
    boxPadding: 4,
  };
}

async function loadDashboard() {
  try {
    const d = await apiGet({ action: 'dashboard', days: state.days });
    updateUnread(d.kpi.unread);
    $('#dailySub').textContent = `Son ${d.days} gün`;

    const kpis = [
      { label: 'Toplam Başvuru', val: d.kpi.total, sub: '', cls: 'kpi--navy' },
      { label: 'Bu Ay', val: d.kpi.this_month, sub: '', cls: '' },
      { label: 'Bugün', val: d.kpi.today, sub: '', cls: '' },
      { label: 'Okunmamış', val: d.kpi.unread, sub: '', cls: 'kpi--accent' },
      { label: 'Dönüşüm Oranı', val: `%${String(d.kpi.conversion).replace('.', ',')}`, sub: `${d.kpi.registered} kayıt oldu`, cls: 'kpi--green' },
      { label: 'Bülten Abonesi', val: d.kpi.newsletter, sub: '', cls: '' },
    ];
    $('#kpiGrid').innerHTML = kpis.map((k) => `
      <div class="kpi ${k.cls}">
        <div class="kpi__top"><span class="kpi__label">${esc(k.label)}</span></div>
        <div class="kpi__value">${esc(k.val)}</div>
        ${k.sub ? `<div class="kpi__sub">${esc(k.sub)}</div>` : ""}
      </div>
    `).join('');

    // Funnel
    const maxF = Math.max(1, ...d.funnel.map((x) => x.count));
    const funnelColors = { yeni: '#3876ff', iletisimde: '#f59e0b', teklif: '#1f305f', kayit_oldu: '#059669' };
    $('#funnelBox').innerHTML = d.funnel.map((f) => {
      const pct = Math.round((f.count / maxF) * 100);
      const share = d.kpi.total > 0 ? Math.round((f.count / d.kpi.total) * 100) : 0;
      return `
        <div class="funnel__row">
          <div class="funnel__meta">
            <strong>${esc(f.label)}</strong>
            <span>${f.count} (%${share})</span>
          </div>
          <div class="funnel__track"><div class="funnel__fill" style="width:${pct}%;background:${funnelColors[f.key] || '#3876ff'}"></div></div>
        </div>
      `;
    }).join('');

    // Recent 10
    $('#recentBody').innerHTML = d.recent.length
      ? d.recent.map((r) => `
          <tr class="${Number(r.okundu) === 0 ? 'is-unread' : ''}" data-open-id="${r.id}">
            <td class="cell-muted">${esc(fmtDate(r.created_at))}</td>
            <td><div class="cell-name">${Number(r.okundu) === 0 ? '<span class="dot dot--blue"></span>' : ''}${esc(fullName(r))}</div></td>
            <td class="tabular">${esc(r.telefon || '—')}</td>
            <td>${esc(r.program || '—')}</td>
            <td>${esc(r.ulke || '—')}</td>
            <td>${badgeHtml(r.status)}</td>
          </tr>
        `).join('')
      : `<tr><td colspan="6" class="empty-cell">Henüz başvuru yok.</td></tr>`;

    if (typeof Chart !== 'undefined') {
      Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';
      Chart.defaults.color = '#6b7280';

      destroyChart('daily');
      const ctxDaily = $('#chartDaily').getContext('2d');
      const grad = ctxDaily.createLinearGradient(0, 0, 0, 230);
      grad.addColorStop(0, 'rgba(56, 118, 255, 0.22)');
      grad.addColorStop(1, 'rgba(56, 118, 255, 0.00)');
      state.charts.daily = new Chart(ctxDaily, {
        type: 'line',
        data: {
          labels: d.daily.labels,
          datasets: [{
            label: 'Başvuru',
            data: d.daily.values,
            borderColor: '#3876ff',
            backgroundColor: grad,
            borderWidth: 2,
            fill: true,
            tension: 0.35,
            pointRadius: d.days === 30 ? 3 : 0,
            pointHoverRadius: 5,
            pointBackgroundColor: '#3876ff',
          }],
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: { legend: { display: false }, tooltip: baseTooltip() },
          scales: {
            x: { grid: { display: false }, ticks: { maxTicksLimit: 10, font: { size: 11 } } },
            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } }, grid: { color: '#f1f3f6' } },
          },
        },
      });

      const mkBar = (id, key, rows, color) => {
        destroyChart(key);
        state.charts[key] = new Chart($(`#${id}`).getContext('2d'), {
          type: 'bar',
          data: {
            labels: rows.map((x) => x.label),
            datasets: [{ label: 'Adet', data: rows.map((x) => Number(x.c)), backgroundColor: color, borderRadius: 6, barThickness: 18 }],
          },
          options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: baseTooltip() },
            scales: {
              x: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } }, grid: { color: '#f1f3f6' } },
              y: { grid: { display: false }, ticks: { font: { size: 12 }, color: '#374151' } },
            },
          },
        });
      };
      mkBar('chartProgram', 'program', d.by_program, '#1f305f');
      mkBar('chartCountry', 'country', d.by_country, '#3876ff');

      const mkDonut = (id, key, rows) => {
        destroyChart(key);
        state.charts[key] = new Chart($(`#${id}`).getContext('2d'), {
          type: 'doughnut',
          data: {
            labels: rows.map((x) => x.label),
            datasets: [{ data: rows.map((x) => Number(x.c)), backgroundColor: PALETTE, borderWidth: 2, borderColor: '#fff' }],
          },
          options: {
            responsive: true, maintainAspectRatio: false, cutout: '66%',
            plugins: {
              legend: { position: 'right', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle', font: { size: 12 }, padding: 12 } },
              tooltip: baseTooltip(),
            },
          },
        });
      };
      mkDonut('chartHeard', 'heard', d.by_heard);
      mkDonut('chartUtm', 'utm', d.by_utm);
    }
  } catch (err) {
    toast(err.message, true);
  }
}

// ===== Entries Table =====
function entryQueryParams(extra = {}) {
  const e = state.entries;
  const p = { action: 'entries', sort: e.sort, dir: e.dir, per: e.per, page: e.page, ...extra };
  ['q', 'tur', 'status', 'program', 'ulke', 'from', 'to'].forEach((k) => { if (e[k]) p[k] = e[k]; });
  return p;
}

function renderBulkBar() {
  const n = state.entries.selected.size;
  $('#bulkBar').hidden = n === 0;
  $('#bulkCount').textContent = `${n} seçili`;
  const allChk = $('#chkAll');
  if (allChk) {
    allChk.checked = state.entries.rows.length > 0 && state.entries.rows.every((r) => state.entries.selected.has(Number(r.id)));
  }
}

function renderPager(el, page, pages, onPick) {
  if (pages <= 1) { el.innerHTML = `<span class="muted">Sayfa ${page} / ${pages}</span>`; return; }
  const btns = [];
  btns.push(`<button type="button" data-p="${page - 1}" ${page <= 1 ? 'disabled' : ''} aria-label="Önceki sayfa">‹</button>`);
  const start = Math.max(1, page - 2);
  const end = Math.min(pages, start + 4);
  for (let i = start; i <= end; i++) {
    btns.push(`<button type="button" data-p="${i}" class="${i === page ? 'is-on' : ''}">${i}</button>`);
  }
  btns.push(`<button type="button" data-p="${page + 1}" ${page >= pages ? 'disabled' : ''} aria-label="Sonraki sayfa">›</button>`);
  el.innerHTML = btns.join('');
  $$('button[data-p]', el).forEach((b) => b.addEventListener('click', () => {
    const p = Number(b.dataset.p);
    if (p >= 1 && p <= pages) onPick(p);
  }));
}

async function loadEntries() {
  try {
    const d = await apiGet(entryQueryParams());
    state.entries.rows = d.rows;
    updateUnread(d.unread);
    $('#entriesMeta').textContent = `Toplam ${d.total} kayıt · Sayfa ${d.page} / ${d.pages}`;

    const tbody = $('#entriesBody');
    if (!d.rows.length) {
      tbody.innerHTML = `<tr><td colspan="8" class="empty-cell">Filtreye uygun başvuru bulunamadı.</td></tr>`;
    } else {
      tbody.innerHTML = d.rows.map((r) => {
        const id = Number(r.id);
        const sel = state.entries.selected.has(id);
        const unread = Number(r.okundu) === 0;
        const tags = (r.etiketler || '').split(',').map((t) => t.trim()).filter(Boolean).slice(0, 2)
          .map((t) => `<span class="tag-chip">${esc(t)}</span>`).join('');
        return `
          <tr class="${unread ? 'is-unread' : ''} ${sel ? 'is-selected' : ''}" data-open-id="${id}">
            <td class="col-chk" data-no-open><input type="checkbox" class="row-chk" value="${id}" ${sel ? 'checked' : ''} aria-label="${esc(fullName(r))} seç" /></td>
            <td class="cell-muted" data-label="Tarih">${esc(fmtDate(r.created_at))}</td>
            <td data-label="Ad Soyad"><div class="cell-name">${unread ? '<span class="dot dot--blue" title="Okunmamış"></span>' : ''}${esc(fullName(r))}${r.tur === 'bulten' ? '<span class="tag-chip">Bülten</span>' : ''}${tags}</div></td>
            <td class="tabular" data-label="Telefon">${esc(r.telefon || '—')}</td>
            <td data-label="E-posta">${esc(r.eposta || '—')}</td>
            <td data-label="Program">${esc(r.program || '—')}</td>
            <td data-label="Ülke">${esc(r.ulke || '—')}</td>
            <td data-label="Durum">${badgeHtml(r.status)}</td>
          </tr>
        `;
      }).join('');
    }
    renderBulkBar();
    renderPager($('#entriesPager'), d.page, d.pages, (p) => { state.entries.page = p; loadEntries(); });
  } catch (err) {
    toast(err.message, true);
  }
}

function buildFilteredExportUrl(type = 'entries') {
  const e = state.entries;
  const p = new URLSearchParams({ type });
  if (type === 'entries') {
    ['q', 'tur', 'status', 'program', 'ulke', 'from', 'to'].forEach((k) => { if (e[k]) p.set(k, e[k]); });
  } else {
    if (state.nl.q) p.set('q', state.nl.q);
    if (state.nl.from) p.set('from', state.nl.from);
    if (state.nl.to) p.set('to', state.nl.to);
  }
  return '/panel/export.php?' + p.toString();
}

// ===== Newsletter View =====
async function loadNewsletter() {
  try {
    const p = { action: 'entries', tur: 'bulten', per: 25, page: state.nl.page, sort: 'created_at', dir: 'desc' };
    if (state.nl.q) p.q = state.nl.q;
    if (state.nl.from) p.from = state.nl.from;
    if (state.nl.to) p.to = state.nl.to;
    const d = await apiGet(p);
    $('#nlMeta').textContent = `Toplam ${d.total} bülten abonesi`;
    $('#nlCountFoot').textContent = `Sayfa ${d.page} / ${d.pages}`;
    $('#nlExportBtn').href = buildFilteredExportUrl('newsletter');

    $('#nlBody').innerHTML = d.rows.length
      ? d.rows.map((r) => `
          <tr data-open-id="${r.id}">
            <td class="cell-muted" data-label="Tarih">${esc(fmtDate(r.created_at))}</td>
            <td data-label="Ad Soyad"><strong>${esc(fullName(r))}</strong></td>
            <td data-label="E-posta">${esc(r.eposta || '—')}</td>
            <td data-label="Ülke">${esc(r.ulke || '—')}</td>
            <td data-label="Kaynak">${esc(r.utm_source || 'Doğrudan')}</td>
            <td class="col-act" data-no-open><button type="button" class="btn btn--danger btn--sm" data-del-nl="${r.id}">Sil</button></td>
          </tr>
        `).join('')
      : `<tr><td colspan="6" class="empty-cell">Bülten abonesi bulunamadı.</td></tr>`;

    renderPager($('#nlPager'), d.page, d.pages, (pg) => { state.nl.page = pg; loadNewsletter(); });
  } catch (err) {
    toast(err.message, true);
  }
}

// ===== Slide-over Drawer =====
async function openDrawer(id) {
  try {
    const d = await apiGet({ action: 'entry', id });
    const r = d.entry;
    state.drawer = { id: Number(r.id), prevId: d.prev_id, nextId: d.next_id, entry: r };
    updateUnread(d.unread);

    $('#drawerId').textContent = `#${r.id}`;
    $('#drawerAvatar').textContent = (fullName(r).charAt(0) || '?').toLocaleUpperCase('tr');
    $('#drawerName').textContent = fullName(r);
    $('#drawerSub').textContent = `${r.tur === 'bulten' ? 'Bülten aboneliği' : 'İletişim formu'} · ${fmtDate(r.created_at)}`;
    $('#drawerStatusBadge').innerHTML = badgeHtml(r.status);
    $('#drawerPrev').disabled = !d.prev_id;
    $('#drawerNext').disabled = !d.next_id;
    $('#drawerReadBtn').textContent = Number(r.okundu) === 1 ? 'Okunmadı yap' : 'Okundu yap';

    const acts = [];
    if (d.tel_href) acts.push(`<a class="btn btn--secondary btn--sm" href="${esc(d.tel_href)}">Ara</a>`);
    if (d.wa_href) acts.push(`<a class="btn btn--wa btn--sm" href="${esc(d.wa_href)}" target="_blank" rel="noopener">WhatsApp</a>`);
    if (r.eposta) acts.push(`<a class="btn btn--secondary btn--sm" href="mailto:${esc(r.eposta)}">E-posta</a>`);
    $('#drawerActions').innerHTML = acts.join('');

    $('#dStatus').value = r.status;
    const assigneeSel = $('#dAssignee');
    const aVal = (r.atanan_kisi || '').trim();
    $$('option[data-temp]', assigneeSel).forEach((o) => o.remove());
    if (aVal && !Array.from(assigneeSel.options).some((o) => o.value === aVal)) {
      const opt = document.createElement('option');
      opt.value = aVal;
      opt.textContent = aVal;
      opt.dataset.temp = '1';
      assigneeSel.appendChild(opt);
    }
    assigneeSel.value = aVal;
    $('#dTags').value = r.etiketler || '';

    const pairs = [
      ['E-posta', r.eposta],
      ['Telefon', r.telefon],
      ['Program', r.program],
      ['Hedef Ülke', r.ulke],
      ['Yaş', r.yas],
      ['Başlangıç', r.baslangic],
      ['Süre', r.sure],
      ['Nereden Duydu', r.nereden],
      ['UTM Kaynak', [r.utm_source, r.utm_medium, r.utm_campaign].filter(Boolean).join(' / ')],
      ['Sayfa', r.sayfa],
      ['Oluşturulma', fmtDate(r.created_at)],
      ['Güncellenme', fmtDate(r.updated_at)],
    ].filter(([, v]) => v && String(v).trim() !== '');

    $('#drawerFields').innerHTML = pairs.map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('');
    if (r.mesaj && r.mesaj.trim() !== '') {
      $('#drawerMsgBox').hidden = false;
      $('#drawerMsg').textContent = r.mesaj;
    } else {
      $('#drawerMsgBox').hidden = true;
    }

    $('#noteList').innerHTML = d.notes.length
      ? d.notes.map((n) => `
          <li class="note-item">
            <div class="note-item__head"><strong>${esc(n.yazan)}</strong><span>${esc(fmtDate(n.created_at))}</span></div>
            <p>${esc(n.metin)}</p>
          </li>
        `).join('')
      : `<li class="muted">Henüz not eklenmedi.</li>`;

    $('#activityList').innerHTML = d.activities.length
      ? d.activities.map((a) => `<li>${esc(a.eylem)}<small>${esc(a.kim)} · ${esc(fmtDate(a.created_at))}</small></li>`).join('')
      : `<li class="muted">Aktivite kaydı yok.</li>`;

    $('#drawerScrim').hidden = false;
    $('#entryDrawer').hidden = false;
    // Arka plandaki tabloyu sessizce okundu olarak güncelle
    if (state.view === 'entries') loadEntries();
    else if (state.view === 'dashboard') {
      const tr = $(`#recentBody tr[data-open-id="${r.id}"]`);
      if (tr) { tr.classList.remove('is-unread'); const dot = $('.dot', tr); if (dot) dot.remove(); }
    }
  } catch (err) {
    toast(err.message, true);
  }
}

function closeDrawer() {
  $('#drawerScrim').hidden = true;
  $('#entryDrawer').hidden = true;
  state.drawer.id = null;
}

// ===== Settings =====
async function loadSettings() {
  try {
    const d = await apiGet({ action: 'settings' });
    $$('.admin-only').forEach((el) => { el.hidden = !d.is_admin; });
    if (d.is_admin) {
      const m = d.mail;
      $('#mailRecipients').value = m.recipients;
      $('#mailHost').value = m.host;
      $('#mailPort').value = m.port || 587;
      $('#mailSecure').value = m.secure || 'tls';
      $('#mailUser').value = m.user;
      $('#mailFromName').value = m.from_name;
      $('#mailPass').value = '';
      $('#mailPass').placeholder = m.pass_set ? 'Kayıtlı (değiştirmek için yenisini yazın)' : 'Kayıtlı değil';
      const st = [];
      st.push(m.host && m.user && m.pass_set ? `<span class="ok-dot"></span> SMTP etkin: ${esc(m.user)}` : '<span class="warn-dot"></span> SMTP ayarlı değil, sunucunun kendi postası kullanılıyor');
      if (m.last_ok) st.push(`Son başarılı gönderim: ${esc(m.last_ok)}`);
      if (m.last_error) st.push(`<span class="err-text">Son hata: ${esc(m.last_error)}</span>`);
      $('#mailStatus').innerHTML = st.map((x) => `<small>${x}</small>`).join('');
      $('#setRetention').value = d.retention_months;
      $('#dbInfo').textContent = `${d.db_driver.toUpperCase()} · ${d.db_size_kb} KB`;

      $('#usersBody').innerHTML = d.users.map((u) => `
        <tr>
          <td><strong>${esc(u.full_name)}</strong></td>
          <td class="tabular">${esc(u.username)}</td>
          <td>${esc(u.email || '—')}</td>
          <td><span class="role-pill ${u.role === 'admin' ? 'role-pill--admin' : ''}">${u.role === 'admin' ? 'Yönetici' : 'Danışman'}</span></td>
          <td class="cell-muted">${esc(fmtDate(u.last_login_at))}</td>
          <td class="col-act">
            <button type="button" class="btn btn--secondary btn--sm" data-reset-pw="${u.id}" data-uname="${esc(u.username)}">Şifre</button>
            <button type="button" class="btn btn--danger btn--sm" data-del-user="${u.id}" data-uname="${esc(u.username)}">Sil</button>
          </td>
        </tr>
      `).join('');

      $('#auditBody').innerHTML = d.audit.length
        ? d.audit.map((a) => `<tr><td class="cell-muted">${esc(fmtDate(a.created_at))}</td><td>${esc(a.eylem)}</td><td>${esc(a.kim)}</td></tr>`).join('')
        : `<tr><td colspan="3" class="empty-cell">Kayıt yok.</td></tr>`;
    }
  } catch (err) {
    toast(err.message, true);
  }
}

// ===== Event Wiring =====
function bindEvents() {
  $$('.nav-item').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); switchView(a.dataset.view); }));
  $('#sidebarOpen').addEventListener('click', openSidebar);
  $('#sidebarClose').addEventListener('click', closeSidebar);
  $('#sidebarScrim').addEventListener('click', closeSidebar);

  // Quick search
  const focusSearch = () => {
    if (state.view !== 'entries') switchView('entries');
    setTimeout(() => $('#fQuery').focus(), 40);
  };
  $('#quickSearchBtn').addEventListener('click', focusSearch);

  let gsTimer;
  $('#globalSearch').addEventListener('input', (e) => {
    clearTimeout(gsTimer);
    gsTimer = setTimeout(() => {
      const val = e.target.value.trim();
      state.entries.q = val;
      state.entries.page = 1;
      $('#fQuery').value = val;
      if (state.view !== 'entries') switchView('entries');
      else loadEntries();
    }, 260);
  });

  // Dashboard 30 / 90 toggle
  $$('[data-days]').forEach((b) => b.addEventListener('click', () => {
    state.days = Number(b.dataset.days);
    $$('[data-days]').forEach((x) => x.classList.toggle('is-on', x === b));
    loadDashboard();
  }));

  // Entries filters
  let fqTimer;
  $('#fQuery').addEventListener('input', (e) => {
    clearTimeout(fqTimer);
    fqTimer = setTimeout(() => { state.entries.q = e.target.value.trim(); state.entries.page = 1; loadEntries(); }, 250);
  });
  [['fTur', 'tur'], ['fStatus', 'status'], ['fProgram', 'program'], ['fCountry', 'ulke'], ['fFrom', 'from'], ['fTo', 'to']].forEach(([elId, key]) => {
    $(`#${elId}`).addEventListener('change', (e) => {
      state.entries[key] = e.target.value;
      state.entries.page = 1;
      loadEntries();
    });
  });
  $('#fPer').addEventListener('change', (e) => { state.entries.per = Number(e.target.value); state.entries.page = 1; loadEntries(); });
  $('#fReset').addEventListener('click', () => {
    Object.assign(state.entries, { q: '', tur: '', status: '', program: '', ulke: '', from: '', to: '', page: 1 });
    ['fQuery', 'fTur', 'fStatus', 'fProgram', 'fCountry', 'fFrom', 'fTo', 'globalSearch'].forEach((id) => { $(`#${id}`).value = ''; });
    loadEntries();
  });
  $('#exportFilteredBtn').addEventListener('click', () => { location.href = buildFilteredExportUrl('entries'); });

  // Sorting
  $$('.sort-btn').forEach((b) => b.addEventListener('click', () => {
    const col = b.dataset.sort;
    if (state.entries.sort === col) state.entries.dir = state.entries.dir === 'desc' ? 'asc' : 'desc';
    else { state.entries.sort = col; state.entries.dir = col === 'created_at' ? 'desc' : 'asc'; }
    $$('.sort-btn').forEach((x) => x.classList.toggle('is-on', x === b));
    loadEntries();
  }));

  // Row clicks & checkboxes (delegated)
  document.addEventListener('click', (e) => {
    const delNl = e.target.closest('[data-del-nl]');
    if (delNl) {
      e.stopPropagation();
      const id = Number(delNl.dataset.delNl);
      if (confirm('Bu bülten abonesi kalıcı olarak silinecek. Emin misiniz?')) {
        apiPost('bulk', { op: 'delete', ids: [id] }).then(() => { toast('Abone silindi'); loadNewsletter(); }).catch((err) => toast(err.message, true));
      }
      return;
    }
    const resetBtn = e.target.closest('[data-reset-pw]');
    if (resetBtn) {
      const pw = prompt(`${resetBtn.dataset.uname} için yeni şifre (en az 8 karakter):`);
      if (!pw) return;
      apiPost('user_reset_password', { id: Number(resetBtn.dataset.resetPw), new_password: pw })
        .then(() => { toast('Şifre güncellendi'); loadSettings(); }).catch((err) => toast(err.message, true));
      return;
    }
    const delUser = e.target.closest('[data-del-user]');
    if (delUser) {
      if (!confirm(`${delUser.dataset.uname} kullanıcısı silinsin mi?`)) return;
      apiPost('user_delete', { id: Number(delUser.dataset.delUser) })
        .then(() => { toast('Kullanıcı silindi'); loadSettings(); }).catch((err) => toast(err.message, true));
      return;
    }
    if (e.target.closest('[data-no-open]')) return;
    const row = e.target.closest('tr[data-open-id]');
    if (row) openDrawer(Number(row.dataset.openId));
  });

  $('#entriesBody').addEventListener('change', (e) => {
    if (!e.target.classList.contains('row-chk')) return;
    const id = Number(e.target.value);
    if (e.target.checked) state.entries.selected.add(id);
    else state.entries.selected.delete(id);
    e.target.closest('tr').classList.toggle('is-selected', e.target.checked);
    renderBulkBar();
  });
  $('#chkAll').addEventListener('change', (e) => {
    state.entries.rows.forEach((r) => {
      const id = Number(r.id);
      if (e.target.checked) state.entries.selected.add(id);
      else state.entries.selected.delete(id);
    });
    loadEntries();
  });

  // Bulk actions
  $('#bulkClear').addEventListener('click', () => { state.entries.selected.clear(); loadEntries(); });
  $('#bulkStatus').addEventListener('change', async (e) => {
    const status = e.target.value;
    if (!status) return;
    const ids = Array.from(state.entries.selected);
    try {
      await apiPost('bulk', { op: 'status', status, ids });
      state.entries.selected.clear();
      e.target.value = '';
      toast(`${ids.length} başvurunun durumu güncellendi`);
      loadEntries();
    } catch (err) { toast(err.message, true); }
  });
  $$('[data-bulk]').forEach((b) => b.addEventListener('click', async () => {
    const op = b.dataset.bulk;
    const ids = Array.from(state.entries.selected);
    if (!ids.length) return;
    if (op === 'export') {
      location.href = '/panel/export.php?type=entries&ids=' + ids.join(',');
      return;
    }
    if (op === 'delete' && !confirm(`${ids.length} başvuru kalıcı olarak silinecek (KVKK kaydı tutulur). Emin misiniz?`)) return;
    try {
      await apiPost('bulk', { op, ids });
      state.entries.selected.clear();
      toast('Toplu işlem tamamlandı');
      loadEntries();
    } catch (err) { toast(err.message, true); }
  }));

  // Newsletter filters
  let nlTimer;
  $('#nlQuery').addEventListener('input', (e) => {
    clearTimeout(nlTimer);
    nlTimer = setTimeout(() => { state.nl.q = e.target.value.trim(); state.nl.page = 1; loadNewsletter(); }, 250);
  });
  $('#nlFrom').addEventListener('change', (e) => { state.nl.from = e.target.value; state.nl.page = 1; loadNewsletter(); });
  $('#nlTo').addEventListener('change', (e) => { state.nl.to = e.target.value; state.nl.page = 1; loadNewsletter(); });
  $('#nlReset').addEventListener('click', () => {
    state.nl = { q: '', from: '', to: '', page: 1 };
    $('#nlQuery').value = ''; $('#nlFrom').value = ''; $('#nlTo').value = '';
    loadNewsletter();
  });

  // Drawer
  $('#drawerClose').addEventListener('click', closeDrawer);
  $('#drawerScrim').addEventListener('click', closeDrawer);
  $('#drawerPrev').addEventListener('click', () => { if (state.drawer.prevId) openDrawer(state.drawer.prevId); });
  $('#drawerNext').addEventListener('click', () => { if (state.drawer.nextId) openDrawer(state.drawer.nextId); });
  $('#drawerReadBtn').addEventListener('click', async () => {
    if (!state.drawer.id) return;
    const nextRead = Number(state.drawer.entry.okundu) === 1 ? 0 : 1;
    try {
      await apiPost('entry_update', { id: state.drawer.id, okundu: nextRead });
      state.drawer.entry.okundu = nextRead;
      $('#drawerReadBtn').textContent = nextRead ? 'Okunmadı yap' : 'Okundu yap';
      toast(nextRead ? 'Okundu işaretlendi' : 'Okunmadı işaretlendi');
      loadEntries();
    } catch (err) { toast(err.message, true); }
  });
  $('#dStatus').addEventListener('change', async (e) => {
    if (!state.drawer.id) return;
    try {
      await apiPost('entry_update', { id: state.drawer.id, status: e.target.value });
      $('#drawerStatusBadge').innerHTML = badgeHtml(e.target.value);
      toast('Durum güncellendi');
      if (state.view === 'entries') loadEntries();
      else if (state.view === 'dashboard') loadDashboard();
    } catch (err) { toast(err.message, true); }
  });
  $('#dAssignee').addEventListener('change', async (e) => {
    if (!state.drawer.id) return;
    try {
      await apiPost('entry_update', { id: state.drawer.id, atanan_kisi: e.target.value });
      toast('Danışman ataması güncellendi');
    } catch (err) { toast(err.message, true); }
  });
  $('#dSaveMeta').addEventListener('click', async () => {
    if (!state.drawer.id) return;
    try {
      await apiPost('entry_update', { id: state.drawer.id, etiketler: $('#dTags').value.trim() });
      toast('Etiketler kaydedildi');
      openDrawer(state.drawer.id);
    } catch (err) { toast(err.message, true); }
  });
  $('#noteForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = $('#noteInput').value.trim();
    if (!text || !state.drawer.id) return;
    try {
      await apiPost('note_add', { entry_id: state.drawer.id, metin: text });
      $('#noteInput').value = '';
      toast('Not eklendi');
      openDrawer(state.drawer.id);
    } catch (err) { toast(err.message, true); }
  });
  $('#drawerDeleteBtn').addEventListener('click', async () => {
    if (!state.drawer.id) return;
    if (!confirm('Bu başvuru ve tüm notları kalıcı olarak silinecek. Emin misiniz?')) return;
    try {
      await apiPost('bulk', { op: 'delete', ids: [state.drawer.id] });
      closeDrawer();
      toast('Başvuru silindi');
      if (state.view === 'entries') loadEntries();
      else if (state.view === 'newsletter') loadNewsletter();
      else loadDashboard();
    } catch (err) { toast(err.message, true); }
  });

  // Settings forms
  $('#pwForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      await apiPost('password_change', Object.fromEntries(fd.entries()));
      e.target.reset();
      toast('Şifreniz güncellendi');
    } catch (err) { toast(err.message, true); }
  });
  $('#sysForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiPost('settings_save', {
        retention_months: Number($('#setRetention').value),
      });
      toast('Ayarlar kaydedildi');
      loadSettings();
    } catch (err) { toast(err.message, true); }
  });
  $('#mailForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await apiPost('mail_settings_save', Object.fromEntries(new FormData(e.target).entries()));
      toast('E-posta ayarları kaydedildi');
      loadSettings();
    } catch (err) { toast(err.message, true); }
  });
  $('#mailTestBtn').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    btn.disabled = true;
    btn.textContent = 'Gönderiliyor…';
    try {
      const r = await apiPost('mail_test', {});
      toast(r.message, r.via !== 'smtp');
    } catch (err) { toast(err.message, true); }
    btn.disabled = false;
    btn.textContent = 'Deneme e-postası gönder';
    loadSettings();
  });
  $('#runRetentionBtn').addEventListener('click', async () => {
    if (!confirm('Belirlenen saklama süresinden eski başvurular kalıcı olarak silinecek. Devam edilsin mi?')) return;
    try {
      const r = await apiPost('retention_run', {});
      toast(`Temizlik tamamlandı: ${r.deleted} kayıt silindi`);
      loadSettings();
    } catch (err) { toast(err.message, true); }
  });
  $('#newUserForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      await apiPost('user_create', Object.fromEntries(fd.entries()));
      e.target.reset();
      toast('Kullanıcı eklendi');
      loadSettings();
      loadMeta();
    } catch (err) { toast(err.message, true); }
  });

  // Keyboard shortcuts
  document.addEventListener('keydown', (e) => {
    const tag = (document.activeElement?.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select';
    if (e.key === 'Escape') {
      if (!$('#entryDrawer').hidden) closeDrawer();
      else closeSidebar();
    } else if (e.key === '/' && !typing && $('#entryDrawer').hidden) {
      e.preventDefault();
      focusSearch();
    } else if (!$('#entryDrawer').hidden && !typing) {
      if (e.key === 'ArrowLeft' && state.drawer.prevId) openDrawer(state.drawer.prevId);
      if (e.key === 'ArrowRight' && state.drawer.nextId) openDrawer(state.drawer.nextId);
    }
  });
}

// ===== Boot =====
(async function init() {
  bindEvents();
  try {
    // Adres çubuğunda form verisi kalmışsa (eski sürümden) temizle
    if (location.search) history.replaceState(null, '', location.pathname + location.hash);
    await loadMeta();
    const initial = location.hash.replace('#', '') || 'dashboard';
    // E-postadaki "Panelde aç" bağlantısı: #kayit-123
    const deep = initial.match(/^kayit-(\d+)$/);
    switchView(deep ? 'entries' : initial);
    if (deep) openDrawer(Number(deep[1]));
  } catch (err) {
    toast('Panel yüklenemedi: ' + err.message, true);
  }
})();
