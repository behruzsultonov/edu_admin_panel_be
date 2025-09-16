<?php
// Educational Platform API Entry Point

// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set content type
header('Content-Type: application/json; charset=utf-8');

// Add CORS headers - more permissive for local development
$allowed_origins = [
    'http://localhost:5173', 
    'http://localhost:5174',
    'http://127.0.0.1:5173',
    'http://127.0.0.1:5174',
    'https://genuine-quokka-7f9ccb.netlify.app' // Added Netlify domain
];

// Get the origin from the request
$origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';

// Always allow requests from localhost for development
if (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false || $origin === '') {
    header("Access-Control-Allow-Origin: *");
} else {
    // For production, check against allowed origins
    $allowed = false;
    foreach ($allowed_origins as $allowed_origin) {
        if (strpos($origin, $allowed_origin) === 0) {
            header("Access-Control-Allow-Origin: $origin");
            $allowed = true;
            break;
        }
    }
    // If origin is not in allowed list, allow all (you might want to restrict this in production)
    if (!$allowed) {
        header("Access-Control-Allow-Origin: *");
    }
}

header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 86400'); // Cache preflight request for 24 hours

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Force detailed error reporting for debugging
$_ENV['APP_ENV'] = 'development';

// Function to send JSON response
function sendResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Function to send error response
function sendError($message, $code = 400) {
    http_response_code($code);
    echo json_encode([
        'error' => true,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$logFile = __DIR__ . '/logs/api.log';

// Создаём папку для логов, если её нет
if (!is_dir(dirname($logFile))) {
    mkdir(dirname($logFile), 0777, true);
}

// Функция записи в лог
function logErrorToFile($message) {
    global $logFile;
    $date = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$date] $message\n", FILE_APPEND);
}

// Ловим все стандартные ошибки PHP
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $message = "ERROR $errno: $errstr in $errfile on line $errline";
    logErrorToFile($message);
    
    // Always show detailed error for debugging
    sendError($message, 500);
});

// Ловим все необработанные исключения
set_exception_handler(function($exception) {
    $message = "EXCEPTION: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine();
    logErrorToFile($message);
    
    // Always show detailed error for debugging
    sendError($message . "\nStack trace:\n" . $exception->getTraceAsString(), 500);
});

// Ловим фатальные ошибки при завершении
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $message = "FATAL: {$error['message']} in {$error['file']}:{$error['line']}";
        logErrorToFile($message);
    }
});

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/auth.php';

$pdo = getDbConnection();

// Parse JSON input for POST, PUT, DELETE requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (is_array($input)) {
        $_POST = array_merge($_POST, $input);
        $_GET = array_merge($_GET, $input);
    }
}

// Get authorization token from header or input
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
    $token = $matches[1];
}

$action = $_GET['action'] ?? null;

if (!$action) {
    sendError('Не указан action', 404);
}

switch ($action) {
    // Admin Authentication
    case 'admin_login':
        // Handle admin login
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            sendError('Email и пароль обязательны', 400);
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendError('Неверный формат email', 400);
        }
        
        try {
            global $pdo;
            $stmt = $pdo->prepare("SELECT id, email, password FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password'])) {
                // Generate session token
                $session_token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                // Save session to database
                $stmt = $pdo->prepare("INSERT INTO admin_sessions (admin_id, token, expires_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE token = ?, expires_at = ?");
                $stmt->execute([$admin['id'], $session_token, $expires_at, $session_token, $expires_at]);
                
                sendResponse([
                    'success' => true,
                    'message' => 'Успешный вход',
                    'token' => $session_token,
                    'admin' => [
                        'id' => $admin['id'],
                        'email' => $admin['email']
                    ]
                ]);
            } else {
                sendError('Неверный email или пароль', 401);
            }
        } catch (Exception $e) {
            sendError('Ошибка при входе: ' . $e->getMessage(), 500);
        }
        break;
        
    case 'admin_logout':
        if (empty($token)) {
            sendError('Токен обязателен', 400);
        }
        
        try {
            global $pdo;
            $stmt = $pdo->prepare("DELETE FROM admin_sessions WHERE token = ?");
            $stmt->execute([$token]);
            
            sendResponse([
                'success' => true,
                'message' => 'Успешный выход'
            ]);
        } catch (Exception $e) {
            sendError('Ошибка при выходе: ' . $e->getMessage(), 500);
        }
        break;
        
    default:
        sendError('Неизвестный action: ' . $action, 404);
}
?>