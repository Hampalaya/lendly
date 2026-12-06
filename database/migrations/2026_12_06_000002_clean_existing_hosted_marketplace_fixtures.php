<?php

use App\Services\HostedMarketplaceCleanup;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(HostedMarketplaceCleanup::class)->run();
    }

    public function down(): void
    {
        // Keep the corrected catalog and archived QA fixtures when rolling back code.
    }
};
