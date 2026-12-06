<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->unsignedSmallInteger('hosted_sample_number')->nullable()->unique();
        });

        foreach (['listing_conversations', 'rental_requests'] as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->json('conversation_names')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['listing_conversations', 'rental_requests'] as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn('conversation_names'));
        }

        Schema::table('listings', function (Blueprint $table) {
            $table->dropUnique(['hosted_sample_number']);
            $table->dropColumn('hosted_sample_number');
        });
    }
};
