/* =====================================================================
   EduJuego World - Construccion del campus.

   Todo es geometria procedural: cajas, cilindros y conos. Ni un solo
   modelo descargado.

   Motivo: los equipos escolares no tienen GPU dedicada y el servidor no
   tiene salida a internet fiable. Un GLTF de varios megas seria lento de
   servir y pesado de dibujar. Con primitivas y materiales compartidos el
   campus entero se dibuja en muy pocas llamadas.
   ===================================================================== */
(function (global) {
  'use strict';

  var THREE = global.THREE;

  function Campus(scene, quality) {
    this.scene = scene;
    this.quality = quality || 'media';
    this.colliders = [];   // cajas solidas contra las que se choca
    this.doors = [];       // zonas de entrada, para el aviso de accion
    this.materials = {};
  }

  /** Materiales compartidos: menos objetos, menos cambios de estado. */
  Campus.prototype.material = function (color, flat) {
    var key = color + (flat ? 'f' : 'l');
    if (!this.materials[key]) {
      this.materials[key] = new THREE.MeshLambertMaterial({ color: new THREE.Color(color) });
    }
    return this.materials[key];
  };

  Campus.prototype.build = function (zones) {
    this.buildGround();
    this.buildPaths();

    for (var i = 0; i < zones.length; i++) {
      if (zones[i].code === 'plaza') {
        this.buildPlaza(zones[i]);
      } else {
        this.buildBuilding(zones[i]);
      }
    }

    this.buildFence();
    return this;
  };

  Campus.prototype.buildGround = function () {
    var ground = new THREE.Mesh(
      new THREE.PlaneGeometry(110, 110),
      this.material('#7CC97E')
    );
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = this.quality !== 'baja';
    this.scene.add(ground);
  };

  /** Caminos en cruz que unen la plaza con cada edificio. */
  Campus.prototype.buildPaths = function () {
    var material = this.material('#E8DFC8');
    var horizontal = new THREE.Mesh(new THREE.PlaneGeometry(80, 6), material);
    horizontal.rotation.x = -Math.PI / 2;
    horizontal.position.y = 0.02;
    this.scene.add(horizontal);

    var vertical = new THREE.Mesh(new THREE.PlaneGeometry(6, 80), material);
    vertical.rotation.x = -Math.PI / 2;
    vertical.position.y = 0.02;
    this.scene.add(vertical);
  };

  Campus.prototype.buildPlaza = function (zone) {
    // Explanada central
    var floor = new THREE.Mesh(new THREE.CircleGeometry(14, this.quality === 'baja' ? 16 : 32),
      this.material('#EDE4CE'));
    floor.rotation.x = -Math.PI / 2;
    floor.position.y = 0.03;
    this.scene.add(floor);

    // Fuente
    var base = new THREE.Mesh(new THREE.CylinderGeometry(3, 3.4, 0.7, 20), this.material('#C9D6E5'));
    base.position.set(0, 0.35, 0);
    base.castShadow = this.quality === 'alta';
    this.scene.add(base);

    var water = new THREE.Mesh(new THREE.CylinderGeometry(2.6, 2.6, 0.12, 20), this.material('#4FC3F7'));
    water.position.set(0, 0.72, 0);
    this.scene.add(water);

    var column = new THREE.Mesh(new THREE.CylinderGeometry(0.5, 0.7, 2.6, 12), this.material('#C9D6E5'));
    column.position.set(0, 2, 0);
    this.scene.add(column);
    this.addCollider(0, 0, 7, 7);

    // Arboles alrededor
    var positions = [
      [-11, -11], [11, -11], [-11, 11], [11, 11],
      [-16, 0], [16, 0], [0, -13], [0, 13]
    ];
    for (var i = 0; i < positions.length; i++) {
      this.addTree(positions[i][0], positions[i][1]);
    }
  };

  Campus.prototype.addTree = function (x, z) {
    var trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.28, 0.36, 2.2, 6), this.material('#8E5A3C'));
    trunk.position.set(x, 1.1, z);
    this.scene.add(trunk);

    var leaves = new THREE.Mesh(new THREE.ConeGeometry(1.8, 3.4, this.quality === 'baja' ? 6 : 9),
      this.material('#2E9E5B'));
    leaves.position.set(x, 3.4, z);
    leaves.castShadow = this.quality === 'alta';
    this.scene.add(leaves);

    this.addCollider(x, z, 1.2, 1.2);
  };

  /**
   * Edificio: caja + techo + puerta + cartel.
   * La puerta mira siempre hacia la plaza, para que el camino tenga
   * sentido desde el centro del mapa.
   */
  Campus.prototype.buildBuilding = function (zone) {
    var x = parseFloat(zone.center_x);
    var z = parseFloat(zone.center_z);
    var sizeX = parseFloat(zone.size_x);
    var sizeZ = parseFloat(zone.size_z);
    var height = parseFloat(zone.height) || 6;

    var walls = new THREE.Mesh(
      new THREE.BoxGeometry(sizeX, height, sizeZ),
      this.material('#FFFFFF')
    );
    walls.position.set(x, height / 2, z);
    walls.castShadow = this.quality !== 'baja';
    walls.receiveShadow = this.quality !== 'baja';
    this.scene.add(walls);

    // Techo a dos aguas, insinuado con un cono de cuatro caras.
    var roof = new THREE.Mesh(
      new THREE.ConeGeometry(Math.max(sizeX, sizeZ) * 0.78, 3, 4),
      this.material(zone.color || '#0B5ED7')
    );
    roof.position.set(x, height + 1.4, z);
    roof.rotation.y = Math.PI / 4;
    roof.castShadow = this.quality === 'alta';
    this.scene.add(roof);

    // Franja de color a media altura: identifica el edificio de lejos.
    var band = new THREE.Mesh(
      new THREE.BoxGeometry(sizeX + 0.12, 0.7, sizeZ + 0.12),
      this.material(zone.color || '#0B5ED7')
    );
    band.position.set(x, height - 1.2, z);
    this.scene.add(band);

    // Ventanas
    var toPlaza = z > 0 ? -1 : 1;
    var windowMaterial = this.material('#7FD4F5');
    for (var i = -1; i <= 1; i += 2) {
      var win = new THREE.Mesh(new THREE.BoxGeometry(1.6, 1.6, 0.15), windowMaterial);
      win.position.set(x + i * (sizeX / 4), height * 0.55, z - toPlaza * (sizeZ / 2 + 0.08));
      this.scene.add(win);
    }

    // Puerta, orientada hacia el centro del campus
    var doorZ = z + toPlaza * (sizeZ / 2 + 0.1);
    var door = new THREE.Mesh(new THREE.BoxGeometry(2.2, 3, 0.2), this.material('#8E5A3C'));
    door.position.set(x, 1.5, doorZ);
    this.scene.add(door);

    this.addCollider(x, z, sizeX, sizeZ);

    this.doors.push({
      code: zone.code,
      name: zone.name,
      description: zone.description,
      icon: zone.icon,
      action: zone.action,
      x: x,
      z: doorZ + toPlaza * 2.2,
      radius: 4
    });
  };

  /** Cerco perimetral: limite visible del mapa. */
  Campus.prototype.buildFence = function () {
    var material = this.material('#C9D6E5');
    var limit = 46;
    var sides = [
      { w: limit * 2, d: 0.6, x: 0, z: -limit },
      { w: limit * 2, d: 0.6, x: 0, z: limit },
      { w: 0.6, d: limit * 2, x: -limit, z: 0 },
      { w: 0.6, d: limit * 2, x: limit, z: 0 }
    ];
    for (var i = 0; i < sides.length; i++) {
      var side = sides[i];
      var wall = new THREE.Mesh(new THREE.BoxGeometry(side.w, 2.2, side.d), material);
      wall.position.set(side.x, 1.1, side.z);
      this.scene.add(wall);
    }
  };

  Campus.prototype.addCollider = function (x, z, sizeX, sizeZ) {
    this.colliders.push({
      minX: x - sizeX / 2, maxX: x + sizeX / 2,
      minZ: z - sizeZ / 2, maxZ: z + sizeZ / 2
    });
  };

  /** ¿Este punto choca con algo? Comparacion de cajas: barata y suficiente. */
  Campus.prototype.blocked = function (x, z, radius) {
    radius = radius || 0.6;
    for (var i = 0; i < this.colliders.length; i++) {
      var box = this.colliders[i];
      if (x > box.minX - radius && x < box.maxX + radius &&
          z > box.minZ - radius && z < box.maxZ + radius) {
        return true;
      }
    }
    return false;
  };

  /** Puerta mas cercana dentro de su radio, o null. */
  Campus.prototype.doorNear = function (x, z) {
    for (var i = 0; i < this.doors.length; i++) {
      var door = this.doors[i];
      var dx = x - door.x;
      var dz = z - door.z;
      if (Math.sqrt(dx * dx + dz * dz) <= door.radius) {
        return door;
      }
    }
    return null;
  };

  global.EBCampus = Campus;
})(window);
