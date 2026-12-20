<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminList extends BaseCommand
{
    protected $group       = 'PocketThrift';
    protected $name        = 'admin:list';
    protected $description = 'List all admin accounts (without sensitive fields).';

    public function run(array $params)
    {
        $admins = model(AdminModel::class)
            ->orderBy('id', 'ASC')
            ->findAll();

        if ($admins === []) {
            CLI::write('No admin accounts found. Create one with: php spark admin:create', 'yellow');

            return EXIT_SUCCESS;
        }

        $rows = [];
        foreach ($admins as $admin) {
            $rows[] = [
                $admin['username'],
                $admin['name'],
                (int) $admin['is_active'] === 1 ? 'Yes' : 'No',
                $admin['last_login_at'] ?: 'Never',
            ];
        }

        CLI::table($rows, ['Username', 'Name', 'Active', 'Last Login']);

        return EXIT_SUCCESS;
    }
}
