<?php
define('LR_APP', true);
$config = require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';

lr_security_headers();
lr_start_session($config);
$pdo = lr_db($config);
$user = lr_require_login_page($pdo);
$csrf = lr_csrf_token();
$unread = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();
$firstChar = lr_substr(trim($user['full_name']), 0, 1);
$initials = function_exists('mb_strtoupper') ? mb_strtoupper($firstChar, 'UTF-8') : strtoupper($firstChar);
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow, noarchive" />
  <title>Lingurise Panel</title>
  <link rel="icon" type="image/png" href="/favicon.png" />
  <link rel="stylesheet" href="/panel/assets/panel.css?v=<?= (int)@filemtime(__DIR__ . '/assets/panel.css') ?>" />
</head>
<body data-csrf="<?= e($csrf) ?>" data-role="<?= e($user['role']) ?>" data-user="<?= e($user['full_name']) ?>">
  <div class="app">
    <div class="sidebar-scrim" id="sidebarScrim" hidden></div>

    <!-- Sol Kenar Menü (Paneloui tarzı sade ray) -->
    <aside class="sidebar" id="sidebar" aria-label="Ana navigasyon">
      <div class="sidebar__brand">
        <a href="#dashboard" class="brand-lockup">
          <img src="/logo.webp" alt="Lingurise" class="brand-logo" width="140" height="54" />
        </a>
        <button class="icon-btn mobile-only" id="sidebarClose" aria-label="Menüyü kapat">×</button>
      </div>

      <button type="button" class="sidebar__search" id="quickSearchBtn" aria-label="Başvuru ara">
        <svg viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="9" r="5.5"/><path d="M13.5 13.5 17 17" stroke-linecap="round"/></svg>
        <span>Hızlı ara…</span>
        <kbd>/</kbd>
      </button>

      <nav class="nav-groups">
        <p class="nav-label">Yönetim</p>
        <a href="#dashboard" class="nav-item is-active" data-view="dashboard">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="4" rx="1.5"/><rect x="11" y="9" width="6" height="8" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/></svg>
          <span>Genel Bakış</span>
        </a>

        <p class="nav-label">Kayıtlar</p>
        <a href="#entries" class="nav-item" data-view="entries">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="14" height="12" rx="2"/><path d="M3 8h14M8 8v8"/></svg>
          <span>Başvurular</span>
          <span class="nav-count" id="navUnread"><?= $unread ?></span>
        </a>
        <a href="#newsletter" class="nav-item" data-view="newsletter">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="m3 6 7 5 7-5" stroke-linejoin="round"/></svg>
          <span>Bülten Aboneleri</span>
        </a>

        <p class="nav-label">Sistem</p>
        <a href="#settings" class="nav-item" data-view="settings">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="10" cy="10" r="2.7"/><path d="M10 2.5v2m0 11v2m7.5-7.5h-2m-11 0h-2m12.8-5.3-1.4 1.4M6.1 13.9l-1.4 1.4m10.6 0-1.4-1.4M6.1 6.1 4.7 4.7" stroke-linecap="round"/></svg>
          <span>Ayarlar</span>
        </a>
      </nav>

      <div class="sidebar__foot">
        <div class="user-card">
          <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
          <div class="user-meta">
            <strong><?= e($user['full_name']) ?></strong>
            <small><?= $user['role'] === 'admin' ? 'Yönetici' : 'Danışman' ?></small>
          </div>
          <form method="post" action="/panel/logout.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <button type="submit" class="icon-btn" title="Çıkış yap" aria-label="Çıkış yap">
              <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M8 3H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h4m5-10 4 3-4 3m4-3H7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
          </form>
        </div>
        <a href="/" target="_blank" rel="noopener" class="site-link">Siteyi görüntüle ↗</a>
      </div>
    </aside>

    <!-- Ana Alan -->
    <div class="main">
      <header class="topbar">
        <div class="topbar__left">
          <button class="icon-btn mobile-only" id="sidebarOpen" aria-label="Menüyü aç">
            <svg viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 5h14M3 10h14M3 15h14" stroke-linecap="round"/></svg>
          </button>
          <div class="crumb">
            <span>Lingurise</span>
            <span class="crumb__sep">/</span>
            <strong id="pageTitle">Genel Bakış</strong>
          </div>
        </div>
        <div class="topbar__right">
          <div class="top-search">
            <svg viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="9" r="5.5"/><path d="M13.5 13.5 17 17" stroke-linecap="round"/></svg>
            <input type="search" id="globalSearch" placeholder="Ad, telefon, e-posta, program…" aria-label="Tüm başvurularda ara" />
            <kbd>/</kbd>
          </div>
          <a href="/panel/export.php?type=entries" class="btn btn--secondary btn--sm hide-xs">CSV İndir</a>
          <span class="topbar-pill" id="topUnreadPill"><span class="dot dot--blue"></span><span id="topUnreadText"><?= $unread ?> okunmamış</span></span>
        </div>
      </header>

      <main class="content" id="mainContent">
        <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>

        <!-- VIEW 1: DASHBOARD -->
        <section id="view-dashboard" class="view">
          <div class="section-head">
            <div>
              <h1>Genel Bakış</h1>
            </div>
            <div class="seg" role="group" aria-label="Tarih aralığı">
              <button type="button" class="seg__btn is-on" data-days="30">Son 30 gün</button>
              <button type="button" class="seg__btn" data-days="90">Son 90 gün</button>
            </div>
          </div>

          <div class="kpi-grid" id="kpiGrid"></div>

          <div class="chart-grid">
            <article class="card card--wide">
              <div class="card__head">
                <div>
                  <h2>Günlük Başvurular</h2>
                  <p class="muted" id="dailySub"></p>
                </div>
              </div>
              <div class="chart-box chart-box--line"><canvas id="chartDaily"></canvas></div>
            </article>

            <article class="card">
              <div class="card__head">
                <div>
                  <h2>Durumlar</h2>
                </div>
              </div>
              <div class="funnel" id="funnelBox"></div>
            </article>
          </div>

          <div class="chart-grid chart-grid--2">
            <article class="card">
              <div class="card__head"><h2>Programa Göre Dağılım</h2></div>
              <div class="chart-box"><canvas id="chartProgram"></canvas></div>
            </article>
            <article class="card">
              <div class="card__head"><h2>Hedef Ülkeye Göre Dağılım</h2></div>
              <div class="chart-box"><canvas id="chartCountry"></canvas></div>
            </article>
          </div>

          <div class="chart-grid chart-grid--2">
            <article class="card">
              <div class="card__head"><h2>Bizi Nereden Duydu?</h2></div>
              <div class="chart-box chart-box--donut"><canvas id="chartHeard"></canvas></div>
            </article>
            <article class="card">
              <div class="card__head"><h2>UTM Kaynakları</h2></div>
              <div class="chart-box chart-box--donut"><canvas id="chartUtm"></canvas></div>
            </article>
          </div>

          <article class="card card--table">
            <div class="card__head">
              <div>
                <h2>Son 10 Başvuru</h2>
              </div>
              <a href="#entries" class="btn btn--secondary btn--sm">Tümünü gör →</a>
            </div>
            <div class="table-wrap">
              <table class="tbl">
                <thead>
                  <tr>
                    <th>Tarih</th>
                    <th>Ad Soyad</th>
                    <th>Telefon</th>
                    <th>Program</th>
                    <th>Ülke</th>
                    <th>Durum</th>
                  </tr>
                </thead>
                <tbody id="recentBody"></tbody>
              </table>
            </div>
          </article>
        </section>

        <!-- VIEW 2: ENTRIES (Fluent Forms CRM) -->
        <section id="view-entries" class="view" hidden>
          <div class="section-head">
            <div>
              <h1>Başvurular</h1>
              <p class="muted" id="entriesMeta">Kayıtlar yükleniyor…</p>
            </div>
            <div class="head-actions">
              <button type="button" class="btn btn--secondary btn--sm" id="exportFilteredBtn">CSV indir</button>
            </div>
          </div>

          <div class="card card--toolbar">
            <div class="filters">
              <input type="search" id="fQuery" class="inp" placeholder="Ara: ad, e-posta, telefon, mesaj…" aria-label="Başvuru ara" />
              <select id="fTur" class="inp" aria-label="Form türü">
                <option value="">Tüm formlar</option>
                <option value="iletisim">İletişim</option>
                <option value="bulten">Bülten</option>
              </select>
              <select id="fStatus" class="inp" aria-label="Durum">
                <option value="">Tüm durumlar</option>
              </select>
              <select id="fProgram" class="inp" aria-label="Program">
                <option value="">Tüm programlar</option>
              </select>
              <select id="fCountry" class="inp" aria-label="Ülke">
                <option value="">Tüm ülkeler</option>
              </select>
              <input type="date" id="fFrom" class="inp" aria-label="Başlangıç tarihi" title="Başlangıç tarihi" />
              <input type="date" id="fTo" class="inp" aria-label="Bitiş tarihi" title="Bitiş tarihi" />
              <button type="button" class="btn btn--ghost btn--sm" id="fReset">Sıfırla</button>
            </div>

            <div class="bulk-bar" id="bulkBar" hidden>
              <strong id="bulkCount">0 seçili</strong>
              <select id="bulkStatus" class="inp inp--sm" aria-label="Toplu durum">
                <option value="">Durum değiştir…</option>
              </select>
              <button type="button" class="btn btn--secondary btn--sm" data-bulk="read">Okundu yap</button>
              <button type="button" class="btn btn--secondary btn--sm" data-bulk="spam">Spam’e taşı</button>
              <button type="button" class="btn btn--secondary btn--sm" data-bulk="export">CSV indir</button>
              <button type="button" class="btn btn--danger btn--sm" data-bulk="delete">Sil</button>
              <button type="button" class="btn btn--ghost btn--sm" id="bulkClear">Vazgeç</button>
            </div>
          </div>

          <article class="card card--table">
            <div class="table-wrap">
              <table class="tbl tbl--entries">
                <thead>
                  <tr>
                    <th class="col-chk"><input type="checkbox" id="chkAll" aria-label="Tümünü seç" /></th>
                    <th><button type="button" class="sort-btn" data-sort="created_at">Tarih <span>↕</span></button></th>
                    <th><button type="button" class="sort-btn" data-sort="name">Ad Soyad <span>↕</span></button></th>
                    <th>Telefon</th>
                    <th>E-posta</th>
                    <th><button type="button" class="sort-btn" data-sort="program">Program <span>↕</span></button></th>
                    <th><button type="button" class="sort-btn" data-sort="ulke">Ülke <span>↕</span></button></th>
                    <th><button type="button" class="sort-btn" data-sort="status">Durum <span>↕</span></button></th>
                  </tr>
                </thead>
                <tbody id="entriesBody"></tbody>
              </table>
            </div>
            <div class="table-foot">
              <div class="per-wrap">
                <label for="fPer">Sayfa başına</label>
                <select id="fPer" class="inp inp--sm">
                  <option value="25">25</option>
                  <option value="50">50</option>
                  <option value="100">100</option>
                </select>
              </div>
              <div class="pager" id="entriesPager"></div>
            </div>
          </article>
        </section>

        <!-- VIEW 3: NEWSLETTER -->
        <section id="view-newsletter" class="view" hidden>
          <div class="section-head">
            <div>
              <h1>Bülten Aboneleri</h1>
              <p class="muted" id="nlMeta">Aboneler yükleniyor…</p>
            </div>
            <a href="/panel/export.php?type=newsletter" class="btn btn--primary btn--sm" id="nlExportBtn">CSV / Excel İndir</a>
          </div>
          <div class="card card--toolbar">
            <div class="filters filters--nl">
              <input type="search" id="nlQuery" class="inp" placeholder="Ad, soyad, e-posta veya ülke ara…" aria-label="Bülten abonesi ara" />
              <input type="date" id="nlFrom" class="inp" aria-label="Başlangıç tarihi" />
              <input type="date" id="nlTo" class="inp" aria-label="Bitiş tarihi" />
              <button type="button" class="btn btn--ghost btn--sm" id="nlReset">Sıfırla</button>
            </div>
          </div>
          <article class="card card--table">
            <div class="table-wrap">
              <table class="tbl tbl--entries">
                <thead>
                  <tr>
                    <th>Tarih</th>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Ülke</th>
                    <th>Kaynak (UTM)</th>
                    <th class="col-act">İşlem</th>
                  </tr>
                </thead>
                <tbody id="nlBody"></tbody>
              </table>
            </div>
            <div class="table-foot">
              <span class="muted" id="nlCountFoot"></span>
              <div class="pager" id="nlPager"></div>
            </div>
          </article>
        </section>

        <!-- VIEW 4: SETTINGS -->
        <section id="view-settings" class="view" hidden>
          <div class="section-head">
            <div>
              <h1>Ayarlar</h1>
            </div>
          </div>

          <div class="settings-grid">
            <article class="card">
              <h2>Şifre Değiştir</h2>
              <form id="pwForm" method="post" action="/panel/" autocomplete="off" class="form-stack">
                <label class="field"><span>Mevcut şifre</span><input type="password" name="current_password" autocomplete="current-password" required /></label>
                <label class="field"><span>Yeni şifre (en az 8 karakter)</span><input type="password" name="new_password" autocomplete="new-password" minlength="8" required /></label>
                <button type="submit" class="btn btn--primary btn--sm">Şifreyi güncelle</button>
              </form>
            </article>

            <article class="card admin-only" id="generalSettingsCard" hidden>
              <h2>KVKK ve Yedek</h2>
              <form id="sysForm" method="post" action="/panel/" autocomplete="off" class="form-stack">
                <label class="field">
                  <span>Otomatik silme süresi (ay)</span>
                  <input type="number" name="retention_months" id="setRetention" min="0" max="120" required />
                  <small class="muted">0 = kapalı</small>
                </label>
                <div class="row-actions">
                  <button type="submit" class="btn btn--primary btn--sm">Ayarları kaydet</button>
                  <button type="button" class="btn btn--secondary btn--sm" id="runRetentionBtn">Temizliği şimdi çalıştır</button>
                </div>
              </form>
              <div class="backup-box">
                <div>
                  <strong>Veritabanı Yedeği</strong>
                  <small class="muted" id="dbInfo">SQLite</small>
                </div>
                <a href="/panel/export.php?type=backup&amp;csrf=<?= e($csrf) ?>" class="btn btn--secondary btn--sm">Yedeği indir</a>
              </div>
            </article>
          </div>

          <article class="card admin-only mail-card" id="mailCard" hidden>
            <h2>E-posta Bildirimleri</h2>
            <p class="muted">Her form gönderildiğinde, form bilgileri aşağıdaki adreslerin hepsine e-postayla gider. Gelen e-postayı yanıtlarsanız yanıt doğrudan formu dolduran kişiye ulaşır.</p>
            <form id="mailForm" method="post" action="/panel/" autocomplete="off" class="mail-grid">
              <label class="field field--full">
                <span>Bildirim gidecek adresler (her satıra bir adres)</span>
                <textarea name="recipients" id="mailRecipients" rows="3" required placeholder="info@lingurise.com"></textarea>
              </label>
              <p class="field--full mail-sub">Gönderici hesabı (SMTP). Google Workspace için: sunucu <code>smtp.gmail.com</code>, port <code>587</code>, TLS, kullanıcı <code>info@lingurise.com</code> ve Google hesabından alınan 16 haneli <strong>uygulama şifresi</strong>.</p>
              <label class="field"><span>SMTP sunucusu</span><input name="host" id="mailHost" placeholder="smtp.gmail.com" autocomplete="off" /></label>
              <div class="mail-pair">
                <label class="field"><span>Port</span><input type="number" name="port" id="mailPort" min="1" max="65535" placeholder="587" /></label>
                <label class="field"><span>Güvenlik</span><select name="secure" id="mailSecure"><option value="tls">TLS (587)</option><option value="ssl">SSL (465)</option></select></label>
              </div>
              <label class="field"><span>Kullanıcı (gönderen adres)</span><input type="email" name="user" id="mailUser" placeholder="info@lingurise.com" autocomplete="off" /></label>
              <label class="field"><span>Uygulama şifresi</span><input type="password" name="pass" id="mailPass" autocomplete="new-password" placeholder="Kayıtlı değil" /></label>
              <label class="field"><span>Gönderen adı</span><input name="from_name" id="mailFromName" placeholder="Lingurise Web" /></label>
              <div class="field mail-status" id="mailStatus"></div>
              <div class="row-actions field--full">
                <button type="submit" class="btn btn--primary btn--sm">Kaydet</button>
                <button type="button" class="btn btn--secondary btn--sm" id="mailTestBtn">Deneme e-postası gönder</button>
              </div>
            </form>
          </article>

          <article class="card card--table admin-only" id="usersCard" hidden>
            <div class="card__head">
              <div>
                <h2>Kullanıcı Yönetimi</h2>
              </div>
            </div>
            <div class="table-wrap">
              <table class="tbl">
                <thead>
                  <tr>
                    <th>Ad Soyad</th>
                    <th>Kullanıcı Adı</th>
                    <th>E-posta</th>
                    <th>Rol</th>
                    <th>Son Giriş</th>
                    <th class="col-act">İşlem</th>
                  </tr>
                </thead>
                <tbody id="usersBody"></tbody>
              </table>
            </div>
            <form id="newUserForm" method="post" action="/panel/" autocomplete="off" class="new-user-grid">
              <h3>Yeni kullanıcı ekle</h3>
              <div class="filters">
                <input name="full_name" class="inp" placeholder="Ad soyad" required />
                <input name="username" class="inp" placeholder="kullanici.adi" required />
                <input name="email" type="email" class="inp" placeholder="E-posta (opsiyonel)" />
                <select name="role" class="inp">
                  <option value="danisman">Danışman</option>
                  <option value="admin">Yönetici</option>
                </select>
                <input name="password" type="password" class="inp" placeholder="Şifre (min 8)" minlength="8" required />
                <button type="submit" class="btn btn--primary btn--sm">Ekle</button>
              </div>
            </form>
          </article>

          <article class="card card--table admin-only" id="auditCard" hidden>
            <div class="card__head">
              <div>
                <h2>İşlem kayıtları</h2>
              </div>
            </div>
            <div class="table-wrap">
              <table class="tbl">
                <thead>
                  <tr><th>Tarih</th><th>İşlem</th><th>Kullanıcı</th></tr>
                </thead>
                <tbody id="auditBody"></tbody>
              </table>
            </div>
          </article>
        </section>
      </main>
    </div>
  </div>

  <!-- Sağdan açılan detay çekmecesi (Drawer) -->
  <div class="drawer-scrim" id="drawerScrim" hidden></div>
  <aside class="drawer" id="entryDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerName" hidden>
    <div class="drawer__top">
      <div class="drawer__nav">
        <button type="button" class="icon-btn" id="drawerPrev" aria-label="Önceki başvuru" title="Önceki (←)">‹</button>
        <button type="button" class="icon-btn" id="drawerNext" aria-label="Sonraki başvuru" title="Sonraki (→)">›</button>
        <span class="drawer__id" id="drawerId">#0</span>
      </div>
      <div class="drawer__top-act">
        <button type="button" class="btn btn--ghost btn--sm" id="drawerReadBtn">Okunmadı yap</button>
        <button type="button" class="icon-btn" id="drawerClose" aria-label="Paneli kapat" title="Kapat (Esc)">×</button>
      </div>
    </div>

    <div class="drawer__cover">
      <span class="avatar avatar--lg" id="drawerAvatar">?</span>
      <div class="drawer__head-info">
        <h2 id="drawerName">—</h2>
        <p class="muted" id="drawerSub">—</p>
      </div>
      <span id="drawerStatusBadge"></span>
    </div>

    <div class="drawer__body" id="drawerBody">
      <div class="quick-actions" id="drawerActions"></div>

      <div class="crm-controls">
        <label class="field">
          <span>Durum</span>
          <select id="dStatus" class="inp"></select>
        </label>
        <label class="field">
          <span>Atanan danışman</span>
          <select id="dAssignee" class="inp"><option value="">Atanmadı</option></select>
        </label>
        <label class="field field--full">
          <span>Etiketler (virgülle ayırın)</span>
          <div class="tag-input-row">
            <input id="dTags" class="inp" placeholder="örn. sıcak, burs, yaz-2027" />
            <button type="button" class="btn btn--secondary btn--sm" id="dSaveMeta">Kaydet</button>
          </div>
        </label>
      </div>

      <div class="drawer-sec">
        <h3>Başvuru Bilgileri</h3>
        <dl class="detail-grid" id="drawerFields"></dl>
        <div class="msg-box" id="drawerMsgBox" hidden>
          <small>Mesaj</small>
          <p id="drawerMsg"></p>
        </div>
      </div>

      <div class="drawer-sec">
        <h3>Notlar</h3>
        <form id="noteForm" method="post" action="/panel/" autocomplete="off" class="note-form">
          <textarea id="noteInput" class="inp" rows="3" placeholder="Görüşme özeti veya takip notu ekleyin…" required></textarea>
          <button type="submit" class="btn btn--primary btn--sm">Not ekle</button>
        </form>
        <ul class="note-list" id="noteList"></ul>
      </div>

      <div class="drawer-sec">
        <h3>Aktivite Geçmişi</h3>
        <ul class="timeline" id="activityList"></ul>
      </div>

      <div class="drawer-danger">
        <button type="button" class="btn btn--danger btn--sm" id="drawerDeleteBtn">Başvuruyu kalıcı sil</button>
      </div>
    </div>
  </aside>

  <script src="/panel/assets/chart.umd.min.js" defer></script>
  <script type="module" src="/panel/assets/panel.js?v=<?= (int)@filemtime(__DIR__ . '/assets/panel.js') ?>"></script>
</body>
</html>
