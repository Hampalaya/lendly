<?php

namespace App\Console\Commands;

use Database\Seeders\MarketplaceWorkflowSeeder;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SeedMarketplaceSamples extends Command
{
    protected $signature = 'marketplace:seed-samples
        {--member=* : Existing member ID. Repeat for each account participating in the sample workflows}';

    protected $description = 'Add sample marketplace listings and rentals using selected existing member accounts';

    public function handle(MarketplaceWorkflowSeeder $seeder): int
    {
        $members = $this->option('member');
        if (count($members) < 2 || array_filter($members, fn ($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false)) {
            $this->error('Pass at least two distinct existing member IDs, for example --member=12 --member=27.');

            return self::INVALID;
        }

        try {
            $result = $seeder->seedFor(array_map('intval', $members));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info("Created {$result['created']} listings with connected sample workflows. Skipped {$result['skipped']} existing listings.");
        if (count($members) === 2 && $result['created'] > 0) {
            $this->line('A third selected member adds a waitlist example.');
        }

        return self::SUCCESS;
    }
}
