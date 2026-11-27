
CREATE DATABASE IF NOT EXISTS `acortador_urls`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `acortador_urls`;


CREATE TABLE IF NOT EXISTS `enlaces` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `url_original`   VARCHAR(2048) NOT NULL,              
    `codigo_corto`   VARCHAR(10)  NOT NULL,               
    `clics`          INT UNSIGNED NOT NULL DEFAULT 0,     
    `fecha_creacion` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_codigo_corto` (`codigo_corto`),        
    KEY `idx_fecha_creacion` (`fecha_creacion`)           
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


ALTER TABLE `enlaces` 
ADD COLUMN `fecha_expiracion` DATETIME NULL DEFAULT NULL AFTER `fecha_creacion`;

-- Tabla de usuarios para el Panel de Admin
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO `usuarios` (`usuario`, `password`) VALUES 
('admin', '$2y$10$wT0iR9z7uK1yQ2wE3rT4u.5y6I7o8P9a0S1d2F3g4H5j6K7l8M9nO');