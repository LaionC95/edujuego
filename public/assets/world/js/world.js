/* =====================================================================
   EduJuego World - Bucle principal.

   Une escena, jugador local, jugadores remotos, HUD y transporte.
   ===================================================================== */
(function (global) {
  'use strict';

  var root = document.getElementById('ebWorld');
  if (!root) { return; }

  /**
   * Nada de fallar en silencio.
   *
   * Antes, si three.min.js no cargaba, este archivo hacia return y la
   * pantalla de carga se quedaba girando para siempre, sin una sola
   * pista de por que. Un fallo tiene que decir QUE fallo.
   */
  function hardFail(message, detail) {
    var loading = document.getElementById('ebLoading');
    var errorBox = document.getElementById('ebError');
    var errorText = document.getElementById('ebErrorText');
    if (loading) { loading.hidden = true; }
    if (errorBox) { errorBox.hidden = false; }
    if (errorText) {
      errorText.textContent = message + (detail ? ' (' + detail + ')' : '');
    }
    if (global.console && console.error) {
      console.error('[EduJuego World]', message, detail || '');
    }
  }

  // Cualquier error no capturado se muestra, no se traga.
  global.addEventListener('error', function (event) {
    if (document.getElementById('ebLoading') &&
        !document.getElementById('ebLoading').hidden) {
      hardFail('Ocurrio un error al iniciar el mundo.', event.message);
    }
  });

  var missing = [];
  if (!global.THREE)     { missing.push('three.min.js'); }
  if (!global.EBNet)     { missing.push('net.js'); }
  if (!global.EBCampus)  { missing.push('campus.js'); }
  if (!global.EBAvatar)  { missing.push('avatar.js'); }
  if (!global.EBQuests)  { missing.push('quests.js'); }

  if (missing.length) {
    hardFail('No se pudieron cargar los archivos del mundo. Falta: '
      + missing.join(', ') + '. Verifica que la carpeta assets se copio completa.');
    return;
  }

  if (!hasWebGL()) {
    hardFail('Este equipo o navegador no puede mostrar graficos 3D (WebGL). '
      + 'Prueba con otro navegador o actualiza los controladores de video.');
    return;
  }

  function hasWebGL() {
    try {
      var canvas = document.createElement('canvas');
      return !!(global.WebGLRenderingContext &&
        (canvas.getContext('webgl') || canvas.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  var THREE = global.THREE;

  var BASE = root.getAttribute('data-base') || '';
  // Con ?debug=1 en la URL se registra en consola lo que responde el
  // servidor en cada sincronizacion.
  var DEBUG = /[?&]debug=1/.test(location.search);
  var TOKEN = root.getAttribute('data-token');

  var el = {
    canvas: document.getElementById('ebCanvas'),
    loading: document.getElementById('ebLoading'),
    loadingText: document.getElementById('ebLoadingText'),
    error: document.getElementById('ebError'),
    errorText: document.getElementById('ebErrorText'),
    hud: document.getElementById('ebHud'),
    name: document.getElementById('ebHudName'),
    rank: document.getElementById('ebHudRank'),
    progress: document.getElementById('ebHudProgress'),
    coins: document.getElementById('ebHudCoins'),
    xp: document.getElementById('ebHudXp'),
    online: document.getElementById('ebHudOnline'),
    zone: document.getElementById('ebHudZone'),
    avatar: document.getElementById('ebHudAvatar'),
    toast: document.getElementById('ebZoneToast'),
    toastIcon: document.getElementById('ebZoneIcon'),
    toastName: document.getElementById('ebZoneName'),
    toastDesc: document.getElementById('ebZoneDesc'),
    action: document.getElementById('ebAction'),
    actionBtn: document.getElementById('ebActionBtn'),
    actionLabel: document.getElementById('ebActionLabel'),
    chat: document.getElementById('ebChat'),
    chatToggle: document.getElementById('ebChatToggle'),
    chatPanel: document.getElementById('ebChatPanel'),
    help: document.getElementById('ebHelp'),
    touch: document.getElementById('ebTouch'),
    touchPad: document.getElementById('ebTouchPad'),
    touchNub: document.getElementById('ebTouchNub'),
    panel: document.getElementById('ebPanel'),
    panelTitle: document.getElementById('ebPanelTitle'),
    panelFrame: document.getElementById('ebPanelFrame'),
    panelClose: document.getElementById('ebPanelClose'),
    panelFrameWrap: document.getElementById('ebPanelFrame'),
    minimap: document.getElementById('ebMinimap')
  };

  var scene, camera, renderer, clock;
  var campus, player, transport, quests;
  var npcs = {};          // id -> { data, avatar, tag, marker }
  var nearNpc = null;
  var minimap = null;
  var remotes = {};        // student_id -> { avatar, tag, bubble }
  var phrases = {};        // id -> frase
  var config = {};
  var quality = 'media';
  var currentZone = 'plaza';
  var nearDoor = null;
  var running = false;

  var keys = {};
  var touchVector = { x: 0, y: 0, active: false };
  var cameraAngle = 0;
  var cameraDistance = 9;
  var cameraPitch = 5.2;
  var pointerLocked = false;
  var tempVector = new THREE.Vector3();

  // ------------------------------------------------------------------
  // Arranque
  // ------------------------------------------------------------------

  function boot() {
    quality = detectQuality();

    EBNet.bootstrap(BASE)
      .then(function (data) {
        if (!data.ok) { return fail(data.error); }
        config = data.config;
        data.phrases.forEach(function (p) { phrases[p.id] = p; });

        el.loadingText.textContent = 'Construyendo el campus...';

        try {
          initScene();
          campus = new EBCampus(scene, quality).build(data.zones);
          initMinimap(data.zones);
          initPlayer(data.player);
          buildChat(data.phrases);
          updateHud(data.player);
          initTransport();
          bindInput();
        } catch (buildError) {
          hardFail('El campus no se pudo construir.', buildError.message);
          return;
        }

        // Misiones y NPCs: se piden aparte para no engordar el
        // arranque ni el endpoint de sincronizacion.
        quests = new EBQuests({
          base: BASE,
          token: TOKEN,
          root: root,
          onRefresh: refreshProfile,
          onOpenPanel: openQuestPanel
        });

        quests.load().then(function () {
          spawnNpcs();
        });

        el.loading.hidden = true;
        el.hud.hidden = false;
        el.chat.hidden = false;
        if (!isTouch()) { el.help.hidden = false; }
        if (isTouch()) { el.touch.hidden = false; }

        showZoneToast({
          name: 'Plaza principal',
          description: 'Explora el campus y busca a otros estudiantes.',
          icon: 'fa-tree'
        });

        running = true;
        clock = new THREE.Clock();
        animate();
      })
      .catch(function (error) {
        hardFail('No pudimos conectar con el mundo.', error && error.message);
      });
  }

  function fail(message) {
    el.loading.hidden = true;
    el.error.hidden = false;
    el.errorText.textContent = message || 'Error desconocido.';
  }

  /**
   * Calidad segun el equipo. Los computadores escolares no tienen GPU
   * dedicada: mejor decidir por ellos que dejarlos con 8 fps.
   */
  function detectQuality() {
    var cores = navigator.hardwareConcurrency || 2;
    var mobile = isTouch();
    if (mobile || cores <= 2) { return 'baja'; }
    if (cores <= 4) { return 'media'; }
    return 'alta';
  }

  function isTouch() {
    return ('ontouchstart' in window) || navigator.maxTouchPoints > 0;
  }

  // ------------------------------------------------------------------
  // Escena
  // ------------------------------------------------------------------

  function initScene() {
    scene = new THREE.Scene();
    scene.background = new THREE.Color('#87CEEB');
    // La niebla oculta el borde del mundo y ahorra dibujar lo lejano.
    scene.fog = new THREE.Fog('#87CEEB', 45, 95);

    camera = new THREE.PerspectiveCamera(58, window.innerWidth / window.innerHeight, 0.1, 200);

    renderer = new THREE.WebGLRenderer({
      antialias: quality === 'alta',
      powerPreference: 'high-performance'
    });
    renderer.setSize(window.innerWidth, window.innerHeight);
    // Limitar el ratio de pixeles es la optimizacion mas rentable en
    // pantallas de alta densidad.
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, quality === 'baja' ? 1 : 1.5));

    if (quality !== 'baja') {
      renderer.shadowMap.enabled = true;
      renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    }
    el.canvas.appendChild(renderer.domElement);

    scene.add(new THREE.HemisphereLight('#FFFFFF', '#6B8E5A', 0.95));

    var sun = new THREE.DirectionalLight('#FFF6E0', 0.75);
    sun.position.set(30, 45, 20);
    if (quality !== 'baja') {
      sun.castShadow = true;
      sun.shadow.mapSize.width = quality === 'alta' ? 2048 : 1024;
      sun.shadow.mapSize.height = quality === 'alta' ? 2048 : 1024;
      sun.shadow.camera.left = -55;
      sun.shadow.camera.right = 55;
      sun.shadow.camera.top = 55;
      sun.shadow.camera.bottom = -55;
      sun.shadow.camera.far = 130;
    }
    scene.add(sun);

    window.addEventListener('resize', onResize);
  }

  function onResize() {
    if (!camera || !renderer) { return; }
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
  }

  // ------------------------------------------------------------------
  // Jugador local
  // ------------------------------------------------------------------

  function initPlayer(profile) {
    player = {
      id: profile.id,
      name: profile.name,
      avatar: new EBAvatar({ shirt: profile.shirt }),
      x: 0,
      z: 8,
      rot: Math.PI,
      state: 'idle'
    };
    player.avatar.group.position.set(player.x, 0, player.z);
    player.avatar.group.rotation.y = player.rot;
    scene.add(player.avatar.group);

    el.avatar.style.background = profile.shirt;
  }

  function updatePlayer(delta) {
    var forward = 0;
    var strafe = 0;

    if (keys['w'] || keys['arrowup'])    { forward += 1; }
    if (keys['s'] || keys['arrowdown'])  { forward -= 1; }
    if (keys['a'] || keys['arrowleft'])  { strafe  -= 1; }
    if (keys['d'] || keys['arrowright']) { strafe  += 1; }

    if (touchVector.active) {
      forward += -touchVector.y;
      strafe += touchVector.x;
    }

    // Camara: Q y E la orbitan alrededor del personaje.
    // Q y E siguen funcionando, pero el raton es el metodo principal.
    if (keys['q']) { cameraAngle += delta * 1.8; }
    if (keys['e'] && !nearDoor) { cameraAngle -= delta * 1.8; }

    cameraPitch = Math.max(2.2, Math.min(9.5, cameraPitch));

    var magnitude = Math.sqrt(forward * forward + strafe * strafe);
    if (magnitude > 1 && !touchVector.active) { magnitude = 1; }

    if (magnitude > 0.1) {
      // Con teclado, magnitude vale siempre 1: el umbral de 0.85 hacia
      // que el personaje corriera SIEMPRE y Shift no cambiara nada.
      // La inclinacion del joystick solo decide la velocidad en tactil.
      var running_ = keys['shift'] || keys['shiftleft'] || keys['shiftright'] ||
                     (touchVector.active && magnitude > 0.85);
      var speed = (running_ ? 8.5 : 4.2) * delta;

      // El movimiento es relativo a la camara: adelante es "hacia donde
      // miro", que es lo que espera cualquiera que haya jugado algo.
      var angle = Math.atan2(strafe, forward) + cameraAngle;
      var nextX = player.x + Math.sin(angle) * speed;
      var nextZ = player.z + Math.cos(angle) * speed;

      // Deslizamiento contra obstaculos: si un eje choca, se intenta el
      // otro. Sin esto uno se queda pegado a las paredes.
      if (!campus.blocked(nextX, player.z)) { player.x = nextX; }
      if (!campus.blocked(player.x, nextZ)) { player.z = nextZ; }

      var limit = config.map_limit || 45;
      player.x = Math.max(-limit, Math.min(limit, player.x));
      player.z = Math.max(-limit, Math.min(limit, player.z));

      player.rot = angle;
      player.state = running_ ? 'run' : 'walk';
    } else {
      player.state = 'idle';
    }

    player.avatar.group.position.x = player.x;
    player.avatar.group.position.z = player.z;

    var diff = player.rot - player.avatar.group.rotation.y;
    while (diff > Math.PI) { diff -= Math.PI * 2; }
    while (diff < -Math.PI) { diff += Math.PI * 2; }
    player.avatar.group.rotation.y += diff * Math.min(1, delta * 12);

    player.avatar.state = player.state;
    player.avatar.animate(delta);

    updateCamera(delta);
    checkDoors();
  }

  /** Camara en tercera persona, por detras y ligeramente arriba. */
  function updateCamera(delta) {
    var targetX = player.x - Math.sin(cameraAngle) * cameraDistance;
    var targetZ = player.z - Math.cos(cameraAngle) * cameraDistance;

    camera.position.x += (targetX - camera.position.x) * Math.min(1, delta * 6);
    camera.position.z += (targetZ - camera.position.z) * Math.min(1, delta * 6);
    camera.position.y += (cameraPitch - camera.position.y) * Math.min(1, delta * 6);

    camera.lookAt(player.x, 1.6, player.z);
  }

  function checkDoors() {
    // Un NPC cercano tiene prioridad sobre la puerta de un edificio:
    // es lo que el estudiante espera si tiene a alguien delante.
    var npc = npcNear(player.x, player.z);
    if (npc) {
      if (!nearNpc || nearNpc.data.id !== npc.data.id) {
        nearNpc = npc;
        el.actionLabel.textContent = 'Hablar con ' + npc.data.name;
        el.action.hidden = false;
      }
      nearDoor = null;
      return;
    }
    if (nearNpc) {
      nearNpc = null;
      el.action.hidden = true;
    }

    var door = campus.doorNear(player.x, player.z);

    if (door && (!nearDoor || nearDoor.code !== door.code)) {
      nearDoor = door;
      el.actionLabel.textContent = actionLabelFor(door);
      el.action.hidden = false;
      showZoneToast(door);
    } else if (!door && nearDoor) {
      nearDoor = null;
      el.action.hidden = true;
    }
  }

  function actionLabelFor(door) {
    switch (door.action) {
      case 'tienda':  return 'Entrar a la tienda';
      case 'trofeos': return 'Ver mis trofeos';
      case 'misiones': return 'Ver misiones';
      default: return 'Entrar a ' + door.name;
    }
  }

  var toastTimer = null;
  function showZoneToast(zone) {
    el.toastName.textContent = zone.name;
    el.toastDesc.textContent = zone.description || '';
    el.toastIcon.className = 'fa-solid ' + (zone.icon || 'fa-location-dot');
    el.zone.textContent = zone.name;
    el.toast.hidden = false;

    if (toastTimer) { clearTimeout(toastTimer); }
    toastTimer = setTimeout(function () { el.toast.hidden = true; }, 2600);
  }

  // ------------------------------------------------------------------
  // NPCs
  // ------------------------------------------------------------------

  /**
   * Los NPC se dibujan con las mismas piezas que un avatar de
   * estudiante: cero geometria nueva, cero coste adicional de carga.
   * Se distinguen por el color y por el cartel flotante.
   */
  function spawnNpcs() {
    quests.npcs.forEach(function (data) {
      if (npcs[data.id]) { return; }

      var avatar = new EBAvatar({ shirt: data.color_shirt, skin: data.color_skin });
      avatar.group.position.set(parseFloat(data.pos_x), 0, parseFloat(data.pos_z));
      avatar.group.rotation.y = parseFloat(data.rot_y) || 0;
      scene.add(avatar.group);

      var tag = document.createElement('div');
      tag.className = 'eb-tag eb-tag--npc';
      tag.textContent = data.name + (data.role_label ? ' · ' + data.role_label : '');
      root.appendChild(tag);

      var marker = document.createElement('div');
      marker.className = 'eb-marker';
      marker.hidden = true;
      root.appendChild(marker);

      npcs[data.id] = { data: data, avatar: avatar, tag: tag, marker: marker };
    });

    updateNpcMarkers();
  }

  /** El icono flotante refleja el estado real que reporta el servidor. */
  function updateNpcMarkers() {
    Object.keys(npcs).forEach(function (id) {
      var npc = npcs[id];
      var state = quests.npcMarker(npc.data.id);

      if (!state) {
        npc.marker.hidden = true;
        return;
      }
      npc.marker.hidden = false;
      npc.marker.className = 'eb-marker eb-marker--' + state;
      npc.marker.textContent = state === 'completada' ? '✅' : (state === 'progreso' ? '⏳' : '🎯');
    });
  }

  /** NPC al alcance del jugador. */
  function npcNear(x, z) {
    var closest = null;
    var closestDistance = 4;

    Object.keys(npcs).forEach(function (id) {
      var npc = npcs[id];
      var dx = x - parseFloat(npc.data.pos_x);
      var dz = z - parseFloat(npc.data.pos_z);
      var distance = Math.sqrt(dx * dx + dz * dz);
      if (distance < closestDistance) {
        closestDistance = distance;
        closest = npc;
      }
    });

    return closest;
  }

  function updateNpcLabels() {
    Object.keys(npcs).forEach(function (id) {
      var npc = npcs[id];
      npc.avatar.headPosition(tempVector);
      tempVector.project(camera);

      var visible = tempVector.z < 1;
      var screenX = (tempVector.x * 0.5 + 0.5) * window.innerWidth;
      var screenY = (-tempVector.y * 0.5 + 0.5) * window.innerHeight;

      place(npc.tag, visible, screenX, screenY);
      if (!npc.marker.hidden) { place(npc.marker, visible, screenX, screenY - 34); }
    });
  }

  // ------------------------------------------------------------------
  // Jugadores remotos
  // ------------------------------------------------------------------

  function syncRemotes(list, onlineTotal) {
    var seen = {};

    list.forEach(function (data) {
      seen[data.id] = true;
      var remote = remotes[data.id];

      if (!remote) {
        remote = createRemote(data);
        remotes[data.id] = remote;
      }

      remote.avatar.setTarget(data.x, data.z, data.rot, data.state);
      remote.lastSeen = Date.now();

      if (data.phrase && data.phrase !== remote.lastPhrase) {
        remote.lastPhrase = data.phrase;
        showBubble(remote, data.phrase);
      }
    });

    // Quien ya no aparece, se retira de la escena.
    Object.keys(remotes).forEach(function (id) {
      if (!seen[id]) { removeRemote(id); }
    });

    // Se muestra el total que reporta el SERVIDOR, no el que se dibuja.
    // Si el numero sube pero no aparece nadie, el problema es de
    // renderizado; si no sube, es de presencia en el servidor.
    el.online.textContent = onlineTotal || (list.length + 1);
  }

  function createRemote(data) {
    var avatar = new EBAvatar({ shirt: data.shirt });
    avatar.group.position.set(data.x, 0, data.z);
    scene.add(avatar.group);

    var tag = document.createElement('div');
    tag.className = 'eb-tag';
    tag.textContent = data.name;
    root.appendChild(tag);

    return { avatar: avatar, tag: tag, bubble: null, lastPhrase: null };
  }

  function removeRemote(id) {
    var remote = remotes[id];
    if (!remote) { return; }
    scene.remove(remote.avatar.group);
    remote.avatar.dispose();
    if (remote.tag) { remote.tag.remove(); }
    if (remote.bubble) { remote.bubble.remove(); }
    delete remotes[id];
  }

  function showBubble(remote, phraseId) {
    var phrase = phrases[phraseId];
    if (!phrase) { return; }

    if (remote.bubble) { remote.bubble.remove(); }

    var bubble = document.createElement('div');
    bubble.className = 'eb-bubble';
    bubble.textContent = (phrase.emoji ? phrase.emoji + ' ' : '') + phrase.text;
    root.appendChild(bubble);
    remote.bubble = bubble;

    setTimeout(function () {
      if (remote.bubble === bubble) {
        bubble.remove();
        remote.bubble = null;
      }
    }, 5000);
  }

  /**
   * Coloca etiquetas y globos proyectando la posicion 3D a la pantalla.
   * Es mucho mas barato que dibujar texto en WebGL y siempre se lee
   * nitido.
   */
  function updateLabels() {
    Object.keys(remotes).forEach(function (id) {
      var remote = remotes[id];
      remote.avatar.headPosition(tempVector);
      tempVector.project(camera);

      var visible = tempVector.z < 1;
      var screenX = (tempVector.x * 0.5 + 0.5) * window.innerWidth;
      var screenY = (-tempVector.y * 0.5 + 0.5) * window.innerHeight;

      place(remote.tag, visible, screenX, screenY);
      if (remote.bubble) { place(remote.bubble, visible, screenX, screenY - 26); }
    });
  }

  function place(element, visible, x, y) {
    if (!element) { return; }
    if (!visible) { element.style.display = 'none'; return; }
    element.style.display = '';
    element.style.left = x + 'px';
    element.style.top = y + 'px';
  }

  // ------------------------------------------------------------------
  // Transporte
  // ------------------------------------------------------------------

  function initTransport() {
    transport = new EBNet.Polling({
      base: BASE,
      token: TOKEN,
      hz: config.sync_hz || 4
    });

    transport.on('players', function (data) {
      syncRemotes(data.players, data.online);
      if (data.zone && data.zone !== currentZone) {
        currentZone = data.zone;
      }
      if (DEBUG) {
        console.log('[World] conectados segun el servidor:', data.online,
                    '| recibidos:', data.players.length, data.players);
      }
    });

    transport.on('error', function (data) {
      if (data && data.code === 409) {
        fail('Tu sesion en el mundo expiro. Vuelve a entrar.');
        running = false;
      }
    });

    transport.start();

    window.addEventListener('beforeunload', function () {
      transport.disconnect();
    });

    // Al ocultar la pestana se deja de sincronizar: no tiene sentido
    // gastar peticiones por alguien que no esta mirando.
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        transport.update(null);
      }
    });
  }

  // ------------------------------------------------------------------
  // Chat
  // ------------------------------------------------------------------

  function buildChat(list) {
    list.forEach(function (phrase) {
      var button = document.createElement('button');
      button.type = 'button';
      button.innerHTML = '<span class="emo">' + (phrase.emoji || '💬') + '</span><span></span>';
      button.lastChild.textContent = phrase.text;
      button.addEventListener('click', function () { say(phrase.id); });
      el.chatPanel.appendChild(button);
    });

    el.chatToggle.addEventListener('click', toggleChat);
    el.panelClose.addEventListener('click', closePanel);
  }

  function toggleChat() {
    el.chatPanel.hidden = !el.chatPanel.hidden;
  }

  var myBubble = null;
  function say(phraseId) {
    el.chatPanel.hidden = true;

    transport.say(phraseId, player.x, player.z).then(function (data) {
      if (!data.ok) { return; }
      // El propio jugador ve su frase de inmediato, sin esperar al
      // siguiente ciclo de sincronizacion.
      var phrase = phrases[phraseId];
      if (!phrase) { return; }
      if (myBubble) { myBubble.remove(); }
      myBubble = document.createElement('div');
      myBubble.className = 'eb-bubble';
      myBubble.textContent = (phrase.emoji ? phrase.emoji + ' ' : '') + phrase.text;
      root.appendChild(myBubble);
      setTimeout(function () {
        if (myBubble) { myBubble.remove(); myBubble = null; }
      }, 5000);
    });
  }

  function updateMyBubble() {
    if (!myBubble) { return; }
    player.avatar.headPosition(tempVector);
    tempVector.project(camera);
    place(myBubble, tempVector.z < 1,
      (tempVector.x * 0.5 + 0.5) * window.innerWidth,
      (-tempVector.y * 0.5 + 0.5) * window.innerHeight);
  }

  // ------------------------------------------------------------------
  // Paneles: reutilizan las pantallas existentes de EduJuego
  // ------------------------------------------------------------------

  function openPanel(door) {
    // La zona de misiones ya no abre una pagina: tiene interfaz propia.
    if (door.action === 'misiones' && quests) {
      quests.openBoard();
      return;
    }

    var routes = {
      tienda: { title: 'Tienda EduJuego', url: BASE + '/estudiante/tienda' },
      trofeos: { title: 'Salon de trofeos', url: BASE + '/estudiante/resultados' }
    };
    var target = routes[door.action];

    if (!target) {
      showZoneToast({
        name: door.name,
        description: 'Esta zona estara disponible proximamente.',
        icon: door.icon
      });
      return;
    }

    el.panelTitle.textContent = target.title;
    el.panelFrame.src = target.url;
    el.panel.hidden = false;
    keys = {};
    if (document.exitPointerLock && pointerLocked) { document.exitPointerLock(); }   // soltar teclas: el mundo no debe moverse detras del panel
  }

  var panelQuestId = null;

  /**
   * Abre la evaluacion real de una mision dentro del mundo.
   *
   * Se vigila la navegacion del iframe: cuando llega a la pagina de
   * resultado, la evaluacion termino y se pide al servidor que revise
   * la mision. El cliente nunca afirma haberla superado.
   */
  function openQuestPanel(title, url, questId) {
    panelQuestId = questId;
    el.panelTitle.textContent = title;
    el.panelFrame.src = url;
    el.panel.hidden = false;
    keys = {};
    if (document.exitPointerLock && pointerLocked) { document.exitPointerLock(); }

    el.panelFrame.onload = function () {
      var path = '';
      try {
        path = el.panelFrame.contentWindow.location.pathname;
      } catch (e) {
        return;   // otro origen: no deberia ocurrir, pero no se insiste
      }
      if (path.indexOf('/estudiante/resultado/') !== -1) {
        // Un respiro para que el estudiante vea su nota antes de volver.
        window.setTimeout(function () { closePanel(); }, 2500);
      }
    };
  }

  function closePanel() {
    el.panel.hidden = true;
    el.panelFrame.onload = null;
    el.panelFrame.src = 'about:blank';

    if (panelQuestId && quests) {
      quests.review(panelQuestId).then(function () { updateNpcMarkers(); });
      panelQuestId = null;
    }

    refreshProfile();
  }

  function refreshProfile() {
    EBNet.profile(BASE).then(function (data) {
      if (data.ok) { updateHud(data.player); }
    });
  }

  // ------------------------------------------------------------------
  // HUD
  // ------------------------------------------------------------------

  function updateHud(profile) {
    el.name.textContent = profile.name;
    el.rank.textContent = profile.rank.name + ' · ' + profile.rank.index + '/' + profile.rank.total;
    el.progress.style.width = profile.rank.progress + '%';
    el.coins.textContent = formatNumber(profile.coins);
    el.xp.textContent = formatNumber(profile.xp);
  }

  function formatNumber(value) {
    return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  // ------------------------------------------------------------------
  // Entrada
  // ------------------------------------------------------------------

  function bindInput() {
    document.addEventListener('keydown', function (event) {
      var key = event.key.toLowerCase();
      keys[key] = true;

      if (key === 't') { toggleChat(); event.preventDefault(); }
      if (key === 'e') {
        if (nearNpc) { quests.openDialog(nearNpc.data); }
        else if (nearDoor) { openPanel(nearDoor); }
      }
      if (key === 'm' && quests) { quests.openBoard(); }
      if (key === 'escape') {
        if (!el.panel.hidden) { closePanel(); }
        else if (quests && quests.anyOpen()) { quests.closeAll(); }
        else { el.chatPanel.hidden = true; }
      }
      // Evita que la pagina se desplace con las flechas o el espacio.
      if ([' ', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].indexOf(key) !== -1) {
        event.preventDefault();
      }
    });

    document.addEventListener('keyup', function (event) {
      keys[event.key.toLowerCase()] = false;
    });

    // Perder el foco con teclas pulsadas dejaba al avatar caminando solo.
    window.addEventListener('blur', function () { keys = {}; });

    el.actionBtn.addEventListener('click', function () {
      if (nearNpc) { quests.openDialog(nearNpc.data); }
      else if (nearDoor) { openPanel(nearDoor); }
    });

    bindMouse();
    bindTouch();
  }

  /**
   * Camara con raton.
   *
   * Dos formas, porque conviven bien:
   *  - Arrastrar con el boton izquierdo: intuitivo, no requiere permisos.
   *  - Clic simple: captura el puntero (pointer lock) y la camara sigue
   *    el raton sin arrastrar, como en cualquier juego. Escape lo suelta.
   * La rueda acerca y aleja.
   */
  function bindMouse() {
    var canvas = el.canvas;
    var dragging = false;
    var lastX = 0;
    var lastY = 0;
    var moved = 0;

    canvas.addEventListener('mousedown', function (event) {
      if (event.button !== 0) { return; }
      dragging = true;
      moved = 0;
      lastX = event.clientX;
      lastY = event.clientY;
    });

    global.addEventListener('mouseup', function (event) {
      if (!dragging) { return; }
      dragging = false;
      // Un clic sin arrastre captura el puntero; un arrastre no.
      if (moved < 5 && !pointerLocked && el.panel.hidden) {
        if (canvas.requestPointerLock) { canvas.requestPointerLock(); }
      }
    });

    global.addEventListener('mousemove', function (event) {
      if (pointerLocked) {
        cameraAngle -= event.movementX * 0.0035;
        cameraPitch += event.movementY * 0.02;
        return;
      }
      if (!dragging) { return; }
      var dx = event.clientX - lastX;
      var dy = event.clientY - lastY;
      moved += Math.abs(dx) + Math.abs(dy);
      cameraAngle -= dx * 0.005;
      cameraPitch += dy * 0.03;
      lastX = event.clientX;
      lastY = event.clientY;
    });

    document.addEventListener('pointerlockchange', function () {
      pointerLocked = (document.pointerLockElement === canvas);
      if (el.help) {
        el.help.classList.toggle('eb-help--locked', pointerLocked);
      }
    });

    canvas.addEventListener('wheel', function (event) {
      cameraDistance = Math.max(4, Math.min(18, cameraDistance + event.deltaY * 0.01));
      event.preventDefault();
    }, { passive: false });

    // Sin menu contextual: el clic derecho estorba dentro del juego.
    canvas.addEventListener('contextmenu', function (event) { event.preventDefault(); });
  }

  function bindTouch() {
    if (!isTouch()) { return; }
    var pad = el.touchPad;
    var rect = null;

    function move(event) {
      if (!rect) { return; }
      var touch = event.touches ? event.touches[0] : event;
      var dx = (touch.clientX - (rect.left + rect.width / 2)) / (rect.width / 2);
      var dy = (touch.clientY - (rect.top + rect.height / 2)) / (rect.height / 2);
      var length = Math.sqrt(dx * dx + dy * dy);
      if (length > 1) { dx /= length; dy /= length; }

      touchVector.x = dx;
      touchVector.y = dy;
      touchVector.active = true;
      el.touchNub.style.transform = 'translate(' + (dx * 34 - 27) + 'px,' + (dy * 34 - 27) + 'px)';
    }

    pad.addEventListener('touchstart', function (event) {
      rect = pad.getBoundingClientRect();
      move(event);
      event.preventDefault();
    }, { passive: false });

    pad.addEventListener('touchmove', function (event) {
      move(event);
      event.preventDefault();
    }, { passive: false });

    pad.addEventListener('touchend', function () {
      touchVector.active = false;
      touchVector.x = 0;
      touchVector.y = 0;
      el.touchNub.style.transform = 'translate(-27px,-27px)';
    });

    // Arrastrar sobre el lienzo gira la camara.
    var lastX = null;
    el.canvas.addEventListener('touchstart', function (event) {
      lastX = event.touches[0].clientX;
    });
    el.canvas.addEventListener('touchmove', function (event) {
      if (lastX === null) { return; }
      var x = event.touches[0].clientX;
      cameraAngle -= (x - lastX) * 0.005;
      lastX = x;
    });
    el.canvas.addEventListener('touchend', function () { lastX = null; });
  }

  // ------------------------------------------------------------------
  // Minimapa
  // ------------------------------------------------------------------

  /**
   * Minimapa en canvas 2D. Cuesta practicamente nada comparado con
   * renderizar la escena por segunda vez desde arriba, que es como se
   * hace habitualmente.
   */
  var minimapZones = [];

  function initMinimap(zones) {
    minimapZones = zones;
    minimap = el.minimap ? el.minimap.getContext('2d') : null;
    if (el.minimap) { el.minimap.hidden = false; }
  }

  function updateMinimap() {
    if (!minimap) { return; }

    var size = el.minimap.width;
    var scale = size / 100;          // el mapa mide unos 100 metros
    var center = size / 2;

    minimap.clearRect(0, 0, size, size);
    minimap.fillStyle = 'rgba(11,46,92,.55)';
    minimap.fillRect(0, 0, size, size);

    minimapZones.forEach(function (zone) {
      if (zone.code === 'plaza') { return; }
      var x = center + parseFloat(zone.center_x) * scale;
      var y = center + parseFloat(zone.center_z) * scale;
      var w = parseFloat(zone.size_x) * scale;
      var h = parseFloat(zone.size_z) * scale;
      minimap.fillStyle = zone.color || '#4FC3F7';
      minimap.fillRect(x - w / 2, y - h / 2, w, h);
    });

    // NPCs
    Object.keys(npcs).forEach(function (id) {
      var npc = npcs[id];
      minimap.fillStyle = quests && quests.npcMarker(npc.data.id) === 'disponible' ? '#FFB020' : '#FFFFFF';
      minimap.beginPath();
      minimap.arc(center + parseFloat(npc.data.pos_x) * scale,
                  center + parseFloat(npc.data.pos_z) * scale, 2.5, 0, Math.PI * 2);
      minimap.fill();
    });

    // Otros jugadores
    Object.keys(remotes).forEach(function (id) {
      var position = remotes[id].avatar.group.position;
      minimap.fillStyle = '#4FC3F7';
      minimap.beginPath();
      minimap.arc(center + position.x * scale, center + position.z * scale, 2, 0, Math.PI * 2);
      minimap.fill();
    });

    // El jugador, con su orientacion
    minimap.save();
    minimap.translate(center + player.x * scale, center + player.z * scale);
    minimap.rotate(-player.rot);
    minimap.fillStyle = '#2E9E5B';
    minimap.beginPath();
    minimap.moveTo(0, -5);
    minimap.lineTo(3.5, 4);
    minimap.lineTo(-3.5, 4);
    minimap.closePath();
    minimap.fill();
    minimap.restore();
  }

  // ------------------------------------------------------------------
  // Bucle
  // ------------------------------------------------------------------

  function animate() {
    if (!running) { return; }
    requestAnimationFrame(animate);

    // Limitar el delta evita que, tras volver de otra pestana, el
    // personaje se teletransporte por un salto de varios segundos.
    var delta = Math.min(clock.getDelta(), 0.1);

    updatePlayer(delta);

    Object.keys(remotes).forEach(function (id) {
      remotes[id].avatar.interpolate(delta);
      remotes[id].avatar.animate(delta);
    });

    updateLabels();
    updateNpcLabels();
    updateMyBubble();
    updateMinimap();

    if (transport) {
      transport.update({
        x: player.x,
        y: 0,
        z: player.z,
        rot: player.rot,
        state: player.state
      });
    }

    renderer.render(scene, camera);
  }

  boot();
})(window);
