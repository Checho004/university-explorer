<?php
/**
 * API para guardar PDFs generados por el frontend
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Verificar autenticación
$user = verificarAutenticacion();

// Validar que se recibió el archivo PDF
if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No se recibió el archivo PDF o hubo un error en la carga']);
    exit;
}

// Validar que se recibió el país
if (!isset($_POST['pais']) || empty(trim($_POST['pais']))) {
    http_response_code(400);
    echo json_encode(['error' => 'El país es requerido']);
    exit;
}

$pais = trim($_POST['pais']);
$pdfFile = $_FILES['pdf'];

// Validar tipo de archivo
$allowedMimeTypes = ['application/pdf', 'application/x-pdf'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $pdfFile['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedMimeTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'El archivo debe ser un PDF válido']);
    exit;
}

// Validar tamaño del archivo (máximo 5MB)
$maxSize = 5 * 1024 * 1024; // 5MB
if ($pdfFile['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['error' => 'El archivo es demasiado grande (máximo 5MB)']);
    exit;
}

try {
    // Directorio donde se guardarán los PDFs
    $pdfDir = __DIR__ . '/../pdfs/';
    
    // Verificar que el directorio existe y tiene permisos de escritura
    if (!file_exists($pdfDir)) {
        if (!mkdir($pdfDir, 0777, true)) {
            throw new Exception('No se pudo crear el directorio de PDFs');
        }
    }
    
    if (!is_writable($pdfDir)) {
        throw new Exception('El directorio de PDFs no tiene permisos de escritura');
    }
    
    // Obtener el ID de sesión
    $sessionId = session_id();
    
    // Generar nombre del archivo: SESSIONID_YYYYMMDD_HHMMSS.pdf
    $fecha = date('Ymd');
    $hora = date('His');
    $fileName = "{$sessionId}_{$fecha}_{$hora}.pdf";
    $filePath = $pdfDir . $fileName;
    $relativePath = "pdfs/{$fileName}";
    
    // Mover el archivo a la carpeta de PDFs
    if (!move_uploaded_file($pdfFile['tmp_name'], $filePath)) {
        throw new Exception('Error al guardar el archivo PDF');
    }
    
    // Registrar en la base de datos
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO descargas_pdf (user_id, pais, ruta_archivo, fecha) 
        VALUES (:user_id, :pais, :ruta_archivo, NOW())
    ");
    
    $stmt->execute([
        'user_id' => $user['user_id'],
        'pais' => $pais,
        'ruta_archivo' => $relativePath
    ]);
    
    $downloadId = $pdo->lastInsertId();
    
    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'PDF guardado correctamente',
        'data' => [
            'id' => $downloadId,
            'file_name' => $fileName,
            'file_path' => $relativePath,
            'pais' => $pais,
            'fecha' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Error de base de datos en save-pdf: " . $e->getMessage());
    
    // Si ya se guardó el archivo, intentar eliminarlo
    if (isset($filePath) && file_exists($filePath)) {
        unlink($filePath);
    }
    
    http_response_code(500);
    echo json_encode(['error' => 'Error al registrar en la base de datos']);
    
} catch (Exception $e) {
    error_log("Error en save-pdf: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}