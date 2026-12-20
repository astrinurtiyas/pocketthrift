<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminResetPassword extends BaseCommand
{
    use AdminCommandTrait;

    protected $group       = 'PocketThrift';
    protected $name        = 'admin:reset-password';
    protected $description = 'Reset the password for an existing admin account.';
    protected $usage       = 'admin:reset-password {username}';
    protected $arguments   = [
        'username' => 'The admin username to update.',
    ];

    public function run(array $params)
    {
        $rawUsername = $params[0] ?? CLI::prompt('Username');
        $username    = $this->normalizeUsername((string) $rawUsername);

        $adminModel = model(AdminModel::class);
        $admin      = $adminModel->findByUsername($username);

        if ($admin === null) {
            CLI::error(sprintf('Admin "%s" not found.', $username));

            return EXIT_ERROR;
        }

        $password = $this->promptConfirmedPassword();
        if ($password === null) {
            return EXIT_USER_INPUT;
        }

        $adminModel->update((int) $admin['id'], [
            'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
            'failed_attempts' => 0,
            'locked_until'    => null,
        ]);

        CLI::write(sprintf('Password updated and lockout cleared for admin "%s".', $username), 'green');

        return EXIT_SUCCESS;
    }
}
