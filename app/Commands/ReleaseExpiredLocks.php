<?php

namespace App\Commands;

use App\Services\StockLockService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ReleaseExpiredLocks extends BaseCommand
{
    protected $group       = 'PocketThrift';
    protected $name        = 'locks:release';
    protected $description = 'Release expired unpaid 15-minute checkout locks back to available stock.';

    public function run(array $params)
    {
        $service  = new StockLockService();
        $released = $service->releaseExpired();

        CLI::write(sprintf('Released %d expired checkout lock(s).', $released), 'green');
    }
}
