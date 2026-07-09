<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/security.php';
require_once '../config/audit_log.php';
AccessControl::requireAuth();
try {
    $connection = getDBConnection();
    $user_id = AccessControl::getCurrentUserId();
    if (!RateLimiter::checkRateLimit('api_accounts_' . $user_id)) {
        http_response_code(429);
        echo json_encode(['error' => 'Too many requests']);
        closeDBConnection($connection);
        exit;
    }
    $stmt = $connection->prepare('SELECT account_id, account_type, balance, status, last_accessed FROM accounts WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $accounts = [];
    while ($row = $result->fetch_assoc()) {
        $accounts[] = [
            'account_id' => intval($row['account_id']),
            'account_type' => htmlspecialchars($row['account_type']),
            'balance' => floatval($row['balance']),
            'status' => htmlspecialchars($row['status']),
            'last_accessed' => $row['last_accessed']
        ];
    }
    $stmt->close();
    closeDBConnection($connection);
    echo json_encode(['success' => true, 'data' => $accounts, 'count' => count($accounts)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred']);
    error_log('Accounts API Error: ' . $e->getMessage());
}
?>