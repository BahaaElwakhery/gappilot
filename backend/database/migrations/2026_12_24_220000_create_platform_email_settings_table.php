<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_email_settings', function (Blueprint $table) {
            $table->id();

            $table->string('provider', 40)->default('smtp');
            $table->string('transport', 40)->default('smtp');

            $table->string('host')->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->string('encryption', 20)->nullable();

            $table->text('username')->nullable();
            $table->text('password')->nullable();

            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();

            $table->boolean('enabled')->default(false);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 30)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_email_settings');
    }
};
