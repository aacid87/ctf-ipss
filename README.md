# Hacking Game IPSS — CTF educativo

Plataforma web tipo Capture the Flag (CTF) de nivel medio para practicar análisis de vulnerabilidades y ethical hacking en un entorno controlado. Es el proyecto de título de la carrera de Ingeniería en Ciberseguridad del Instituto Profesional San Sebastián (IPSS), Taller de Integración Profesional CB406ICIB.

Tecnologías: PHP 8.3 (PHP-FPM), MariaDB, Apache, HTML, CSS y JavaScript.

> **Aviso.** Este repositorio contiene el material de los desafíos y los scripts que lo generan. Con ellos se pueden deducir las respuestas, por lo que debe mantenerse **privado** y compartirse solo con docentes y evaluadores. Las banderas **no** están en claro en el repositorio: la base de datos guarda solo su HMAC y se cargan después de instalar (sección 8). Las soluciones docentes tampoco están aquí: se cargan desde el panel de administración.

## 1. Qué hace la plataforma

- **Participantes:** resuelven 8 desafíos enviando una bandera, abren pistas con un costo en puntos, envían un análisis escrito de cada desafío resuelto y ven la clasificación.
- **Docentes:** ven los desafíos, las pistas y la solución de cada uno, evalúan los análisis con una rúbrica y descargan el reporte de clasificación en CSV.
- **Administradores:** aprueban solicitudes de registro, cambian roles y bloquean cuentas, publican u ocultan desafíos y cargan las soluciones.

Controles de seguridad incluidos: consultas preparadas, token CSRF en los formularios, banderas guardadas como HMAC-SHA256, límite de envíos de bandera, bloqueo del inicio de sesión tras 5 fallos en 10 minutos, auditoría de accesos denegados y de acciones de administración, cookies de sesión `Secure`, `HttpOnly` y `SameSite=Strict`, y cabeceras HTTP de seguridad.

## 2. Requisitos

Servidor probado: Ubuntu 24.04, 2 vCPU y 2 GiB de RAM (AWS EC2 t3.small), disco de 20 GiB.

| Componente | Versión probada |
|---|---|
| Apache | 2.4.58 |
| PHP-FPM | 8.3 (extensiones mysqli, pdo_mysql y mbstring) |
| MariaDB | 10.11 |

## 3. Instalar paquetes

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y apache2 php8.3-fpm php8.3-mysql php8.3-cli php8.3-common php8.3-mbstring mariadb-server mariadb-client git
sudo mysql_secure_installation
```

En `mysql_secure_installation`: defina una clave para root, responda **no** a cambiar a `unix_socket`, y **sí** a eliminar usuarios anónimos, bloquear el acceso remoto de root, eliminar la base `test` y recargar privilegios.

## 4. Obtener el código

El repositorio es privado: clone con una cuenta de GitHub que tenga acceso (colaborador).

```bash
sudo mkdir -p /var/www/ctf-ipss && sudo chown $USER:$USER /var/www/ctf-ipss
git clone https://github.com/aacid87/ctf-ipss.git /var/www/ctf-ipss
```

Al pedir credenciales, use su usuario de GitHub y un token de acceso personal, o clone por SSH si tiene una llave configurada.

## 5. Base de datos

```bash
sudo mariadb -u root -p
```

```sql
CREATE DATABASE db_ctf_ipss CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ctf_web'@'localhost' IDENTIFIED BY '<clave-propia-larga>';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_ctf_ipss.* TO 'ctf_web'@'localhost';
FLUSH PRIVILEGES;
```

Importe el esquema **como root y en este orden**:

```bash
sudo mariadb -u root -p db_ctf_ipss < /var/www/ctf-ipss/sql/instalacion.sql
sudo mariadb -u root -p db_ctf_ipss < /var/www/ctf-ipss/sql/configuracion_inicial.sql
sudo mariadb -u root -p db_ctf_ipss < /var/www/ctf-ipss/sql/datos_desafios.sql
```

Resultado esperado: 11 tablas, 8 desafíos (ocultos) y 5 parámetros de configuración. Los archivos `sql/migracion_*.sql` son **solo** para actualizar una instalación antigua (sección 11); no se ejecutan en una instalación nueva.

MariaDB debe escuchar solo en `127.0.0.1` (es el valor por defecto).

## 6. Configuración de la aplicación

```bash
cp /var/www/ctf-ipss/privado/config.example.php /var/www/ctf-ipss/privado/config.php
openssl rand -hex 32        # úselo como hmac_secreto
nano /var/www/ctf-ipss/privado/config.php
```

| Clave | Valor |
|---|---|
| `entorno` | `produccion` |
| `db_nombre` | `db_ctf_ipss` |
| `db_usuario` | `ctf_web` |
| `db_clave` | la clave del usuario `ctf_web` |
| `db_host` | `127.0.0.1` (conexión TCP; no use socket Unix) |
| `hmac_secreto` | la cadena generada con `openssl rand -hex 32` |
| `url_base` | la URL pública con `https://` |
| `ruta_assets` | `/srv/hg/assets` (texto simple, sin `__DIR__`) |
| `mostrar_errores` | `false` |

**Guarde el `hmac_secreto`.** Sin él, las banderas guardadas no se pueden validar, ni siquiera con un respaldo de la base.

```bash
php -l /var/www/ctf-ipss/privado/config.php
sudo chown www-data:www-data /var/www/ctf-ipss/privado/config.php
sudo chmod 640 /var/www/ctf-ipss/privado/config.php
```

Material de los desafíos, fuera de la raíz web:

```bash
sudo mkdir -p /srv/hg/assets
sudo cp -r /var/www/ctf-ipss/desafios/* /srv/hg/assets/
sudo chown -R www-data:www-data /srv/hg/assets
```

## 7. Apache, PHP-FPM y HTTPS

### 7.1 Módulos y PHP-FPM

```bash
sudo a2enmod proxy_fcgi setenvif ssl headers
sudo systemctl restart apache2
```

En `/etc/php/8.3/fpm/php.ini` deben quedar activas estas líneas:

```ini
expose_php = Off
session.cookie_secure = 1
session.cookie_httponly = 1
session.cookie_samesite = Strict
```

```bash
sudo systemctl restart php8.3-fpm
```

### 7.2 Certificado TLS

Para pruebas sirve un certificado autofirmado (el navegador mostrará una advertencia). Para uso público use uno emitido por una autoridad reconocida, por ejemplo Let's Encrypt.

```bash
sudo mkdir -p /etc/ssl/ctf-ipss
sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/ssl/ctf-ipss/ctf-ipss.key -out /etc/ssl/ctf-ipss/ctf-ipss.crt \
  -subj "/C=CL/ST=Region Metropolitana/L=Santiago/O=IPSS/CN=<nombre-del-servidor>"
sudo chmod 600 /etc/ssl/ctf-ipss/ctf-ipss.key
```

### 7.3 Sitios de Apache

`/etc/apache2/sites-available/ctf.conf` (solo redirige a HTTPS):

```apache
<VirtualHost *:80>
    ServerName <nombre-del-servidor>
    Redirect permanent / https://<nombre-del-servidor>/
</VirtualHost>
```

`/etc/apache2/sites-available/ctf-ssl.conf`:

```apache
<VirtualHost *:443>
    ServerName <nombre-del-servidor>
    DocumentRoot /var/www/ctf-ipss/public_html

    SSLEngine on
    SSLCertificateFile /etc/ssl/ctf-ipss/ctf-ipss.crt
    SSLCertificateKeyFile /etc/ssl/ctf-ipss/ctf-ipss.key

    <Directory /var/www/ctf-ipss/public_html>
        Options -Indexes
        AllowOverride None
        Require all granted
    </Directory>

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php8.3-fpm.sock|fcgi://localhost"
    </FilesMatch>

    Header always set Strict-Transport-Security "max-age=31536000"
</VirtualHost>
```

Use `*:80` y `*:443` y no `127.0.0.1`: un nombre que también resuelve por IPv6 falla con «wrong version number» si el sitio está ligado solo a IPv4.

### 7.4 Cabeceras de seguridad

Edite el archivo **existente** `/etc/apache2/conf-available/security.conf` (un archivo propio se carga antes y no tiene efecto). Debe quedar activo:

```apache
ServerTokens Prod
ServerSignature Off
TraceEnable Off
Header always set Content-Security-Policy "default-src 'self'; object-src 'none'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'"
Header always set X-Content-Type-Options "nosniff"
```

### 7.5 Activar

```bash
sudo a2ensite ctf ctf-ssl
sudo a2dissite 000-default
sudo apache2ctl configtest
sudo systemctl reload apache2
```

Para pruebas locales sin dominio, agregue el nombre del servidor al `/etc/hosts` del equipo desde el que prueba.

## 8. Primer administrador y banderas

Las herramientas de consola leen `config.php`, que solo es legible por `www-data`; se ejecutan así:

```bash
sudo -u www-data php /var/www/ctf-ipss/privado/cli/crear_admin.php
sudo -u www-data php /var/www/ctf-ipss/privado/cli/cargar_bandera.php
```

- `crear_admin.php` pide nickname y clave (mínimo 12 caracteres) por consola.
- `cargar_bandera.php` pide el código del desafío (por ejemplo `D-01`) y la bandera, que se escribe oculta. Repítalo para D-01 a D-08. Se guarda solo el HMAC. Las 8 banderas se entregan por canal aparte.

## 9. Puesta en marcha

1. Inicie sesión como administrador.
2. En **Desafíos (admin)** publique los desafíos (nacen ocultos) y cargue la solución de cada uno. Las soluciones se entregan por canal aparte.
3. Los participantes usan «Solicitar registro»; el administrador aprueba las solicitudes en **Solicitudes**. Para crear un docente, apruebe la cuenta y cambie su rol en **Usuarios**.
4. Cuando termine de inscribir cuentas, cierre el registro:

```bash
sudo mariadb -u root -p db_ctf_ipss -e "UPDATE configuracion SET valor = '0' WHERE clave = 'registro_abierto';"
```

Los parámetros `registro_desde` y `registro_hasta` (ventana de registro por fechas) vienen vacíos, sin restricción.

## 10. Verificación

```bash
curl -ILk https://<nombre-del-servidor>/                            # 200 y cabeceras de seguridad
curl -Ik  https://<nombre-del-servidor>/privado/config.example.php  # 404
curl -Ik  https://<nombre-del-servidor>/assets/img/                 # 403, sin listado
sudo ss -tlnp                                                       # 3306 solo en 127.0.0.1
```

Integridad del material de los desafíos (cada desafío trae su `SHA256SUMS`; la ubicación del archivo varía, por eso hay dos casos):

```bash
cd /var/www/ctf-ipss
for d in desafios/D-0*; do echo "== $d"; if [ -f "$d/SHA256SUMS" ]; then (cd "$d/material" && sha256sum -c ../SHA256SUMS); else (cd "$d/material" && sha256sum -c SHA256SUMS); fi; done
```

Todos los archivos deben salir `OK`.

## 11. Actualizar una instalación existente

```bash
cd /var/www/ctf-ipss
git fetch origin
git diff --stat HEAD origin/main -- sql privado/config.example.php
```

Si cambiaron archivos de `sql/` o `config.example.php`, aplique los cambios **antes** del `git pull`:

- Migraciones nuevas, por ejemplo la columna de soluciones, desde `origin/main`:

```bash
git show origin/main:sql/migracion_solucion.sql | sudo mariadb -u root -p db_ctf_ipss
```

- `configuracion_inicial.sql` **no** se vuelve a importar. Si agregó parámetros, insértelos a mano, por ejemplo:

```bash
sudo mariadb -u root -p db_ctf_ipss -e "INSERT IGNORE INTO configuracion (clave, valor) VALUES ('registro_desde', ''), ('registro_hasta', '');"
```

Después actualice y recargue:

```bash
git pull --ff-only
sudo systemctl reload php8.3-fpm
```

Si cambió el material de los desafíos, copie los archivos modificados a `/srv/hg/assets` y vuelva a dejar el dueño en `www-data` (sección 6).

## 12. Respaldos

```bash
mkdir -p ~/respaldos && chmod 700 ~/respaldos
sudo mariadb-dump -u root -p --single-transaction db_ctf_ipss > ~/respaldos/db_ctf_ipss_$(date +%F).sql
sudo tar czf ~/respaldos/archivos_$(date +%F).tar.gz /srv/hg/assets /var/www/ctf-ipss/privado/config.php \
  /etc/apache2/sites-available/ctf.conf /etc/apache2/sites-available/ctf-ssl.conf \
  /etc/apache2/conf-available/security.conf /etc/php/8.3/fpm/php.ini
sudo chown $USER:$USER ~/respaldos/*.tar.gz && chmod 600 ~/respaldos/*
sha256sum ~/respaldos/*
```

Los respaldos contienen secretos (hashes de cuentas y `config.php`): no los suba al repositorio. Cópielos fuera del servidor y compare el `sha256sum` en origen y destino.

Para restaurar en una instancia nueva, siga las secciones 3 a 7, importe el `.sql` en lugar de los tres archivos de la sección 5 y restaure `config.php` desde el `.tar.gz` (conserva el mismo `hmac_secreto`).

## 13. Pruebas

El plan y los resultados de las pruebas están en `docs/plan_de_pruebas.md`.

## 14. Contribuir

Ver `CONTRIBUTING.md`. Nadie aprueba su propio PR, y no se versionan secretos, banderas ni soluciones.

## Equipo

- Ariel Araya Cid
- Daniel Sepúlveda Soler
- Katerin Torres Caico

Profesor guía: Emanuel Ypsent López Adaro.
