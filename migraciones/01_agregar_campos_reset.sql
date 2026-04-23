-- Agregar columnas para recuperación de contraseña
ALTER TABLE usuarios 
ADD COLUMN reset_token VARCHAR(255) NULL DEFAULT NULL,
ADD COLUMN reset_expires DATETIME NULL DEFAULT NULL;