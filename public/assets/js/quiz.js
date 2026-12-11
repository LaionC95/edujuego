/* =====================================================================
   EduJuego - Pantalla de preguntas.
   Reglas importantes:
   - El temporizador visible es solo informativo. El tiempo real lo
     define el servidor: se sincroniza cada 15 segundos y el cierre
     definitivo lo decide el backend.
   - Cada respuesta se envia al servidor, que decide si es correcta.
     El navegador nunca conoce la respuesta correcta por adelantado.
   ===================================================================== */
(function () {
  'use strict';

  var root = document.getElementById('eb-quiz');
  if (!root) { return; }

  var attemptId = root.getAttribute('data-attempt');
  var baseUrl = root.getAttribute('data-base') || '';
  var token = root.getAttribute('data-token');
  var remaining = parseInt(root.getAttribute('data-remaining'), 10) || 0;
  var showExplanations = root.getAttribute('data-explanations') === '1';

  var timerEl = document.getElementById('eb-timer');
  var counterEl = document.getElementById('eb-counter');
  var progressEl = document.getElementById('eb-progress');
  var stageEl = document.getElementById('eb-stage');
  var feedbackEl = document.getElementById('eb-feedback');

  var questions = window.EB_QUESTIONS || [];
  var index = 0;
  var answeredCount = 0;
  var questionShownAt = Date.now();
  var busy = false;

  questions.forEach(function (question) { if (question.answered) { answeredCount++; } });
  // Retoma en la primera pregunta sin responder.
  for (var i = 0; i < questions.length; i++) {
    if (!questions[i].answered) { index = i; break; }
    index = questions.length;
  }

  function pad(value) { return value < 10 ? '0' + value : String(value); }

  function renderTimer() {
    if (!timerEl) { return; }
    var minutes = Math.floor(remaining / 60);
    var seconds = remaining % 60;
    timerEl.querySelector('span').textContent = pad(minutes) + ':' + pad(seconds);
    timerEl.classList.toggle('is-warning', remaining <= 60 && remaining > 20);
    timerEl.classList.toggle('is-critical', remaining <= 20);
  }

  function renderProgress() {
    if (counterEl) {
      counterEl.textContent = 'Pregunta ' + Math.min(index + 1, questions.length) + ' de ' + questions.length;
    }
    if (progressEl) {
      progressEl.style.width = (questions.length ? (answeredCount / questions.length) * 100 : 0) + '%';
    }
  }

  function escapeHtml(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  function renderQuestion() {
    if (index >= questions.length) { finish(); return; }

    var question = questions[index];
    var letters = ['a', 'b', 'c', 'd'];
    var html = '<div class="eb-question">';
    html += '<div class="eb-question__points"><i class="fa-solid fa-coins eb-coin"></i> ' + question.points + ' puntos</div>';
    html += '<h2 class="eb-question__statement">' + escapeHtml(question.statement) + '</h2>';
    if (question.image) {
      html += '<img class="eb-question__image" src="' + baseUrl + '/' + escapeHtml(question.image) + '" alt="">';
    }
    html += '</div><div class="eb-options">';

    question.options.forEach(function (option, position) {
      var color = letters[position % 4];
      html += '<button type="button" class="eb-option eb-option--' + color + '" data-option="'
        + escapeHtml(option.label) + '">'
        + '<span class="eb-option__key">' + escapeHtml(option.label) + '</span>'
        + '<span>' + escapeHtml(option.text) + '</span></button>';
    });
    html += '</div>';

    stageEl.innerHTML = html;
    feedbackEl.innerHTML = '';
    questionShownAt = Date.now();
    renderProgress();

    stageEl.querySelectorAll('.eb-option').forEach(function (button) {
      button.addEventListener('click', function () {
        send(question, button.getAttribute('data-option'), button);
      });
    });
  }

  function send(question, label, button) {
    if (busy) { return; }
    busy = true;

    stageEl.querySelectorAll('.eb-option').forEach(function (element) { element.disabled = true; });

    var body = new URLSearchParams();
    body.append('_token', token);
    body.append('position', question.position);
    body.append('option', label);
    body.append('response_ms', String(Date.now() - questionShownAt));

    fetch(baseUrl + '/estudiante/intento/' + attemptId + '/responder', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: body.toString()
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        busy = false;
        if (!data.ok) {
          if (data.code === 410) {
            window.location.href = baseUrl + '/estudiante/resultado/' + attemptId;
            return;
          }
          feedbackEl.innerHTML = '<div class="eb-feedback text-danger"><strong>' + escapeHtml(data.error) + '</strong></div>';
          stageEl.querySelectorAll('.eb-option').forEach(function (element) { element.disabled = false; });
          return;
        }

        if (!data.duplicated) { answeredCount++; }
        question.answered = true;

        button.classList.add(data.correct ? 'is-correct' : 'is-wrong');
        if (data.remaining !== undefined) { remaining = data.remaining; renderTimer(); }

        var message = data.correct
          ? '<strong class="text-success"><i class="fa-solid fa-circle-check"></i> Correcto</strong> '
            + '<span class="eb-chip"><i class="fa-solid fa-coins eb-coin"></i> +' + data.points + '</span>'
          : '<strong class="text-danger"><i class="fa-solid fa-circle-xmark"></i> Incorrecto</strong>';
        if (showExplanations && question.explanation) {
          message += '<div class="mt-2 text-muted">' + escapeHtml(question.explanation) + '</div>';
        }
        feedbackEl.innerHTML = '<div class="eb-feedback">' + message + '</div>';
        renderProgress();

        window.setTimeout(function () {
          index++;
          renderQuestion();
        }, data.correct ? 900 : 1400);
      })
      .catch(function () {
        busy = false;
        stageEl.querySelectorAll('.eb-option').forEach(function (element) { element.disabled = false; });
        feedbackEl.innerHTML = '<div class="eb-feedback text-danger"><strong>No se pudo registrar tu respuesta. '
          + 'Revisa tu conexion e intenta de nuevo.</strong></div>';
      });
  }

  function finish() {
    var form = document.getElementById('eb-finish-form');
    if (form) { form.submit(); }
  }

  // Reloj local (solo visual).
  window.setInterval(function () {
    if (remaining > 0) {
      remaining--;
      renderTimer();
      if (remaining === 0) { finish(); }
    }
  }, 1000);

  // Sincronizacion con el reloj autoritativo del servidor.
  window.setInterval(function () {
    fetch(baseUrl + '/estudiante/intento/' + attemptId + '/tiempo', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) { return; }
        remaining = data.remaining;
        renderTimer();
        if (data.status !== 'en_progreso' || remaining <= 0) {
          window.location.href = baseUrl + '/estudiante/resultado/' + attemptId;
        }
      })
      .catch(function () { /* Si falla la red, el servidor cerrara el intento igual. */ });
  }, 15000);

  renderTimer();
  renderQuestion();
})();
