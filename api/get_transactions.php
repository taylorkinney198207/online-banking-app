<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/security.php';
require_once '../config/audit_log.php';
AccessControl::requireAuth();
try {
    $connection = getDBConnection();
    $account_id = isset($_GET['account_id']) ? InputValidator::sanitizeInt($_GET['account_id']) : null;
    $start_date = isset($_GET['start_date']) ? InputValidator::sanitizeDate($_GET['start_date']) : null;
    $end_date = isset($_GET['end_date']) ? InputValidator::sanitizeDate($_GET['end_date']) : null;
    $search = isset($_GET['search']) ? InputValidator::sanitizeSearchInput($_GET['search']) : null;
    if (!$account_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid account ID']);
        closeDBConnection($connection);
        exit;
    }
    if (!RateLimiter::checkRateLimit('api_' . AccessControl::getCurrentUserId())) {
        http_response_code(429);
        echo json_encode(['error' => 'Too many requests']);
        closeDBConnection($connection);
        exit;
    }
    if (!AccessControl::userOwnsAccount($connection, $account_id)) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized access to account']);
        AuditLog::logAction($connection, 'UNAUTHORIZED_ACCESS', 'Attempted unauthorized access to account ' . $account_id, 'account', $account_id);
        closeDBConnection($connection);
        exit;
    }
    AuditLog::logDataAccess($connection, 'account', $account_id, 'Retrieved transactions for account');
    $query = 'SELECT transaction_id, account_id, transaction_type, amount, description, status, created_at FROM transactions WHERE account_id = ?';
    $params = [$account_id];
    $types = 'i';
    if ($start_date) {
        $query .= ' AND created_at >= ?';
        $params[] = $start_date . ' 00:00:00';
        $types .= 's';
    }
    if ($end_date) {
        $query .= ' AND created_at <= ?';
        $params[] = $end_date . ' 23:59:59';
        $types .= 's';
    }
    if ($search) {
        $query .= ' AND (description LIKE ? OR transaction_type LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $types .= 'ss';
    }
    $query .= ' ORDER BY created_at DESC LIMIT 1000';
    $stmt = $connection->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = [
            'transaction_id' => intval($row['transaction_id']),
            'transaction_type' => htmlspecialchars($row['transaction_type']),
            'amount' => floatval($row['amount']),
            'description' => htmlspecialchars($row['description']),
            'status' => htmlspecialchars($row['status']),
            'created_at' => $row['created_at']
        ];
    }
    $stmt->close();
    closeDBConnection($connection);
    echo json_encode(['success' => true, 'data' => $transactions, 'count' => count($transactions)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred']);
    error_log('Transaction API Error: ' . $e->getMessage());
}
?>