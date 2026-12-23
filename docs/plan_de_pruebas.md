# Plan de pruebas — Hacking Game IPSS

## 1. Objetivo

Verificar que la plataforma Hacking Game IPSS cumple sus requisitos funcionales y que sus controles de seguridad operan correctamente, antes del piloto con estudiantes. El piloto finalmente no se realizó.

## 2. Alcance

**Se prueba:**

- La plataforma en los entornos de desarrollo del equipo (`ctf.localhost`) y en la instancia EC2 del proyecto.
- Las funciones y controles definidos en el Anexo A-03 del informe de avance (P-01 a P-09).
- La configuración segura de los entornos (PS-01 en adelante).
- El validador de banderas, con los casos de la matriz confidencial (sección 6).

**No se prueba:**

- Sistemas reales, servicios de terceros ni infraestructura de AWS fuera de la instancia propia.
- Ataques de denegación de servicio. La prueba de carga P-08 se ejecuta solo contra la instancia propia, desde un equipo autorizado y con autorización del profesor guía.

Todas las pruebas usan datos ficticios (dominios `.test` y direcciones IP de documentación).

## 3. Entornos

| Entorno | Sistema | Servidor web | PHP | Base de datos |
| --- | --- | --- | --- | --- |
| Desarrollo 1 | Kali Linux | Apache 2.4 | 8.4 | MariaDB 11.8 |
| Desarrollo 2 y 3 | Windows con XAMPP | Apache 2.4 | 8.2 | MariaDB 10.4 |
| Producción | AWS EC2 t3.small, Ubuntu 24.04 | Apache 2.4 | 8.3-FPM | MariaDB 10.11 |

## 4. Pruebas funcionales y de validación técnica (P-01 a P-09)

Cada prueba define su resultado esperado antes de ejecutarse. *Resultado obtenido*, *Estado* y *Evidencia* se completan al ejecutarla.

### P-01 Validación de banderas

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que solo la bandera correcta suma puntaje y que los intentos quedan registrados |
| Entorno | Local (S8) y EC2 (S9) |
| Requisito previo | Un desafío publicado y una cuenta de participante aprobada |
| Pasos | 1. Iniciar sesión como participante. 2. Enviar la bandera correcta. 3. Enviar la respuesta incorrecta conocida. 4. Enviar la bandera correcta con espacios al inicio y al final, y escrita en minúsculas. 5. Enviar respuestas incorrectas hasta superar el límite de intentos |
| Resultado esperado | Solo la bandera correcta suma puntaje, una sola vez; todos los intentos quedan registrados; las variaciones de formato se tratan según la regla definida; al superar el límite se bloquea temporalmente el envío |
| Resultado obtenido | Solo la bandera correcta suma, una sola vez; 16 de 16 casos del validador conformes; límite de 5 envíos en 10 minutos; un desafío resuelto ya no acepta reenvíos |
| Estado | Aprobada |
| Evidencia | E098–E100, E124–E134; capturas de la instalación independiente |

### P-02 Control de acceso por rol

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que los permisos se aplican en el servidor y no solo en la interfaz |
| Entorno | Local (S8) y EC2 (S9) |
| Requisito previo | Cuentas de participante, docente y administrador |
| Pasos | 1. Iniciar sesión como participante. 2. Intentar ver la solución docente de un desafío. 3. Intentar exportar reportes. 4. Intentar gestionar usuarios. 5. Repetir los pasos 2 a 4 escribiendo la URL directamente en el navegador |
| Resultado esperado | Acceso denegado en el servidor en todos los casos; cada intento queda registrado en la bitácora de eventos |
| Resultado obtenido | Acceso denegado en el servidor para los tres roles según sus permisos, con el intento registrado en `eventos` |
| Estado | Aprobada |
| Evidencia | E213–E217, E227 |

### P-03 Carga de evidencias

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que solo se aceptan archivos permitidos y que nadie accede a evidencias ajenas |
| Entorno | Local (S8) y EC2 (S9) |
| Requisito previo | Dos cuentas de participante aprobadas |
| Pasos | 1. Subir un archivo de tipo y tamaño permitidos. 2. Subir un tipo no permitido. 3. Subir un archivo que supere el tamaño máximo. 4. Con la segunda cuenta, intentar abrir la evidencia de la primera |
| Resultado esperado | Solo se aceptan los tipos y tamaños permitidos; los archivos se guardan fuera de la carpeta pública; ningún participante accede a evidencias ajenas |
| Resultado obtenido | Adaptada: el análisis se entrega como texto, sin archivos. Longitud validada en el servidor, HTML mostrado como texto, sin acceso a análisis ajenos y solo para desafíos resueltos. Seis casos por petición directa conformes |
| Estado | Aprobada (adaptada a texto) |
| Evidencia | E107–E112, E224; capturas de la instalación independiente |

### P-04 Inyección, XSS y CSRF

| Campo | Contenido |
| --- | --- |
| Objetivo | Verificar la plataforma propia contra inyección, XSS y CSRF según OWASP WSTG |
| Entorno | EC2 (S9) |
| Requisito previo | Plataforma desplegada; autorización del profesor guía |
| Pasos | 1. Escanear la plataforma propia con OWASP ZAP. 2. Revisar manualmente los formularios. 3. Verificar que PHP y MariaDB no exponen puertos de red |
| Resultado esperado | Sin hallazgos críticos ni altos abiertos; PHP y MariaDB sin puertos de red expuestos |
| Resultado obtenido | OWASP ZAP sin alertas altas ni medias; PHP y MariaDB sin puertos de red expuestos. El límite de inicio de sesión detectado como faltante se corrigió. Limitación: en la ronda sobre las pantallas nuevas no se comprobó que el escaneo activo usara la sesión de cada rol |
| Estado | Aprobada con limitación |
| Evidencia | E087–E097, E103, E222, E223; capturas de la instalación independiente |

### P-05 TLS, cookies y cabeceras

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que la comunicación va cifrada y que las cookies y cabeceras están protegidas |
| Entorno | EC2 (S9) |
| Requisito previo | Acceso definido por el profesor guía (HTTPS con certificado válido o túnel SSH) |
| Pasos | 1. Intentar acceder por HTTP sin cifrar. 2. Revisar las cookies de sesión en el navegador. 3. Revisar las cabeceras de respuesta |
| Resultado esperado | Sin HTTP en claro para los usuarios; cookies con Secure, HttpOnly y SameSite; cabeceras de seguridad presentes |
| Resultado obtenido | HTTP redirige a HTTPS; cookies `Secure`, `HttpOnly` y `SameSite=Strict`; cabeceras presentes. Certificado autofirmado |
| Estado | Aprobada |
| Evidencia | E083; capturas de la instalación independiente |

### P-06 Respaldo y restauración

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que la plataforma se puede recuperar desde un respaldo |
| Entorno | EC2 (S9–S10) |
| Requisito previo | Respaldo de la base de datos y de los archivos guardado fuera de la instancia |
| Pasos | 1. Respaldar la base de datos y los archivos. 2. Restaurarlos en una instancia limpia. 3. Verificar usuarios, desafíos y puntajes |
| Resultado esperado | La plataforma vuelve al estado documentado del respaldo |
| Resultado obtenido | Respaldo restaurado en una instancia limpia, con datos íntegros y la plataforma funcionando (17/12/2026) |
| Estado | Aprobada |
| Evidencia | E118–E121, E135, E237–E240 |

### P-07 Revisión del Security Group y de accesos

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que solo están abiertos los puertos necesarios |
| Entorno | EC2 (S9) |
| Requisito previo | Instancia en ejecución |
| Pasos | 1. Revisar las reglas de entrada en la consola de AWS. 2. Escanear los puertos de la instancia propia desde la IP autorizada |
| Resultado esperado | Puerto 22 solo desde la IP /32 autorizada; 80 cerrado fuera de la emisión del certificado; 3306 sin regla; ninguna regla con origen 0.0.0.0/0 salvo 443 justificado; el escaneo confirma lo mismo |
| Resultado obtenido | Una sola regla de entrada (22/TCP desde una IP /32); servicios internos sin exposición |
| Estado | Aprobada |
| Evidencia | E057, E058, E082; capturas de la instalación independiente |

### P-08 Carga con JMeter

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que la t3.small soporta el mínimo de 50 conexiones simultáneas |
| Entorno | EC2 (S9–S10) |
| Requisito previo | Autorización del profesor guía; Apache JMeter 5.6 o superior en un equipo autorizado |
| Pasos | 1. Configurar 50 usuarios virtuales simultáneos durante 10 minutos que naveguen, descarguen material y envíen banderas. 2. Ejecutar contra la instancia propia. 3. Medir CPU, memoria y tiempos de respuesta |
| Resultado esperado | Tasa de error menor al 1 %, percentil 95 menor a 2 segundos y CPU bajo el 80 % |
| Resultado obtenido | No se ejecutó por falta de autorización. No se afirma capacidad para 50 usuarios simultáneos |
| Estado | No ejecutada |
| Evidencia | — |

### P-09 Registro con ventana, CAPTCHA y aprobación

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que solo se registran cuentas en la ventana habilitada, con CAPTCHA válido y aprobación del administrador |
| Entorno | Local (S8) y EC2 (S9) |
| Requisito previo | Configuración de la ventana de registro; claves de reCAPTCHA |
| Pasos | 1. Solicitar registro con la ventana cerrada. 2. Solicitar con la ventana abierta y sin CAPTCHA válido. 3. Solicitar con la ventana abierta y CAPTCHA válido. 4. Iniciar sesión con la cuenta todavía no aprobada. 5. Aprobarla como administrador e iniciar sesión de nuevo |
| Resultado esperado | Rechazo en los pasos 1 y 2; en el paso 3 la solicitud queda pendiente; en el paso 4 no hay acceso; en el paso 5 sí hay acceso |
| Resultado obtenido | Ventana de registro, solicitud pendiente y aprobación conformes. El CAPTCHA se descartó el 15/12/2026: cada cuenta la aprueba un administrador |
| Estado | Aprobada sin CAPTCHA |
| Evidencia | E084, E085, E104–E106, E117, E232, E233 |

## 5. Pruebas de seguridad del entorno (PS)

Se ejecutan en cada entorno de desarrollo (Kali y XAMPP). Los comandos funcionan en la terminal de Kali y en Git Bash.

### PS-01 Archivo de configuración excluido del repositorio

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que las credenciales locales nunca se suben a GitHub |
| Requisito previo | `privado/config.php` creado a partir de `config.example.php` |
| Pasos | En la carpeta del proyecto, ejecutar `git status` |
| Resultado esperado | "nothing to commit, working tree clean"; `privado/config.php` no aparece |
| Resultado obtenido | `config.php` no aparece en `git status` en Kali ni en XAMPP |
| Estado | Aprobada |
| Evidencia | E018 y capturas del equipo |

### PS-02 Carpeta privada inaccesible desde el navegador

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que el servidor solo publica `public_html` |
| Requisito previo | Sitio `ctf.localhost` configurado |
| Pasos | Ejecutar `curl -I http://ctf.localhost/privado/config.example.php` |
| Resultado esperado | `HTTP/1.1 404 Not Found` |
| Resultado obtenido | 404 Not Found en Kali y en XAMPP |
| Estado | Aprobada |
| Evidencia | E030 y capturas del equipo |

### PS-03 Versión del servidor oculta

| Campo | Contenido |
| --- | --- |
| Objetivo | Evitar que un atacante conozca la versión exacta de Apache |
| Requisito previo | `ServerTokens Prod` y `ServerSignature Off` configurados |
| Pasos | Ejecutar `curl -I http://ctf.localhost/` |
| Resultado esperado | Cabecera `Server: Apache`, sin número de versión; cabeceras `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy` presentes |
| Resultado obtenido | `Server: Apache` sin versión y cabeceras presentes, en Kali y en XAMPP |
| Estado | Aprobada |
| Evidencia | E031 y capturas del equipo |

### PS-04 Mínimo privilegio del usuario de base de datos

| Campo | Contenido |
| --- | --- |
| Objetivo | Comprobar que la cuenta ctf_web solo puede operar sobre registros, no sobre la estructura |
| Requisito previo | Base de datos instalada; usuario ctf_web creado |
| Pasos | Conectarse como ctf_web y ejecutar: 1. INSERT INTO configuracion (clave, valor) VALUES ('prueba_ps04', 'temporal'); 2. DELETE FROM configuracion WHERE clave = 'prueba_ps04'; 3. CREATE TABLE prueba_ps04 (id INT); 4. DROP TABLE prueba_ps04; |
| Resultado esperado | Las dos primeras consultas responden Query OK; las dos últimas responden ERROR 1142 (command denied) |
| Resultado obtenido | Ejecutada el 29/11/2026 en los tres entornos: Ariel (Kali), Katerin (XAMPP) y Daniel (XAMPP). En los tres, INSERT y DELETE se ejecutaron y CREATE y DROP fueron denegados con ERROR 1142 |
| Estado | Aprobada |
| Evidencia | Una captura de la sesión como ctf_web por integrante, guardada en la carpeta de evidencias del equipo |

## 6. Validación de banderas

Los 16 casos del validador (V-01.1 a V-08.2), uno correcto y uno incorrecto conocido por desafío, se mantienen en la matriz confidencial del equipo en OneDrive. No se incluyen en este repositorio porque contienen banderas. El resultado de su ejecución se resume en P-01.

## 7. Criterios de aceptación

La etapa de pruebas se da por aprobada cuando:

- todas las pruebas P y PS están en estado *Aprobada*;
- los 16 casos del validador obtienen el resultado esperado;
- no quedan hallazgos críticos ni altos abiertos.

Si una prueba falla, se registra como *Fallida*, se corrige el problema y se vuelve a ejecutar, registrando la nueva fecha.

## 8. Registro de la ejecución

Al ejecutar una prueba se completan *Resultado obtenido*, *Estado* (Aprobada o Fallida) y *Evidencia* (nombre de la captura o del informe). Las evidencias no deben mostrar contraseñas, claves, secretos ni banderas.

### Semana 10 (EC2, us-east-1)

Entorno: EC2 t3.small, Ubuntu 24.04 LTS, Apache 2.4.58, PHP 8.3.6-FPM, MariaDB 10.11.14; acceso por túnel SSH (https://localhost:8443). Cuentas sintéticas. Ejecutó: Ariel Araya. Fechas: 11 y 12/12/2026.

| Prueba | Resultado | Detalle | Evidencia |
|---|---|---|---|
| P-01 Banderas | Parcial | Correcta, incorrecta, formato y límite 5/10 min conformes. Matriz de validadores: 16/16 conformes (8 aceptadas, 8 rechazadas) con cuenta nueva; material de los 8 desafíos descargado; registro en `envios` confirmado (2 envíos y 1 correcta por desafío). Falla: un desafío ya resuelto acepta reenvíos. «Suma una sola vez»: no probado (puntaje pendiente) | E098–E100, E124–E134 |
| P-02 Control por rol | Parcial | 403 para participante y docente. Falla: denegaciones sin registro en `eventos`. El docente no tiene pistas ni panel (difiere de la matriz del EA1) | E101–E102, E113–E116 |
| P-03 Evidencias (adaptada a texto) | Cumple | Longitud validada en el servidor, `<script>` escapado, aislamiento entre usuarios. Observación: se acepta análisis sin el desafío resuelto | E107–E112 |
| P-04 Inyección, XSS, CSRF | Cumple | OWASP ZAP 2.17.1, 4 rondas; final con 2 alertas informativas. Hallazgo manual: login sin límite de intentos (media) | E087–E097, E103 |
| P-05 TLS, cabeceras, cookies | Cumple (túnel) | 301 a HTTPS, HSTS, CSP, nosniff; cookies Secure, HttpOnly, SameSite=Strict; certificado autofirmado | E083 |
| P-06 Respaldo y restauración | Parcial | Restauración en base de prueba con conteos idénticos; respaldos del 11 y 12/12 con SHA-256 coincidente en origen y destino (dump con 11 tablas). Pendiente: restaurar en instancia limpia | E118–E121, E135 |
| P-07 Security Group | Cumple | Una regla 22/TCP /32; `ss -tlnp` confirma los servicios internos | E057, E058, E082 |
| P-08 Carga (JMeter) | No probada | Requiere autorización del profesor guía | — |
| P-09 Registro y aprobación | Parcial | Cuenta pendiente rechazada con mensaje genérico; ventana cerrada rechazada; ventana abierta y cerrada desde `configuracion` sin incidentes. CAPTCHA no probado (sin claves) | E084, E085, E104–E106, E117 |

Hallazgos abiertos al 12/12, corregidos después (ver el cierre): login sin límite de intentos; denegaciones sin registro en `eventos`; reenvíos duplicados en desafíos resueltos; análisis aceptado sin desafío resuelto.

### Cierre (14 al 22/12/2026)

Los hallazgos del 12/12 se corrigieron mediante Pull Request revisados: límite de intentos de inicio de sesión y registro de accesos denegados (#27), sin reenvíos en desafíos resueltos y análisis solo con el desafío resuelto (#28), y un registro rechazado ya no se puede desbloquear (#35). El 17/12 se probó el README en una instancia limpia. Entre el 21 y el 22/12 una integrante que no lo redactó instaló la plataforma por su cuenta siguiéndolo y repitió pruebas en ella.

El estado final de cada prueba está en las tablas de las secciones 4 y 5. Quedan como límites declarados: P-08 no ejecutada, por lo que no se cumple por completo el primer criterio de la sección 7; P-04 con la limitación indicada, y el certificado autofirmado.
