SET NAMES utf8mb4;
-- RF-12: método de resolución de cada desafío, visible solo para docente y administrador.
-- Contiene el método, nunca la bandera. Ejecutar una vez sobre una base ya instalada.
ALTER TABLE desafios
  ADD COLUMN solucion TEXT NULL AFTER pregunta;
