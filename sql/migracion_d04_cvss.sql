SET NAMES utf8mb4;
-- Catálogo D-04: agrega la instrucción de priorizar el hallazgo con CVSS v3.1 (CE3).
-- No toca banderas ni material. Ejecutar sobre una base ya instalada; es repetible (no duplica la frase).
UPDATE desafios
   SET enunciado = REPLACE(enunciado,
       'analizar el posible alcance de la exposición de información.',
       'analizar el posible alcance de la exposición de información. En tu análisis, prioriza el hallazgo con CVSS v3.1: indica el vector base y el puntaje, y justifica cada métrica con lo que observas en el código y en los registros.')
 WHERE codigo = 'D-04'
   AND enunciado NOT LIKE '%CVSS%';