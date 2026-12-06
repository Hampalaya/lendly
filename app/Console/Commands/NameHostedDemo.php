<?php

namespace App\Console\Commands;

use App\Services\HostedMarketplaceCleanup;
use Illuminate\Console\Command;

class NameHostedDemo extends Command
{
    protected $signature = 'demo:name-hosted {--apply : Replace untouched numbered fixture names with fictional Filipino names}';

    protected $description = 'Preview or rename only the hosted demonstration members';

    public function handle(HostedMarketplaceCleanup $cleanup): int
    {
        $count = $cleanup->renameHostedAccounts((bool) $this->option('apply'));
        $this->info(($this->option('apply') ? 'Renamed ' : 'Would rename ').$count.' hosted demo members.');
        $this->line('Fictional Filipino names only. Existing custom names, credentials and verification are preserved.');

        return self::SUCCESS;
    }
}
