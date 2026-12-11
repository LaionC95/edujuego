/* =====================================================================
   EduJuego World - Avatares.

   Personaje construido con primitivas y animado por codigo: sin
   esqueletos, sin animaciones importadas, sin mixer. Un caminado
   convincente sale de oscilar brazos y piernas con un seno.

   La arquitectura deja sitio para lo que vendra despues (ropa,
   accesorios, mochilas): cada pieza es un hijo con nombre dentro del
   grupo, asi que anadir un sombrero sera agregar un hijo mas, no
   rehacer el avatar.
   ===================================================================== */
(function (global) {
  'use strict';

  var THREE = global.THREE;

  function Avatar(options) {
    this.skin = options.skin || '#F1C48B';
    this.shirt = options.shirt || '#0B5ED7';
    this.pants = options.pants || '#2C3E5A';
    this.group = new THREE.Group();
    this.parts = {};
    this.walkPhase = 0;
    this.state = 'idle';

    // Objetivos de interpolacion para los jugadores remotos: las
    // posiciones llegan 4 veces por segundo, pero se dibujan a 60 fps.
    this.target = { x: 0, z: 0, rot: 0 };
    this.hasTarget = false;

    this.build();
  }

  Avatar.prototype.build = function () {
    var self = this;

    function box(w, h, d, color, name) {
      var mesh = new THREE.Mesh(
        new THREE.BoxGeometry(w, h, d),
        new THREE.MeshLambertMaterial({ color: new THREE.Color(color) })
      );
      mesh.castShadow = true;
      self.parts[name] = mesh;
      return mesh;
    }

    // Torso
    var torso = box(0.75, 0.9, 0.42, this.shirt, 'torso');
    torso.position.y = 1.15;
    this.group.add(torso);

    // Cabeza
    var head = box(0.55, 0.55, 0.55, this.skin, 'head');
    head.position.y = 1.9;
    this.group.add(head);

    // Pelo: una caja fina encima, suficiente a esta escala.
    var hair = box(0.58, 0.18, 0.58, '#3B2A20', 'hair');
    hair.position.y = 2.2;
    this.group.add(hair);

    // Brazos: el pivote va en el hombro para que el giro sea creible.
    this.parts.armLeft = new THREE.Group();
    this.parts.armLeft.position.set(-0.52, 1.55, 0);
    var armLeftMesh = box(0.24, 0.8, 0.24, this.skin, 'armLeftMesh');
    armLeftMesh.position.y = -0.4;
    this.parts.armLeft.add(armLeftMesh);
    this.group.add(this.parts.armLeft);

    this.parts.armRight = new THREE.Group();
    this.parts.armRight.position.set(0.52, 1.55, 0);
    var armRightMesh = box(0.24, 0.8, 0.24, this.skin, 'armRightMesh');
    armRightMesh.position.y = -0.4;
    this.parts.armRight.add(armRightMesh);
    this.group.add(this.parts.armRight);

    // Piernas
    this.parts.legLeft = new THREE.Group();
    this.parts.legLeft.position.set(-0.2, 0.72, 0);
    var legLeftMesh = box(0.27, 0.75, 0.27, this.pants, 'legLeftMesh');
    legLeftMesh.position.y = -0.37;
    this.parts.legLeft.add(legLeftMesh);
    this.group.add(this.parts.legLeft);

    this.parts.legRight = new THREE.Group();
    this.parts.legRight.position.set(0.2, 0.72, 0);
    var legRightMesh = box(0.27, 0.75, 0.27, this.pants, 'legRightMesh');
    legRightMesh.position.y = -0.37;
    this.parts.legRight.add(legRightMesh);
    this.group.add(this.parts.legRight);
  };

  /** Animacion por codigo: caminar, correr o respirar quieto. */
  Avatar.prototype.animate = function (delta) {
    var speed = this.state === 'run' ? 13 : (this.state === 'walk' ? 8 : 0);

    if (speed > 0) {
      this.walkPhase += delta * speed;
      var swing = Math.sin(this.walkPhase) * (this.state === 'run' ? 0.9 : 0.6);
      this.parts.legLeft.rotation.x = swing;
      this.parts.legRight.rotation.x = -swing;
      this.parts.armLeft.rotation.x = -swing * 0.8;
      this.parts.armRight.rotation.x = swing * 0.8;
      // Ligero rebote vertical: sin esto el caminado parece deslizar.
      this.group.position.y = Math.abs(Math.sin(this.walkPhase)) * 0.06;
    } else {
      // Vuelta suave al reposo
      this.parts.legLeft.rotation.x *= 0.85;
      this.parts.legRight.rotation.x *= 0.85;
      this.parts.armLeft.rotation.x *= 0.85;
      this.parts.armRight.rotation.x *= 0.85;
      this.group.position.y *= 0.85;
      // Respiracion
      this.walkPhase += delta * 2;
      this.parts.head.position.y = 1.9 + Math.sin(this.walkPhase) * 0.012;
    }
  };

  /**
   * Interpolacion para jugadores remotos.
   * Sin esto, los demas avanzarian a saltos cada 250 ms.
   */
  Avatar.prototype.setTarget = function (x, z, rot, state) {
    this.target.x = x;
    this.target.z = z;
    this.target.rot = rot;
    this.state = state || 'idle';

    if (!this.hasTarget) {
      // Primera posicion conocida: colocar sin interpolar.
      this.group.position.x = x;
      this.group.position.z = z;
      this.group.rotation.y = rot;
      this.hasTarget = true;
    }
  };

  Avatar.prototype.interpolate = function (delta) {
    if (!this.hasTarget) { return; }
    var factor = Math.min(1, delta * 8);

    this.group.position.x += (this.target.x - this.group.position.x) * factor;
    this.group.position.z += (this.target.z - this.group.position.z) * factor;

    // Rotacion por el camino corto: sin esto el avatar gira 350 grados
    // para corregir 10.
    var diff = this.target.rot - this.group.rotation.y;
    while (diff > Math.PI) { diff -= Math.PI * 2; }
    while (diff < -Math.PI) { diff += Math.PI * 2; }
    this.group.rotation.y += diff * factor;
  };

  Avatar.prototype.setColors = function (shirt) {
    if (shirt && this.parts.torso) {
      this.parts.torso.material.color.set(shirt);
    }
  };

  /** Punto sobre la cabeza, para colocar el nombre y los globos. */
  Avatar.prototype.headPosition = function (out) {
    out.set(
      this.group.position.x,
      this.group.position.y + 2.6,
      this.group.position.z
    );
    return out;
  };

  Avatar.prototype.dispose = function () {
    var self = this;
    this.group.traverse(function (child) {
      if (child.geometry) { child.geometry.dispose(); }
      if (child.material) { child.material.dispose(); }
    });
  };

  global.EBAvatar = Avatar;
})(window);
