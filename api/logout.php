<?php
/**
 * API para cerrar sesión
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Cerrar sesión
cerrarSesion();

echo json_encode([
    'success' => true,
    'message' => 'Sesión cerrada correctamente'
]);