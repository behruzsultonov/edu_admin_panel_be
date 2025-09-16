<?php
/**
 * Admin Authentication Helper Functions
 */

/**
 * Check if admin is authenticated
 * 
 * @param string $token The session token
 * @return array|false Admin data if authenticated, false otherwise
 */
function isAdminAuthenticated($token) {
    global $pdo;
    
    if (empty($token)) {
        return false;
    }
    
    try {
        // Check if token exists and is not expired
        $stmt = $pdo->prepare("
            SELECT a.id, a.email, a.name 
            FROM admins a 
            JOIN admin_sessions s ON a.id = s.admin_id 
            WHERE s.token = ? AND s.expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            // Extend session expiration
            $new_expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $updateStmt = $pdo->prepare("UPDATE admin_sessions SET expires_at = ? WHERE token = ?");
            $updateStmt->execute([$new_expires_at, $token]);
            
            return $admin;
        }
    } catch (Exception $e) {
        error_log("Auth error: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Require admin authentication for protected endpoints
 * 
 * @param string $token The session token
 * @return array Admin data
 */
function requireAdminAuth($token) {
    $admin = isAdminAuthenticated($token);
    
    if (!$admin) {
        http_response_code(401);
        echo json_encode([
            'error' => true,
            'message' => 'Неавторизованный доступ'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    return $admin;
}
?>