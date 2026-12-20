<?php

namespace App\Services;

use App\Models\AdminModel;

class AdminAuthService
{
    public const SESSION_KEY               = 'admin';
    public const MAX_FAILED_ATTEMPTS       = 5;
    public const LOCKOUT_SECONDS           = 900;   // 15 minutes
    public const IDLE_TIMEOUT_SECONDS      = 3600;  // 60 minutes
    public const ABSOLUTE_LIFETIME_SECONDS = 28800; // 8 hours
    public const MIN_PASSWORD_LENGTH       = 12;
    public const MAX_PASSWORD_LENGTH       = 72;
    public const GENERIC_ERROR             = 'Username atau password salah';

    /**
     * Valid bcrypt hash used for constant-ish timing when username does not exist.
     */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private AdminModel $adminModel;

    public function __construct(?AdminModel $adminModel = null)
    {
        $this->adminModel = $adminModel ?? model(AdminModel::class);
    }

    /**
     * Attempt admin authentication.
     *
     * @return array{ok: bool, admin: ?array, message: string}
     */
    public function attempt(string $username, string $password, string $ip): array
    {
        $normalizedUsername = strtolower(trim($username));
        $safeLogUsername    = $normalizedUsername !== '' ? mb_substr($normalizedUsername, 0, 50) : '(empty)';
        $nowTs              = time();
        $nowStr             = date('Y-m-d H:i:s', $nowTs);

        if ($normalizedUsername === '' || $password === '' || strlen($password) > self::MAX_PASSWORD_LENGTH) {
            password_verify('x', self::DUMMY_HASH);
            log_message('notice', 'Admin login failed for username={username} ip={ip}', [
                'username' => $safeLogUsername,
                'ip'       => $ip,
            ]);

            return [
                'ok'      => false,
                'admin'   => null,
                'message' => self::GENERIC_ERROR,
            ];
        }

        $admin = $this->adminModel->findByUsername($normalizedUsername);

        if ($admin === null) {
            // Equalize timing with a real password_verify call.
            password_verify($password, self::DUMMY_HASH);
            log_message('notice', 'Admin login failed for username={username} ip={ip}', [
                'username' => $safeLogUsername,
                'ip'       => $ip,
            ]);

            return [
                'ok'      => false,
                'admin'   => null,
                'message' => self::GENERIC_ERROR,
            ];
        }

        // Check active flag (return same generic error).
        if ((int) ($admin['is_active'] ?? 0) !== 1) {
            password_verify($password, self::DUMMY_HASH);
            log_message('notice', 'Admin login failed for username={username} ip={ip}', [
                'username' => $safeLogUsername,
                'ip'       => $ip,
            ]);

            return [
                'ok'      => false,
                'admin'   => null,
                'message' => self::GENERIC_ERROR,
            ];
        }

        // Check lockout window (return same generic error without revealing lock status).
        $lockedUntilRaw = $admin['locked_until'] ?? null;
        if (! empty($lockedUntilRaw)) {
            $lockedUntilTs = strtotime((string) $lockedUntilRaw);
            if ($lockedUntilTs !== false && $lockedUntilTs > $nowTs) {
                password_verify($password, self::DUMMY_HASH);
                log_message('notice', 'Admin login failed for username={username} ip={ip}', [
                    'username' => $safeLogUsername,
                    'ip'       => $ip,
                ]);

                return [
                    'ok'      => false,
                    'admin'   => null,
                    'message' => self::GENERIC_ERROR,
                ];
            }
        }

        if (! password_verify($password, (string) $admin['password_hash'])) {
            $attempts = (int) ($admin['failed_attempts'] ?? 0);
            // If a previous lockout has expired, restart the counter from 1.
            if (! empty($lockedUntilRaw)) {
                $prevLockedTs = strtotime((string) $lockedUntilRaw);
                if ($prevLockedTs !== false && $prevLockedTs <= $nowTs) {
                    $attempts = 0;
                }
            }
            $attempts++;

            $update = ['failed_attempts' => $attempts];
            if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                $update['locked_until'] = date('Y-m-d H:i:s', $nowTs + self::LOCKOUT_SECONDS);
            } else {
                $update['locked_until'] = null;
            }

            $this->adminModel->update((int) $admin['id'], $update);

            log_message('notice', 'Admin login failed for username={username} ip={ip}', [
                'username' => $safeLogUsername,
                'ip'       => $ip,
            ]);

            return [
                'ok'      => false,
                'admin'   => null,
                'message' => self::GENERIC_ERROR,
            ];
        }

        // Success: reset failure counters and record last_login_at.
        $this->adminModel->update((int) $admin['id'], [
            'failed_attempts' => 0,
            'locked_until'    => null,
            'last_login_at'   => $nowStr,
        ]);

        log_message('info', 'Admin login succeeded for username={username} ip={ip}', [
            'username' => $safeLogUsername,
            'ip'       => $ip,
        ]);

        $fresh = $this->adminModel->find((int) $admin['id']) ?? $admin;

        return [
            'ok'      => true,
            'admin'   => $fresh,
            'message' => 'Berhasil masuk ke Admin Dashboard.',
        ];
    }

    /**
     * Build the isolated admin session array.
     *
     * @return array{id: int, username: string, name: string, logged_in_at: int, last_activity: int}
     */
    public function buildSessionPayload(array $admin, ?int $now = null): array
    {
        $ts = $now ?? time();

        return [
            'id'            => (int) $admin['id'],
            'username'      => (string) $admin['username'],
            'name'          => (string) $admin['name'],
            'logged_in_at'  => $ts,
            'last_activity' => $ts,
        ];
    }

    /**
     * Change password for an authenticated admin.
     *
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function changePassword(
        int $adminId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        $admin = $this->adminModel->find($adminId);
        if ($admin === null || (int) ($admin['is_active'] ?? 0) !== 1) {
            return [
                'ok'      => false,
                'message' => 'Akun admin tidak ditemukan atau tidak aktif.',
                'errors'  => [],
            ];
        }

        $errors = [];

        if ($currentPassword === '' || strlen($currentPassword) > self::MAX_PASSWORD_LENGTH || ! password_verify($currentPassword, (string) $admin['password_hash'])) {
            $errors['current_password'] = 'Password saat ini salah.';
        }

        $newLen = strlen($newPassword);
        if ($newLen < self::MIN_PASSWORD_LENGTH || $newLen > self::MAX_PASSWORD_LENGTH) {
            $errors['new_password'] = 'Password baru harus antara 12 hingga 72 karakter.';
        }

        if ($confirmPassword === '' || $newPassword !== $confirmPassword) {
            $errors['new_password_confirm'] = 'Konfirmasi password baru tidak cocok.';
        }

        if ($errors !== []) {
            return [
                'ok'      => false,
                'message' => 'Gagal memperbarui password. Periksa kembali isian kamu.',
                'errors'  => $errors,
            ];
        }

        $this->adminModel->update($adminId, [
            'password_hash'   => password_hash($newPassword, PASSWORD_DEFAULT),
            'failed_attempts' => 0,
            'locked_until'    => null,
        ]);

        log_message('info', 'Admin password changed for username={username}', [
            'username' => (string) $admin['username'],
        ]);

        return [
            'ok'      => true,
            'message' => 'Password admin berhasil diperbarui.',
            'errors'  => [],
        ];
    }

    /**
     * Validate current session('admin') against timeouts and active DB record.
     */
    public function validateActiveSession(?array $sessionAdmin, ?int $now = null): ?array
    {
        if (! is_array($sessionAdmin) || empty($sessionAdmin['id'])) {
            return null;
        }

        $ts           = $now ?? time();
        $loggedInAt   = (int) ($sessionAdmin['logged_in_at'] ?? 0);
        $lastActivity = (int) ($sessionAdmin['last_activity'] ?? 0);

        if ($loggedInAt <= 0 || ($ts - $loggedInAt) >= self::ABSOLUTE_LIFETIME_SECONDS) {
            return null;
        }

        if ($lastActivity <= 0 || ($ts - $lastActivity) >= self::IDLE_TIMEOUT_SECONDS) {
            return null;
        }

        $admin = $this->adminModel->find((int) $sessionAdmin['id']);
        if ($admin === null || (int) ($admin['is_active'] ?? 0) !== 1) {
            return null;
        }

        return $admin;
    }
}
