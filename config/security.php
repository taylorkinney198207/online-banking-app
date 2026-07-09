<?php
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\'');

class InputValidator {
    public static function sanitizeString($input) {
        $input = trim($input);
        $input = strip_tags($input);
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }

    public static function sanitizeInt($input) {
        return intval($input);
    }

    public static function sanitizeEmail($input) {
        $input = filter_var($input, FILTER_SANITIZE_EMAIL);
        return filter_var($input, FILTER_VALIDATE_EMAIL) ? $input : null;
    }

    public static function sanitizeDecimal($input) {
        return floatval(filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION));
    }

    public static function sanitizeDate($input) {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            $date = DateTime::createFromFormat('Y-m-d', $input);
            if ($date && $date->format('Y-m-d') === $input) {
                return $input;
            }
        }
        return null;
    }

    public static function sanitizeSearchInput($input) {
        $input = trim($input);
        $dangerous = ['--', '/*', '*/', 'xp_', 'sp_', ';', '\'', '"'];
        foreach ($dangerous as $char) {
            if (stripos($input, $char) !== false) return null;
        }
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
}

class AccessControl {
    public static function isAuthenticated() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    public static function getCurrentUserId() {
        return self::isAuthenticated() ? intval($_SESSION['user_id']) : null;
    }

    public static function userOwnsAccount($connection, $account_id) {
        $user_id = self::getCurrentUserId();
        if (!$user_id) return false;
        $stmt = $connection->prepare('SELECT user_id FROM accounts WHERE account_id = ? LIMIT 1');
        $stmt->bind_param('i', $account_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $stmt->close();
            return $row['user_id'] == $user_id;
        }
        $stmt->close();
        return false;
    }

    public static function requireAuth() {
        if (!self::isAuthenticated()) {
            header('Location: /login.php');
            exit;
        }
    }
}

class CSRFProtection {
    public static function generateToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyToken($token) {
        return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

class RateLimiter {
    public static function checkRateLimit($identifier, $limit = 100, $window = 3600) {
        $key = 'rate_limit_' . $identifier;
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }
        $now = time();
        $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) use ($now, $window) {
            return $timestamp > ($now - $window);
        });
        if (count($_SESSION[$key]) >= $limit) {
            return false;
        }
        $_SESSION[$key][] = $now;
        return true;
    }
}
?>