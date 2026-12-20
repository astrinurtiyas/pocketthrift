<?php

namespace App\Commands;

use CodeIgniter\CLI\CLI;

trait AdminCommandTrait
{
    private function normalizeUsername(string $username): string
    {
        return strtolower(trim($username));
    }

    private function isValidUsername(string $username): bool
    {
        return preg_match('/^[a-z0-9_.-]{3,50}$/', $username) === 1;
    }

    private function isValidAdminPassword(string $password): bool
    {
        $len = strlen($password);

        return $len >= 12 && $len <= 72;
    }

    /**
     * Prompt for a password twice. Hides input via stty on POSIX systems.
     * On Windows (where CLI hidden input is unavailable), warns that input is visible.
     */
    private function promptConfirmedPassword(): ?string
    {
        $canHide = PHP_OS_FAMILY !== 'Windows'
            && function_exists('shell_exec')
            && function_exists('stream_isatty')
            && @stream_isatty(STDIN);

        if (! $canHide) {
            CLI::write(
                'WARNING: Hidden password input is not available on this terminal. Your typing WILL be visible.',
                'yellow'
            );
        }

        $first  = $this->readPasswordLine('Password (12-72 chars): ', $canHide);
        $second = $this->readPasswordLine('Confirm password: ', $canHide);

        if ($first !== $second) {
            CLI::error('Passwords do not match.');

            return null;
        }

        if (! $this->isValidAdminPassword($first)) {
            CLI::error('Password must be between 12 and 72 characters.');

            return null;
        }

        return $first;
    }

    private function readPasswordLine(string $label, bool $hide): string
    {
        if (! $hide) {
            CLI::print($label);
            $line = fgets(STDIN);

            return $line === false ? '' : rtrim($line, "\r\n");
        }

        CLI::print($label);
        $oldMode = trim((string) shell_exec('stty -g 2>/dev/null'));
        shell_exec('stty -echo 2>/dev/null');

        try {
            $line = fgets(STDIN);
        } finally {
            if ($oldMode !== '') {
                shell_exec('stty ' . escapeshellarg($oldMode) . ' 2>/dev/null');
            } else {
                shell_exec('stty echo 2>/dev/null');
            }
            CLI::newLine();
        }

        return $line === false ? '' : rtrim($line, "\r\n");
    }
}
