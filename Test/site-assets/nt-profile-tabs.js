/**
 * Profile hub tabs: Settings, Security, Logs (MAMS myhistory).
 * Deploy copy to site /assets/js/nt-profile-tabs.js when profile hub gains a Security tab.
 */
(function () {
  'use strict';

  function normalizeTab(name) {
    if (name === 'activity' || name === 'logs') {
      return 'activity';
    }
    if (name === 'security') {
      return 'security';
    }
    return 'settings';
  }

  function hrefFor(name) {
    if (name === 'activity') {
      return '/profile?tab=activity';
    }
    if (name === 'security') {
      return '/profile?tab=security';
    }
    return '/profile';
  }

  function boot() {
    var root = document.querySelector('[data-nt-profile]');
    if (!root) {
      return;
    }

    var panels = root.querySelectorAll('[data-nt-panel]');
    panels.forEach(function (p) {
      if (p.parentElement !== root) {
        root.appendChild(p);
      }
    });

    var tabs = root.querySelectorAll('[data-nt-tab]');
    panels = root.querySelectorAll(':scope > [data-nt-panel]');
    if (!panels.length) {
      panels = root.querySelectorAll('[data-nt-panel]');
    }

    function activate(name) {
      name = normalizeTab(name);
      tabs.forEach(function (t) {
        var on = normalizeTab(t.getAttribute('data-nt-tab')) === name;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
      });
      panels.forEach(function (p) {
        var on = p.getAttribute('data-nt-panel') === name;
        p.classList.toggle('is-active', on);
        if (on) {
          p.removeAttribute('hidden');
        } else {
          p.setAttribute('hidden', 'hidden');
        }
      });
      try {
        var u = new URL(window.location.href);
        if (name === 'settings') {
          u.searchParams.delete('tab');
        } else {
          u.searchParams.set('tab', name);
        }
        window.history.replaceState({}, '', u.pathname + (u.search || '') + (u.hash || ''));
      } catch (eHist) {
        /* ignore */
      }
    }

    tabs.forEach(function (t) {
      var name = t.getAttribute('data-nt-tab');
      if (t.tagName === 'A') {
        t.setAttribute('href', hrefFor(normalizeTab(name)));
      }
      t.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        activate(t.getAttribute('data-nt-tab'));
      });
      t.addEventListener('keydown', function (ev) {
        if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') {
          return;
        }
        ev.preventDefault();
        var list = Array.prototype.slice.call(tabs);
        var i = list.indexOf(t);
        var next = ev.key === 'ArrowRight' ? list[(i + 1) % list.length] : list[(i - 1 + list.length) % list.length];
        if (next) {
          next.focus();
          activate(next.getAttribute('data-nt-tab'));
        }
      });
    });

    var q = '';
    try {
      q = (new URLSearchParams(window.location.search)).get('tab') || '';
    } catch (eQ) {
      q = '';
    }
    activate(q);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();