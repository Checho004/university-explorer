<?php
/**
 * API de Login - Autenticación de usuarios
 */

// Incluir configuración de base de datos
require_once __DIR__ . '/../config/database.php';

// Configurar headers para JSON y CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener datos del request
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validar que se recibieron datos
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos JSON inválidos']);
    exit;
}

// Validar campos requeridos
if (empty($data['username']) || empty($data['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Usuario y contraseña son requeridos']);
    exit;
}

$username = trim($data['username']);
$password = $data['password'];

// Validación adicional
if (strlen($username) < 3 || strlen($username) > 50) {
    http_response_code(400);
    echo json_encode(['error' => 'Usuario inválido']);
    exit;
}

if (strlen($password) < 3) {
    http_response_code(400);
    echo json_encode(['error' => 'Contraseña inválida']);
    exit;
}

try {
    // Conectar a la base de datos
    $pdo = getDBConnection();
    
    // Buscar usuario en la base de datos
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM usuarios WHERE username = :username LIMIT 1");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();
    
    // Verificar si el usuario existe
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuario o contraseña incorrectos']);
        exit;
    }
    
    // Verificar la contraseña
    if (!password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuario o contraseña incorrectos']);
        exit;
    }
    
    // Iniciar sesión
    iniciarSesion();
    
    // Regenerar ID de sesión para seguridad
    session_regenerate_id(true);
    
    // Guardar información del usuario en la sesión
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['login_time'] = time();
    
    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Login exitoso',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username']
        ]
    ]);
    
} catch (PDOException $e) {
    // Log del error (en producción, usar un sistema de logs apropiado)
    error_log("Error en login: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode(['error' => 'Error en el servidor']);
}