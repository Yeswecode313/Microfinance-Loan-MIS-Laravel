<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('centre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('member_no')->unique();
            $table->string('full_name');
            $table->string('nid_no');
            $table->string('phone');
            $table->string('address');
            $table->date('date_of_birth');
            $table->string('guardian_name')->nullable();
            $table->enum('status', ['active', 'inactive', 'closed'])->default('active');
            $table->timestamps();
        });

        // Attach the groups.leader_member_id foreign key now that the
        // members table exists (groups are created before members in the
        // contract order, so the constraint could not be declared there).
        Schema::table('groups', function (Blueprint $table): void {
            $table->foreign('leader_member_id')->references('id')->on('members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table): void {
            $table->dropForeign(['leader_member_id']);
        });

        Schema::dropIfExists('members');
    }
};
