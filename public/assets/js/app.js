/* EduJuego - Interacciones generales (sin convertir el sitio en SPA). */
(function () {
  'use strict';

  // Menu lateral en pantallas pequenas.
  var burger = document.querySelector('[data-eb-burger]');
  var sidebar = document.querySelector('.eb-sidebar');
  if (burger && sidebar) {
    burger.addEventListener('click', function () {
      sidebar.classList.toggle('is-open');
    });
    document.addEventListener('click', function (event) {
      if (window.innerWidth < 992 && sidebar.classList.contains('is-open')
          && !sidebar.contains(event.target) && !burger.contains(event.target)) {
        sidebar.classList.remove('is-open');
      }
    });
  }

  // Confirmacion para acciones destructivas.
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  // Evita el doble envio de formularios (duplicacion de operaciones).
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var button = form.querySelector('[type="submit"]');
      if (button) {
        window.setTimeout(function () {
          button.disabled = true;
          button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Procesando...';
        }, 10);
      }
    });
  });

  // Rellena un formulario modal con los datos de la fila seleccionada.
  document.querySelectorAll('[data-eb-fill]').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      var target = document.querySelector(trigger.getAttribute('data-eb-fill'));
      if (!target) { return; }
      // El mismo formulario sirve para crear y para editar. Sin este
      // reset, abrir "Nuevo" despues de "Editar" arrastra los valores
      // del registro anterior y se termina editando lo que no era.
      if (typeof target.reset === 'function') {
        target.reset();
      }

      var payload = JSON.parse(trigger.getAttribute('data-eb-payload') || '{}');
      Object.keys(payload).forEach(function (key) {
        var field = target.querySelector('[name="' + key + '"]');
        if (!field) { return; }
        if (field.type === 'checkbox') {
          field.checked = payload[key] === 1 || payload[key] === '1';
        } else {
          field.value = payload[key] === null ? '' : payload[key];
        }
      });
      var action = trigger.getAttribute('data-eb-action');
      if (action) { target.setAttribute('action', action); }
    });
  });

  // Auto cierre de alertas.
  document.querySelectorAll('[data-eb-autoclose]').forEach(function (alert) {
    window.setTimeout(function () { alert.classList.add('d-none'); }, 6000);
  });
})();
