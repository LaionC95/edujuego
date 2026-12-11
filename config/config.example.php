<?php
/**
 * EduJuego - Configuracion.
 * Copiar como config.php y ajustar los valores del servidor.
 * ESTE ARCHIVO NO DEBE SER ACCESIBLE DESDE LA WEB (esta fuera de /public).
 */
return array(

    'app' => array(
        'name'      => 'EduJuego',
        'version'   => '1.0.0',
        // Subdirectorio donde se publica la app. Vacio si el sitio IIS
        // apunta directamente a /public. Ejemplo: '/edujuego'.
        'base_path' => '',
        'timezone'  => 'America/Guayaquil',
        // Clave unica del sitio. Cambiala en la instalacion.
        'key'       => 'CAMBIAR-ESTA-CLAVE-POR-UNA-ALEATORIA-LARGA',
    ),

    'db' => array(
        'host'     => '127.0.0.1',
        'port'     => '3306',
        'database' => 'edujuego',
        'username' => 'edujuego_app',
        'password' => 'CAMBIAR',
        'charset'  => 'utf8mb4',
    ),

    'session' => array(
        'name'             => 'EDUJUEGOSESSID',
        'lifetime_minutes' => 45,
        // Carpeta propia de sesiones en IIS (debe existir y ser escribible
        // por el usuario del pool de aplicaciones).
        'save_path'        => null,
    ),

    'uploads' => array(
        'max_mb' => 3,
    ),
);
