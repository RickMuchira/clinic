<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A failed login may match no facility or no user.
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->uuid('facility_id')->nullable()->change();
            $table->uuid('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->uuid('facility_id')->nullable(false)->change();
            $table->uuid('user_id')->nullable(false)->change();
        });
    }
};
