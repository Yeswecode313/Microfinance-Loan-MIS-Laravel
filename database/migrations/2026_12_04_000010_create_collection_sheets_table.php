<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_sheets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('centre_id')->constrained()->cascadeOnDelete();
            $table->date('collection_date');
            $table->string('prepared_by');
            $table->enum('status', ['draft', 'final', 'posted'])->default('draft');
            $table->timestamp('posted_at')->nullable();
            // User foreign key is attached in the users migration (000017):
            // the users table is created after this table in the contract order.
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_sheets');
    }
};
