<?php
/**
 * API para obtener el historial de descargas del usuario
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Verificar autenticación
$user = verificarAutenticacion();

try {
    $pdo = getDBConnection();
    
    // Obtener descargas del usuario actual
    $stmt = $pdo->prepare("
        SELECT 
            id,
            pais,
            ruta_archivo,
            fecha
        FROM descargas_pdf
        WHERE user_id = :user_id
        ORDER BY fecha DESC
    ");
    
    $stmt->execute(['user_id' => $user['user_id']]);
    $descargas = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'descargas' => $descargas,
        'total' => count($descargas)
    ]);
    
} catch (PDOException $e) {
    error_log("Error obteniendo historial: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener el historial']);
}