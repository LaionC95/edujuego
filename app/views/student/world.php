<div class="eb-world" id="ebWorld"
     data-base="<?= e(rtrim(url('/'), '/')) ?>"
     data-token="<?= e(csrf_token()) ?>">

  <!-- Lienzo 3D -->
  <div id="ebCanvas" class="eb-world__canvas"></div>

  <!-- Carga -->
  <div class="eb-world__loading" id="ebLoading">
    <div class="eb-world__loading-box">
      <div class="eb-world__spinner"></div>
      <h1>EduJuego World</h1>
      <p id="ebLoadingText">Preparando el campus...</p>
    </div>
  </div>

  <!-- Error a pantalla completa -->
  <div class="eb-world__error" id="ebError" hidden>
    <div class="eb-world__loading-box">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <h1>No se pudo entrar</h1>
      <p id="ebErrorText"></p>
      <a class="eb-btn" href="<?= e(url('/estudiante')) ?>">Volver a EduJuego</a>
    </div>
  </div>

  <!-- HUD superior -->
  <header class="eb-hud eb-hud--top" id="ebHud" hidden>
    <a class="eb-hud__exit" href="<?= e(url('/estudiante')) ?>" title="Salir del mundo">
      <i class="fa-solid fa-arrow-left"></i>
    </a>

    <div class="eb-hud__player">
      <div class="eb-hud__avatar" id="ebHudAvatar"></div>
      <div>
        <div class="eb-hud__name" id="ebHudName">...</div>
        <div class="eb-hud__rank" id="ebHudRank">...</div>
        <div class="eb-hud__bar"><span id="ebHudProgress" style="width:0%"></span></div>
      </div>
    </div>

    <div class="eb-hud__stats">
      <div class="eb-hud__stat" title="EduCoins disponibles">
        <i class="fa-solid fa-coins"></i> <span id="ebHudCoins">0</span>
      </div>
      <div class="eb-hud__stat" title="Experiencia acumulada">
        <i class="fa-solid fa-star"></i> <span id="ebHudXp">0</span>
      </div>
      <div class="eb-hud__stat" title="Estudiantes en el mundo">
        <i class="fa-solid fa-users"></i> <span id="ebHudOnline">1</span>
      </div>
    </div>

    <div class="eb-hud__zone" id="ebHudZone">Plaza principal</div>
  </header>

  <!-- Mision activa -->
  <div class="eb-hud-quest" id="ebHudQuest" hidden>
    <div class="eb-hud-quest__icon">🎯</div>
    <div>
      <strong id="ebHudQuestName"></strong>
      <span id="ebHudQuestState"></span>
    </div>
  </div>

  <!-- Minimapa -->
  <canvas class="eb-minimap" id="ebMinimap" width="150" height="150" hidden></canvas>

  <!-- Aviso de zona -->
  <div class="eb-zone-toast" id="ebZoneToast" hidden>
    <i class="fa-solid fa-location-dot" id="ebZoneIcon"></i>
    <div>
      <strong id="ebZoneName"></strong>
      <span id="ebZoneDesc"></span>
    </div>
  </div>

  <!-- Accion de zona -->
  <div class="eb-action" id="ebAction" hidden>
    <button type="button" id="ebActionBtn">
      <kbd>E</kbd> <span id="ebActionLabel">Entrar</span>
    </button>
  </div>

  <!-- Chat de frases predefinidas -->
  <div class="eb-chat" id="ebChat" hidden>
    <button class="eb-chat__toggle" id="ebChatToggle" type="button" title="Hablar (T)">
      <i class="fa-solid fa-comment"></i>
    </button>
    <div class="eb-chat__panel" id="ebChatPanel" hidden></div>
  </div>

  <!-- Ayuda de controles -->
  <div class="eb-help" id="ebHelp" hidden>
    <div><kbd>W</kbd><kbd>A</kbd><kbd>S</kbd><kbd>D</kbd> moverse</div>
    <div><kbd>Shift</kbd> correr</div>
    <div><kbd>T</kbd> hablar &middot; <kbd>E</kbd> interactuar</div>
    <div>Raton: arrastra para girar la camara</div>
    <div>Clic para capturar el puntero &middot; <kbd>Esc</kbd> soltarlo</div>
    <div>Rueda: acercar y alejar</div>
  </div>

  <!-- Mando tactil -->
  <div class="eb-touch" id="ebTouch" hidden>
    <div class="eb-touch__pad" id="ebTouchPad"><span id="ebTouchNub"></span></div>
  </div>

  <!-- Dialogo con un NPC -->
  <div class="eb-dlg" id="ebDialog" hidden>
    <div class="eb-dlg__box eb-dlg__box--npc">
      <div class="eb-dlg__head">
        <div class="eb-dlg__avatar">🧑‍🏫</div>
        <div>
          <strong id="ebDialogName"></strong>
          <span id="ebDialogRole"></span>
        </div>
        <button type="button" data-eb-close="ebDialog" aria-label="Cerrar">
          <i class="fa-solid fa-xmark"></i></button>
      </div>
      <p class="eb-dlg__text" id="ebDialogText"></p>
      <div class="eb-dlg__buttons" id="ebDialogButtons"></div>
    </div>
  </div>

  <!-- Ficha de la mision -->
  <div class="eb-dlg" id="ebQuest" hidden>
    <div class="eb-dlg__box">
      <div class="eb-dlg__head">
        <div class="eb-dlg__avatar">🎯</div>
        <div><strong id="ebQuestTitle"></strong><span>Mision</span></div>
        <button type="button" data-eb-close="ebQuest" aria-label="Cerrar">
          <i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="eb-quest" id="ebQuestBody"></div>
    </div>
  </div>

  <!-- Tablon de misiones -->
  <div class="eb-dlg" id="ebBoard" hidden>
    <div class="eb-dlg__box eb-dlg__box--wide">
      <div class="eb-dlg__head">
        <div class="eb-dlg__avatar">📋</div>
        <div><strong>Zona de misiones</strong><span>Tus misiones y su estado</span></div>
        <button type="button" data-eb-close="ebBoard" aria-label="Cerrar">
          <i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="eb-board" id="ebBoardBody"></div>
    </div>
  </div>

  <!-- Resultado de la mision -->
  <div class="eb-dlg" id="ebResult" hidden>
    <div class="eb-dlg__box eb-dlg__box--result">
      <div class="eb-result" id="ebResultBody"></div>
    </div>
  </div>

  <!-- Panel para tienda, trofeos y misiones. Reutiliza las pantallas
       existentes de EduJuego: no se duplica ninguna funcionalidad. -->
  <div class="eb-panel" id="ebPanel" hidden>
    <div class="eb-panel__box">
      <div class="eb-panel__head">
        <h2 id="ebPanelTitle">Tienda</h2>
        <button type="button" id="ebPanelClose" aria-label="Cerrar">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <iframe id="ebPanelFrame" title="Contenido de EduJuego" src="about:blank"></iframe>
    </div>
  </div>

</div>
