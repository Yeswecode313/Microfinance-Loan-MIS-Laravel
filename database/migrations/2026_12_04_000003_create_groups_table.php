<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('centre_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->unique();
            // leader_member_id references members, which is created by the
            // members migration (000004). The foreign key is attached there
            // so this migration can run first in the contract order.
            $table->unsignedBigInteger('leader_member_id')->nullable();
            $table->string('meeting_day')->nullable();
            $table->time('meeting_time')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
