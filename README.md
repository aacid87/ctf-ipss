# Hacking Game IPSS — CTF educativo

Plataforma web tipo Capture the Flag (CTF) de nivel medio para practicar análisis de vulnerabilidades y ethical hacking en un entorno controlado. Es el proyecto de título de la carrera de Ingeniería en Ciberseguridad del Instituto Profesional San Sebastián (IPSS), Taller de Integración Profesional CB406ICIB.

Tecnologías: PHP 8.3 (PHP-FPM), MariaDB, Apache, HTML, CSS y JavaScript.

> **Aviso.** Este repositorio está destinado a docentes y evaluadores y se publica solo durante el periodo de evaluación. Contiene el material de los desafíos y los scripts que lo generan, con los que se pueden deducir las respuestas: quien quiera usar la plataforma para evaluar estudiantes debe cambiar antes el material y las banderas. Las banderas **no** están en claro en el repositorio: la base de datos guarda solo su HMAC y se cargan después de instalar (sección 8). Las soluciones docentes tampoco están aquí: se cargan desde el panel de administración.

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

En `mysql_secure_installation` las preguntas aparecen en este orden: primero si desea cambiar a autenticación `unix_socket` (responda **no**) y después la clave de root (defina una). Luego responda **sí** a eliminar usuarios anónimos, bloquear el acceso remoto de root, eliminar la base `test` y recargar privilegios.

## 4. Obtener el código

Mientras el repositorio es público, se clona sin cuenta ni contraseña:

```bash
sudo mkdir -p /var/www/ctf-ipss && sudo chown $USER:$USER /var/www/ctf-ipss
git clone https://github.com/aacid87/ctf-ipss.git /var/www/ctf-ipss
```

Si GitHub pide usuario y contraseña, el repositorio está privado. En ese caso use una llave de despliegue de solo lectura. En el servidor:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/ctf_deploy -N ""
cat ~/.ssh/ctf_deploy.pub
```

El dueño del repositorio agrega esa clave **pública** en *Settings > Deploy keys*, sin marcar *Allow write access*. Después:

```bash
GIT_SSH_COMMAND="ssh -i ~/.ssh/ctf_deploy -o IdentitiesOnly=yes" git clone git@github.com:aacid87/ctf-ipss.git /var/www/ctf-ipss
git -C /var/www/ctf-ipss config core.sshCommand "ssh -i ~/.ssh/ctf_deploy -o IdentitiesOnly=yes"
```

Cuando ya no se necesite, el dueño elimina la llave.

## 5. Base de datos

```bash
sudo mariadb -u root -p
```

```sql
CREATE DATABASE db_ctf_ipss CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ctf_web'@'localhost' IDENTIFIED BY 'REEMPLACE_ESTA_CLAVE';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_ctf_ipss.* TO 'ctf_web'@'localhost';
FLUSH PRIVILEGES;
```

**Antes de ejecutar el bloque anterior, reemplace `REEMPLACE_ESTA_CLAVE` por una clave larga y propia.** Si se ejecuta tal cual, el usuario `ctf_web` queda con una clave pública y conocida; en ese caso corríjala de inmediato con `ALTER USER 'ctf_web'@'localhost' IDENTIFIED BY '<su clave>';`. Anótela: es la que va en `db_clave` (sección 6).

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
| `url_base` | la URL pública con `https://` (la aplicación actual no la lee; las redirecciones son relativas) |
| `ruta_assets` | deje el valor de la plantilla (la aplicación actual no la lee; ver más abajo) |
| `mostrar_errores` | `false` |

**Guarde el `hmac_secreto`.** Sin él, las banderas guardadas no se pueden validar, ni siquiera con un respaldo de la base.

```bash
php -l /var/www/ctf-ipss/privado/config.php
sudo chown www-data:www-data /var/www/ctf-ipss/privado/config.php
sudo chmod 640 /var/www/ctf-ipss/privado/config.php
```

Material de los desafíos: la aplicación lo entrega desde `/var/www/ctf-ipss/desafios/D-0X/material`, que llega con el clonado. Esa carpeta está fuera de la raíz web (`public_html`), así que no se puede abrir directamente desde el navegador: solo se descarga con sesión iniciada, desde la página de cada desafío. No hay que copiarlo a otra carpeta.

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

Para dejarlas así sin editar a mano (una sola línea):

```bash
sudo sed -i -E 's/^;?\s*expose_php\s*=.*/expose_php = Off/; s/^;?\s*session\.cookie_secure\s*=.*/session.cookie_secure = 1/; s/^;?\s*session\.cookie_httponly\s*=.*/session.cookie_httponly = 1/; s/^;?\s*session\.cookie_samesite\s*=.*/session.cookie_samesite = Strict/' /etc/php/8.3/fpm/php.ini
```

Verifique que aparezcan exactamente esas cuatro líneas:

```bash
grep -nE '^(expose_php|session\.cookie_(secure|httponly|samesite)) *=' /etc/php/8.3/fpm/php.ini
```

```bash
sudo systemctl restart php8.3-fpm
```

### 7.2 Certificado TLS

Los comandos largos van en **una sola línea**: al pegar en la terminal, una continuación con `\` o un bloque de varias líneas puede cortarse. Si pasa, repita el comando completo.

Para pruebas sirve un certificado autofirmado (el navegador mostrará una advertencia). Para uso público use uno emitido por una autoridad reconocida, por ejemplo Let's Encrypt.

```bash
sudo mkdir -p /etc/ssl/ctf-ipss
sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 -keyout /etc/ssl/ctf-ipss/ctf-ipss.key -out /etc/ssl/ctf-ipss/ctf-ipss.crt -subj "/C=CL/ST=Region Metropolitana/L=Santiago/O=IPSS/CN=<nombre-del-servidor>"
sudo chmod 600 /etc/ssl/ctf-ipss/ctf-ipss.key
```

### 7.3 Sitios de Apache

Reemplace `<nombre-del-servidor>` por el nombre real en cada aparición antes de ejecutar los bloques.

`/etc/apache2/sites-available/ctf.conf` (solo redirige a HTTPS):

```bash
sudo tee /etc/apache2/sites-available/ctf.conf >/dev/null <<'EOF'
<VirtualHost *:80>
    ServerName <nombre-del-servidor>
    Redirect permanent / https://<nombre-del-servidor>/
</VirtualHost>
EOF
```

`/etc/apache2/sites-available/ctf-ssl.conf`:

```bash
sudo tee /etc/apache2/sites-available/ctf-ssl.conf >/dev/null <<'EOF'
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
EOF
```

Si el pegado del bloque se corta, cree cada archivo con `sudo nano <ruta>` y pegue solo el contenido entre las líneas `<<'EOF'` y `EOF`.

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

Para dejarlo así, agregue las cinco líneas al final del archivo (para estas tres directivas prevalece la última que aparece):

```bash
sudo tee -a /etc/apache2/conf-available/security.conf >/dev/null <<'EOF'
ServerTokens Prod
ServerSignature Off
TraceEnable Off
Header always set Content-Security-Policy "default-src 'self'; object-src 'none'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'"
Header always set X-Content-Type-Options "nosniff"
EOF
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
- `cargar_bandera.php` pide el código del desafío (por ejemplo `D-01`) y la bandera, que se escribe oculta. Repítalo para D-01 a D-08. Se guarda solo el HMAC. Las 8 banderas se entregan en el paquete privado del proyecto, fuera del repositorio.

## 9. Puesta en marcha

1. Inicie sesión como administrador.
2. En **Desafíos (admin)** publique los desafíos (nacen ocultos) y cargue la solución de cada uno. Las soluciones se entregan en el mismo paquete privado.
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

Integridad del material de los desafíos (cada desafío trae su `SHA256SUMS` junto a la carpeta `material/`):

```bash
cd /var/www/ctf-ipss
for d in desafios/D-0*; do echo "== $d"; (cd "$d/material" && sha256sum -c ../SHA256SUMS); done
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

Si cambió el material de los desafíos, el `git pull` lo actualiza en `desafios/`; compruébelo con el bucle de huellas de la sección 10.

## 12. Respaldos

```bash
mkdir -p ~/respaldos && chmod 700 ~/respaldos
sudo mariadb-dump -u root -p --single-transaction db_ctf_ipss > ~/respaldos/db_ctf_ipss_$(date +%F).sql
sudo tar czf ~/respaldos/archivos_$(date +%F).tar.gz /var/www/ctf-ipss/privado/config.php /etc/apache2/sites-available/ctf.conf /etc/apache2/sites-available/ctf-ssl.conf /etc/apache2/conf-available/security.conf /etc/php/8.3/fpm/php.ini
sudo chown $USER:$USER ~/respaldos/*.tar.gz && chmod 600 ~/respaldos/*
sha256sum ~/respaldos/*
```

El material de los desafíos no se respalda aquí porque está en el repositorio. Los respaldos contienen secretos (hashes de cuentas y `config.php`): no los suba al repositorio. Cópielos fuera del servidor y compare el `sha256sum` en origen y destino.

Para restaurar en una instancia nueva, siga las secciones 3 a 7, importe el `.sql` en lugar de los tres archivos de la sección 5 y restaure `config.php` desde el `.tar.gz` (conserva el mismo `hmac_secreto`). La clave del usuario `ctf_web` que cree en la base nueva (sección 5) debe coincidir con `db_clave` del `config.php` restaurado; si no coincide, ajuste `db_clave`.

## 13. Pruebas

El plan y los resultados de las pruebas están en `docs/plan_de_pruebas.md`.

## 14. Contribuir

Ver `CONTRIBUTING.md`. Nadie aprueba su propio PR, y no se versionan secretos, banderas ni soluciones.

## Equipo

- Ariel Araya Cid
- Daniel Sepúlveda Soler
- Katerin Torres Caico

Profesor guía: Emanuel Ypsent López Adaro.
