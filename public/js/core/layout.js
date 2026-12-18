/**
 * Kerangka halaman: drawer sidebar di layar kecil dan pesan flash setelah redirect.
 */
(function () {
  'use strict';

  var App = (window.App = window.App || {});

  function initMobileDrawer() {
    var sidebar = document.getElementById('app-sidebar');
    var backdrop = document.getElementById('mobile-backdrop');
    var openButton = document.getElementById('mobile-open');
    var closeButton = document.getElementById('mobile-close');

    if (!sidebar || !openButton) {
      return;
    }

    function setOpen(open) {
      sidebar.classList.toggle('-translate-x-full', !open);
      backdrop.hidden = !open;
      openButton.setAttribute('aria-expanded', String(open));
      (open ? closeButton : openButton).focus();
    }

    openButton.addEventListener('click', function () {
      setOpen(true);
    });
    if (closeButton) {
      closeButton.addEventListener('click', function () {
        setOpen(false);
      });
    }
    backdrop.addEventListener('click', function () {
      setOpen(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !backdrop.hidden) {
        setOpen(false);
      }
    });
  }

  function showFlash() {
    var status = document.body.dataset.flashStatus;
    if (status) {
      App.notify.success(status);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initMobileDrawer();
    showFlash();
  });
})();
