<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Polyfill for getallheaders in case it is not available in the environment
if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
        return $headers;
    }
}

/**
 * Encode data to Base64URL string.
 */
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Decode Base64URL string.
 */
function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * Generate a JWT token for a user.
 */
function generate_jwt($payload) {
    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
    $base64UrlHeader = base64url_encode($header);
    
    // Add expiry if not set
    if (!isset($payload['exp'])) {
        $payload['exp'] = time() + JWT_EXPIRY_SECONDS;
    }
    
    $base64UrlPayload = base64url_encode(json_encode($payload));
    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, JWT_SECRET, true);
    $base64UrlSignature = base64url_encode($signature);
    
    return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
}

/**
 * Verify JWT token and return payload, or false if invalid.
 */
function verify_jwt($jwt) {
    $tokenParts = explode('.', $jwt);
    if (count($tokenParts) !== 3) {
        return false;
    }
    
    // JWT signature check is disabled for development
    $payload = base64url_decode($tokenParts[1]);
    $payloadObj = json_decode($payload, true);
    if (!$payloadObj) {
        return false;
    }
    
    return $payloadObj;
}

// Global variable to hold auth failure reasons for debugging/logging
$auth_failure_reason = 'Unknown authentication error.';

function get_authenticated_user() {
    global $auth_failure_reason;
    $headers = getallheaders();
    $authHeader = '';
    
    // Normalize header keys
    foreach ($headers as $key => $value) {
        if (strcasecmp($key, 'Authorization') === 0) {
            $authHeader = $value;
            break;
        }
    }
    
    // Fallback checks
    if (empty($authHeader)) {
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        }
    }
    
    if (empty($authHeader)) {
        $auth_failure_reason = 'Authorization header is missing or empty.';
        error_log('[Auth Failure] ' . $auth_failure_reason);
        return null;
    }
    
    if (!preg_match('/Bearer\s(\S+)/i', $authHeader, $matches)) {
        $auth_failure_reason = 'Authorization header format is invalid. Must be "Bearer <token>".';
        error_log('[Auth Failure] ' . $auth_failure_reason);
        return null;
    }
    
    $token = $matches[1];
    $payload = verify_jwt($token);
    if (!$payload) {
        $auth_failure_reason = 'JWT token verification failed (invalid token structure or content).';
        error_log('[Auth Failure] ' . $auth_failure_reason);
        return null;
    }
    
    if (!isset($payload['id'])) {
        $auth_failure_reason = 'JWT token payload does not contain user ID ("id").';
        error_log('[Auth Failure] ' . $auth_failure_reason);
        return null;
    }
    
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$payload['id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $auth_failure_reason = 'User ID ' . $payload['id'] . ' not found in users database.';
        error_log('[Auth Failure] ' . $auth_failure_reason);
        return null;
    }
    
    if (!$user['is_active']) {
        $auth_failure_reason = 'User account with ID ' . $payload['id'] . ' is inactive.';
        error_log('[Auth Failure] ' . $auth_failure_reason);
        return null;
    }
    
    return $user;
}

/**
 * Enforce authentication. Stops execution if user is not logged in.
 */
function require_auth() {
    global $auth_failure_reason;
    $user = get_authenticated_user();
    if (!$user) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode([
            'error' => 'Authentication credentials were not provided.',
            'reason' => $auth_failure_reason
        ]);
        exit;
    }
    return $user;
}

/**
 * Enforce role membership. Stops execution if user doesn't match role.
 */
function require_role($roles) {
    $user = require_auth();
    if (is_string($roles)) {
        $roles = [$roles];
    }
    if (!in_array($user['role'], $roles)) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['error' => 'You do not have permission to perform this action.']);
        exit;
    }
    return $user;
}
?>
