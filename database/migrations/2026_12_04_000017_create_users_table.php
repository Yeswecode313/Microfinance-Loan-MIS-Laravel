<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'branch_manager', 'field_officer', 'auditor', 'viewer'])->default('viewer');
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->rememberToken();
            $table->timestamps();
        });

        // The users table is created after loans, collection_sheets and
        // branch_targets in the contract order, so their user foreign keys
        // are attached here, once this table exists.
        Schema::table('loans', function (Blueprint $table): void {
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('disbursed_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('write_off_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('collection_sheets', function (Blueprint $table): void {
            $table->foreign('posted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('branch_targets', function (Blueprint $table): void {
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['disbursed_by']);
            $table->dropForeign(['write_off_by']);
        });

        Schema::table('collection_sheets', function (Blueprint $table): void {
            $table->dropForeign(['posted_by']);
        });

        Schema::table('branch_targets', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
        });

        Schema::dropIfExists('users');
    }
};
