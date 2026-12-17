<?php
function jsonResponse(int $status, array $body): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function inputJson(): array {
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}
function base64UrlEncode(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}
function base64UrlDecode(string $value): string {
    return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4));
}
function authorizationHeader(): string {
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
        if (!empty($_SERVER[$key])) return trim((string)$_SERVER[$key]);
    }

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) return trim((string)$value);
        }
    }

    return '';
}
function createToken(array $user): string {
    $payload = ['sub' => (int)$user['user_id'], 'role' => $user['role'], 'exp' => time() + 86400];
    $header = base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $body = base64UrlEncode(json_encode($payload));
    $signature = base64UrlEncode(hash_hmac('sha256', "$header.$body", env('APP_SECRET', 'change-me'), true));
    return "$header.$body.$signature";
}
function authenticate(): array {
    $header = preg_replace('/^(?:Bearer\s+)+/i', 'Bearer ', authorizationHeader());
    if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
        $parts = explode('.', $matches[1]);
        if (count($parts) === 3) {
            [$h, $b, $s] = $parts;
            $expected = base64UrlEncode(hash_hmac('sha256', "$h.$b", env('APP_SECRET', 'change-me'), true));
            if (hash_equals($expected, $s)) {
                $payload = json_decode(base64UrlDecode($b), true);
                if (is_array($payload) && ($payload['exp'] ?? 0) >= time()) {
                    $stmt = db()->prepare('SELECT * FROM users WHERE user_id = ?');
                    $stmt->execute([(int)$payload['sub']]);
                    $user = $stmt->fetch();
                    if ($user && $user['account_status'] !== 'SUSPENDED') return $user;
                }
            }
        }
    }
    jsonResponse(401, ['success' => false, 'message' => 'Authentication required or token invalid.']);
}
function requireRole(array $user, array $roles): void {
    if (!in_array($user['role'], $roles, true)) jsonResponse(403, ['success' => false, 'message' => 'You are not authorized to perform this action.']);
}
function requireActive(array $user): void {
    if ($user['account_status'] !== 'ACTIVE') jsonResponse(403, ['success' => false, 'message' => 'This account is not active.']);
}
function validateRequired(array $data, array $fields): ?string {
    foreach ($fields as $field) if (!isset($data[$field]) || trim((string)$data[$field]) === '') return "The $field field is required.";
    return null;
}
function logActivity(PDO $pdo, int $userId, string $action, string $description): void {
    $pdo->prepare('INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)')->execute([$userId, $action, $description]);
}
function notify(PDO $pdo, int $userId, string $title, string $message): void {
    $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')->execute([$userId, $title, $message]);
}
