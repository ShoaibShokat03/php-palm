/*
 * PHP Palm UI behaviour (no dependencies).
 * - mobile navigation          [data-nav-toggle] + #site-nav
 * - light / dark theme switch  [data-theme-toggle]  (same storage key as Frontend\Palm\DarkMode)
 * - dismissible alerts         [data-bs-dismiss="alert"]  (Alert component, FlashMessage)
 * - modals                     [data-bs-toggle="modal"][data-bs-target] / [data-bs-dismiss="modal"]
 *   Also available from code: PalmUI.openModal('id'), PalmUI.closeModal('id').
 */
(function () {
    'use strict';

    var THEME_KEY = 'palm_theme';
    var root = document.documentElement;

    /* ---------------------------------------------------------- theme */
    function currentTheme() {
        var set = root.getAttribute('data-theme');
        if (set === 'light' || set === 'dark') return set;
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function setTheme(theme) {
        root.setAttribute('data-theme', theme);
        try { localStorage.setItem(THEME_KEY, theme); } catch (e) { /* private mode */ }
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        });
    }

    /* ---------------------------------------------------------- modals */
    var openStack = [];

    function focusables(el) {
        return Array.prototype.filter.call(
            el.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
            function (node) { return node.offsetParent !== null; }
        );
    }

    function openModal(modal, trigger) {
        if (typeof modal === 'string') modal = document.getElementById(modal.replace(/^#/, ''));
        if (!modal || modal.classList.contains('show')) return;

        // One modal can serve many rows: the trigger may pass a form action and a label
        if (trigger && trigger.getAttribute) {
            var action = trigger.getAttribute('data-modal-action');
            var form = modal.querySelector('form');
            if (action && form) form.setAttribute('action', action);
            var text = trigger.getAttribute('data-modal-text');
            if (text !== null) {
                modal.querySelectorAll('[data-modal-text]').forEach(function (node) { node.textContent = text; });
            }
        }

        modal.classList.add('show');
        modal.removeAttribute('aria-hidden');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('role', 'dialog');
        document.body.classList.add('modal-open');
        openStack.push({ modal: modal, trigger: trigger || document.activeElement });
        var items = focusables(modal);
        (items[0] || modal).focus();
    }

    function closeModal(modal) {
        if (typeof modal === 'string') modal = document.getElementById(modal.replace(/^#/, ''));
        if (!modal || !modal.classList.contains('show')) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        modal.removeAttribute('aria-modal');
        var entry = null;
        openStack = openStack.filter(function (e) {
            if (e.modal === modal) { entry = e; return false; }
            return true;
        });
        if (!openStack.length) document.body.classList.remove('modal-open');
        if (entry && entry.trigger && entry.trigger.focus) entry.trigger.focus();
    }

    function isStatic(modal) {
        return modal.getAttribute('data-bs-backdrop') === 'static' || !!modal.querySelector('.modal-dialog-static');
    }

    /* ---------------------------------------------------------- events */
    document.addEventListener('click', function (event) {
        var target = event.target;

        var themeBtn = target.closest('[data-theme-toggle]');
        if (themeBtn) {
            setTheme(currentTheme() === 'dark' ? 'light' : 'dark');
            return;
        }

        var navBtn = target.closest('[data-nav-toggle]');
        var nav = document.getElementById('site-nav');
        if (navBtn && nav) {
            var open = nav.classList.toggle('is-open');
            navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            return;
        }
        if (nav && nav.classList.contains('is-open') && !target.closest('#site-nav')) {
            nav.classList.remove('is-open');
            document.querySelectorAll('[data-nav-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        }

        var alertClose = target.closest('[data-bs-dismiss="alert"]');
        if (alertClose) {
            var alert = alertClose.closest('.alert');
            if (alert) {
                alert.classList.remove('show');
                setTimeout(function () { alert.remove(); }, 160);
            }
            return;
        }

        var modalOpen = target.closest('[data-bs-toggle="modal"]');
        if (modalOpen) {
            event.preventDefault();
            openModal(modalOpen.getAttribute('data-bs-target') || modalOpen.getAttribute('href'), modalOpen);
            return;
        }

        var modalClose = target.closest('[data-bs-dismiss="modal"]');
        if (modalClose) {
            closeModal(modalClose.closest('.modal'));
            return;
        }

        // Click on the backdrop (outside the dialog) closes the modal
        if (target.classList && target.classList.contains('modal') && target.classList.contains('show') && !isStatic(target)) {
            closeModal(target);
        }
    });

    document.addEventListener('keydown', function (event) {
        var top = openStack[openStack.length - 1];
        if (!top) return;

        if (event.key === 'Escape' && !isStatic(top.modal)) {
            closeModal(top.modal);
            return;
        }

        // Keep keyboard focus inside the open modal
        if (event.key === 'Tab') {
            var items = focusables(top.modal);
            if (!items.length) return;
            var first = items[0];
            var last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    window.addEventListener('resize', function () {
        var nav = document.getElementById('site-nav');
        if (nav && window.innerWidth > 760) nav.classList.remove('is-open');
    });

    // The page router swapped the page: close the mobile menu and any open modal
    document.addEventListener('palm:navigate', function () {
        var nav = document.getElementById('site-nav');
        if (nav) nav.classList.remove('is-open');
        document.querySelectorAll('[data-nav-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        openStack.slice().reverse().forEach(function (e) { closeModal(e.modal); });
        openStack = [];
        document.body.classList.remove('modal-open');
    });

    window.PalmUI = { openModal: openModal, closeModal: closeModal, setTheme: setTheme, theme: currentTheme };
})();
