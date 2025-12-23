<?php
/**
 * API para verificar si hay una sesión activa
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

iniciarSesion();

if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    echo json_encode([
        'authenticated' => true,
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username']
    ]);
} else {
    http_response_code(401);
    echo json_encode([
        'authenticated' => false,
        'error' => 'No autenticado'
    ]);
}