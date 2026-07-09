# Secure Online Banking Application

A secure, compliant online banking application built with PHP, MySQL, and vanilla JavaScript featuring DataTables for transaction management.

## Features

✅ **Secure Data Table Display** - DataTables integration with full sanitization
✅ **Input Validation** - Comprehensive input validation and sanitization framework
✅ **Access Control** - User-scoped data access (users only see their own accounts)
✅ **Audit Logging** - Complete audit trail for compliance (PCI DSS, GDPR)
✅ **Rate Limiting** - API rate limiting to prevent abuse
✅ **CSRF Protection** - Token-based CSRF protection
✅ **Security Headers** - HTTP security headers for XSS, clickjacking prevention
✅ **Parameterized Queries** - SQL injection prevention via prepared statements
✅ **License Compliance** - MIT License for DataTables properly documented

## Project Structure

```
online-banking-app/
├── config/
│   ├── database.php          # Database connection and configuration
│   ├���─ security.php          # Input validation, access control, CSRF
│   └── audit_log.php         # Audit logging framework
├── api/
│   ├── get_accounts.php      # User accounts endpoint (user-scoped)
│   └── get_transactions.php  # Transactions endpoint (secure, validated)
├── public/
│   └── transactions.html     # DataTables frontend with vanilla JS
├── database/
│   └── schema.sql            # Database schema with audit tables
├── LICENSE                   # MIT License (DataTables)
├── THIRD_PARTY_LICENSES.md   # Third-party license documentation
└── README.md                 # This file
```

## Security Implementation

### 1. Input Validation & Sanitization

All user inputs are validated and sanitized before use:

```php
// String sanitization
$sanitized = InputValidator::sanitizeString($_GET['input']);

// Integer validation
$account_id = InputValidator::sanitizeInt($_GET['account_id']);

// Email validation
$email = InputValidator::sanitizeEmail($_GET['email']);

// Currency/decimal
$amount = InputValidator::sanitizeDecimal($_GET['amount']);

// Date validation
$date = InputValidator::sanitizeDate($_GET['date']);

// Search input (prevents SQL injection)
$search = InputValidator::sanitizeSearchInput($_GET['search']);
```

### 2. Access Control

Users can only access their own data:

```php
// Check if user owns account
if (!AccessControl::userOwnsAccount($connection, $account_id)) {
    http_response_code(403);
    die('Unauthorized');
}
```

### 3. Parameterized Queries

All database queries use prepared statements:

```php
$stmt = $connection->prepare('SELECT * FROM accounts WHERE user_id = ? AND account_id = ?');
$stmt->bind_param('ii', $user_id, $account_id);
$stmt->execute();
```

### 4. Audit Logging

All data access is logged for compliance:

```php
// Log data access
AuditLog::logDataAccess($connection, 'account', $account_id, 'User viewed transactions');

// Log authentication events
AuditLog::logAuthEvent($connection, 'login', $username, true);

// Log unauthorized access attempts
AuditLog::logAction($connection, 'UNAUTHORIZED_ACCESS', 'Attempted account access', 'account', $account_id);
```

### 5. Frontend Security (Vanilla JavaScript)

```javascript
// Sanitize HTML to prevent XSS
function sanitizeHTML(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
```

## Database Schema

### Key Tables

- **users** - User accounts and authentication
- **accounts** - User bank accounts with balance tracking
- **transactions** - Transaction history with details
- **audit_logs** - Complete audit trail (USER_ID, ACTION, RESOURCE, IP, TIMESTAMP)
- **user_sessions** - Active session tracking

## Setup & Installation

### 1. Create Database

```bash
mysql -u root -p < database/schema.sql
```

### 2. Configure Environment

Create `.env` file:

```
DB_HOST=localhost
DB_USER=banking_user
DB_PASS=secure_password
DB_NAME=online_banking
DB_PORT=3306
DEBUG=false
```

### 3. Web Server Setup

```bash
php -S localhost:8000
```

Then visit: `http://localhost:8000/public/transactions.html`

## API Endpoints

### GET /api/get_accounts.php

Returns user's accounts (user-scoped).

### GET /api/get_transactions.php

Returns user's transactions with filtering and access control.

**Parameters:**
- `account_id` (required) - Account ID
- `start_date` (optional) - YYYY-MM-DD format
- `end_date` (optional) - YYYY-MM-DD format
- `search` (optional) - Search term

## Security Best Practices Implemented

| Feature | Status | Details |
|---------|--------|----------|
| Input Validation | ✅ | Comprehensive validation for all input types |
| Parameterized Queries | ✅ | All queries use prepared statements |
| Access Control | ✅ | User-scoped data access verification |
| Audit Logging | ✅ | Complete audit trail for compliance |
| CSRF Protection | ✅ | Token-based CSRF protection |
| XSS Prevention | ✅ | HTML escaping and Content Security Policy |
| SQL Injection Prevention | ✅ | Parameterized queries, input sanitization |
| Rate Limiting | ✅ | API request rate limiting |
| Security Headers | ✅ | X-Content-Type-Options, X-Frame-Options, etc. |
| HTTPS Ready | ✅ | Strict-Transport-Security headers |
| Session Security | ✅ | Session tracking and expiration |

## Compliance

This application implements controls for:

- **PCI DSS v3.2** - Payment Card Industry Data Security Standard
- **GDPR** - General Data Protection Regulation (audit logging, data access control)
- **Audit logging** - Complete trail of who accessed what, when, and from where

## DataTables License

This project uses DataTables under the **MIT License**.

**Copyright:** SpryMedia Limited and other contributors
**Website:** http://datatables.net

See `LICENSE` and `THIRD_PARTY_LICENSES.md` for full license text.

## License

This project uses DataTables under the **MIT License**.