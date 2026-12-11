/* =====================================================================
   EduJuego World - Capa de transporte.

   El resto del juego NO sabe como viajan los datos. Hoy es sondeo HTTP
   sobre PHP; el dia que exista un servidor WebSocket bastara con
   reemplazar esta clase manteniendo la misma interfaz:

     connect(), onPlayers(cb), send(estado), say(idFrase), disconnect()

   Esa separacion es deliberada: es lo que permite escalar sin reescribir
   el mundo.
   ===================================================================== */
(function (global) {
  'use strict';

  function PollingTransport(options) {
    this.base = options.base;
    this.token = options.token;
    this.hz = options.hz || 4;
    this.handlers = { players: [], error: [] };
    this.timer = null;
    this.inFlight = false;
    this.failures = 0;
    this.lastState = null;
    this.lastSent = null;
    this.lastSentAt = 0;
  }

  PollingTransport.prototype.on = function (event, callback) {
    if (this.handlers[event]) { this.handlers[event].push(callback); }
    return this;
  };

  PollingTransport.prototype.emit = function (event, payload) {
    (this.handlers[event] || []).forEach(function (cb) { cb(payload); });
  };

  /** Estado local que se enviara en el proximo ciclo. */
  PollingTransport.prototype.update = function (state) {
    this.lastState = state;
  };

  PollingTransport.prototype.start = function () {
    var self = this;
    // El temporizador corre al maximo ritmo; quien decide si toca
    // enviar es shouldSend().
    var interval = Math.round(1000 / this.hz);

    this.timer = global.setInterval(function () {
      // Si el ciclo anterior sigue en vuelo se omite este: con una red
      // lenta, encolar peticiones solo empeora las cosas.
      if (self.inFlight || !self.lastState) { return; }
      if (!self.shouldSend()) { return; }
      self.tick();
    }, interval);
  };

  /**
   * Frecuencia adaptativa.
   *
   * Un estudiante quieto leyendo un cartel no necesita 4 peticiones por
   * segundo: con 25 jugadores eso son 100 escrituras por segundo en la
   * base de datos para no informar de nada nuevo.
   *
   * Moviendose: ritmo completo, la fluidez de los demas depende de ello.
   * Quieto: una cada 700 ms, suficiente para seguir viendo llegar a los
   * demas y para que el servidor no lo dé por desconectado.
   */
  PollingTransport.prototype.shouldSend = function () {
    var now = Date.now();
    var state = this.lastState;
    var moving = state.state !== 'idle';

    var changed = !this.lastSent ||
      Math.abs(state.x - this.lastSent.x) > 0.05 ||
      Math.abs(state.z - this.lastSent.z) > 0.05 ||
      Math.abs(state.rot - this.lastSent.rot) > 0.05 ||
      state.state !== this.lastSent.state;

    if (moving || changed) { return true; }
    return (now - (this.lastSentAt || 0)) >= 700;
  };

  PollingTransport.prototype.tick = function () {
    var self = this;
    var state = this.lastState;
    this.inFlight = true;
    this.lastSent = { x: state.x, z: state.z, rot: state.rot, state: state.state };
    this.lastSentAt = Date.now();

    var body = new URLSearchParams();
    body.append('_token', this.token);
    body.append('x', state.x.toFixed(2));
    body.append('y', state.y.toFixed(2));
    body.append('z', state.z.toFixed(2));
    body.append('rot', state.rot.toFixed(3));
    body.append('state', state.state);

    fetch(this.base + '/estudiante/mundo/sync', {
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
        self.inFlight = false;
        if (!data.ok) {
          self.emit('error', data);
          return;
        }
        self.failures = 0;
        self.emit('players', data);
      })
      .catch(function () {
        self.inFlight = false;
        self.failures++;
        // Tolerancia a cortes breves de red: solo se avisa si insiste.
        if (self.failures === 5) {
          self.emit('error', { error: 'Se perdio la conexion con el mundo.' });
        }
      });
  };

  PollingTransport.prototype.say = function (phraseId, x, z) {
    var body = new URLSearchParams();
    body.append('_token', this.token);
    body.append('phrase_id', phraseId);
    body.append('x', x.toFixed(2));
    body.append('z', z.toFixed(2));

    return fetch(this.base + '/estudiante/mundo/frase', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (response) { return response.json(); });
  };

  PollingTransport.prototype.disconnect = function () {
    if (this.timer) { global.clearInterval(this.timer); this.timer = null; }
    // sendBeacon sobrevive al cierre de la pestana; fetch no siempre.
    if (global.navigator && global.navigator.sendBeacon) {
      global.navigator.sendBeacon(this.base + '/estudiante/mundo/salir', new Blob([]));
    }
  };

  global.EBNet = {
    Polling: PollingTransport,

    bootstrap: function (base) {
      return fetch(base + '/estudiante/mundo/estado', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      }).then(function (response) { return response.json(); });
    },

    profile: function (base) {
      return fetch(base + '/estudiante/mundo/perfil', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      }).then(function (response) { return response.json(); });
    }
  };
})(window);
