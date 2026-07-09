<?php
require_once 'database.php';

class AuditLog {
    public static function logAction($connection, $action, $description, $resource_type = null, $resource_id = null) {
        $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
        $timestamp = date('Y-m-d H:i:s');
        $ip_address = self::getClientIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $stmt = $connection->prepare('INSERT INTO audit_logs (user_id, action, description, resource_type, resource_id, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('isssiss', $user_id, $action, $description, $resource_type, $resource_id, $ip_address, $user_agent, $timestamp);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public static function logDataAccess($connection, $resource_type, $resource_id, $description = null) {
        return self::logAction($connection, 'DATA_ACCESS', $description ?? "Accessed $resource_type ID: $resource_id", $resource_type, $resource_id);
    }

    public static function logAuthEvent($connection, $event_type, $username, $success = true) {
        $description = $success ? "Login successful for $username" : "Failed login attempt for $username";
        $action = $success ? 'LOGIN_SUCCESS' : 'LOGIN_FAILED';
        return self::logAction($connection, $action, $description, 'user', null);
    }

    private static function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) $ip = $_SERVER['HTTP_CLIENT_IP'];
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        else $ip = $_SERVER['REMOTE_ADDR'];
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'UNKNOWN';
    }

    public static function getAuditLogs($connection, $limit = 100, $offset = 0) {
        $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
        if (!$user_id) return [];
        $limit = intval($limit);
        $offset = intval($offset);
        $stmt = $connection->prepare('SELECT id, user_id, action, description, resource_type, resource_id, ip_address, created_at FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $stmt->bind_param('iii', $user_id, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        $stmt->close();
        return $logs;
    }
}
?>