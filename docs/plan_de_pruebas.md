# Plan de pruebas – Hacking Game IPSS

## 1. Objetivo
Verificar el correcto funcionamiento de la plataforma CTF y de los validadores de banderas de cada desafío.

## 2. Alcance
- Pruebas de la plataforma (P-01 a P-09)
- Casos positivos y negativos de los validadores de banderas (16 casos)

## 3. Pruebas de la plataforma

| ID | Descripción | Precondición | Pasos | Resultado esperado |
|----|-------------|--------------|-------|--------------------|
| P-01 | Acceso a la página principal | Servidor local activo | Abrir http://ctf.localhost | Se muestra la página de inicio |
| P-02 | Separación público/privado | — | Solicitar /privado/ | 404 Not Found |
| P-03 | Cabecera Server | — | Revisar cabeceras HTTP | No muestra versión de Apache |

## 4. Casos de validadores de banderas
Se completarán cuando las fichas de los desafíos estén corregidas.

## 5. Estado
Borrador inicial – 26 de noviembre de 2026