/**
 * PHP Palm page router (added to every page by Frontend\Palm\PageRouter when
 * 'page_router' => true in config/app.config.php; nothing to include by hand).
 *
 * Progressive enhancement only: every URL is still rendered in full by PHP, so
 * crawlers, scrapers and visitors without JavaScript get the complete page.
 *
 *  - Same-origin page links and GET forms swap <main> instead of reloading.
 *  - Pages are prefetched on hover, press and focus, and the menu when idle.
 *  - Stale-while-revalidate: a cached page shows at once, then a fresh copy is
 *    fetched and only the parts that changed are updated in place (DOM morph),
 *    so the visitor sees new content without a reload or a flash.
 *  - Title, meta tags, canonical, Open Graph and JSON-LD come from the fetched
 *    document. Active menu links, [data-router-sync] regions and page scripts
 *    are kept in step with it.
 *  - A different layout (other stylesheets), an error status, a redirect to
 *    another site or any failure falls back to a normal page load.
 *
 * Opt out per link or form with data-no-router (data-no-spa also works),
 * rel="external", target="_blank" or download. Keep an element untouched with
 * data-router-permanent. Hooks: 'palm:load' (after every page change),
 * 'palm:update' (after a background refresh changed the page),
 * PalmRouter.onLoad(fn), PalmRouter.go(url), PalmRouter.prefetch(url),
 * PalmRouter.clear().
 */
(function () {
  'use strict';

  if (!window.history || !window.fetch || !window.DOMParser || !window.URL || !window.Map) return;
  if (window.PalmRouter) return;

  var script = document.currentScript || document.querySelector('script[data-palm-router]');
  var opt = script ? script.dataset : {};
  var EXCLUDE = (opt.exclude || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
  var REVALIDATE = opt.revalidate !== '0';
  var PREFETCH = opt.prefetch !== '0';
  var CACHE_MAX = 20;
  var FRESH_MS = 10000;          // a copy younger than this is shown without refetching
  var FOCUS_REFRESH_MS = 60000;  // refresh the current page when the tab comes back after this

  var CACHE = new Map();         // key -> { html, time }
  var pending = new Map();       // key -> in-flight fetch promise
  var navToken = 0;
  var shownAt = Date.now();
  var touched = false;           // the visitor interacted since the page was shown
  var layoutSig = signature(document);

  /* ------------------------------------------------------------ helpers */

  function keyOf(url) { return url.pathname + url.search; }

  // The set of stylesheets: a page with other CSS gets a full load. Links inside
  // <noscript> are skipped (DOMParser parses them as real elements).
  function signature(doc) {
    var seen = {};
    Array.prototype.forEach.call(doc.querySelectorAll('head link[rel="stylesheet"][href]'), function (l) {
      if (!l.closest('noscript')) seen[l.getAttribute('href')] = 1;
    });
    return Object.keys(seen).sort().join('|');
  }

  function excluded(url) {
    if (/(^|\/)api(\/|$)/i.test(url.pathname)) return true;                       // API pipeline
    if (/\.[a-z0-9]{2,5}$/i.test(url.pathname) && !/\.(php|html?)$/i.test(url.pathname)) return true; // files
    for (var i = 0; i < EXCLUDE.length; i++) {
      var p = EXCLUDE[i];
      if (p.slice(-1) === '*' ? url.pathname.indexOf(p.slice(0, -1)) === 0
                              : (url.pathname === p || url.pathname.indexOf(p.replace(/\/$/, '') + '/') === 0)) return true;
    }
    return false;
  }

  function optedOut(el) {
    return !!(el.closest && el.closest('[data-no-router],[data-no-spa]'));
  }

  function linkUrl(a) {
    if (!a || !a.getAttribute || a.getAttribute('href') === null) return null;
    if (a.target && a.target !== '_self') return null;
    if (a.hasAttribute('download') || optedOut(a)) return null;
    if (/(^|\s)external(\s|$)/i.test(a.getAttribute('rel') || '')) return null;
    var href = a.getAttribute('href');
    if (!href || /^(tel:|mailto:|javascript:|data:|#)/i.test(href)) return null;
    var url;
    try { url = new URL(a.href, location.href); } catch (e) { return null; }
    if (url.origin !== location.origin || excluded(url)) return null;
    // an anchor on the current page is the browser's job
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return null;
    return url;
  }

  function thrifty() {
    var c = navigator.connection || {};
    return c.saveData === true || /(^|-)2g$/.test(c.effectiveType || '');
  }

  /* ------------------------------------------------------------- fetch */

  function remember(key, html) {
    CACHE.delete(key);
    CACHE.set(key, { html: html, time: Date.now() });
    if (CACHE.size > CACHE_MAX) CACHE.delete(CACHE.keys().next().value);
  }

  // Resolves to { html, url } or rejects (the caller then loads the page normally).
  function load(key, low) {
    if (pending.has(key)) return pending.get(key);
    var init = {
      credentials: 'same-origin',
      cache: 'no-cache',                         // revalidate with the server (ETag / 304)
      headers: { 'X-Requested-With': 'PalmRouter', 'X-Palm-Router': '1' }
    };
    if (low) init.priority = 'low';
    var p = fetch(key, init).then(function (res) {
      var type = res.headers.get('content-type') || '';
      if (!res.ok || type.indexOf('text/html') === -1) throw new Error('HTTP ' + res.status);
      var final = new URL(res.url || key, location.href);
      if (final.origin !== location.origin) throw new Error('left the site');
      return res.text().then(function (html) {
        remember(keyOf(final), html);
        if (keyOf(final) !== key) remember(key, html);
        return { html: html, url: final };
      });
    });
    pending.set(key, p);
    var done = function () { pending.delete(key); };
    p.then(done, done);
    return p;
  }

  function prefetch(url) {
    if (!PREFETCH || thrifty()) return;
    url = url instanceof URL ? url : new URL(url, location.href);
    var key = keyOf(url);
    var hit = CACHE.get(key);
    if (hit && Date.now() - hit.time < FRESH_MS) return;
    load(key, true).catch(function () {});
  }

  /* ------------------------------------------------------------- morph */

  function isElement(n) { return n.nodeType === 1; }

  function userEdited(el) {
    if (el === document.activeElement) return true;
    if (el.tagName === 'INPUT') {
      if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
      return el.value !== el.defaultValue;
    }
    if (el.tagName === 'TEXTAREA') return el.value !== el.defaultValue;
    if (el.tagName === 'SELECT') {
      for (var i = 0; i < el.options.length; i++) {
        if (el.options[i].selected !== el.options[i].defaultSelected) return true;
      }
    }
    return false;
  }

  function syncAttributes(from, to) {
    var i, a;
    for (i = from.attributes.length - 1; i >= 0; i--) {
      a = from.attributes[i];
      if (!to.hasAttribute(a.name)) from.removeAttribute(a.name);
    }
    for (i = 0; i < to.attributes.length; i++) {
      a = to.attributes[i];
      if (from.getAttribute(a.name) !== a.value) from.setAttribute(a.name, a.value);
    }
  }

  function syncFormValue(from, to, keepEdits) {
    if (keepEdits && userEdited(from)) return;
    if (from.tagName === 'INPUT') {
      if (from.type === 'checkbox' || from.type === 'radio') from.checked = to.hasAttribute('checked');
      else if (from.type !== 'file') from.value = to.getAttribute('value') || '';
    } else if (from.tagName === 'TEXTAREA') {
      from.value = to.textContent;
    }
  }

  // A <script> added with innerHTML / importNode never runs: rebuild it so it does.
  function runnable(node) {
    if (node.tagName === 'SCRIPT') {
      var s = document.createElement('script');
      for (var i = 0; i < node.attributes.length; i++) s.setAttribute(node.attributes[i].name, node.attributes[i].value);
      s.textContent = node.textContent;
      return s;
    }
    if (isElement(node)) {
      node.querySelectorAll('script').forEach(function (old) { old.replaceWith(runnable(old)); });
    }
    return node;
  }

  function fresh(node) { return runnable(document.importNode(node, true)); }

  function sameKind(a, b) {
    if (a.nodeType !== b.nodeType) return false;
    if (!isElement(a)) return true;
    if (a.tagName !== b.tagName) return false;
    return (a.id || '') === (b.id || '');
  }

  function morphNode(from, to, keepEdits) {
    if (!isElement(from)) {
      if (from.nodeValue !== to.nodeValue) from.nodeValue = to.nodeValue;
      return;
    }
    if (from.hasAttribute('data-router-permanent')) return;
    if (from.tagName === 'SCRIPT') {
      if (from.textContent !== to.textContent || from.getAttribute('src') !== to.getAttribute('src')) {
        from.replaceWith(fresh(to));
      }
      return;
    }
    if (from.isEqualNode(to)) return;
    var formField = /^(INPUT|TEXTAREA|SELECT)$/.test(from.tagName);
    syncAttributes(from, to);
    if (formField) {
      if (from.tagName !== 'INPUT') morphChildren(from, to, keepEdits);
      syncFormValue(from, to, keepEdits);
      if (from.tagName === 'SELECT' && !(keepEdits && userEdited(from))) {
        for (var i = 0; i < from.options.length; i++) from.options[i].selected = from.options[i].defaultSelected;
      }
      return;
    }
    morphChildren(from, to, keepEdits);
  }

  function morphChildren(fromParent, toParent, keepEdits) {
    var toNodes = Array.prototype.slice.call(toParent.childNodes);
    var index = 0;
    toNodes.forEach(function (toChild) {
      var current = fromParent.childNodes[index] || null;
      var match = null;
      if (isElement(toChild) && toChild.id) {
        for (var c = fromParent.firstElementChild; c; c = c.nextElementSibling) {
          if (c.id === toChild.id && c.tagName === toChild.tagName) { match = c; break; }
        }
      } else if (current && sameKind(current, toChild)) {
        match = current;
      }
      if (match) {
        if (match !== current) fromParent.insertBefore(match, current);
        morphNode(match, toChild, keepEdits);
      } else {
        fromParent.insertBefore(fresh(toChild), current);
      }
      index++;
    });
    while (fromParent.childNodes.length > index) {
      var extra = fromParent.childNodes[index];
      if (isElement(extra) && extra.hasAttribute('data-router-permanent')) { index++; continue; }
      fromParent.removeChild(extra);
    }
  }

  /* --------------------------------------------------- apply a document */

  var KEEP_META = /^(viewport|color-scheme)$/i;

  function syncHead(doc) {
    var title = doc.querySelector('title');
    if (title) document.title = title.textContent;
    var lang = doc.documentElement.getAttribute('lang');
    if (lang) document.documentElement.setAttribute('lang', lang);

    var incoming = {};
    doc.querySelectorAll('head meta[name], head meta[property]').forEach(function (m) {
      incoming[(m.getAttribute('name') ? 'n:' + m.getAttribute('name') : 'p:' + m.getAttribute('property'))] = m;
    });
    document.querySelectorAll('head meta[name], head meta[property]').forEach(function (m) {
      var k = m.getAttribute('name') ? 'n:' + m.getAttribute('name') : 'p:' + m.getAttribute('property');
      if (incoming[k]) {
        if (m.getAttribute('content') !== incoming[k].getAttribute('content')) m.setAttribute('content', incoming[k].getAttribute('content') || '');
        delete incoming[k];
      } else if (!KEEP_META.test(m.getAttribute('name') || '') && m.getAttribute('name') !== 'csrf-token') {
        m.remove();
      }
    });
    Object.keys(incoming).forEach(function (k) { document.head.appendChild(document.importNode(incoming[k], true)); });

    var canon = doc.querySelector('head link[rel="canonical"]');
    var mine = document.querySelector('head link[rel="canonical"]');
    if (canon && mine) mine.setAttribute('href', canon.getAttribute('href'));
    else if (canon) document.head.appendChild(document.importNode(canon, true));
    else if (mine) mine.remove();

    document.querySelectorAll('script[type="application/ld+json"]').forEach(function (s) { s.remove(); });
    doc.querySelectorAll('script[type="application/ld+json"]').forEach(function (s) {
      document.head.appendChild(document.importNode(s, true));
    });
  }

  function outsideMain(el) { return !el.closest('main'); }

  // Active states of menu links and any [data-router-sync] regions outside <main>.
  function syncChrome(doc, keepEdits) {
    var links = {};
    doc.querySelectorAll('body a[href]').forEach(function (a) {
      if (outsideMain(a) && !links[a.getAttribute('href')]) links[a.getAttribute('href')] = a;
    });
    document.querySelectorAll('body a[href]').forEach(function (a) {
      if (!outsideMain(a)) return;
      var twin = links[a.getAttribute('href')];
      if (!twin) return;
      if (a.className !== twin.className) a.className = twin.className;
      var cur = twin.getAttribute('aria-current');
      if (cur) a.setAttribute('aria-current', cur); else a.removeAttribute('aria-current');
    });
    document.querySelectorAll('[data-router-sync][id]').forEach(function (el) {
      var twin = doc.getElementById(el.id);
      if (twin) morphNode(el, twin, keepEdits);
    });
  }

  // Scripts the view added after the layout (marked by the framework) run per page.
  function syncPageScripts(doc) {
    document.querySelectorAll('script[data-palm-page-script], script[data-psr-state]').forEach(function (s) { s.remove(); });
    doc.querySelectorAll('script[data-palm-page-script], script[data-psr-state]').forEach(function (s) {
      document.body.appendChild(runnable(document.importNode(s, true)));
    });
  }

  // Returns false when the page cannot be swapped in place.
  function apply(html, url, mode) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var incoming = doc.querySelector('main');
    var main = document.querySelector('main');
    if (!incoming || !main || signature(doc) !== layoutSig) return false;

    var keepEdits = mode === 'refresh';
    syncHead(doc);
    document.body.className = doc.body.className;
    syncAttributes(main, incoming);
    morphChildren(main, incoming, keepEdits);
    syncChrome(doc, keepEdits);
    if (mode !== 'refresh') syncPageScripts(doc);
    return true;
  }

  /* ---------------------------------------------------------- navigate */

  var bar = null, barTimer = null;
  function progress(on) {
    window.clearTimeout(barTimer);
    if (!on) { if (bar) bar.className = 'palm-route-progress'; return; }
    barTimer = window.setTimeout(function () {
      if (!bar) {
        var css = document.createElement('style');
        css.textContent = '.palm-route-progress{position:fixed;top:0;left:0;right:0;height:3px;z-index:2147483647;' +
          'background:var(--brand-accent,var(--primary,#047857));transform:scaleX(0);transform-origin:0 50%;opacity:0;' +
          'transition:transform 8s cubic-bezier(.1,.7,.1,1),opacity .2s;pointer-events:none}' +
          '.palm-route-progress.is-on{transform:scaleX(.9);opacity:1}';
        document.head.appendChild(css);
        bar = document.createElement('span');
        bar.className = 'palm-route-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);
        void bar.offsetWidth;
      }
      bar.className = 'palm-route-progress is-on';
    }, 120);
  }

  function saveScroll() {
    try {
      var st = history.state || {};
      st.palm = true; st.url = location.href; st.scroll = window.scrollY;
      history.replaceState(st, '', location.href);
    } catch (e) { /* ignore */ }
  }

  function settle(url, scrollTo) {
    var target = url.hash && document.getElementById(decodeURIComponent(url.hash.slice(1)));
    if (typeof scrollTo === 'number') window.scrollTo(0, scrollTo);
    else if (target) target.scrollIntoView();
    else window.scrollTo(0, 0);
    var main = document.querySelector('main');
    if (main) {
      if (!main.hasAttribute('tabindex')) main.setAttribute('tabindex', '-1');
      main.focus({ preventScroll: true });   // screen readers start at the new content
    }
  }

  function emit(name, detail) {
    document.dispatchEvent(new CustomEvent(name, { detail: detail }));
  }

  function refresh(key, url, token) {
    if (!REVALIDATE) return;
    load(key, false).then(function (res) {
      if (token !== navToken || touched) return;      // moved on, or busy with the page
      if (keyOf(res.url) !== keyOf(new URL(location.href))) return;
      var before = document.querySelector('main').innerHTML;
      if (!apply(res.html, url, 'refresh')) return;
      if (document.querySelector('main').innerHTML !== before) emit('palm:update', { url: location.href });
    }).catch(function () {});
  }

  function go(url, opts) {
    opts = opts || {};
    url = url instanceof URL ? url : new URL(url, location.href);
    var key = keyOf(url);
    var token = ++navToken;
    var hit = CACHE.get(key);

    emit('palm:navigate', { url: url.href });

    var show = function (html, finalUrl, fromCache) {
      if (token !== navToken) return;
      progress(false);
      if (!apply(html, finalUrl, 'navigate')) { location.href = finalUrl.href; return; }
      var dest = new URL(finalUrl.href);
      if (url.hash) dest.hash = url.hash;
      if (opts.push) history.pushState({ palm: true, url: dest.href }, '', dest.href);
      else if (dest.href !== location.href) history.replaceState({ palm: true, url: dest.href }, '', dest.href);
      shownAt = Date.now();
      touched = false;
      settle(dest, opts.scroll);
      emit('palm:load', { url: location.href, fromCache: fromCache });
      if (fromCache && Date.now() - hit.time > FRESH_MS) refresh(keyOf(finalUrl), finalUrl, token);
    };

    if (hit) {
      show(hit.html, url, true);
      return;
    }
    progress(true);
    load(key, false).then(function (res) { show(res.html, res.url, false); })
      .catch(function () { progress(false); if (token === navToken) location.href = url.href; });
  }

  /* ------------------------------------------------------------ events */

  document.addEventListener('click', function (ev) {
    if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    var a = ev.target.closest ? ev.target.closest('a') : null;
    var url = linkUrl(a);
    if (!url) return;
    ev.preventDefault();
    if (url.href === location.href) return;
    saveScroll();
    go(url, { push: true });
  });

  // GET forms (search, filters) navigate like links; other forms submit normally.
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (ev.defaultPrevented || !form || optedOut(form)) return;
    var submitter = ev.submitter;
    var method = ((submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'get').toLowerCase();
    var target = (submitter && submitter.getAttribute('formtarget')) || form.getAttribute('target');
    if (method !== 'get' || (target && target !== '_self')) return;
    var url;
    try { url = new URL((submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || location.href, location.href); } catch (e) { return; }
    if (url.origin !== location.origin || excluded(url)) return;
    var params = new URLSearchParams(), data;
    try { data = new FormData(form, submitter || undefined); } catch (e) { data = new FormData(form); }
    data.forEach(function (v, k) { if (typeof v === 'string') params.append(k, v); });
    url.search = params.toString();
    url.hash = '';
    ev.preventDefault();
    saveScroll();
    go(url, { push: true });
  });

  window.addEventListener('popstate', function (ev) {
    if (!ev.state || !ev.state.palm) return;          // a #hash step: the browser handles it
    go(new URL(location.href), { scroll: ev.state.scroll });
  });

  // Remember where the visitor is, so Back and Forward restore it.
  var scrollTimer = null;
  window.addEventListener('scroll', function () {
    window.clearTimeout(scrollTimer);
    scrollTimer = window.setTimeout(saveScroll, 150);
  }, { passive: true });

  ['pointerdown', 'keydown', 'input'].forEach(function (type) {
    document.addEventListener(type, function () { touched = true; }, { passive: true, capture: true });
  });

  // Prefetch on intent: hover (desktop), press (phones) and keyboard focus.
  var hoverTimer = null;
  document.addEventListener('mouseover', function (ev) {
    var url = linkUrl(ev.target.closest ? ev.target.closest('a') : null);
    window.clearTimeout(hoverTimer);
    if (url) hoverTimer = window.setTimeout(function () { prefetch(url); }, 65);
  });
  document.addEventListener('mouseout', function () { window.clearTimeout(hoverTimer); });
  document.addEventListener('pointerdown', function (ev) {
    var url = linkUrl(ev.target.closest ? ev.target.closest('a') : null);
    if (url) prefetch(url);
  }, { passive: true });
  document.addEventListener('focusin', function (ev) {
    var url = linkUrl(ev.target.closest ? ev.target.closest('a') : null);
    if (url) prefetch(url);
  });

  // The pages in the header menu are what people open next: fetch them when idle.
  var idle = window.requestIdleCallback || function (fn) { return window.setTimeout(fn, 1500); };
  idle(function () {
    var seen = 0;
    document.querySelectorAll('header nav a[href], nav[aria-label] a[href]').forEach(function (a) {
      var url = linkUrl(a);
      if (url && seen < 8 && keyOf(url) !== keyOf(new URL(location.href))) { seen++; prefetch(url); }
    });
  }, { timeout: 4000 });

  // Coming back to the tab after a while: quietly bring the page up to date.
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState !== 'visible' || Date.now() - shownAt < FOCUS_REFRESH_MS) return;
    shownAt = Date.now();
    touched = false;
    var url = new URL(location.href);
    refresh(keyOf(url), url, navToken);
  });

  // The page we started on is cached too, so "back" to it is instant.
  remember(keyOf(new URL(location.href)), '<!DOCTYPE html>' + document.documentElement.outerHTML);
  try {
    var st = history.state || {};
    st.palm = true; st.url = location.href;
    history.replaceState(st, '', location.href);
  } catch (e) { /* ignore */ }
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

  var loadHandlers = [];
  document.addEventListener('palm:load', function () {
    loadHandlers.forEach(function (fn) { try { fn(); } catch (e) { console.error(e); } });
  });

  window.PalmRouter = {
    go: function (url) { saveScroll(); go(url, { push: true }); },
    prefetch: prefetch,
    clear: function () { CACHE.clear(); },
    onLoad: function (fn) { loadHandlers.push(fn); fn(); }
  };
})();
