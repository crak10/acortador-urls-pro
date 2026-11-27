<?php
session_start();
if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config/Database.php';

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    try {
        $pdo = Database::obtenerInstancia()->getConexion();
        $stmt = $pdo->prepare("DELETE FROM enlaces WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['admin_msg'] = "Enlace eliminado correctamente.";
    } catch (PDOException $e) {
        $_SESSION['admin_msg'] = "Error al eliminar el enlace.";
    }
    header('Location: admin.php');
    exit;
}

try {
    $pdo = Database::obtenerInstancia()->getConexion();
    $stmt = $pdo->query("SELECT * FROM enlaces ORDER BY fecha_creacion DESC");
    $enlaces = $stmt->fetchAll();
} catch (PDOException $e) {
    $enlaces = [];
}
$msg = $_SESSION['admin_msg'] ?? '';
unset($_SESSION['admin_msg']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="bi bi-link-45deg"></i> Acortador Pro</a>
        <div class="d-flex align-items-center">
            <span class="text-light me-3 small">Hola, <?= htmlspecialchars($_SESSION['admin_usuario']) ?></span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar Sesión</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-secondary"><i class="bi bi-speedometer2"></i> Panel de Control</h2>
        <a href="index.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo Enlace</a>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>URL Original</th>
                            <th>Clics</th>
                            <th>Fecha Creación</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enlaces as $e): ?>
                            <tr>
                                <td><?= $e['id'] ?></td>
                                <td><a href="<?= BASE_URL . '/r/' . htmlspecialchars($e['codigo_corto']) ?>" target="_blank" class="fw-bold">/r/<?= htmlspecialchars($e['codigo_corto']) ?></a></td>
                                <td class="text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($e['url_original']) ?>">
                                    <?= htmlspecialchars($e['url_original']) ?>
                                </td>
                                <td><span class="badge bg-info text-dark fs-6"><?= $e['clics'] ?></span></td>
                                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($e['fecha_creacion'])) ?></td>
                                <td class="text-center">
                                    <a href="admin.php?eliminar=<?= $e['id'] ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('¿Estás seguro de eliminar este enlace? Los clics se perderán.');">
                                        <i class="bi bi-trash"></i> Borrar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($enlaces)): ?>
                            <tr><td colspan="6" class="text-center py-4">No hay enlaces en la base de datos.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>