# EduJuego

Plataforma web de evaluación gamificada para la Unidad Educativa Institucional "Ejemplo".
PHP 7.4 · MVC · PDO · MySQL/MariaDB · IIS sobre Windows Server 2012 R2.

Sin Composer, sin frameworks, sin funciones de PHP 8.x.

---

## 1. Requisitos

| Componente | Versión |
|---|---|
| Windows Server | 2012 R2 o superior |
| IIS | 8.5 o superior |
| PHP | 7.4.x (NTS, x64) vía FastCGI |
| Extensiones PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `json` |
| MySQL / MariaDB | MySQL 5.7+ o MariaDB 10.3+ |
| Módulo IIS | **URL Rewrite 2.1** (obligatorio) |

Verificar las extensiones con `php -m` desde la consola del servidor.

---

## 2. Base de datos

```sql
CREATE DATABASE edujuego CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'edujuego_app'@'localhost' IDENTIFIED BY 'una-clave-larga';
GRANT SELECT, INSERT, UPDATE, DELETE ON edujuego.* TO 'edujuego_app'@'localhost';
FLUSH PRIVILEGES;
```

El usuario de la aplicación **no necesita** `DROP`, `ALTER` ni `CREATE`: eso reduce el daño posible si alguna vez se filtra la credencial.

Cargar el esquema y los datos iniciales, en este orden:

```bat
mysql -u usuario_bd -p edujuego < database\schema.sql
mysql -u usuario_bd -p edujuego < database\seeds.sql
```

`seeds.sql` es opcional en producción: crea usuarios y contenido de prueba. En un despliegue real, cargar solo `schema.sql` y crear el administrador manualmente (ver sección 8).

---

## 3. Configuración de la aplicación

```bat
copy config\config.example.php config\config.php
```

Editar `config/config.php`:

- `db.host`, `db.database`, `db.username`, `db.password`
- `app.key` — cadena aleatoria larga y única de esta instalación
- `app.base_path` — vacío si el sitio apunta a `/public`; `'/edujuego'` si se publica como aplicación dentro de otro sitio
- `session.save_path` — carpeta propia para las sesiones (recomendado; ver 4.5)

`config/config.php` está fuera de la raíz web y además bloqueado por `hiddenSegments`. Nunca debe versionarse.

---

## 4. Configuración de IIS

### 4.1 PHP con FastCGI

1. Instalar PHP 7.4 NTS en `C:\PHP74`.
2. **Administrador de IIS → servidor → Asignaciones de controlador → Agregar asignación de módulo**:
   - Ruta de acceso: `*.php`
   - Módulo: `FastCgiModule`
   - Ejecutable: `C:\PHP74\php-cgi.exe`
   - Nombre: `PHP_via_FastCGI`
3. **Configuración de FastCGI** → editar la entrada de `php-cgi.exe`:
   - `Instance MaxRequests` = `10000`
   - Variables de entorno: `PHP_FCGI_MAX_REQUESTS` = `10000`
   - `Activity Timeout` = `300`, `Request Timeout` = `300`

### 4.2 Ajustes de `php.ini`

```ini
extension_dir = "C:\PHP74\ext"
extension=pdo_mysql
extension=mbstring
extension=fileinfo
extension=gd
extension=openssl

cgi.fix_pathinfo = 1
date.timezone = America/Guayaquil

; Producción: nunca mostrar errores al usuario
display_errors = Off
log_errors = On
error_log = "C:\inetpub\logs\php\php_errors.log"

; Subidas
upload_max_filesize = 8M
post_max_size = 10M
max_file_uploads = 20

; Sesiones
session.save_path = "C:\inetpub\sessions\edujuego"
session.gc_maxlifetime = 3600
session.cookie_httponly = 1
session.use_strict_mode = 1
```

### 4.3 Sitio web

Copiar el proyecto a `C:\inetpub\wwwroot\edujuego` y crear el sitio o la aplicación **apuntando a la carpeta `public`**:

```
Ruta de acceso física: C:\inetpub\wwwroot\edujuego\public
```

Esto deja `app/`, `config/`, `storage/`, `database/` y `routes/` fuera del alcance del servidor web. `public/web.config` ya trae la regla de URL Rewrite, los encabezados de seguridad y el filtrado de extensiones.

Si por alguna razón el sitio debe apuntar a la raíz del proyecto, el `web.config` de la raíz reenvía a `/public` y bloquea las carpetas internas — pero es la opción menos segura.

### 4.4 Permisos NTFS

El usuario del grupo de aplicaciones (normalmente `IIS AppPool\<NombreDelPool>`) necesita:

| Carpeta | Permisos |
|---|---|
| Todo el proyecto | Lectura y ejecución |
| `storage\logs` | Modificar (escritura) |
| `public\uploads` | Modificar (escritura) |
| `C:\inetpub\sessions\edujuego` | Modificar (escritura) |

```bat
icacls "C:\inetpub\wwwroot\edujuego\storage" /grant "IIS AppPool\EduJuego:(OI)(CI)M" /T
icacls "C:\inetpub\wwwroot\edujuego\public\uploads" /grant "IIS AppPool\EduJuego:(OI)(CI)M" /T
icacls "C:\inetpub\sessions\edujuego" /grant "IIS AppPool\EduJuego:(OI)(CI)M" /T
```

`public/uploads/web.config` elimina todos los controladores de esa carpeta: aunque alguien lograra subir un `.php`, IIS **no lo ejecutaría**.

### 4.5 HTTPS

La aplicación marca la cookie de sesión como `Secure` cuando detecta HTTPS. Instalar el certificado en el sitio y agregar una regla de redirección de HTTP a HTTPS. Sin HTTPS, las credenciales viajan en claro por la red institucional.

### 4.6 Recursos externos (CDN)

Bootstrap 5, Font Awesome, Chart.js y las tipografías se cargan desde CDN. Si el servidor no tiene salida a internet:

1. Descargar los archivos a `public/assets/vendor/`.
2. Reemplazar las URL en `app/views/layouts/app.php`, `blank.php` y `quiz.php` por `asset('assets/vendor/...')`.

`public/assets/css/edujuego.css` es propio y no depende del CDN.

---

## 5. Tarea programada (recomendada)

Los intentos abandonados se cierran solos cuando el estudiante vuelve a entrar, pero conviene cerrarlos también de forma automática. Crear una tarea del Programador de Windows que ejecute cada 10 minutos:

```bat
C:\PHP74\php.exe C:\inetpub\wwwroot\edujuego\database\cerrar-intentos.php
```

(Se puede crear ese script con una llamada a `QuizService::closeExpiredAttempts()`.)

---

## 6. Estructura del proyecto

```
edujuego/
├── app/
│   ├── controllers/       Admin/ Teacher/ Student/ + AuthController
│   ├── core/              Router, Database, Session, Security, View, Auth...
│   ├── helpers/           Funciones de vista
│   ├── middlewares/       Auth, Csrf, Admin, Teacher, Student, PasswordChange
│   ├── repositories/      Acceso a datos (todo el SQL vive aquí)
│   ├── services/          Reglas de negocio (Quiz, Points, Reward, Import...)
│   └── views/             layouts/ partials/ auth/ errors/ student/ teacher/ admin/
├── config/                config.php (privado), config.example.php
├── database/              schema.sql, seeds.sql
├── docs/                  ANALISIS_ARQUITECTONICO.md
├── public/                index.php, web.config, assets/, uploads/
├── routes/                web.php
└── storage/logs/          Registros diarios de la aplicación
```

Regla de capas: los controladores no escriben SQL, los repositorios no deciden reglas de negocio y las vistas no consultan la base de datos.

---

## 7. Credenciales de prueba (solo con `seeds.sql`)

| Rol | Usuario (cédula) | Contraseña |
|---|---|---|
| Administrador | `0000000000` | `Admin2026*` |
| Docente | `1312345678` | `Docente2026*` (pide cambio al ingresar) |
| Estudiante | `CAMBIAR_CLAVE` | `CAMBIAR_CLAVE` |
| Estudiante | `1305554443` | `1305554443` |
| Estudiante | `1301112223` | `1301112223` |
| Estudiante | `1304445556` | `1304445556` |

**Cambiar estas contraseñas antes de exponer el sistema a la red.**

---

## 8. Crear el administrador en producción

```php
<?php
// Ejecutar una sola vez desde consola y luego borrar el archivo.
echo password_hash('LaClaveQueElijas', PASSWORD_BCRYPT);
```

```sql
INSERT INTO users (cedula, password_hash, role_id, first_name, last_name, status, must_change_password)
VALUES ('1300000000', '<hash generado>', 1, 'Nombre', 'Apellido', 'activo', 1);
```

---

## 9. Primeros pasos en el sistema

1. **Configuración** → nombre de la institución, logo, favicon y colores.
2. **Años y periodos** → crear el año lectivo, marcarlo vigente y crear los periodos (quimestres, trimestres o los que use la institución).
3. **Cursos** → cursos y paralelos del año.
4. **Materias** → catálogo institucional.
5. **Docentes** → registrar al personal.
6. **Distributivo** → curso + materia + docente + periodo. **Este paso es obligatorio**: sin distributivo el docente no ve nada.
7. **Estudiantes** → uno por uno o por importación CSV (previsualización → confirmación).
8. El docente crea su **cartilla**, carga preguntas en el **banco**, crea **niveles**, les asigna preguntas y publica.

---

## 10. Pruebas mínimas antes de liberar

**Funcionales**

- Ingreso con los tres roles; cada uno cae en su propio tablero.
- Docente nuevo: se le obliga a cambiar la contraseña antes de continuar.
- Nivel con desbloqueo secuencial: el nivel 2 permanece bloqueado hasta aprobar el 1.
- Temporizador: iniciar un nivel, esperar a que expire y comprobar que el sistema lo cierra y califica solo.
- Intentos limitados: al agotar los intentos, el botón de inicio deja de estar disponible.
- Canje en la tienda: el saldo baja, el stock baja y el movimiento aparece en el historial.
- Cancelar un canje desde administración: devuelve puntos y repone stock.
- Importación CSV: subir un archivo con filas inválidas, verificar que ninguna se guarda y descargar el reporte de errores.
- Exportar calificaciones a CSV y abrir el archivo en Excel con tildes correctas.

**Seguridad**

- Copiar una URL de `/admin` y abrirla con sesión de estudiante → 403.
- Cambiar el `id` en `/estudiante/resultado/{id}` por el de otro estudiante → 403.
- Enviar un formulario sin el campo `_token` → rechazado.
- Escribir `<script>alert(1)</script>` en el nombre de un nivel → se muestra como texto, no se ejecuta.
- Probar `' OR 1=1 --` en el campo de cédula del login → falla como credencial inválida.
- Fallar el ingreso más veces del límite configurado → cuenta bloqueada temporalmente.
- Subir un `.php` renombrado a `.jpg` en una imagen → rechazado por verificación de tipo real.
- Solicitar directamente `/config/config.php` o `/storage/logs/` → 404 o 403.
- Dejar la sesión inactiva más del tiempo configurado → expira y pide reingresar.

---

## 11. Solución de problemas

| Síntoma | Causa habitual |
|---|---|
| Error 404 en todas las rutas menos la raíz | Falta el módulo URL Rewrite o el sitio no apunta a `/public` |
| Página en blanco | Revisar `storage/logs/` y el `error_log` de PHP |
| "Falta el archivo config/config.php" | No se copió `config.example.php` |
| Las imágenes subidas no se guardan | Permisos NTFS en `public\uploads` |
| La sesión se pierde a cada rato | `session.save_path` inexistente o sin permisos de escritura |
| Tildes mal en el CSV | Abrir con "Datos → Desde texto" en Excel y elegir UTF-8 (el archivo ya lleva BOM) |

Para depurar en un entorno de pruebas: definir la variable de entorno `EDUJUEGO_DEBUG=1` en el grupo de aplicaciones. **Nunca en producción.**
