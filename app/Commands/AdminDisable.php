<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminDisable extends BaseCommand
{
    use AdminCommandTrait;

    protected $group       = 'PocketThrift';
    protected $name        = 'admin:disable';
    protected $description = 'Disable an admin account so it cannot sign in.';
    protected $usage       = 'admin:disable {username}';
    protected $arguments   = [
        'username' => 'The admin username to disable.',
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

        $adminModel->update((int) $admin['id'], ['is_active' => 0]);

        CLI::write(sprintf('Admin "%s" disabled.', $username), 'yellow');

        return EXIT_SUCCESS;
    }
}
