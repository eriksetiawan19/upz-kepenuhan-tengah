/*!
 * Admin Template — scripts.bundle.js
 * JS inti layout (kode sendiri, tidak di-minify).
 * Dimuat SETELAH plugins/global/plugins.bundle.js dan menu.js milik demo.
 *
 * DAFTAR ISI
 *  1. Util
 *  2. Theme mode (light / dark / system)
 *  3. Menu (render dari window.APP_MENU + accordion)
 *  4. Sidebar (minimize desktop + drawer mobile)
 *  5. Header (state scroll + shortcut search)
 *  6. Scrolltop
 *  7. Topnav (menu horizontal untuk layout topbar)
 *  8. Init
 *
 * API global: window.AppUI = { ThemeMode, Menu, Sidebar, Header, Scrolltop, Topnav }
 */
(function (window, document) {
  'use strict';

  /* ==========================================================================
     1. Util
     ========================================================================== */
  var STORAGE_KEY = {
    theme: 'app-theme-mode',
    sidebar: 'app-sidebar-minimize'
  };

  var BREAKPOINT_LG = 992;
  var root = document.documentElement;

  function storageGet(key) {
    try { return window.localStorage.getItem(key); } catch (e) { return null; }
  }

  function storageSet(key, value) {
    try { window.localStorage.setItem(key, value); } catch (e) { /* abaikan */ }
  }

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function isDesktop() {
    return window.innerWidth >= BREAKPOINT_LG;
  }

  /* ==========================================================================
     2. Theme mode
     Markup toggle: <button data-app-theme-mode-value="light|dark|system">
     Ikon aktif   : <i data-app-theme-icon></i>
     ========================================================================== */
  var ThemeMode = {
    icons: {
      light: 'ph-duotone ph-sun',
      dark: 'ph-duotone ph-moon-stars'
    },

    media: window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null,

    getMode: function () {
      return storageGet(STORAGE_KEY.theme) || 'light';
    },

    resolve: function (mode) {
      if (mode === 'system') {
        return this.media && this.media.matches ? 'dark' : 'light';
      }
      return mode === 'dark' ? 'dark' : 'light';
    },

    apply: function (mode) {
      var resolved = this.resolve(mode);
      root.setAttribute('data-bs-theme', resolved);
      root.setAttribute('data-app-theme-mode', mode);

      document.querySelectorAll('[data-app-theme-mode-value]').forEach(function (el) {
        el.classList.toggle('active', el.getAttribute('data-app-theme-mode-value') === mode);
      });

      var iconClass = this.icons[resolved];
      document.querySelectorAll('[data-app-theme-icon]').forEach(function (el) {
        el.className = iconClass;
      });
    },

    set: function (mode) {
      storageSet(STORAGE_KEY.theme, mode);
      this.apply(mode);
      document.dispatchEvent(new CustomEvent('app:theme-change', {
        detail: { mode: mode, theme: this.resolve(mode) }
      }));
    },

    init: function () {
      var self = this;
      self.apply(self.getMode());

      document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-app-theme-mode-value]');
        if (!trigger) return;
        e.preventDefault();
        self.set(trigger.getAttribute('data-app-theme-mode-value'));
      });

      if (self.media && self.media.addEventListener) {
        self.media.addEventListener('change', function () {
          if (self.getMode() !== 'system') return;
          self.apply('system');
          document.dispatchEvent(new CustomEvent('app:theme-change', {
            detail: { mode: 'system', theme: self.resolve('system') }
          }));
        });
      }
    }
  };

  /* ==========================================================================
     3. Menu
     Data   : window.APP_MENU (lihat demos/<demo>/assets/menu.js)
     Wadah  : <ul class="app-menu" data-app-menu></ul>
     Aktif  : <body data-app-page="kas"> dicocokkan dengan item.page
     ========================================================================== */
  var Menu = {
    renderLink: function (item, activePage, isSub) {
      var isActive = item.page && item.page === activePage;
      var lead = isSub
        ? '<span class="app-menu-bullet"></span>'
        : (item.icon ? '<span class="app-menu-icon"><i class="' + esc(item.icon) + '"></i></span>' : '');
      var badge = item.badge
        ? '<span class="badge app-menu-badge app-soft-' + esc(item.badge.variant || 'primary') + '">' + esc(item.badge.text) + '</span>'
        : '';

      return '<li class="app-menu-item">' +
        '<a class="app-menu-link' + (isActive ? ' active' : '') + '" href="' + esc(item.href || '#') + '"' +
        (isActive ? ' aria-current="page"' : '') + '>' +
        lead + '<span class="app-menu-title">' + esc(item.label) + '</span>' + badge +
        '</a></li>';
    },

    renderAccordion: function (item, activePage) {
      var self = this;
      var isHere = item.children.some(function (child) { return child.page === activePage; });
      var icon = item.icon ? '<span class="app-menu-icon"><i class="' + esc(item.icon) + '"></i></span>' : '';
      var children = item.children.map(function (child) {
        return self.renderLink(child, activePage, true);
      }).join('');

      return '<li class="app-menu-item app-menu-accordion' + (isHere ? ' here show' : '') + '">' +
        '<button type="button" class="app-menu-link" data-app-menu-toggle aria-expanded="' + isHere + '">' +
        icon + '<span class="app-menu-title">' + esc(item.label) + '</span>' +
        '<i class="ph ph-caret-right app-menu-arrow"></i>' +
        '</button>' +
        '<div class="app-menu-sub"><ul class="app-menu">' + children + '</ul></div>' +
        '</li>';
    },

    render: function (container, data, activePage) {
      var self = this;
      var html = '';

      (data || []).forEach(function (group) {
        if (group.heading) {
          html += '<li class="app-menu-heading"><span>' + esc(group.heading) + '</span></li>';
        }
        (group.items || []).forEach(function (item) {
          html += item.children && item.children.length
            ? self.renderAccordion(item, activePage)
            : self.renderLink(item, activePage, false);
        });
      });

      container.innerHTML = html;
    },

    toggle: function (item) {
      var willOpen = !item.classList.contains('show');

      // Tutup accordion lain di level yang sama.
      Array.prototype.forEach.call(item.parentElement.children, function (sibling) {
        if (sibling !== item && sibling.classList.contains('show')) {
          sibling.classList.remove('show');
          var btn = sibling.querySelector(':scope > [data-app-menu-toggle]');
          if (btn) btn.setAttribute('aria-expanded', 'false');
        }
      });

      item.classList.toggle('show', willOpen);
      item.querySelector(':scope > [data-app-menu-toggle]').setAttribute('aria-expanded', String(willOpen));
    },

    init: function () {
      var self = this;

      document.querySelectorAll('[data-app-menu]').forEach(function (container) {
        if (window.APP_MENU) {
          self.render(container, window.APP_MENU, document.body.getAttribute('data-app-page'));
        }

        container.addEventListener('click', function (e) {
          var trigger = e.target.closest('[data-app-menu-toggle]');
          if (!trigger) return;
          e.preventDefault();
          self.toggle(trigger.parentElement);
        });
      });
    }
  };

  /* ==========================================================================
     4. Sidebar
     Minimize : <button data-app-toggle="sidebar-minimize">
     Drawer   : <button data-app-toggle="sidebar-drawer">
     ========================================================================== */
  var Sidebar = {
    el: null,
    overlay: null,

    isMinimized: function () {
      return root.getAttribute('data-app-sidebar-minimize') === 'on';
    },

    setMinimize: function (on) {
      root.setAttribute('data-app-sidebar-minimize', on ? 'on' : 'off');
      storageSet(STORAGE_KEY.sidebar, on ? 'on' : 'off');

      // Cegah sidebar langsung melebar lagi karena kursor masih di atasnya.
      if (on && this.el) {
        var el = this.el;
        el.classList.add('app-no-hover');
        el.addEventListener('mouseleave', function handler() {
          el.classList.remove('app-no-hover');
          el.removeEventListener('mouseleave', handler);
        });
      }
    },

    openDrawer: function () {
      if (!this.el) return;
      this.el.classList.add('is-open');
      if (this.overlay) this.overlay.classList.add('is-open');
      document.body.classList.add('app-drawer-open');
    },

    closeDrawer: function () {
      if (!this.el) return;
      this.el.classList.remove('is-open');
      if (this.overlay) this.overlay.classList.remove('is-open');
      document.body.classList.remove('app-drawer-open');
    },

    init: function () {
      var self = this;
      self.el = document.querySelector('[data-app-sidebar]');
      if (!self.el) return;

      self.overlay = document.createElement('div');
      self.overlay.className = 'app-overlay';
      self.overlay.addEventListener('click', function () { self.closeDrawer(); });
      document.body.appendChild(self.overlay);

      document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-app-toggle]');
        if (!trigger) return;
        var action = trigger.getAttribute('data-app-toggle');

        if (action === 'sidebar-minimize') {
          e.preventDefault();
          self.setMinimize(!self.isMinimized());
        } else if (action === 'sidebar-drawer') {
          e.preventDefault();
          self.el.classList.contains('is-open') ? self.closeDrawer() : self.openDrawer();
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') self.closeDrawer();
      });

      window.addEventListener('resize', function () {
        if (isDesktop()) self.closeDrawer();
      });

      // Gulir ke menu aktif bila berada di luar area terlihat.
      var active = self.el.querySelector('.app-menu-link.active');
      var scroller = self.el.querySelector('.app-sidebar-menu');
      if (active && scroller) {
        var offset = active.getBoundingClientRect().top - scroller.getBoundingClientRect().top;
        if (offset > scroller.clientHeight - 60) scroller.scrollTop = offset - scroller.clientHeight / 2;
      }
    }
  };

  /* ==========================================================================
     5. Header
     Header   : <header data-app-header>  → class .is-scrolled saat di-scroll
     Search   : <input data-app-search>   → fokus dengan Ctrl+K / ⌘K
     Label    : <kbd data-app-shortcut-label> → "⌘ K" di Mac, "Ctrl K" di lainnya
     ========================================================================== */
  var Header = {
    isMac: /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent),

    init: function () {
      var header = document.querySelector('[data-app-header]');
      var self = this;

      if (header) {
        var update = function () {
          header.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        window.addEventListener('scroll', update, { passive: true });
        update();
      }

      document.querySelectorAll('[data-app-shortcut-label]').forEach(function (el) {
        el.textContent = self.isMac ? '\u2318 K' : 'Ctrl K';
      });

      document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
          var input = document.querySelector('[data-app-search]');
          if (!input || input.offsetParent === null) return;
          e.preventDefault();
          input.focus();
          input.select();
        }
      });
    }
  };

  /* ==========================================================================
     6. Scrolltop
     Markup: <button class="app-scrolltop" data-app-scrolltop>
     ========================================================================== */
  var Scrolltop = {
    init: function () {
      var btn = document.querySelector('[data-app-scrolltop]');
      if (!btn) return;

      var update = function () {
        btn.classList.toggle('is-visible', window.scrollY > 300);
      };

      window.addEventListener('scroll', update, { passive: true });
      btn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
      update();
    }
  };

  /* ==========================================================================
     7. Topnav
     Data   : window.APP_MENU (sama dengan sidebar). Judul grup diabaikan,
              item dari semua grup ditampilkan berurutan dalam satu baris.
     Wadah  : <ul class="app-topnav" data-app-topnav></ul>
     Submenu: item dengan `children` menjadi panel dropdown. Opsional per anak:
              `icon` (default ikon titik) dan `desc` (keterangan singkat).
     Buka   : hover (perangkat dengan mouse), klik, atau Enter/Spasi; tutup
              dengan Esc, klik di luar, atau fokus keluar.
     ========================================================================== */
  var Topnav = {
    closeDelay: 160,
    canHover: window.matchMedia ? window.matchMedia('(hover: hover)').matches : false,

    renderSubLink: function (child, activePage) {
      var isActive = child.page && child.page === activePage;
      var desc = child.desc ? '<span class="app-topnav-sub-desc">' + esc(child.desc) + '</span>' : '';

      return '<li><a class="app-topnav-sub-link' + (isActive ? ' active' : '') + '" href="' + esc(child.href || '#') + '"' +
        (isActive ? ' aria-current="page"' : '') + '>' +
        '<span class="app-topnav-sub-icon"><i class="' + esc(child.icon || 'ph-duotone ph-dot-outline') + '"></i></span>' +
        '<span class="app-topnav-sub-text"><span class="app-topnav-sub-title">' + esc(child.label) + '</span>' + desc + '</span>' +
        '</a></li>';
    },

    renderItem: function (item, activePage, index) {
      var self = this;
      var icon = item.icon ? '<i class="' + esc(item.icon) + '"></i>' : '';

      if (!(item.children && item.children.length)) {
        var isActive = item.page && item.page === activePage;
        return '<li class="app-topnav-item"><a class="app-topnav-link' + (isActive ? ' active' : '') + '" href="' + esc(item.href || '#') + '"' +
          (isActive ? ' aria-current="page"' : '') + '>' + icon + '<span>' + esc(item.label) + '</span></a></li>';
      }

      var isHere = item.children.some(function (child) { return child.page === activePage; });
      var subId = 'app_topnav_sub_' + index;
      var children = item.children.map(function (child) {
        return self.renderSubLink(child, activePage);
      }).join('');

      return '<li class="app-topnav-item has-sub' + (isHere ? ' here' : '') + '">' +
        '<button type="button" class="app-topnav-link" data-app-topnav-toggle aria-expanded="false" aria-controls="' + subId + '">' +
        icon + '<span>' + esc(item.label) + '</span><i class="ph ph-caret-down app-topnav-caret"></i></button>' +
        '<div class="app-topnav-sub" id="' + subId + '"><ul class="app-topnav-sub-list">' + children + '</ul></div>' +
        '</li>';
    },

    render: function (container, data, activePage) {
      var self = this;
      var html = '';
      var index = 0;

      (data || []).forEach(function (group) {
        (group.items || []).forEach(function (item) {
          html += self.renderItem(item, activePage, index++);
        });
      });

      container.innerHTML = html;
    },

    open: function (item) {
      this.closeAll(item);
      item.classList.remove('is-end');
      item.classList.add('show');
      item.querySelector('[data-app-topnav-toggle]').setAttribute('aria-expanded', 'true');

      // Rata kanan bila panel keluar dari layar.
      var sub = item.querySelector('.app-topnav-sub');
      if (sub && sub.getBoundingClientRect().right > window.innerWidth - 16) item.classList.add('is-end');
    },

    close: function (item) {
      clearTimeout(item._appTimer);
      item.classList.remove('show');
      var btn = item.querySelector('[data-app-topnav-toggle]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    },

    closeAll: function (except) {
      var self = this;
      document.querySelectorAll('.app-topnav-item.show').forEach(function (item) {
        if (item !== except) self.close(item);
      });
    },

    init: function () {
      var self = this;
      var containers = document.querySelectorAll('[data-app-topnav]');
      if (!containers.length) return;

      containers.forEach(function (container) {
        if (window.APP_MENU) {
          self.render(container, window.APP_MENU, document.body.getAttribute('data-app-page'));
        }

        if (self.canHover) {
          container.querySelectorAll('.app-topnav-item.has-sub').forEach(function (item) {
            item.addEventListener('mouseenter', function () {
              clearTimeout(item._appTimer);
              if (!item.classList.contains('show')) {
                item._appHoverAt = Date.now();
                self.open(item);
              }
            });
            item.addEventListener('mouseleave', function () {
              item._appTimer = setTimeout(function () { self.close(item); }, self.closeDelay);
            });
          });
        }

        container.addEventListener('click', function (e) {
          var trigger = e.target.closest('[data-app-topnav-toggle]');
          if (!trigger) return;
          e.preventDefault();
          var item = trigger.parentElement;
          // Klik tepat setelah panel terbuka karena hover tidak langsung menutupnya.
          if (item.classList.contains('show')) {
            if (Date.now() - (item._appHoverAt || 0) > 400) self.close(item);
          } else {
            self.open(item);
          }
        });

        container.addEventListener('focusout', function (e) {
          var item = e.target.closest('.app-topnav-item.show');
          if (item && !item.contains(e.relatedTarget)) self.close(item);
        });
      });

      document.addEventListener('click', function (e) {
        if (!e.target.closest('.app-topnav-item.has-sub')) self.closeAll();
      });

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var open = document.querySelector('.app-topnav-item.show');
        if (!open) return;
        self.close(open);
        open.querySelector('[data-app-topnav-toggle]').focus();
      });
    }
  };

  /* ==========================================================================
     8. Init
     ========================================================================== */
  function init() {
    ThemeMode.init();
    Menu.init();
    Topnav.init();
    Sidebar.init();
    Header.init();
    Scrolltop.init();
  }

  window.AppUI = {
    ThemeMode: ThemeMode,
    Menu: Menu,
    Sidebar: Sidebar,
    Header: Header,
    Scrolltop: Scrolltop,
    Topnav: Topnav
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window, document);
