<?php
/**
 * =========================================================
 *  Redireccionador de URLs - FASE 2.1
 * =========================================================
 */

require_once __DIR__ . '/config/Database.php';

$codigo_corto = isset($_GET['c']) ? trim($_GET['c']) : '';

// Ahora permitimos guiones y guiones bajos por los alias personalizados
if (empty($codigo_corto) || !preg_match('/^[a-zA-Z0-9\-_]{3,20}$/', $codigo_corto)) {
    http_response_code(404);
    die('<h1>404 - Enlace inválido</h1>');
}

try {
    $pdo = Database::obtenerInstancia()->getConexion();

    // Buscamos el enlace y traemos también la fecha de expiración
    $stmt = $pdo->prepare("SELECT id, url_original, fecha_expiracion FROM enlaces WHERE codigo_corto = :codigo LIMIT 1");
    $stmt->execute([':codigo' => $codigo_corto]);
    $enlace = $stmt->fetch();

    if ($enlace) {
        // --- VALIDACIÓN DE EXPIRACIÓN ---
        if ($enlace['fecha_expiracion'] !== null) {
            $fecha_actual = date('Y-m-d H:i:s');
            if ($fecha_actual > $enlace['fecha_expiracion']) {
                // El enlace ha caducado
                http_response_code(410); // 410 Gone (Recurso ya no disponible)
                die('
                    <div style="text-align:center; margin-top:50px; font-family:sans-serif;">
                        <h1>⏳ Enlace expirado</h1>
                        <p>Este enlace acortado ha superado su fecha límite y ya no está disponible.</p>
                        <a href="' . BASE_URL . '">Volver al inicio</a>
                    </div>
                ');
            }
        }

        // Si está vigente, sumamos el clic y redirigimos
        $stmt_update = $pdo->prepare("UPDATE enlaces SET clics = clics + 1 WHERE id = :id");
        $stmt_update->execute([':id' => $enlace['id']]);

        header('Location: ' . $enlace['url_original'], true, 302);
        exit;
    } else {
        http_response_code(404);
        die('<h1>404 - Enlace no encontrado</h1><p>El código que buscas no existe.</p>');
    }

} catch (PDOException $e) {
    error_log('[REDIRECT] Error: ' . $e->getMessage());
    http_response_code(500);
    die('<h1>Error interno del servidor</h1>');
}