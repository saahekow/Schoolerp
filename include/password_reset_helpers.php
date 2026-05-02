<?php

function ensurePasswordResetTable(PDO $conn): void
{
    $conn->exec("
        CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_password_resets_user (user_id),
            KEY idx_password_resets_token (token_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function isLocalPasswordResetEnvironment(): bool
{
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
    $host = strtolower((string)$host);

    return $host === '' ||
           str_contains($host, 'localhost') ||
           str_contains($host, '127.0.0.1') ||
           str_contains($host, '::1');
}

function buildPasswordResetUrl(string $token): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');

    return $scheme . '://' . $host . $basePath . '/views/auth/reset_password.php?token=' . urlencode($token);
}

function createPasswordResetToken(PDO $conn, int $userId): array
{
    ensurePasswordResetTable($conn);

    $conn->prepare("
        DELETE FROM password_resets
        WHERE user_id = :user_id
           OR expires_at < NOW()
           OR used_at IS NOT NULL
    ")->execute([':user_id' => $userId]);

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $stmt = $conn->prepare("
        INSERT INTO password_resets (user_id, token_hash, expires_at)
        VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))
    ");

    $stmt->execute([
        ':user_id' => $userId,
        ':token_hash' => $tokenHash
    ]);

    return [
        'token' => $token,
        'url' => buildPasswordResetUrl($token)
    ];
}

function getValidPasswordReset(PDO $conn, string $token): ?array
{
    ensurePasswordResetTable($conn);

    $stmt = $conn->prepare("
        SELECT pr.*, u.email
        FROM password_resets pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.token_hash = :token_hash
          AND pr.used_at IS NULL
          AND pr.expires_at >= NOW()
        LIMIT 1
    ");

    $stmt->execute([
        ':token_hash' => hash('sha256', $token)
    ]);

    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    return $reset ?: null;
}

function markPasswordResetUsed(PDO $conn, int $resetId, int $userId): void
{
    ensurePasswordResetTable($conn);

    $stmt = $conn->prepare("
        UPDATE password_resets
        SET used_at = NOW()
        WHERE id = :id
    ");
    $stmt->execute([':id' => $resetId]);

    $stmt = $conn->prepare("
        DELETE FROM password_resets
        WHERE user_id = :user_id
          AND id <> :id
    ");
    $stmt->execute([
        ':user_id' => $userId,
        ':id' => $resetId
    ]);
}
