-- Catálogo de desafíos CTF IPSS, versión 3.
-- Ejecutar una vez con las tablas desafios y pistas vacías.
SET NAMES utf8mb4;
START TRANSACTION;

-- D-01 · Login vulnerable
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-01', 'Login vulnerable', 'web', 1, 130, 70, 'El martes 13 de octubre, alguien entró al panel de administración de portal.andessur.test sin conocer ninguna contraseña. El jefe de TI, Matías Rojas, te entrega el fragmento del código de inicio de sesión y el registro de consultas que guarda el portal. Necesita saber qué cuenta suplantó el atacante y en qué minuto lo consiguió.', '¿Qué cuenta suplantó el atacante y en qué minuto lo logró? Formato: IPSS{cuenta-HHMM}.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-01'), 1, '"Mira qué le pasa a cada parámetro antes de entrar a la consulta. Uno de los dos no puede inyectarse."', 20),
  ((SELECT id FROM desafios WHERE codigo = 'D-01'), 2, '"Busca consultas con una comilla simple en el usuario y fíjate en cuáles devolvieron filas."', 50);

-- D-02 · Cookies sin protección
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-02', 'Cookies sin protección', 'web', 1, 130, 70, 'El miércoles 14 de octubre, el portal registró acciones de una cuenta del personal desde una IP que no pertenece a Andes Sur. Javiera Contreras, de soporte TI, te entrega varias respuestas HTTP del portal capturadas ese día y el registro de sesiones. Necesita saber de qué cuenta robó la sesión el atacante.', '¿De qué cuenta del personal robó la sesión el atacante? Formato: IPSS{cuenta}.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-02'), 1, '"No todas las cookies identifican una sesión. Fíjate en el nombre de cada una y piensa para qué sirve"', 20),
  ((SELECT id FROM desafios WHERE codigo = 'D-02'), 2, '"Busca en el registro un mismo valor de ANDES_SID que aparezca desde dos IP diferentes."', 50);

-- D-03 · Informe de la consultora
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-03', 'Informe de la consultora', 'vulnerabilidades', 1, 130, 70, 'Tras el incidente de seguridad ocurrido en octubre de 2026, Andes Sur Logística SpA contrató a la consultora Cordillera Seguridad Digital para realizar una evaluación de vulnerabilidades sobre sus servidores expuestos a Internet.

El 20 de octubre, la consultora entregó un informe preliminar con los hallazgos detectados durante el escaneo. Sin embargo, el informe contiene los vectores CVSS de las vulnerabilidades sin su correspondiente clasificación de severidad.

Como analista de ciberseguridad contratado por Andes Sur Logística, tu misión consiste en interpretar los resultados, identificar el hallazgo de severidad crítica y recomendar las medidas necesarias para corregirlo.', '¿Cuál es el identificador interno del único hallazgo cuya puntuación base CVSS v3.1 corresponde a una severidad crítica? Introduce tu respuesta utilizando el formato IPSS{h-xxx}.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-03'), 1, 'Utiliza la calculadora CVSS v3.1 de FIRST para convertir los vectores en puntuaciones numéricas. Recuerda que una vulnerabilidad crítica tiene una puntuación igual o superior a 9,0.', 20),
  ((SELECT id FROM desafios WHERE codigo = 'D-03'), 2, 'Revisa especialmente los hallazgos del servidor de desarrollo y presta atención a los vectores que presentan un impacto alto en la confidencialidad, integridad y disponibilidad.', 50);

-- D-04 · Boletas ajenas
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-04', 'Boletas ajenas', 'vulnerabilidades', 2, 200, 100, 'El 15 de octubre de 2026, el departamento de Tecnologías de la Información de Andes Sur Logística SpA recibió un reclamo de Ferretería El Roble, uno de sus clientes, debido a que el portal de descarga de boletas permitió visualizar un documento perteneciente a otra empresa.

Durante la investigación preliminar, el equipo de TI detectó actividad sospechosa registrada el día anterior desde la dirección IP 198.51.100.23, asociada a la cuenta de cliente cli-2093.

Como analista de ciberseguridad contratado para investigar el incidente, dispones del código fuente del módulo de descarga de boletas, el correo del cliente afectado, un registro de documentos comerciales y los registros de acceso al portal.

Tu misión consiste en identificar la falla de seguridad presente en el código, determinar qué documento corresponde al reclamo y analizar el posible alcance de la exposición de información. En tu análisis, prioriza el hallazgo con CVSS v3.1: indica el vector base y el puntaje, y justifica cada métrica con lo que observas en el código y en los registros.', '¿En qué línea está la condición SQL que permite consultar una boleta sin verificar su propietario y cuál es el código de verificación de la boleta del reclamo de Ferretería El Roble? Formato: IPSS{linea-codigo}.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-04'), 1, 'Comprueba si el identificador del cliente recuperado desde la sesión se utiliza posteriormente en la consulta SQL.', 30),
  ((SELECT id FROM desafios WHERE codigo = 'D-04'), 2, 'Revisa la cláusula WHERE de la consulta y compara la empresa, fecha y monto del reclamo con el registro de boletas.', 80);

-- D-05 · Mensaje de lince_gris
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-05', 'Mensaje de lince_gris', 'criptografia', 1, 130, 70, 'El jueves 15 de octubre de 2026, el equipo de TI de Andes Sur Logística SpA interceptó un correo electrónico enviado por el atacante que se hace llamar "lince_gris". El mensaje parece estar codificado y, junto a él, TI recuperó una nota del atacante sobre la clave que usó. Andes Sur almacena sus productos en sus bodegas de Talca y Curicó. Tu tarea es recuperar el contenido del correo y extraer la información que el atacante intentaba ocultar.', '¿Cuál es el mensaje que envió lince_gris después de decodificarlo completamente? Responde con la bandera que contiene, en el formato IPSS{...}.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-05'), 1, 'El mensaje está primero en Base64. Decodifícalo antes de aplicar César.', 20),
  ((SELECT id FROM desafios WHERE codigo = 'D-05'), 2, 'Si después del Base64 el texto sigue ilegible pero conserva espacios y llaves, cada letra está desplazada. Busca en el contexto cuántas bodegas tiene Andes Sur y mueve cada letra hacia atrás en el alfabeto.', 50);

-- D-06 · Contraseñas débiles
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-06', 'Contraseñas débiles', 'criptografia', 2, 200, 100, 'El martes 13 de octubre de 2026, el atacante explotó una inyección SQL en el portal de Andes Sur y extrajo la tabla de usuarios. Las contraseñas estaban almacenadas como hashes MD5 sin sal. Como analista, debes analizar la tabla y determinar qué cuentas son vulnerables.', '¿Cuál es la contraseña del usuario admin?', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-06'), 1, 'Busca hashes que se repitan. Eso indica que no hay sal.', 30),
  ((SELECT id FROM desafios WHERE codigo = 'D-06'), 2, 'Centra el análisis en la cuenta admin. Fíjate en qué cambia para una contraseña común cuando su hash se almacena sin sal.', 80);

-- D-07 · Huellas en el registro
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-07', 'Huellas en el registro', 'forense', 1, 130, 70, 'El lunes 12 de octubre de 2026, el equipo de TI de Andes Sur Logística SpA detectó actividad inusual en sus servidores públicos y extrajo el access.log de portal.andessur.test de ese día. Tu tarea es analizar el registro e identificar desde qué IP se hizo el escaneo.', '¿Cuál es la IP desde la que se realizó el escaneo el 12 de octubre? Formato: IPSS{ip}.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-07'), 1, 'Un escáner de directorios genera muchas respuestas 404 seguidas desde la misma IP, en pocos segundos. Un usuario normal casi nunca las genera.', 20),
  ((SELECT id FROM desafios WHERE codigo = 'D-07'), 2, 'Cuenta los 404 por IP: awk ''$9==404 {print $1}'' access.log | sort | uniq -c | sort -rn | head. Luego revisa a qué horas y a cuántas rutas distintas apuntan las IP con más 404.', 50);

-- D-08 · Documento filtrado
INSERT INTO desafios
  (codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis, enunciado, pregunta, publicado)
VALUES
  ('D-08', 'Documento filtrado', 'forense', 2, 200, 100, 'El viernes 16 de octubre de 2026, el departamento de Tecnologías de la Información de Andes Sur Logística SpA detectó la publicación no autorizada de un documento interno relacionado con las operaciones logísticas de la empresa.

El documento no contiene información visible que permita identificar directamente el equipo informático desde el cual fue generado.

Como parte de la investigación del incidente, el departamento de TI ha conservado una copia del archivo filtrado y ha proporcionado un inventario de los equipos corporativos, junto con un registro preliminar del incidente.

Como analista de ciberseguridad, tu misión consiste en examinar el documento, extraer la información no visible que pueda contener y correlacionarla con los registros internos para identificar su posible procedencia.

Finalmente, deberás explicar los riesgos asociados a la exposición de metadatos y proponer medidas para prevenir incidentes similares.', 'Mediante el análisis de los metadatos del documento filtrado y su correlación con el inventario de activos, identifica la cuenta de usuario, el identificador del equipo y la ubicación corporativa asociados a su posible procedencia.', 0);

INSERT INTO pistas (desafio_id, orden, texto, costo) VALUES
  ((SELECT id FROM desafios WHERE codigo = 'D-08'), 1, 'Un documento PDF puede almacenar información que no aparece en sus páginas. Utiliza ExifTool para examinar sus propiedades internas.', 30),
  ((SELECT id FROM desafios WHERE codigo = 'D-08'), 2, 'Examina los campos Author y Keywords. Relaciona sus valores con el inventario de equipos para determinar la ubicación correspondiente.', 80);

COMMIT;
