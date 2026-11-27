<?php
session_start();
if (isset($_SESSION['admin_logueado']) && $_SESSION['admin_logueado'] === true) {
    header('Location: admin.php');
    exit;
}
require_once __DIR__ . '/config/Database.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($usuario) && !empty($password)) {
        try {
            $pdo = Database::obtenerInstancia()->getConexion();
            $stmt = $pdo->prepare("SELECT id, password FROM usuarios WHERE usuario = :usuario LIMIT 1");
            $stmt->execute([':usuario' => $usuario]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logueado'] = true;
                $_SESSION['admin_usuario'] = $usuario;
                header('Location: admin.php');
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos.';
            }
        } catch (PDOException $e) {
            $error = 'Error en el servidor. ¿Creaste la tabla usuarios?';
        }
    } else {
        $error = 'Por favor, llena todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; } </style>
</head>
<body>
    <div class="card shadow-lg border-0" style="width: 100%; max-width: 400px;">
        <div class="card-body p-5">
            <div class="text-center mb-4">
                <i class="bi bi-shield-lock text-primary" style="font-size: 3rem;"></i>
                <h3 class="fw-bold mt-2">Admin Access</h3>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small text-muted">Usuario</label>
                    <input type="text" class="form-control" name="usuario" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label small text-muted">Contraseña</label>
                    <input type="password" class="form-control" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-bold">Ingresar</button>
            </form>
            <div class="text-center mt-3">
                <a href="index.php" class="text-decoration-none small text-muted">Volver al inicio</a>
            </div>
        </div>
    </div>
</body>
</html>