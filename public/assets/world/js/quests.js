/* =====================================================================
   EduJuego World - NPCs y misiones (interfaz).

   Este archivo NO decide nada: no calcula estados, no otorga
   recompensas, no sabe si una mision esta superada. Pide al servidor y
   muestra lo que este responde.

   Todo lo que importa (estado, recompensa, desbloqueo) se resuelve en
   PHP leyendo el motor academico.
   ===================================================================== */
(function (global) {
  'use strict';

  function Quests(options) {
    this.base = options.base;
    this.token = options.token;
    this.root = options.root;
    this.onRefresh = options.onRefresh || function () {};
    this.onOpenPanel = options.onOpenPanel || function () {};

    this.list = [];
    this.npcs = [];
    this.active = null;      // mision en curso, para el HUD
    this.pendingReview = null;

    this.el = {
      dialog:      document.getElementById('ebDialog'),
      dialogName:  document.getElementById('ebDialogName'),
      dialogRole:  document.getElementById('ebDialogRole'),
      dialogText:  document.getElementById('ebDialogText'),
      dialogBtns:  document.getElementById('ebDialogButtons'),
      quest:       document.getElementById('ebQuest'),
      questBody:   document.getElementById('ebQuestBody'),
      questTitle:  document.getElementById('ebQuestTitle'),
      board:       document.getElementById('ebBoard'),
      boardBody:   document.getElementById('ebBoardBody'),
      result:      document.getElementById('ebResult'),
      resultBody:  document.getElementById('ebResultBody'),
      hudQuest:    document.getElementById('ebHudQuest'),
      hudQuestName: document.getElementById('ebHudQuestName'),
      hudQuestState: document.getElementById('ebHudQuestState')
    };

    this.bind();
  }

  Quests.prototype.bind = function () {
    var self = this;

    document.querySelectorAll('[data-eb-close]').forEach(function (button) {
      button.addEventListener('click', function () {
        var target = document.getElementById(button.getAttribute('data-eb-close'));
        if (target) { target.hidden = true; }
      });
    });
  };

  // ------------------------------------------------------------------
  // Datos
  // ------------------------------------------------------------------

  Quests.prototype.load = function () {
    var self = this;
    return fetch(this.base + '/estudiante/mundo/misiones', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) { return null; }
        self.list = data.quests || [];
        self.npcs = data.npcs || [];
        self.refreshActive();
        return data;
      });
  };

  Quests.prototype.byId = function (questId) {
    for (var i = 0; i < this.list.length; i++) {
      if (this.list[i].id === questId) { return this.list[i]; }
    }
    return null;
  };

  /** Misiones que ofrece un NPC concreto. */
  Quests.prototype.forNpc = function (npcId) {
    return this.list.filter(function (quest) {
      return quest.npc_id === npcId;
    });
  };

  /** ¿Tiene alguna disponible? Decide el icono flotante sobre el NPC. */
  Quests.prototype.npcMarker = function (npcId) {
    var quests = this.forNpc(npcId);
    var hasAvailable = false;
    var hasProgress = false;
    var hasCompleted = false;

    quests.forEach(function (quest) {
      if (quest.state === 'disponible' || quest.state === 'no_superada') { hasAvailable = true; }
      if (quest.state === 'en_progreso') { hasProgress = true; }
      if (quest.state === 'completada') { hasCompleted = true; }
    });

    if (hasAvailable) { return 'disponible'; }
    if (hasProgress) { return 'progreso'; }
    if (hasCompleted) { return 'completada'; }
    return null;
  };

  Quests.prototype.refreshActive = function () {
    this.active = null;
    for (var i = 0; i < this.list.length; i++) {
      if (this.list[i].state === 'en_progreso') { this.active = this.list[i]; break; }
    }
    this.renderHud();
  };

  Quests.prototype.renderHud = function () {
    if (!this.el.hudQuest) { return; }
    if (!this.active) {
      this.el.hudQuest.hidden = true;
      return;
    }
    this.el.hudQuest.hidden = false;
    this.el.hudQuestName.textContent = this.active.title;
    this.el.hudQuestState.textContent = this.active.level
      ? this.active.level.questions + ' preguntas · ' + this.active.level.subject
      : 'Mision activa';
  };

  // ------------------------------------------------------------------
  // Dialogo con el NPC
  // ------------------------------------------------------------------

  Quests.prototype.openDialog = function (npc) {
    var self = this;
    var quests = this.forNpc(npc.id);

    this.el.dialogName.textContent = npc.name;
    this.el.dialogRole.textContent = npc.role_label || '';
    this.el.dialogBtns.innerHTML = '';

    // Se prioriza lo accionable: primero lo que puede empezar.
    var offer = null;
    var order = ['disponible', 'no_superada', 'en_progreso'];
    for (var o = 0; o < order.length && !offer; o++) {
      for (var i = 0; i < quests.length; i++) {
        if (quests[i].state === order[o]) { offer = quests[i]; break; }
      }
    }

    if (offer) {
      this.el.dialogText.textContent = offer.summary || npc.greeting;
      this.addButton('🎯 Ver mision', 'primary', function () {
        self.el.dialog.hidden = true;
        self.openQuest(offer);
      });
    } else if (quests.length) {
      this.el.dialogText.textContent = 'Ya completaste todo lo que tenia para ti. Bien hecho.';
    } else {
      this.el.dialogText.textContent = npc.greeting;
      if (npc.idle_line) {
        this.el.dialogText.textContent += ' ' + npc.idle_line;
      }
    }

    if (npc.type === 'misiones') {
      this.addButton('📋 Ver todas las misiones', 'outline', function () {
        self.el.dialog.hidden = true;
        self.openBoard();
      });
    }

    this.addButton('Cerrar', 'ghost', function () { self.el.dialog.hidden = true; });
    this.el.dialog.hidden = false;
  };

  Quests.prototype.addButton = function (label, kind, handler) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'eb-dlg__btn eb-dlg__btn--' + kind;
    button.textContent = label;
    button.addEventListener('click', handler);
    this.el.dialogBtns.appendChild(button);
    return button;
  };

  // ------------------------------------------------------------------
  // Ficha de la mision
  // ------------------------------------------------------------------

  Quests.prototype.openQuest = function (quest) {
    var self = this;
    var level = quest.level;

    this.el.questTitle.textContent = quest.title;

    var html = '<p class="eb-quest__desc">' + escapeHtml(quest.description || quest.summary || '') + '</p>';

    html += '<div class="eb-quest__meta">';
    html += chip('fa-signal', 'Dificultad', capitalize(quest.difficulty));
    if (level) {
      html += chip('fa-circle-question', 'Preguntas', level.questions);
      html += chip('fa-clock', 'Tiempo', level.minutes + ' min');
      if (level.subject) { html += chip('fa-book', 'Materia', escapeHtml(level.subject)); }
    }
    html += '</div>';

    html += '<div class="eb-quest__reward"><h3>Recompensa</h3><div class="eb-quest__meta">';
    if (level) {
      html += chip('fa-star', 'XP', 'segun tus aciertos');
      html += chip('fa-coins', 'EduCoins', 'segun tus aciertos');
    }
    if (quest.reward.bonus_points > 0) {
      html += chip('fa-gift', 'Bono al completar', '+' + quest.reward.bonus_points);
    }
    if (quest.reward.badge) {
      html += chip('fa-award', 'Insignia', 'posible');
    }
    html += '</div></div>';

    if (quest.result) {
      html += '<div class="eb-quest__result">Tu mejor resultado: <strong>'
        + quest.result.score.toFixed(2) + ' / ' + quest.result.max_score.toFixed(2)
        + '</strong> en ' + quest.result.attempts + ' intento(s)</div>';
    }

    this.el.questBody.innerHTML = html;

    var footer = document.createElement('div');
    footer.className = 'eb-quest__actions';
    this.el.questBody.appendChild(footer);

    var makeButton = function (label, kind, handler) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'eb-dlg__btn eb-dlg__btn--' + kind;
      button.textContent = label;
      button.addEventListener('click', handler);
      footer.appendChild(button);
      return button;
    };

    if (quest.state === 'bloqueada') {
      footer.innerHTML = '<div class="eb-quest__locked">🔒 ' + escapeHtml(quest.locked_reason || '') + '</div>';
    } else if (quest.state === 'completada') {
      footer.innerHTML = '<div class="eb-quest__done">✅ Mision completada</div>';
    } else if (quest.state === 'disponible') {
      makeButton('Aceptar mision', 'primary', function () { self.accept(quest); });
    } else {
      // En progreso o no superada: se puede entrar a la evaluacion.
      makeButton(quest.state === 'no_superada' ? 'Volver a intentarlo' : 'Comenzar mision',
        'primary', function () { self.start(quest); });
    }

    makeButton('Cerrar', 'ghost', function () { self.el.quest.hidden = true; });
    this.el.quest.hidden = false;
  };

  Quests.prototype.accept = function (quest) {
    var self = this;
    var body = new URLSearchParams();
    body.append('_token', this.token);

    fetch(this.base + '/estudiante/mundo/mision/' + quest.id + '/aceptar', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body.toString(),
      credentials: 'same-origin'
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) {
          global.alert(data.error);
          return;
        }
        self.load().then(function () {
          var updated = self.byId(quest.id);
          if (updated) { self.openQuest(updated); }
        });
      });
  };

  /**
   * Abre la evaluacion REAL dentro del mundo.
   *
   * No se reimplementa nada: se carga la misma pantalla que usa el
   * estudiante fuera del mundo. Al detectar que llego a la pagina de
   * resultado, se cierra el panel y se pide al servidor que revise la
   * mision.
   */
  Quests.prototype.start = function (quest) {
    if (!quest.level) {
      global.alert('Esta mision todavia no tiene una evaluacion asociada.');
      return;
    }

    this.el.quest.hidden = true;
    this.pendingReview = quest.id;
    this.onOpenPanel(
      quest.title,
      this.base + '/estudiante/nivel/' + quest.level.id,
      quest.id
    );
  };

  // ------------------------------------------------------------------
  // Resultado
  // ------------------------------------------------------------------

  /** Pide al servidor que revise. El cliente no afirma nada. */
  Quests.prototype.review = function (questId) {
    var self = this;
    var body = new URLSearchParams();
    body.append('_token', this.token);

    return fetch(this.base + '/estudiante/mundo/mision/' + questId + '/revisar', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body.toString(),
      credentials: 'same-origin'
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) { return null; }
        self.load().then(function () { self.onRefresh(); });

        if (data.outcome === 'completada') {
          self.showResult(data, true);
        } else if (data.outcome === 'no_superada') {
          self.showResult(data, false);
        }
        return data;
      });
  };

  Quests.prototype.showResult = function (data, success) {
    var self = this;
    var quest = data.quest || {};
    var granted = data.granted || {};
    var result = data.result;

    var html = '';
    if (success) {
      html += '<div class="eb-result__badge eb-result__badge--ok">🏆 MISION COMPLETADA</div>';
    } else {
      html += '<div class="eb-result__badge eb-result__badge--ko">❌ Mision no completada</div>';
    }

    html += '<h2>' + escapeHtml(quest.title || '') + '</h2>';

    if (result) {
      html += '<div class="eb-result__score">' + result.score.toFixed(2)
        + '<small> / ' + result.max_score.toFixed(2) + '</small></div>';
      html += '<div class="eb-result__line"><i class="fa-solid fa-coins"></i> +'
        + result.points + ' EduCoins por tus aciertos</div>';
      html += '<div class="eb-result__line"><i class="fa-solid fa-star"></i> +'
        + result.points + ' XP</div>';
    }

    if (granted.points) {
      html += '<div class="eb-result__line eb-result__line--bonus"><i class="fa-solid fa-gift"></i> +'
        + granted.points + ' de bono por completar la mision</div>';
    }
    if (granted.badge) {
      html += '<div class="eb-result__line eb-result__line--badge"><i class="fa-solid '
        + escapeHtml(granted.badge.icon || 'fa-award') + '"></i> Nueva insignia: <strong>'
        + escapeHtml(granted.badge.name) + '</strong></div>';
    }

    if (!success) {
      html += '<p class="eb-result__hint">Puedes volver a intentarlo si la evaluacion lo permite. '
        + 'Las reglas de intentos las define tu docente.</p>';
    }

    this.el.resultBody.innerHTML = html;

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'eb-dlg__btn eb-dlg__btn--primary';
    button.textContent = 'Continuar';
    button.addEventListener('click', function () { self.el.result.hidden = true; });
    this.el.resultBody.appendChild(button);

    this.el.result.hidden = false;
  };

  // ------------------------------------------------------------------
  // Tablon de misiones
  // ------------------------------------------------------------------

  Quests.prototype.openBoard = function () {
    var self = this;
    var groups = {
      disponible:  { label: '🟢 Disponibles', items: [] },
      en_progreso: { label: '🟡 En progreso', items: [] },
      no_superada: { label: '🔴 No superadas', items: [] },
      completada:  { label: '🔵 Completadas', items: [] },
      bloqueada:   { label: '🔒 Bloqueadas', items: [] }
    };

    this.list.forEach(function (quest) {
      if (groups[quest.state]) { groups[quest.state].items.push(quest); }
    });

    var html = '';
    Object.keys(groups).forEach(function (key) {
      var group = groups[key];
      if (!group.items.length) { return; }

      html += '<h3 class="eb-board__group">' + group.label + ' (' + group.items.length + ')</h3>';
      group.items.forEach(function (quest) {
        html += '<button type="button" class="eb-board__item" data-quest="' + quest.id + '">';
        html += '<strong>' + escapeHtml(quest.title) + '</strong>';
        html += '<span>' + escapeHtml(quest.summary || '') + '</span>';
        html += '<div class="eb-board__meta">';
        html += '<em>' + capitalize(quest.difficulty) + '</em>';
        if (quest.level) { html += '<em>' + quest.level.questions + ' preguntas</em>'; }
        if (quest.reward.bonus_points) { html += '<em>+' + quest.reward.bonus_points + ' bono</em>'; }
        if (quest.npc_name) { html += '<em>' + escapeHtml(quest.npc_name) + '</em>'; }
        html += '</div></button>';
      });
    });

    if (!html) {
      html = '<p class="eb-board__empty">Todavia no hay misiones disponibles. '
        + 'Aparecen cuando tu docente publica niveles en tus materias.</p>';
    }

    this.el.boardBody.innerHTML = html;

    this.el.boardBody.querySelectorAll('[data-quest]').forEach(function (item) {
      item.addEventListener('click', function () {
        var quest = self.byId(parseInt(item.getAttribute('data-quest'), 10));
        if (quest) {
          self.el.board.hidden = true;
          self.openQuest(quest);
        }
      });
    });

    this.el.board.hidden = false;
  };

  Quests.prototype.anyOpen = function () {
    return !this.el.dialog.hidden || !this.el.quest.hidden
        || !this.el.board.hidden || !this.el.result.hidden;
  };

  Quests.prototype.closeAll = function () {
    this.el.dialog.hidden = true;
    this.el.quest.hidden = true;
    this.el.board.hidden = true;
    this.el.result.hidden = true;
  };

  // ------------------------------------------------------------------
  // Apoyo
  // ------------------------------------------------------------------

  function escapeHtml(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  function capitalize(value) {
    value = String(value || '');
    return value.charAt(0).toUpperCase() + value.slice(1);
  }

  function chip(icon, label, value) {
    return '<div class="eb-chip3"><i class="fa-solid ' + icon + '"></i>'
      + '<span>' + label + '</span><strong>' + value + '</strong></div>';
  }

  global.EBQuests = Quests;
})(window);
