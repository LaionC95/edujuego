# Parche 1.0.1 — prefijo de URL (base_path)

## Que corrige

- La aplicacion deduce sola el prefijo bajo el que esta publicada cuando
  `app.base_path` esta vacio. Ya no importa si se monta en la raiz del
  sitio, como aplicacion de IIS (`/edujuego`) o como subcarpeta
  (`/edujuego/public`).
- `Request::path()` y el helper `url()` usan ahora el mismo prefijo
  resuelto, que era la causa del 404 y de las rutas de assets a medias.
- El `web.config` de la raiz del proyecto ahora **redirige** `/edujuego`
  hacia `/edujuego/public/` en lugar de reescribir. La reescritura hacia
  `public/` dejaba la URL en `/edujuego` mientras la aplicacion esperaba
  `/edujuego/public`, y de ahi venia el 404.

## Archivos a reemplazar

| Origen del parche | Destino |
|---|---|
| `app/core/Config.php` | `app/core/Config.php` |
| `app/core/Request.php` | `app/core/Request.php` |
| `app/helpers/functions.php` | `app/helpers/functions.php` |
| `web.config` | `web.config` (raiz del proyecto, NO el de `public`) |

No toca la base de datos ni ningun otro archivo.

## Configuracion segun el escenario

**A. Aplicacion de IIS apuntando a `public` (recomendado)**

```php
'base_path' => '/edujuego',
```

O directamente `'base_path' => ''` y dejar que se autodetecte.

**B. Carpeta dentro de wwwroot, sin aplicacion de IIS**

```php
'base_path' => '/edujuego/public',
```

O tambien `''` para autodeteccion. La URL de trabajo sera
`https://app.ejemplo.edu.ec/edujuego/public/` y `/edujuego`
redirigira hacia alla.

## Despues de aplicarlo

1. Borrar la cache del navegador (Ctrl+F5): los assets llevan `?v=` de
   version y el navegador pudo haber cacheado un 404.
2. Comprobar en F12 -> Red que `edujuego.css` responde 200.
