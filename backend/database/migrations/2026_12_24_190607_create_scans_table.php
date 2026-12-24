<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('project_id');
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('requested_url', 2048);
            $table->string('status', 16)->default('queued');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('failure_code', 100)->nullable();
            $table->json('result_metadata')->nullable();
            $table->timestamps();

            $table->foreign(
                ['organization_id', 'project_id'],
                'scans_tenant_project_fk'
            )->references(
                ['organization_id', 'id']
            )->on('projects')->cascadeOnDelete();

            $table->index(['organization_id', 'status']);
            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scans');
    }
};
