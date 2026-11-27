<?php
/**
 * =========================================================
 *  Archivo principal - Acortador Pro (Versión Completa)
 *  Incluye: Alias, Expiración, QR y AJAX para clics.
 * =========================================================
 */

session_start();
require_once __DIR__ . '/config/Database.php';

// ---------------------------------------------------------
// 1. Procesar el formulario (Petición POST)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['url_larga'])) {
    
    $url_larga = trim($_POST['url_larga']);
    $alias_custom = trim($_POST['alias_custom'] ?? '');
    $expiracion = $_POST['expiracion'] ?? 'nunca';

    // Validaciones
    if (empty($url_larga)) {
        $_SESSION['mensaje'] = 'Por favor, ingresa una URL.';
        $_SESSION['tipo_mensaje'] = 'danger';
    } elseif (!filter_var($url_larga, FILTER_VALIDATE_URL)) {
        $_SESSION['mensaje'] = 'La URL ingresada no es válida. Asegúrate de incluir http:// o https://';
        $_SESSION['tipo_mensaje'] = 'danger';
    } elseif (!empty($alias_custom) && !preg_match('/^[a-zA-Z0-9\-_]{3,20}$/', $alias_custom)) {
        $_SESSION['mensaje'] = 'El alias solo puede tener letras, números, guiones y guiones bajos (3 a 20 caracteres).';
        $_SESSION['tipo_mensaje'] = 'danger';
    } else {
        try {
            $pdo = Database::obtenerInstancia()->getConexion();
            
            $codigo_corto = '';
            $intentos = 0;
            $insertado = false;

            // Calcular fecha de expiración
            $fecha_expiracion_sql = null;
            if ($expiracion === '1dia') {
                $fecha_expiracion_sql = date('Y-m-d H:i:s', strtotime('+1 day'));
            } elseif ($expiracion === '7dias') {
                $fecha_expiracion_sql = date('Y-m-d H:i:s', strtotime('+7 days'));
            } elseif ($expiracion === '30dias') {
                $fecha_expiracion_sql = date('Y-m-d H:i:s', strtotime('+30 days'));
            }

            if (!empty($alias_custom)) {
                $codigo_corto = $alias_custom;
            }

            // Bucle para insertar y manejar colisiones de códigos
            while (!$insertado && $intentos < MAX_INTENTOS_CODIGO) {
                if (empty($codigo_corto)) {
                    $codigo_corto = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, CODIGO_LONGITUD);
                }
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO enlaces (url_original, codigo_corto, fecha_expiracion, fecha_creacion) VALUES (:url, :codigo, :expiracion, NOW())");
                    $stmt->execute([
                        ':url' => $url_larga, 
                        ':codigo' => $codigo_corto,
                        ':expiracion' => $fecha_expiracion_sql
                    ]);
                    $insertado = true;
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) { // Código duplicado
                        if (!empty($alias_custom)) {
                            $_SESSION['mensaje'] = 'El alias "' . htmlspecialchars($alias_custom) . '" ya está en uso. Elige otro.';
                            $_SESSION['tipo_mensaje'] = 'danger';
                            header('Location: index.php');
                            exit;
                        }
                        $intentos++;
                        $codigo_corto = ''; 
                        continue;
                    } else {
                        throw $e;
                    }
                }
            }

            if ($insertado) {
                $_SESSION['url_corta_generada'] = BASE_URL . '/r/' . $codigo_corto;
                $_SESSION['mensaje'] = '¡URL acortada con éxito!';
                $_SESSION['tipo_mensaje'] = 'success';
            } else {
                $_SESSION['mensaje'] = 'No se pudo generar un código único. Intenta de nuevo.';
                $_SESSION['tipo_mensaje'] = 'danger';
            }

        } catch (PDOException $e) {
            error_log('[INDEX] Error: ' . $e->getMessage());
            $_SESSION['mensaje'] = 'Ocurrió un error en el servidor.';
            $_SESSION['tipo_mensaje'] = 'danger';
        }
    }

    // PRG: Redirigimos para evitar reenvío de formulario al recargar
    header('Location: index.php');
    exit;
}

// ---------------------------------------------------------
// 2. Recuperar mensajes de la sesión
// ---------------------------------------------------------
$mensaje = $_SESSION['mensaje'] ?? '';
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
$url_corta_generada = $_SESSION['url_corta_generada'] ?? '';

unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje'], $_SESSION['url_corta_generada']);

// ---------------------------------------------------------
// 3. Obtener el historial
// ---------------------------------------------------------
try {
    $pdo = Database::obtenerInstancia()->getConexion();
    $stmt = $pdo->prepare("SELECT url_original, codigo_corto, clics, fecha_creacion, fecha_expiracion FROM enlaces ORDER BY fecha_creacion DESC LIMIT :limite");
    $stmt->bindValue(':limite', LIMITE_HISTORIAL, PDO::PARAM_INT);
    $stmt->execute();
    $historial = $stmt->fetchAll();
} catch (PDOException $e) {
    $historial = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acortador de URLs - Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .hero-section { padding: 40px 0; }
        .shortener-box { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 30px; }
        .result-box { background-color: #e8f5e9; border: 2px dashed #4caf50; border-radius: 10px; padding: 20px; margin-top: 20px; }
        .table-responsive { border-radius: 10px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        
        /* Transición suave para cuando los clics cambien de color */
        .badge { transition: background-color 0.3s ease; }
    </style>
</head>
<body>

<div class="container hero-section">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-md-11">
            
            <div class="text-center mb-4">
                <h1 class="fw-bold text-primary"><i class="bi bi-link-45deg"></i> Acortador Pro</h1>
                <p class="text-muted">Enlaces cortos, personalizados, con expiración y QR.</p>
            </div>

            <div class="shortener-box">
                
                <?php if (!empty($mensaje)): ?>
                    <div class="alert alert-<?= htmlspecialchars($tipo_mensaje) ?> alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($mensaje) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="input-group input-group-lg mb-3">
                        <span class="input-group-text bg-white"><i class="bi bi-globe"></i></span>
                        <input type="url" class="form-control" name="url_larga" placeholder="Pega tu URL larga aquí..." required autofocus>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-pencil"></i></span>
                                <input type="text" class="form-control" name="alias_custom" placeholder="Alias personalizado (Opcional)">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-clock"></i></span>
                                <select class="form-select" name="expiracion">
                                    <option value="nunca">Nunca expira</option>
                                    <option value="1dia">Expira en 1 día</option>
                                    <option value="7dias">Expira en 7 días</option>
                                    <option value="30dias">Expira en 30 días</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg fw-bold">
                            <i class="bi bi-scissors"></i> Acortar URL
                        </button>
                    </div>
                </form>

                <?php if (!empty($url_corta_generada)): ?>
                    <div class="result-box" id="resultado">
                        <h5 class="text-success text-center mb-3">¡Tu enlace está listo!</h5>
                        
                        <div class="input-group mb-3">
                            <input type="text" id="url-corta" class="form-control form-control-lg" value="<?= htmlspecialchars($url_corta_generada) ?>" readonly>
                            <button class="btn btn-success" type="button" id="btn-copiar">
                                <i class="bi bi-clipboard"></i> Copiar
                            </button>
                        </div>

                        <!-- Código QR generado por API -->
                        <div class="text-center mt-3">
                            <p class="text-muted small mb-1">Escanea este código QR:</p>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode($url_corta_generada) ?>" 
                                 alt="Código QR" class="rounded shadow-sm border border-3 border-white">
                        </div>
                    </div>
                <?php endif; ?>

            </div> 

            <!-- Historial -->
            <div class="mt-5">
                <h4 class="mb-3 text-secondary"><i class="bi bi-clock-history"></i> Últimos enlaces acortados</h4>
                <div class="table-responsive bg-white">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>URL Corta</th>
                                <th>URL Original</th>
                                <th>Expiración</th>
                                <th class="text-center">Clics</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historial)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No hay enlaces aún.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($historial as $enlace): 
                                    $enlace_corto = BASE_URL . '/r/' . $enlace['codigo_corto'];
                                    $expira = $enlace['fecha_expiracion'] ? date('d/m/Y H:i', strtotime($enlace['fecha_expiracion'])) : 'Nunca';
                                ?>
                                    <tr>
                                        <td>
                                            <a href="<?= htmlspecialchars($enlace_corto) ?>" target="_blank" class="fw-bold text-decoration-none">
                                                /r/<?= htmlspecialchars($enlace['codigo_corto']) ?>
                                            </a>
                                        </td>
                                        <td class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($enlace['url_original']) ?>">
                                            <?= htmlspecialchars($enlace['url_original']) ?>
                                        </td>
                                        <td class="text-muted small"><?= htmlspecialchars($expira) ?></td>
                                        <td class="text-center">
                                            <!-- ID dinámico para actualizar por AJAX -->
                                            <span id="clics-<?= htmlspecialchars($enlace['codigo_corto']) ?>" class="badge bg-info text-dark rounded-pill fs-6">
                                                <?= htmlspecialchars($enlace['clics']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnCopiar = document.getElementById('btn-copiar');
    const inputUrlCorta = document.getElementById('url-corta');

    // 1. Lógica de Copiar al portapapeles
    if (btnCopiar && inputUrlCorta) {
        btnCopiar.addEventListener('click', function() {
            inputUrlCorta.select();
            inputUrlCorta.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(inputUrlCorta.value).then(() => {
                const txt = btnCopiar.innerHTML;
                btnCopiar.innerHTML = '<i class="bi bi-check2"></i> ¡Copiado!';
                setTimeout(() => { btnCopiar.innerHTML = txt; }, 2000);
            });
        });
    }

    // 2. Actualización de clics en tiempo real (AJAX)
    function actualizarClics() {
        fetch('api_clics.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    for (const [codigo, clics] of Object.entries(data.clics)) {
                        const badge = document.getElementById('clics-' + codigo);
                        if (badge) {
                            // Si el número cambió, lo actualizamos y hacemos el destello
                            if (badge.innerText !== clics.toString()) {
                                badge.innerText = clics;
                                badge.classList.replace('bg-info', 'bg-success');
                                setTimeout(() => badge.classList.replace('bg-success', 'bg-info'), 1000);
                            }
                        }
                    }
                }
            })
            .catch(error => console.error('Error al actualizar clics:', error));
    }

    // Consultar los clics cada 3 segundos
    setInterval(actualizarClics, 3000);
});
</script>
</body>
</html>