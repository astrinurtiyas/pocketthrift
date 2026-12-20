<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminCreate extends BaseCommand
{
    use AdminCommandTrait;

    protected $group       = 'PocketThrift';
    protected $name        = 'admin:create';
    protected $description = 'Create a new admin account interactively.';
    protected $usage       = 'admin:create [username]';
    protected $arguments   = [
        'username' => 'Optional lowercase username (a-z, 0-9, _, ., -, length 3-50).',
    ];

    public function run(array $params)
    {
        $rawUsername = $params[0] ?? CLI::prompt('Username');
        $username    = $this->normalizeUsername((string) $rawUsername);

        if (! $this->isValidUsername($username)) {
            CLI::error('Invalid username. Use 3-50 chars: lowercase letters, digits, "_", ".", or "-".');

            return EXIT_USER_INPUT;
        }

        $adminModel = model(AdminModel::class);
        if ($adminModel->findByUsername($username) !== null) {
            CLI::error(sprintf('Admin username "%s" already exists.', $username));

            return EXIT_ERROR;
        }

        $name = trim((string) CLI::prompt('Display name'));
        if ($name === '' || mb_strlen($name) > 120) {
            CLI::error('Display name is required and must be at most 120 characters.');

            return EXIT_USER_INPUT;
        }

        $password = $this->promptConfirmedPassword();
        if ($password === null) {
            return EXIT_USER_INPUT;
        }

        $adminModel->insert([
            'username'        => $username,
            'name'            => $name,
            'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
            'is_active'       => 1,
            'failed_attempts' => 0,
            'locked_until'    => null,
        ]);

        CLI::write(sprintf('Admin account "%s" created successfully.', $username), 'green');

        return EXIT_SUCCESS;
    }
}
