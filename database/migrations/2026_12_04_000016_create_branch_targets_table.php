<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('period');
            $table->decimal('target_disbursement', 15, 2);
            $table->decimal('target_collection', 15, 2);
            $table->unsignedInteger('target_new_members');
            $table->decimal('target_savings', 15, 2);
            // User foreign key is attached in the users migration (000017):
            // the users table is created after this table in the contract order.
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unique(['branch_id', 'period']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_targets');
    }
};
