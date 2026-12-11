# FASE A — Auditoría de sesiones y rendimiento de `/sync`

Análisis del código real, corrección aplicada y herramienta para medirlo
en el servidor. Sin NPCs todavía, como pide el encargo.

---

## 1. Por qué existe el bloqueo

PHP guarda cada sesión en un archivo. Al llamar `session_start()`, PHP
toma un **bloqueo exclusivo** sobre ese archivo y no lo suelta hasta que
el script termina o se llama a `session_write_close()`.

El motivo es correcto: sin ese bloqueo, dos peticiones simultáneas del
mismo usuario podrían leer `$_SESSION`, modificarlo cada una por su lado
y sobrescribirse mutuamente al guardar. El bloqueo garantiza que las
peticiones de un mismo usuario se procesen **en fila**.

La consecuencia es que el bloqueo es *por usuario*, no global. Julio
sondeando el mundo no ralentiza a María. Pero sí ralentiza **al propio
Julio** en cualquier otra pestaña de EduJuego.

### Qué hace nuestro código exactamente

En `app/core/Session.php`, `start()` termina llamando a
`enforceIdleTimeout()`, que **escribe** en la sesión:

```php
$_SESSION['_last_activity'] = time();
```

Es decir, cada petición del mundo escribe en la sesión. Eso es
deseable —mantiene viva la sesión mientras el estudiante juega— pero
significa que el archivo se abre para escritura en todas ellas.

### Cuánto dura el bloqueo

Desde `session_start()` (en el arranque de la aplicación) hasta el final
del script. Para `/sync`, eso incluía todas las consultas SQL. Con 4
sincronizaciones por segundo y peticiones de 20–40 ms, el archivo de
sesión de ese estudiante estaba bloqueado entre el 8 % y el 16 % del
tiempo. Si además una consulta se ralentiza, la ventana crece.

El resultado que se percibe: el estudiante abre su tablero en otra
pestaña y tarda de más, porque espera turno detrás de un sondeo.

---

## 2. Qué necesita realmente `/sync` de la sesión

Solo dos cosas, y ambas **antes** de tocar la base de datos:

| Necesidad | Quién la resuelve | Cuándo |
|---|---|---|
| Identidad del estudiante | `Auth::studentId()` | Middleware, antes del controlador |
| Token CSRF | `CsrfMiddleware` | Middleware, antes del controlador |

Después de eso, `/sync` **no lee ni escribe nada más en la sesión**. Toda
su lógica trabaja contra `world_presence` con el `student_id` ya
resuelto.

Esto es lo que hace segura la liberación: no es un atajo para ganar
rendimiento, es que a partir de ese punto la sesión ya no participa.

---

## 3. Corrección aplicada

Nuevo método en `Session`:

```php
public static function releaseLock()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}
```

Y en los endpoints del mundo:

```php
$studentId = Auth::studentId();   // identidad primero
Session::releaseLock();           // se suelta el archivo
// ... a partir de aquí, solo base de datos
```

**Lo escrito antes se persiste**, incluido `_last_activity`. La sesión no
caduca por jugar, que era el riesgo de hacerlo mal.

Aplicado en `/sync`, `/frase`, `/perfil` y `/salir`. **No** se aplica en
`/estado` (bootstrap), que se ejecuta una sola vez y no compite con nada.

### Por qué es seguro aquí y no en general

`session_write_close()` es peligroso si después se escribe en la sesión:
esos cambios se pierden en silencio. Por eso no lo puse en el núcleo de
la aplicación de forma indiscriminada. Va solo en cuatro métodos que ya
no tocan la sesión, y está documentado en el propio código.

---

## 4. Consultas por sincronización

Estado antes y después:

| Consulta | Antes | Ahora |
|---|---|---|
| Ajustes (`system_settings`) | 1 | 1 (ya cacheada por petición) |
| Presencia previa | 1 | 1 |
| Zonas (dentro de `zoneAt`) | 1 | 0 (caché por petición) |
| Actualizar posición | 1 | 1 |
| Contar conectados | 1 | 0 (se deriva de la lista) |
| Otros jugadores | 1 | 1 |
| Purga de fantasmas | 1 | 0,025 (una de cada 40) |
| **Total** | **7** | **4** |

Con 25 jugadores a 4 Hz: de ~700 consultas/segundo a ~400. Y con la
frecuencia adaptativa del cliente (siguiente punto), bastante menos en la
práctica.

### Otras correcciones de esta fase

- `INTERVAL ? SECOND` con parámetro enlazado: PDO envía los parámetros
  como cadena y `INTERVAL '20' SECOND` no es válido en todas las
  configuraciones de MySQL. Ahora el valor va interpolado ya casteado a
  entero.
- La purga de presencias fantasma se ejecutaba en cada sincronización.
  Ahora es probabilística.

---

## 5. Frecuencia adaptativa en el cliente

Un estudiante quieto leyendo un cartel no necesita 4 peticiones por
segundo. Con 25 jugadores eso son 100 escrituras por segundo en InnoDB
para no informar de nada nuevo.

`net.js` ahora envía:

- **En movimiento o al cambiar de estado:** ritmo completo. La fluidez
  con la que los demás te ven depende de esto.
- **Quieto:** una cada 700 ms. Suficiente para seguir viendo llegar a los
  demás y para que el servidor no te dé por desconectado (el TTL son
  20 segundos).

En un aula real, donde en cualquier momento buena parte de los alumnos
están parados leyendo o respondiendo, esto recorta la carga de forma
notable.

---

## 6. Estimaciones, y por qué no bastan

Con 4 consultas por sincronización y peticiones de ~25 ms:

| Jugadores | Peticiones/s (movimiento continuo) | Consultas/s | Valoración |
|---|---|---|---|
| 1 | 4 | 16 | Trivial |
| 2 | 8 | 32 | Trivial |
| 10 | 40 | 160 | Cómodo |
| 25 | 100 | 400 | Debería ir bien; **hay que medirlo** |
| 40 | 160 | 640 | Límite; probablemente haga falta WebSocket |

**Estas cifras son estimaciones, no mediciones.** Dependen del disco, de
la configuración de MySQL, de la carga de las otras aplicaciones del
servidor y de la red del colegio. No puedo medirlas desde aquí, y no
quiero presentarte una tabla teórica como si fuera un resultado.

Por eso la entrega incluye la herramienta para medirlo de verdad.

---

## 7. Cómo medirlo en tu servidor

`database/world-bench.php` inicia sesiones reales, entra al mundo y
sondea con N clientes concurrentes. No simula nada: usa el mismo camino
que un estudiante.

```bat
cd C:\inetpub\wwwroot\edujuego
C:\PHP74\php.exe database\world-bench.php --clientes=2  --segundos=15
C:\PHP74\php.exe database\world-bench.php --clientes=10 --segundos=20
C:\PHP74\php.exe database\world-bench.php --clientes=25 --segundos=30
```

Requiere la extensión `curl` en PHP CLI. Ejecutar **fuera del horario de
clase**.

Informa de: latencia media, mediana, percentil 95 y máxima; errores por
código HTTP; y —lo más importante para esta fase— **cuánto tarda el
tablero del estudiante mientras el mundo está sondeando**. Ese número es
la prueba directa de si el bloqueo de sesión sigue afectando.

### Cómo interpretarlo

| Medida | Lectura |
|---|---|
| p95 de `/sync` < 300 ms | El mundo se sentirá fluido |
| p95 entre 300 y 800 ms | Jugable, con tirones al ver moverse a los demás |
| p95 > 800 ms | Cuello de botella: no seguir sumando carga |
| Tablero < 400 ms | El bloqueo de sesión está resuelto |
| Tablero > 1000 ms | La sesión sigue serializándose: avisar |

### Prueba complementaria, sin herramientas

Con el mundo abierto y sondeando, abre otra pestaña con el tablero del
estudiante y recárgala varias veces. Antes de esta corrección notarías
un retardo perceptible; ahora debería responder como siempre.

---

## 8. Si 25 jugadores no rinden

El orden de intervención, de menos a más invasivo:

1. **Bajar `world_sync_hz` a 3 o 2** desde `system_settings`. Sin tocar
   código. Se pierde suavidad, no funcionalidad.
2. **Subir el intervalo en reposo** de 700 ms a 1,5 s.
3. **Filtrar por cercanía**: enviar solo los jugadores a menos de 40
   metros. Con el campus actual apenas cambia; con un mapa mayor, mucho.
4. **`world_presence` con `ENGINE=MEMORY`**: las escrituras dejan de
   tocar disco. Se pierde al reiniciar MySQL, que para datos de presencia
   es justo lo que se quiere.
5. **Node.js + WebSocket**: la solución de fondo. El transporte ya está
   aislado en `net.js` precisamente para poder cambiarlo sin tocar el
   juego.

Los cuatro primeros son ajustes. El quinto es una decisión de
infraestructura que conviene tomar con datos, no por precaución.

---

## 9. Qué NO se tocó

- El motor académico: ni un archivo.
- El comportamiento de sesión del resto de EduJuego: `releaseLock()` es
  un método nuevo, opcional, usado solo en cuatro endpoints del mundo.
- Las reglas de seguridad: CSRF, autenticación y middlewares siguen
  ejecutándose antes, exactamente igual.

---

## 10. Siguiente paso

Ejecutar el benchmark con 25 clientes y compartir la salida. Con esos
números decido si conviene seguir con las fases B–E (NPCs, misiones,
integración con evaluaciones) sobre el transporte actual, o si toca
resolver antes el transporte.

Construir el sistema de misiones encima de una base que no aguanta el
aforo sería edificar sobre algo que después habría que rehacer.
