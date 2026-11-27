<?php
/**
 * =========================================================
 *  Archivo de configuración global.
 *  Aquí centralizamos credenciales, URL base y ajustes.
 * =========================================================
 */

// ---------------------------------------------------------
// 1. Zona horaria (ajústala a tu país)
// ---------------------------------------------------------
date_default_timezone_set('America/Mexico_City');

// ---------------------------------------------------------
// 2. Credenciales de la base de datos (XAMPP por defecto)
// ---------------------------------------------------------
define('DB_HOST',    'localhost');
define('DB_NAME',    'acortador_urls');
define('DB_USER',    'root');
define('DB_PASS',    '');           // En XAMPP por defecto está vacío
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------
// 3. URL base del proyecto
//    ⚠️ IMPORTANTE: cámbiala según dónde lo instales.
//    Ejemplos:
//      - http://localhost/acortador
//      - https://miweb.com
//    SIN barra final.
// ---------------------------------------------------------
define('BASE_URL', 'http://localhost:8080/acortador');


// ---------------------------------------------------------
// 4. Ajustes del acortador
// ---------------------------------------------------------
define('CODIGO_LONGITUD', 6);        // Longitud del código corto
define('MAX_INTENTOS_CODIGO', 10);   // Reintentos si el código colisiona
define('LIMITE_HISTORIAL', 10);      // Cuántos enlaces mostrar en la tabla

// ---------------------------------------------------------
// 5. Errores (en producción cámbialo a 0)
// ---------------------------------------------------------
ini_set('display_errors', 1);
error_reporting(E_ALL);