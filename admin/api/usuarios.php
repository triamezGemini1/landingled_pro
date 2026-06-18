<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);
adminRequireRol(['admin_general']);

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $usuarios = $usuarioService->listar();
        jsonResponse([
            'ok' => true,
            'usuarios' => $usuarios,
            'roles' => UsuarioService::etiquetasRol(),
        ]);
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            jsonResponse(['ok' => false, 'error' => 'JSON inválido.'], 422);
        }

        $action = (string) ($payload['action'] ?? 'save');

        if ($action === 'delete') {
            $id = (int) ($payload['id'] ?? 0);
            if ($id <= 0) {
                jsonResponse(['ok' => false, 'error' => 'ID inválido.'], 422);
            }
            if ($id === adminUsuarioId()) {
                jsonResponse(['ok' => false, 'error' => 'No puedes eliminar tu propio usuario.'], 422);
            }
            $usuarioService->eliminar($id);
            jsonResponse(['ok' => true, 'message' => 'Usuario eliminado.']);
        }

        $id = (int) ($payload['id'] ?? 0);
        $data = $payload['usuario'] ?? $payload;

        if ($id > 0) {
            $usuario = $usuarioService->actualizar($id, $data);
            jsonResponse(['ok' => true, 'message' => 'Usuario actualizado.', 'usuario' => $usuario]);
        }

        $usuario = $usuarioService->crear($data);
        jsonResponse(['ok' => true, 'message' => 'Usuario creado.', 'usuario' => $usuario]);
    }

    jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('admin usuarios error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'Error al procesar usuarios.'], 500);
}
