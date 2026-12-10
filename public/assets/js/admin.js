(function(){
  function el(html){
    var t=document.createElement('template');
    t.innerHTML=html.trim();
    return t.content.firstElementChild;
  }

  function getPageMeta(){
    var page = document.body.getAttribute('data-page') || '';
    var title = document.body.getAttribute('data-title') || 'Dashboard';
    var crumb = document.body.getAttribute('data-crumb') || title;
    return { page: page, title: title, crumb: crumb };
  }

  function adminUrl(path){
    var base = (typeof window.__APX_BASE__ === 'string') ? window.__APX_BASE__ : '';
    base = base.replace(/\/$/, '');
    path = (path.charAt(0) === '/') ? path : '/' + path;
    return base + path;
  }

  function escapeAttr(s){
    return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
  }

  function escapeHtml(s){
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function initialsFrom(name){
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return 'A';
    var out = '';
    for (var i = 0; i < parts.length && i < 2; i++) out += parts[i].charAt(0).toUpperCase();
    return out || 'A';
  }

  function getMenu(){
    var role = (typeof window.__ADMIN_ROLE__ === 'string') ? String(window.__ADMIN_ROLE__).toLowerCase().trim() : '';
    var menu = [
      { key:'dashboard', label:'Dashboard', icon:'bi-speedometer2', href: adminUrl('/admin') },
      { key:'site', label:'Public homepage', linkTitle:'View site (public homepage). Opens in a new tab.', icon:'bi-house-door', href: adminUrl('/'), external: true },
      { key:'pages', label:'Manage Pages', icon:'bi-layout-text-window-reverse', href: adminUrl('/admin/pages') },
      { key:'banners', label:'Home banners', icon:'bi-image', href: adminUrl('/admin/banners') },
      { key:'footer_gallery', label:'Footer gallery', icon:'bi-grid-3x3-gap', href: adminUrl('/admin/footer-gallery') },
      { key:'navigation', label:'Menu management', icon:'bi-list-nested', href: adminUrl('/admin/navigation') },
      { key:'services', label:'Services', icon:'bi-grid-1x2', href: adminUrl('/admin/services') },
      { key:'flights', label:'Flight Tickets', icon:'bi-airplane', href: adminUrl('/admin/flights') },
      { key:'hotels', label:'Hotels', icon:'bi-building', href: adminUrl('/admin/hotels') },
      { key:'visa', label:'Visa Services', icon:'bi-passport', href: adminUrl('/admin/visa') },
      { key:'finance', label:'Finance Services', icon:'bi-cash-coin', href: adminUrl('/admin/finance') },
      { key:'insurance', label:'Insurance Plans', icon:'bi-shield-check', href: adminUrl('/admin/insurance') },
      { key:'blog', label:'Blog / News', icon:'bi-newspaper', href: adminUrl('/admin/blog') },
      { key:'enquiries', label:'Enquiries', icon:'bi-chat-dots', href: adminUrl('/admin/enquiries') },
      { key:'quotes', label:'Quote management', icon:'bi-calculator', href: adminUrl('/admin/quotes') },
      { key:'vehicles', label:'Vehicles', icon:'bi-truck', href: adminUrl('/admin/vehicles') },
      { key:'drivers', label:'Drivers', icon:'bi-person-badge', href: adminUrl('/admin/drivers') },
      { key:'vehicle_pricing', label:'Vehicle pricing', icon:'bi-currency-dollar', href: adminUrl('/admin/vehicle-pricing') },
      { key:'vehicle_bookings', label:'Vehicle bookings', icon:'bi-car-front', href: adminUrl('/admin/vehicle-bookings') },
      { key:'vehicle_analytics', label:'Vehicle analytics', icon:'bi-graph-up-arrow', href: adminUrl('/admin/vehicle-analytics') },
      { key:'vehicle_availability', label:'Vehicle availability', icon:'bi-calendar-week', href: adminUrl('/admin/vehicle-availability') },
      { key:'vehicle_maintenance', label:'Vehicle maintenance', icon:'bi-wrench-adjustable-circle', href: adminUrl('/admin/vehicle-maintenance') },
      { key:'applications', label:'Applications', icon:'bi-inboxes', href: adminUrl('/admin/applications') },
      { key:'users', label:'Users', icon:'bi-people', href: adminUrl('/admin/users') },
      { key:'settings', label:'Settings', icon:'bi-gear', href: adminUrl('/admin/settings') },
      { key:'logout', label:'Logout', icon:'bi-box-arrow-right', href: adminUrl('/admin/logout') }
    ];
    if (role === 'staff') {
      menu = menu.filter(function(m){
        return m.key !== 'settings' && m.key !== 'users';
      });
    } else if (role === 'driver') {
      menu = menu.filter(function(m){
        return m.key === 'dashboard' || m.key === 'vehicle_bookings' || m.key === 'logout';
      });
    }
    return menu;
  }

  function renderNavLink(m, activeKey){
    var active = m.key === activeKey ? ' active' : '';
    var current = m.key === activeKey ? ' aria-current="page"' : '';
    var ext = m.external ? ' target="_blank" rel="noopener noreferrer"' : '';
    var extIcon = m.external ? '<i class="bi bi-box-arrow-up-right sf-ext-icon" aria-hidden="true"></i>' : '';
    var tip = m.linkTitle || m.label;
    return '<a class="nav-link'+active+'" href="'+m.href+'"'+ext+current+' title="'+escapeAttr(tip)+'">'
      + '<i class="bi '+m.icon+'" aria-hidden="true"></i>'
      + '<span class="sf-nav-text">'+escapeHtml(m.label)+'</span>'
      + extIcon
      + '</a>';
  }

  function buildSidebar(activeKey){
    var menu = getMenu();
    var byKey = {};
    menu.forEach(function(m){ byKey[m.key] = m; });
    var groups = [
      { label: 'Overview', keys: ['dashboard', 'site'] },
      { label: 'Website Management', keys: ['pages', 'banners', 'footer_gallery', 'navigation', 'services', 'blog'] },
      { label: 'Travel Services', keys: ['flights', 'hotels', 'visa', 'finance', 'insurance'] },
      { label: 'Vehicle Management', keys: ['vehicles', 'drivers', 'vehicle_pricing', 'vehicle_bookings', 'vehicle_analytics', 'vehicle_availability', 'vehicle_maintenance'] },
      { label: 'Operations', keys: ['applications', 'users', 'enquiries', 'quotes'] },
      { label: 'Administration', keys: ['settings', 'logout'] }
    ];
    var used = {};
    var groupsHtml = groups.map(function(g){
      var items = [];
      g.keys.forEach(function(k){
        if (!byKey[k]) return;
        items.push(byKey[k]);
        used[k] = true;
      });
      if (!items.length) return '';
      return '<div class="sf-nav-group" role="group" aria-label="'+escapeAttr(g.label)+'">'
        + '<div class="sf-nav-label">'+escapeHtml(g.label)+'</div>'
        + items.map(function(m){ return renderNavLink(m, activeKey); }).join('')
        + '</div>';
    }).join('');
    var rest = menu.filter(function(m){ return !used[m.key]; });
    if (rest.length) {
      groupsHtml += '<div class="sf-nav-group">' + rest.map(function(m){ return renderNavLink(m, activeKey); }).join('') + '</div>';
    }

    return (
      '<aside class="sf-sidebar" id="sfSidebar" aria-label="Sidebar navigation">'
        + '<div class="sf-brand">'
          + '<div class="sf-brand-lockup">'
            + '<div class="sf-brand-mark" aria-hidden="true">APX</div>'
            + '<div class="sf-brand-copy">'
              + '<div class="sf-brand-title">APX</div>'
              + '<div class="sf-brand-sub">Admin Console</div>'
            + '</div>'
          + '</div>'
          + '<button class="sf-icon-btn sf-collapse-btn" type="button" id="sfCollapseBtn" aria-label="Collapse sidebar" aria-pressed="false">'
            + '<i class="bi bi-chevron-left" aria-hidden="true"></i>'
          + '</button>'
        + '</div>'
        + '<nav class="sf-nav nav flex-column" role="navigation">'
          + groupsHtml
        + '</nav>'
      + '</aside>'
    );
  }

  function crumbHtml(crumb){
    var parts = String(crumb || '').split(/\s*\/\s*/).filter(function(p){ return p !== ''; });
    if (!parts.length) return '';
    return parts.map(function(part, i){
      var bit = '<span>'+escapeHtml(part)+'</span>';
      if (i === 0) return bit;
      return '<span class="sf-crumb-sep" aria-hidden="true">/</span>' + bit;
    }).join('');
  }

  function notificationMenu(){
    var notes = Array.isArray(window.__ADMIN_NOTIFICATIONS__) ? window.__ADMIN_NOTIFICATIONS__ : [];
    var count = parseInt(window.__ADMIN_NOTIFICATION_COUNT__, 10);
    if (!isFinite(count) || count < 0) count = 0;
    var badge = count > 0 ? '<span class="sf-count">'+escapeHtml(count > 99 ? '99+' : String(count))+'</span>' : '';
    var body;
    if (!notes.length) {
      body = '<div class="sf-note-item"><div class="sf-note-msg">No notifications.</div></div>';
    } else {
      body = notes.map(function(n){
        var unread = String(n.is_read) === '0' || n.is_read === 0;
        return '<div class="sf-note-item'+(unread ? ' is-unread' : '')+'">'
          + '<div class="sf-note-msg">'+escapeHtml(n.message || '')+'</div>'
          + (n.created_at ? '<div class="sf-note-time">'+escapeHtml(n.created_at)+'</div>' : '')
          + '</div>';
      }).join('');
    }
    return '<div class="dropdown">'
      + '<button class="sf-icon-btn" type="button" id="sfToastBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">'
        + '<i class="bi bi-bell" aria-hidden="true"></i>'+badge
      + '</button>'
      + '<div class="dropdown-menu dropdown-menu-end sf-note-menu" aria-labelledby="sfToastBtn">'
        + '<div class="sf-note-head">Notifications</div>'
        + body
      + '</div>'
    + '</div>';
  }

  function buildTopbar(meta){
    var role = (typeof window.__ADMIN_ROLE__ === 'string') ? String(window.__ADMIN_ROLE__).toLowerCase().trim() : '';
    var name = (typeof window.__ADMIN_NAME__ === 'string' && window.__ADMIN_NAME__.trim() !== '') ? window.__ADMIN_NAME__.trim() : 'Admin';
    var email = (typeof window.__ADMIN_EMAIL__ === 'string') ? window.__ADMIN_EMAIL__.trim() : '';
    var settingsBlock = '';
    if (role !== 'staff') {
      settingsBlock = '<li><a class="dropdown-item" href="'+adminUrl('/admin/settings')+'"><i class="bi bi-gear me-2" aria-hidden="true"></i>Settings</a></li><li><hr class="dropdown-divider"></li>';
    }
    return (
      '<header class="sf-topbar">'
        + '<div class="sf-topbar-inner">'
          + '<div class="d-flex align-items-center gap-2 min-w-0">'
            + '<button class="sf-icon-btn sf-mobile-toggle" type="button" id="sfSidebarToggle" aria-label="Open menu" aria-expanded="false" aria-controls="sfSidebar"><i class="bi bi-list" aria-hidden="true"></i></button>'
            + '<div class="min-w-0">'
              + '<h1 class="sf-page-title">'+escapeHtml(meta.title)+'</h1>'
              + '<nav class="sf-breadcrumb" aria-label="Breadcrumb">'+crumbHtml(meta.crumb)+'</nav>'
            + '</div>'
          + '</div>'
          + '<div class="d-flex align-items-center gap-2">'
            + notificationMenu()
            + '<div class="dropdown">'
              + '<button class="sf-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">'
                + '<span class="sf-avatar" aria-hidden="true">'+escapeHtml(initialsFrom(name))+'</span>'
                + '<span class="sf-user-name">'+escapeHtml(name)+'</span>'
              + '</button>'
              + '<ul class="dropdown-menu dropdown-menu-end">'
                + '<li class="sf-user-meta"><strong>'+escapeHtml(name)+'</strong>'+(email ? '<span>'+escapeHtml(email)+'</span>' : '')+'</li>'
                + '<li><hr class="dropdown-divider"></li>'
                + settingsBlock
                + '<li><a class="dropdown-item" href="'+adminUrl('/admin/logout')+'"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Logout</a></li>'
              + '</ul>'
            + '</div>'
          + '</div>'
        + '</div>'
      + '</header>'
    );
  }

  function mountLayout(){
    var meta = getPageMeta();
    var host = document.getElementById('sfApp');
    if (!host) return;

    host.className = 'sf-app';
    try {
      if (window.innerWidth > 992 && localStorage.getItem('apx.sidebar.collapsed') === '1') {
        host.classList.add('is-collapsed');
      }
    } catch (err) {}
    host.innerHTML = '<a class="sf-skip" href="#sfMain">Skip to content</a>'
      + buildSidebar(meta.page)
      + '<div class="sf-backdrop" id="sfBackdrop" hidden></div>'
      + '<div class="sf-content" id="sfContent"></div>';

    var content = document.getElementById('sfContent');
    content.insertAdjacentHTML('beforeend', buildTopbar(meta));
    content.insertAdjacentHTML('beforeend', '<main class="sf-main" id="sfMain" role="main"></main>');

    var tpl = document.getElementById('page-content');
    if (tpl) {
      document.getElementById('sfMain').appendChild(tpl.content.cloneNode(true));
    }

    content.insertAdjacentHTML('beforeend', '<div class="toast-container position-fixed bottom-0 end-0 p-3" id="sfToasts" aria-live="polite" aria-atomic="true"></div>');

    wireInteractions();
    initPage(meta.page);
  }

  function showToast(title, body){
    var wrap = document.getElementById('sfToasts');
    if (!wrap) return;
    var id = 't' + Math.random().toString(16).slice(2);
    var node = el(
      '<div class="toast sf-toast" role="status" aria-live="polite" aria-atomic="true" id="'+id+'">'
        + '<div class="toast-header bg-transparent text-white border-0">'
          + '<i class="bi bi-info-circle me-2"></i>'
          + '<strong class="me-auto">'+title+'</strong>'
          + '<small class="text-secondary">now</small>'
          + '<button type="button" class="btn-close btn-close-white ms-2 mb-1" data-bs-dismiss="toast" aria-label="Close"></button>'
        + '</div>'
        + '<div class="toast-body text-white-50">'+body+'</div>'
      + '</div>'
    );
    wrap.appendChild(node);
    var t = bootstrap.Toast.getOrCreateInstance(node, { delay: 2200 });
    t.show();
    node.addEventListener('hidden.bs.toast', function(){ node.remove(); });
  }

  function wireInteractions(){
    var toggle = document.getElementById('sfSidebarToggle');
    var sidebar = document.getElementById('sfSidebar');
    var backdrop = document.getElementById('sfBackdrop');
    var app = document.querySelector('.sf-app');
    var collapseBtn = document.getElementById('sfCollapseBtn');

    function close(){
      if (sidebar) sidebar.classList.remove('open');
      if (backdrop) backdrop.hidden = true;
      document.body.classList.remove('sf-drawer-open');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open menu');
      }
    }
    function open(){
      if (!sidebar) return;
      sidebar.classList.add('open');
      if (backdrop) backdrop.hidden = false;
      document.body.classList.add('sf-drawer-open');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Close menu');
      }
      var first = sidebar.querySelector('.nav-link');
      if (first) first.focus();
    }

    if (toggle && sidebar) {
      toggle.addEventListener('click', function(){
        if (sidebar.classList.contains('open')) close();
        else open();
      });
      if (backdrop) backdrop.addEventListener('click', close);
      sidebar.addEventListener('click', function(e){
        if (window.innerWidth > 992) return;
        if (e.target.closest('a')) close();
      });
      document.addEventListener('keydown', function(e){
        if (e.key === 'Escape' && sidebar.classList.contains('open')) {
          close();
          toggle.focus();
        }
      });
      window.addEventListener('resize', function(){
        if (window.innerWidth > 992) close();
      });
    }

    function syncCollapseButton(){
      if (!collapseBtn || !app) return;
      var collapsed = app.classList.contains('is-collapsed');
      collapseBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
      collapseBtn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
      var icon = collapseBtn.querySelector('i');
      if (icon) icon.className = collapsed ? 'bi bi-chevron-right' : 'bi bi-chevron-left';
    }
    syncCollapseButton();
    if (collapseBtn && app) {
      collapseBtn.addEventListener('click', function(){
        var next = !app.classList.contains('is-collapsed');
        app.classList.toggle('is-collapsed', next);
        try { localStorage.setItem('apx.sidebar.collapsed', next ? '1' : '0'); } catch (err) {}
        syncCollapseButton();
      });
    }

    document.addEventListener('submit', function(e){
      var form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (form.hasAttribute('data-toast')) {
        e.preventDefault();
        showToast('Saved', 'Your changes have been saved (demo).');
        var m = form.closest('.modal');
        if (m) {
          var inst = bootstrap.Modal.getInstance(m);
          if (inst) inst.hide();
        }
      }
    });

    document.addEventListener('click', function(e){
      var btn = e.target.closest('[data-action="demo"]');
      if (!btn) return;
      e.preventDefault();
      showToast('Action', btn.getAttribute('data-message') || 'Action executed (demo).');
    });
  }

  function initPage(key){
    if (key === 'dashboard') {
      initDashboardChart();
    }
    if (key === 'hotels') {
      setTimeout(initHotelsPage, 0);
    }
    if (key === 'flights') {
      setTimeout(initFlightsPage, 0);
    }
    if (key === 'drivers') {
      setTimeout(initDriversPage, 0);
    }
    if (key === 'navigation') {
      setTimeout(initNavigationOrdering, 0);
    }
    if (key === 'services') {
      setTimeout(initServicesPage, 0);
    }
    if (key === 'applications') {
      setTimeout(initApplicationsPage, 0);
    }
    if (key === 'services' || key === 'applications') {
      setTimeout(initWhatsAppActions, 0);
    }
  }

  function initWhatsAppActions(){
    if (document.body.getAttribute('data-wa-wired') === '1') return;
    document.body.setAttribute('data-wa-wired', '1');

    document.addEventListener('click', function(e){
      var btn = e.target.closest('.js-wa-send');
      if (!btn) return;
      e.preventDefault();
      var tokenEl = document.getElementById('waCsrfToken');
      var token = tokenEl ? tokenEl.value : '';
      var phone = btn.getAttribute('data-phone') || '';
      var message = btn.getAttribute('data-message') || '';
      var context = btn.getAttribute('data-context') || 'admin.manual';
      var entityId = btn.getAttribute('data-entity-id') || '';
      if (!token || !phone || !message) {
        showToast('WhatsApp', 'Missing data to send message.');
        return;
      }
      var fd = new FormData();
      fd.append('_token', token);
      fd.append('phone', phone);
      fd.append('message', message);
      fd.append('context', context);
      fd.append('entity_id', entityId);
      fetch(adminUrl('/admin/settings/whatsapp/send'), {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
      }).then(function(r){ return r.json(); })
      .then(function(data){
        if (data && data.ok) {
          if (data.provider === 'click_to_chat' && data.click_url) {
            window.open(data.click_url, '_blank', 'noopener');
          }
          showToast('WhatsApp', data.message || 'Message sent.');
        } else {
          showToast('WhatsApp', (data && data.message) ? data.message : 'Failed to send.');
        }
      }).catch(function(){
        showToast('WhatsApp', 'Failed to send.');
      });
    });
  }

  function initApplicationsPage(){
    var checkAll = document.querySelector('.js-wa-check-all');
    if (checkAll) {
      checkAll.addEventListener('change', function(){
        var rows = document.querySelectorAll('.js-wa-row');
        rows.forEach(function(n){ n.checked = !!checkAll.checked; });
      });
    }

    var bulk = document.querySelector('.js-wa-bulk');
    if (bulk) {
      bulk.addEventListener('click', function(){
        var tokenEl = document.getElementById('waCsrfToken');
        var token = tokenEl ? tokenEl.value : '';
        var checked = Array.prototype.slice.call(document.querySelectorAll('.js-wa-row:checked')).map(function(n){ return n.value; });
        if (!token || checked.length === 0) {
          showToast('WhatsApp', 'Select at least one application.');
          return;
        }
        var custom = window.prompt('Optional custom message for selected rows (leave empty for template):', '') || '';
        var fd = new FormData();
        fd.append('_token', token);
        checked.forEach(function(id){ fd.append('ids[]', id); });
        fd.append('message', custom);
        fetch(adminUrl('/admin/applications/bulk-whatsapp'), {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        }).then(function(r){ return r.json(); })
        .then(function(data){
          if (data && data.ok) {
            showToast('WhatsApp', 'Sent ' + (data.sent || 0) + ' of ' + (data.selected || checked.length));
          } else {
            showToast('WhatsApp', (data && data.message) ? data.message : 'Bulk send failed.');
          }
        }).catch(function(){ showToast('WhatsApp', 'Bulk send failed.'); });
      });
    }

    document.querySelectorAll('.js-app-status-form').forEach(function(form){
      form.addEventListener('submit', function(e){
        e.preventDefault();
        var fd = new FormData(form);
        fd.append('ajax', '1');
        fetch(form.getAttribute('action') || adminUrl('/admin/applications/status'), {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        }).then(function(r){ return r.json(); })
        .then(function(data){
          if (data && data.ok) {
            showToast('Status', data.message || 'Updated.');
          } else {
            showToast('Status', (data && data.message) ? data.message : 'Update failed.');
          }
        }).catch(function(){ showToast('Status', 'Update failed.'); });
      });
    });
  }

  function loadSortableScript(cb){
    if (typeof window.Sortable !== 'undefined') {
      cb();
      return;
    }
    var s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js';
    s.crossOrigin = 'anonymous';
    s.onload = function(){ cb(); };
    s.onerror = function(){ console.error('SortableJS failed to load'); };
    document.head.appendChild(s);
  }

  function loadTomSelectScript(cb){
    if (typeof window.TomSelect !== 'undefined') {
      cb();
      return;
    }
    var s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js';
    s.crossOrigin = 'anonymous';
    s.onload = function(){ cb(); };
    s.onerror = function(){ console.error('Tom Select failed to load'); };
    document.head.appendChild(s);
  }

  function initServicesPage(){
    var modal = document.getElementById('svcModal');
    var form = document.getElementById('svcForm');
    if (!modal || !form) return;

    var countrySel = document.getElementById('svc_country');
    var fileInput = document.getElementById('svc_image');
    var previewWrap = document.getElementById('svcImgPreviewWrap');
    var previewImg = document.getElementById('svcImgPreview');
    var clearWrap = document.getElementById('svcClearImgWrap');
    var countryTs = null;

    function hidePreview(){
      if (previewImg) previewImg.src = '';
      if (previewWrap) previewWrap.classList.add('d-none');
      if (clearWrap) clearWrap.classList.add('d-none');
      if (fileInput) fileInput.value = '';
    }

    if (fileInput) {
      fileInput.addEventListener('change', function(){
        var f = fileInput.files && fileInput.files[0];
        if (!f) { hidePreview(); return; }
        if (previewImg) previewImg.src = URL.createObjectURL(f);
        if (previewWrap) previewWrap.classList.remove('d-none');
        if (clearWrap) clearWrap.classList.add('d-none');
        var c = document.getElementById('svc_clear_image');
        if (c) c.checked = false;
      });
    }

    function flagUrlForCode(code, width){
      var c = String(code || '').toLowerCase();
      if (!c) return '';
      var w = width || 80;
      return 'https://flagcdn.com/w' + w + '/' + c + '.png';
    }

    if (countrySel) {
      loadTomSelectScript(function(){
        if (typeof window.TomSelect === 'undefined') return;
        countryTs = new window.TomSelect(countrySel, {
          allowEmptyOption: true,
          create: false,
          plugins: ['clear_button'],
          placeholder: 'Select Country',
          dropdownClass: 'sf-ts-country-dropdown',
          render: {
            option: function(data, escape){
              var code = (data.value || '').toLowerCase();
              if (!code) {
                return '<div class="px-2 py-1 sf-ts-country-placeholder">Select Country</div>';
              }
              var u40 = flagUrlForCode(code, 40);
              var u80 = flagUrlForCode(code, 80);
              return (
                '<div class="d-flex align-items-center gap-2 py-1 px-1 sf-ts-country-row">'
                  + '<img src="'+u80+'" srcset="'+u40+' 1x, '+u80+' 2x" alt="" width="28" height="18" class="sf-flag-thumb rounded flex-shrink-0" loading="lazy" decoding="async" />'
                  + '<span class="flex-grow-1 text-truncate sf-ts-country-name">'+escape(data.text)+'</span>'
                  + '<span class="small flex-shrink-0 sf-ts-country-code">'+escape(data.value)+'</span>'
                + '</div>'
              );
            },
            item: function(data, escape){
              var code = (data.value || '').toLowerCase();
              if (!code) {
                return '<div class="sf-ts-country-placeholder">Select Country</div>';
              }
              var u40 = flagUrlForCode(code, 40);
              var u80 = flagUrlForCode(code, 80);
              return (
                '<div class="d-flex align-items-center gap-2 sf-ts-country-item">'
                  + '<img src="'+u80+'" srcset="'+u40+' 1x, '+u80+' 2x" alt="" width="22" height="15" class="sf-flag-thumb sf-flag-thumb--sm rounded flex-shrink-0" loading="lazy" decoding="async" />'
                  + '<span class="text-truncate sf-ts-country-name">'+escape(data.text)+'</span>'
                + '</div>'
              );
            }
          }
        });
      });
    }

    function applyCountry(val){
      var v = String(val || '').trim();
      function sync(){
        if (countryTs) {
          if (!v) countryTs.clear(true);
          else countryTs.setValue(v, true);
        } else if (countrySel) {
          countrySel.value = v;
        }
      }
      sync();
      if (countrySel && !countryTs) {
        var tries = 0;
        var id = setInterval(function(){
          tries++;
          if (countryTs) {
            clearInterval(id);
            if (!v) countryTs.clear(true);
            else countryTs.setValue(v, true);
          } else if (tries > 80) clearInterval(id);
        }, 25);
      }
    }

    modal.addEventListener('show.bs.modal', function(ev){
      var btn = ev.relatedTarget;
      var mode = btn && btn.getAttribute('data-mode') === 'edit' ? 'edit' : 'create';
      form.reset();
      document.getElementById('svc_id').value = '';
      hidePreview();

      var urlCreate = form.getAttribute('data-url-create') || '';
      var urlUpdate = form.getAttribute('data-url-update') || '';
      form.setAttribute('action', mode === 'edit' ? urlUpdate : urlCreate);

      var cc = '';
      if (mode === 'edit' && btn) {
        document.getElementById('svc_id').value = btn.getAttribute('data-id') || '';
        document.getElementById('svc_icon').value = btn.getAttribute('data-icon') || '';
        document.getElementById('svc_title').value = btn.getAttribute('data-title') || '';
        document.getElementById('svc_desc').value = btn.getAttribute('data-description') || '';
        document.getElementById('svc_link').value = btn.getAttribute('data-link') || '';
        document.getElementById('svc_sort').value = btn.getAttribute('data-sort') || '0';
        document.getElementById('svc_active').value = btn.getAttribute('data-active') || '1';
        var iu = btn.getAttribute('data-image_url') || '';
        if (iu && previewImg && previewWrap) {
          previewImg.src = iu;
          previewWrap.classList.remove('d-none');
          if (clearWrap) clearWrap.classList.remove('d-none');
        }
        var clr = document.getElementById('svc_clear_image');
        if (clr) clr.checked = false;
        cc = btn.getAttribute('data-country-code') || '';
      }
      applyCountry(cc);
    });
  }

  function initNavigationOrdering(){
    var root = document.getElementById('navTreeRoot');
    if (!root) return;
    var csrf = root.getAttribute('data-csrf') || '';
    var url = root.getAttribute('data-reorder-url') || '';
    if (!url) return;

    var saveTimer = null;
    var statusEl = document.getElementById('navOrderStatus');

    function setStatus(t, cls){
      if (!statusEl) return;
      statusEl.textContent = t;
      statusEl.className = 'small ' + (cls || 'text-white-50');
    }

    function serializeTree(ul){
      var out = [];
      if (!ul) return out;
      var ch = ul.children;
      for (var i = 0; i < ch.length; i++) {
        var li = ch[i];
        if (!li.matches || !li.matches('li.nav-sortable-li')) continue;
        var id = parseInt(li.getAttribute('data-id'), 10);
        if (!id) continue;
        var sub = li.querySelector(':scope > ul.nav-nested-sortable');
        var node = { id: id, children: [] };
        if (sub) node.children = serializeTree(sub);
        out.push(node);
      }
      return out;
    }

    function saveNow(){
      saveTimer = null;
      var tree = serializeTree(root);
      setStatus('Saving…', 'text-warning');
      fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ _token: csrf, tree: tree }),
        credentials: 'same-origin'
      })
        .then(function(r){ return r.json().then(function(j){ return { ok: r.ok, status: r.status, j: j }; }); })
        .then(function(res){
          if (res.ok && res.j && res.j.ok) {
            setStatus('Saved', 'text-success');
            setTimeout(function(){ setStatus('', 'text-white-50'); }, 2200);
          } else {
            var msg = (res.j && res.j.error) ? res.j.error : ('HTTP ' + res.status);
            setStatus('Error', 'text-danger');
            showToast('Menu order', String(msg));
          }
        })
        .catch(function(){
          setStatus('Network error', 'text-danger');
          showToast('Menu order', 'Network error while saving order.');
        });
    }

    function scheduleSave(){
      if (saveTimer) clearTimeout(saveTimer);
      saveTimer = setTimeout(saveNow, 450);
    }

    function destroyNavSortables(){
      document.querySelectorAll('.nav-nested-root, .nav-nested-sortable').forEach(function(el){
        if (el._sortable) {
          try { el._sortable.destroy(); } catch (e) {}
          el._sortable = null;
        }
      });
    }

    function mountNavSortables(){
      document.querySelectorAll('.nav-nested-root, .nav-nested-sortable').forEach(function(el){
        if (el._sortable) return;
        el._sortable = Sortable.create(el, {
          group: 'nav',
          animation: 180,
          handle: '.nav-drag-handle',
          ghostClass: 'nav-sortable-ghost',
          chosenClass: 'nav-sortable-chosen',
          dragClass: 'nav-sortable-drag',
          fallbackOnBody: true,
          swapThreshold: 0.65,
          invertSwap: true,
          onEnd: function(){ scheduleSave(); }
        });
      });
    }

    loadSortableScript(function(){
      destroyNavSortables();
      mountNavSortables();
    });
  }

  function initDashboardChart(){
    var canvas = document.getElementById('sfMonthlyChart');
    var status = document.getElementById('sfChartStatus');
    var summary = document.getElementById('sfChartSummary');
    if (!canvas) return;

    function setStatus(text){
      if (status) status.textContent = text;
    }

    var raw = canvas.getAttribute('data-applications') || '';
    var year = canvas.getAttribute('data-year') || '';
    var data;
    try { data = JSON.parse(raw); } catch (err) { data = null; }
    if (!Array.isArray(data) || data.length !== 12) {
      setStatus('Monthly application data is unavailable.');
      return;
    }
    data = data.map(function(n){ return Number(n) || 0; });
    var total = data.reduce(function(sum, n){ return sum + n; }, 0);
    if (summary) {
      summary.textContent = 'Applications by month' + (year ? ' for ' + year : '') + '. Total ' + total + '.';
    }
    if (typeof Chart === 'undefined') {
      setStatus('The chart library did not load. Monthly totals are still listed in the page summary.');
      return;
    }

    try {
      var ctx = canvas.getContext('2d');
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
          datasets: [
            {
              label: 'Applications',
              data: data,
              borderColor: '#4F83FF',
              backgroundColor: 'rgba(79,131,255,.16)',
              tension: .35,
              fill: true,
              pointRadius: 3,
              pointHoverRadius: 4,
              pointBackgroundColor: '#4F83FF'
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              labels: { color: '#F4F7FF', font: { family: 'Inter, system-ui, sans-serif', size: 13, weight: '600' }, boxWidth: 12 }
            },
            tooltip: {
              backgroundColor: '#142441',
              titleColor: '#F4F7FF',
              bodyColor: '#A5B4CC',
              borderColor: '#24334F',
              borderWidth: 1,
              padding: 10
            }
          },
          scales: {
            x: {
              ticks: { color: '#A5B4CC', font: { family: 'Inter, system-ui, sans-serif', size: 12 } },
              grid: { color: 'rgba(36,51,79,.9)' }
            },
            y: {
              beginAtZero: true,
              ticks: { color: '#A5B4CC', precision: 0, font: { family: 'Inter, system-ui, sans-serif', size: 12 } },
              grid: { color: 'rgba(36,51,79,.9)' }
            }
          }
        }
      });
      setStatus(total === 0 ? ('No applications recorded' + (year ? ' for ' + year : '') + '.') : '');
    } catch (err) {
      setStatus('The chart could not be drawn.');
    }
  }

  function initDriversPage(){
    document.querySelectorAll('.driver-photo').forEach(bindDriverPhoto);
    var modal = document.getElementById('driverModal');
    if (!modal || modal.getAttribute('data-wired') === '1') return;
    modal.setAttribute('data-wired', '1');
    modal.addEventListener('show.bs.modal', function (event) {
      var btn = event.relatedTarget;
      if (!btn) return;
      var id = document.getElementById('edit_driver_id');
      var name = document.getElementById('edit_driver_name');
      var phone = document.getElementById('edit_driver_phone');
      var email = document.getElementById('edit_driver_email');
      var license = document.getElementById('edit_driver_license');
      var status = document.getElementById('edit_driver_status');
      var active = document.getElementById('edit_driver_active');
      if (id) id.value = btn.getAttribute('data-id') || '';
      if (name) name.value = btn.getAttribute('data-name') || '';
      if (phone) phone.value = btn.getAttribute('data-phone') || '';
      if (email) email.value = btn.getAttribute('data-email') || '';
      if (license) license.value = btn.getAttribute('data-license') || '';
      if (status) status.value = btn.getAttribute('data-status') || 'available';
      if (active) active.value = btn.getAttribute('data-active') || '1';
      var photo = document.getElementById('driver-edit-photo');
      if (photo && typeof photo._setExisting === 'function') {
        photo._setExisting(btn.getAttribute('data-image') || '', btn.getAttribute('data-image-url') || '');
      }
    });
  }

  function bindDriverPhoto(root){
    if (!root || root.getAttribute('data-wired') === '1') return;
    root.setAttribute('data-wired', '1');
    var input = root.querySelector('[data-file]');
    var drop = root.querySelector('[data-drop]');
    var browse = root.querySelector('[data-browse]');
    var replaceBtn = root.querySelector('[data-replace]');
    var removeBtn = root.querySelector('[data-remove]');
    var preview = root.querySelector('[data-preview]');
    var img = root.querySelector('[data-img]');
    var meta = root.querySelector('[data-meta]');
    var error = root.querySelector('[data-error]');
    var pathInput = root.querySelector('[data-path]');
    var removeInput = root.querySelector('[data-remove-flag]');
    if (!input || !drop || !browse || !replaceBtn || !removeBtn || !preview || !img || !meta || !error || !pathInput || !removeInput) return;
    var max = parseInt(root.getAttribute('data-max-bytes') || '5242880', 10);
    var objectUrl = '';
    function showError(msg){
      error.textContent = msg || '';
      error.hidden = !msg;
    }
    function clearObject(){
      if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = ''; }
    }
    function showExisting(path, url){
      clearObject();
      input.value = '';
      removeInput.value = '0';
      pathInput.value = path || '';
      if (url) {
        img.src = url;
        preview.hidden = false;
        meta.textContent = 'Current image';
        root.classList.add('is-selected');
      } else {
        img.removeAttribute('src');
        preview.hidden = true;
        meta.textContent = '';
        root.classList.remove('is-selected');
      }
      showError('');
    }
    function applyFile(file){
      showError('');
      if (!file) return;
      var okType = /image\/(jpeg|png|webp)/.test(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
      if (!okType) {
        input.value = '';
        showError('Use a JPG, PNG, or WebP image.');
        return;
      }
      if (file.size > max) {
        input.value = '';
        showError('Image must be 5 MB or smaller.');
        return;
      }
      clearObject();
      objectUrl = URL.createObjectURL(file);
      img.src = objectUrl;
      preview.hidden = false;
      var sizeLabel = file.size < 1048576 ? (Math.max(1, Math.round(file.size / 1024)) + ' KB') : ((file.size / 1048576).toFixed(1) + ' MB');
      meta.textContent = file.name + ' · ' + sizeLabel;
      removeInput.value = '0';
      root.classList.add('is-selected');
    }
    browse.addEventListener('click', function(){ input.click(); });
    replaceBtn.addEventListener('click', function(){ input.click(); });
    input.addEventListener('change', function(){ applyFile(input.files && input.files[0]); });
    removeBtn.addEventListener('click', function(){
      clearObject();
      input.value = '';
      pathInput.value = '';
      removeInput.value = '1';
      img.removeAttribute('src');
      preview.hidden = true;
      meta.textContent = '';
      root.classList.remove('is-selected');
      showError('');
    });
    ['dragenter','dragover'].forEach(function(name){
      drop.addEventListener(name, function(ev){ ev.preventDefault(); drop.classList.add('is-drag'); });
    });
    ['dragleave','drop'].forEach(function(name){
      drop.addEventListener(name, function(ev){ ev.preventDefault(); drop.classList.remove('is-drag'); });
    });
    drop.addEventListener('drop', function(ev){
      var file = ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files[0];
      if (!file || typeof DataTransfer === 'undefined') return;
      var transfer = new DataTransfer();
      transfer.items.add(file);
      input.files = transfer.files;
      applyFile(file);
    });
    img.addEventListener('error', function(){
      if (img.getAttribute('src')) showError('Current image could not be loaded.');
    });
    var form = root.closest('form');
    if (form && form.getAttribute('data-save-wired') !== '1') {
      form.setAttribute('data-save-wired', '1');
      form.addEventListener('submit', function(ev){
        if (form.dataset.saving === '1') { ev.preventDefault(); return; }
        form.dataset.saving = '1';
        var button = form.querySelector('[type="submit"]');
        if (button) button.textContent = 'Saving…';
      });
    }
    root._setExisting = showExisting;
    if (root.getAttribute('data-existing-url')) {
      showExisting(root.getAttribute('data-existing') || '', root.getAttribute('data-existing-url'));
    }
  }

  function initFlightsPage(){
    var modal = document.getElementById('flightModal');
    if (!modal || modal.getAttribute('data-wired') === '1') return;
    modal.setAttribute('data-wired', '1');
    modal.addEventListener('show.bs.modal', function (event) {
      var btn = event.relatedTarget;
      if (!btn) return;
      var mode = btn.getAttribute('data-mode') || 'create';
      var form = document.getElementById('flightForm');
      var title = document.getElementById('flightModalTitle');
      var idEl = document.getElementById('flightId');
      var titleEl = document.getElementById('flightTitle');
      var summaryEl = document.getElementById('flightSummary');
      var originEl = document.getElementById('flightOrigin');
      var destEl = document.getElementById('flightDestination');
      var priceEl = document.getElementById('flightPrice');
      var dealEl = document.getElementById('flightDeal');
      var activeEl = document.getElementById('flightActive');
      if (mode === 'edit') {
        if (title) title.textContent = 'Edit Flight';
        if (form) form.action = adminUrl('/admin/flights/update');
        if (idEl) idEl.value = btn.getAttribute('data-id') || '';
        if (titleEl) titleEl.value = btn.getAttribute('data-title') || '';
        if (summaryEl) summaryEl.value = btn.getAttribute('data-summary') || '';
        if (originEl) originEl.value = btn.getAttribute('data-origin') || '';
        if (destEl) destEl.value = btn.getAttribute('data-destination') || '';
        if (priceEl) priceEl.value = btn.getAttribute('data-price_from') || '';
        if (dealEl) dealEl.checked = (btn.getAttribute('data-is_deal') || '0') === '1';
        if (activeEl) activeEl.checked = (btn.getAttribute('data-is_active') || '1') === '1';
      } else {
        if (title) title.textContent = 'New Flight';
        if (form) form.action = adminUrl('/admin/flights/create');
        if (idEl) idEl.value = '';
        if (titleEl) titleEl.value = '';
        if (summaryEl) summaryEl.value = '';
        if (originEl) originEl.value = '';
        if (destEl) destEl.value = '';
        if (priceEl) priceEl.value = '';
        if (dealEl) dealEl.checked = false;
        if (activeEl) activeEl.checked = true;
      }
    });
    var form = document.getElementById('flightForm');
    if (form && form.getAttribute('data-save-wired') !== '1') {
      form.setAttribute('data-save-wired', '1');
      form.addEventListener('submit', function (ev) {
        if (form.dataset.saving === '1') { ev.preventDefault(); return; }
        form.dataset.saving = '1';
        var button = form.querySelector('[type="submit"]');
        if (button) button.textContent = 'Saving…';
      });
    }
    if (modal.getAttribute('data-reopen') === '1' && window.bootstrap) {
      window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }
  }

  function initHotelsPage(){
    document.querySelectorAll('.hotel-cover').forEach(bindHotelCover);
    var modal = document.getElementById('hotelModal');
    if (!modal || modal.getAttribute('data-wired') === '1') return;
    modal.setAttribute('data-wired', '1');
    modal.addEventListener('show.bs.modal', function(ev){
      var btn = ev.relatedTarget;
      if (!btn || btn.getAttribute('data-mode') !== 'edit') return;
      var id = document.getElementById('hotel_id');
      var name = document.getElementById('hotel_name');
      var city = document.getElementById('hotel_city');
      var country = document.getElementById('hotel_country');
      var price = document.getElementById('hotel_price');
      var feat = document.getElementById('hotel_feat');
      var active = document.getElementById('hotel_active');
      var dest = document.getElementById('hotel_dest');
      if (id) id.value = btn.getAttribute('data-id') || '';
      if (name) name.value = btn.getAttribute('data-name') || '';
      if (city) city.value = btn.getAttribute('data-city') || '';
      if (country) country.value = btn.getAttribute('data-country') || '';
      if (price) price.value = btn.getAttribute('data-price') || '';
      if (feat) feat.value = btn.getAttribute('data-feat') || '0';
      if (active) active.value = btn.getAttribute('data-active') || '1';
      if (dest) dest.value = btn.getAttribute('data-dest') || '';
      var cover = document.getElementById('hotel-edit-cover');
      if (cover && typeof cover._setExisting === 'function') {
        cover._setExisting(btn.getAttribute('data-image') || '', btn.getAttribute('data-image-url') || '');
      }
    });
  }

  function bindHotelCover(root){
    if (!root || root.getAttribute('data-wired') === '1') return;
    root.setAttribute('data-wired', '1');
    var input = root.querySelector('[data-file]');
    var drop = root.querySelector('[data-drop]');
    var browse = root.querySelector('[data-browse]');
    var replaceBtn = root.querySelector('[data-replace]');
    var removeBtn = root.querySelector('[data-remove]');
    var preview = root.querySelector('[data-preview]');
    var img = root.querySelector('[data-img]');
    var meta = root.querySelector('[data-meta]');
    var error = root.querySelector('[data-error]');
    var pathInput = root.querySelector('[data-path]');
    var removeInput = root.querySelector('[data-remove-flag]');
    if (!input || !drop || !browse || !replaceBtn || !removeBtn || !preview || !img || !meta || !error || !pathInput || !removeInput) return;
    var max = parseInt(root.getAttribute('data-max-bytes') || '5242880', 10);
    var objectUrl = '';
    function showError(msg){
      error.textContent = msg || '';
      error.hidden = !msg;
    }
    function clearObject(){
      if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = ''; }
    }
    function showExisting(path, url){
      clearObject();
      input.value = '';
      removeInput.value = '0';
      pathInput.value = path || '';
      if (url) {
        img.src = url;
        preview.hidden = false;
        meta.textContent = 'Current image';
        root.classList.add('is-selected');
      } else {
        img.removeAttribute('src');
        preview.hidden = true;
        meta.textContent = '';
        root.classList.remove('is-selected');
      }
      showError('');
    }
    function applyFile(file){
      showError('');
      if (!file) return;
      var okType = /image\/(jpeg|png|webp)/.test(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
      if (!okType) {
        input.value = '';
        showError('Use a JPG, PNG, or WebP image.');
        return;
      }
      if (file.size > max) {
        input.value = '';
        showError('Image must be 5 MB or smaller.');
        return;
      }
      clearObject();
      objectUrl = URL.createObjectURL(file);
      img.src = objectUrl;
      preview.hidden = false;
      var sizeLabel = file.size < 1048576 ? (Math.max(1, Math.round(file.size / 1024)) + ' KB') : ((file.size / 1048576).toFixed(1) + ' MB');
      meta.textContent = file.name + ' · ' + sizeLabel;
      removeInput.value = '0';
      root.classList.add('is-selected');
    }
    browse.addEventListener('click', function(){ input.click(); });
    replaceBtn.addEventListener('click', function(){ input.click(); });
    input.addEventListener('change', function(){ applyFile(input.files && input.files[0]); });
    removeBtn.addEventListener('click', function(){
      clearObject();
      input.value = '';
      pathInput.value = '';
      removeInput.value = '1';
      img.removeAttribute('src');
      preview.hidden = true;
      meta.textContent = '';
      root.classList.remove('is-selected');
      showError('');
    });
    ['dragenter','dragover'].forEach(function(name){
      drop.addEventListener(name, function(ev){ ev.preventDefault(); drop.classList.add('is-drag'); });
    });
    ['dragleave','drop'].forEach(function(name){
      drop.addEventListener(name, function(ev){ ev.preventDefault(); drop.classList.remove('is-drag'); });
    });
    drop.addEventListener('drop', function(ev){
      var file = ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files[0];
      if (!file || typeof DataTransfer === 'undefined') return;
      var transfer = new DataTransfer();
      transfer.items.add(file);
      input.files = transfer.files;
      applyFile(file);
    });
    img.addEventListener('error', function(){
      if (img.getAttribute('src')) showError('Current image could not be loaded.');
    });
    var form = root.closest('form');
    if (form && form.getAttribute('data-save-wired') !== '1') {
      form.setAttribute('data-save-wired', '1');
      form.addEventListener('submit', function(ev){
        if (form.dataset.saving === '1') { ev.preventDefault(); return; }
        form.dataset.saving = '1';
        var button = form.querySelector('[type="submit"]');
        if (button) button.textContent = 'Saving…';
      });
    }
    root._setExisting = showExisting;
    if (root.getAttribute('data-existing-url')) {
      showExisting(root.getAttribute('data-existing') || '', root.getAttribute('data-existing-url'));
    }
  }

  document.addEventListener('DOMContentLoaded', mountLayout);
})();
