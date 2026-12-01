<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('login_personalizaciones')) {
            return;
        }

        Schema::table('login_personalizaciones', function (Blueprint $table): void {
            if (! Schema::hasColumn('login_personalizaciones', 'external_link_text')) {
                $table->string('external_link_text', 100)->nullable();
            }

            if (! Schema::hasColumn('login_personalizaciones', 'external_link_url')) {
                $table->string('external_link_url', 2048)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('login_personalizaciones')) {
            return;
        }

        Schema::table('login_personalizaciones', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['external_link_text', 'external_link_url'],
                fn (string $column): bool => Schema::hasColumn('login_personalizaciones', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
