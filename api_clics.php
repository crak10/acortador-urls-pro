<?php
/**
 * =========================================================
 *  API para obtener los clics actualizados en tiempo real
 * =========================================================
 */

require_once __DIR__ . '/config/Database.php';

// Le decimos al navegador que la respuesta será un JSON
header('Content-Type: application/json');

try {
    $pdo = Database::obtenerInstancia()->getConexion();
    $stmt = $pdo->prepare("SELECT codigo_corto, clics FROM enlaces ORDER BY fecha_creacion DESC LIMIT :limite");
    $stmt->bindValue(':limite', LIMITE_HISTORIAL, PDO::PARAM_INT);
    $stmt->execute();
    $enlaces = $stmt->fetchAll();

    // Formateamos la respuesta para que sea fácil de leer en JavaScript
    // Ejemplo: {"abc12": 5, "def34": 10}
    $resultado = [];
    foreach ($enlaces as $enlace) {
        $resultado[$enlace['codigo_corto']] = $enlace['clics'];
    }

    echo json_encode(['status' => 'success', 'clics' => $resultado]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Error de base de datos']);
}