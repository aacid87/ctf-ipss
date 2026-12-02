SET NAMES utf8mb4;
-- Migra usuarios a registro solo con nickname (Q7). Ejecutar una vez, con usuarios vacía.
ALTER TABLE usuarios
  DROP COLUMN nombre,
  DROP COLUMN correo,
  ADD COLUMN nickname VARCHAR(20) NOT NULL AFTER id,
  ADD UNIQUE KEY nickname (nickname);
