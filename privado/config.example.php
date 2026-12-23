<?php
// Plantilla de configuración. Copiar como config.php y completar.
// config.php NUNCA se sube al repositorio (está en .gitignore).
return [
    'entorno'         => 'local',          // local o produccion
    'db_nombre'       => 'db_ctf_ipss',
    'db_usuario'      => 'ctf_web',
    'db_clave'        => 'CAMBIAR',
    'db_host'         => '127.0.0.1',      // en producción: socket Unix
    'hmac_secreto'    => 'CAMBIAR',        // clave para el HMAC de las banderas
    'url_base'        => 'http://ctf.localhost',
    'ruta_assets'     => __DIR__ . '/../desafios',  // carpeta del material (la aplicación actual no la lee)
    'mostrar_errores' => true,             // false en producción
];

