<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

if (adminIsLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (adminLogin($config, $username, $password, $usuarioService ?? null)) {
        header('Location: index.php');
        exit;
    }

    $error = 'Usuario o contraseña incorrectos.';
}

$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso CRM | La Estación del Dominó</title>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="login-page">
    <div class="admin-frame">
    <div class="login-shell">
        <div class="login-panel login-panel-form">
            <div class="login-panel-inner">
                <div class="login-panel-heading">
                    <h1>Panel CRM</h1>
                    <p>Gestión de solicitudes</p>
                </div>

                <form method="post" class="login-form">
                    <?php if ($error): ?>
                        <div class="login-error" role="alert">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <label class="login-label" for="username">Usuario</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        required
                        autocomplete="username"
                        class="login-input"
                    >

                    <label class="login-label" for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="login-input"
                    >

                    <button type="submit" class="login-submit">Ingresar</button>
                </form>
            </div>
        </div>

        <div class="login-panel login-panel-logo" aria-hidden="true">
            <div class="login-panel-inner login-logo-wrap">
                <img
                    src="<?= htmlspecialchars($baseUrl) ?>/assets/logo5.png"
                    alt="La Estación del Dominó"
                    class="login-logo"
                >
            </div>
        </div>
    </div>
    </div>
</body>
</html>
