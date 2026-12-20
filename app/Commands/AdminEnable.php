<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminEnable extends BaseCommand
{
    use AdminCommandTrait;

    protected $group       = 'PocketThrift';
    protected $name        = 'admin:enable';
    protected $description = 'Re-enable a disabled admin account.';
    protected $usage       = 'admin:enable {username}';
    protected $arguments   = [
        'username' => 'The admin username to enable.',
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

        $adminModel->update((int) $admin['id'], [
            'is_active'       => 1,
            'failed_attempts' => 0,
            'locked_until'    => null,
        ]);

        CLI::write(sprintf('Admin "%s" enabled.', $username), 'green');

        return EXIT_SUCCESS;
    }
}
