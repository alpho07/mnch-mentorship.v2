<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'name_display')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('name_display', 10)->nullable()->after('last_name'); // first | last | both
            });
        }
    }

    public function down(): void
    {
    }
};
