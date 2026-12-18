/**
 * app.js — shared client-side helpers (vanilla JS + Fetch API)
 * More AJAX behaviour will be added in later phases.
 */
(function () {
  'use strict';

  // Auto-dismiss flash alerts after 5 seconds
  document.querySelectorAll('#flashArea .alert').forEach(function (el) {
    setTimeout(function () {
      try { bootstrap.Alert.getOrCreateInstance(el).close(); } catch (e) { /* noop */ }
    }, 5000);
  });

  // Helper used by later phases: AJAX POST with CSRF header
  window.csmsPost = function (url, data) {
    var token = (document.querySelector('input[name="csrf_token"]') || {}).value || '';
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': token
      },
      body: JSON.stringify(data || {}),
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); });
  };
})();
