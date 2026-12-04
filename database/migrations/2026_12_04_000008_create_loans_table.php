<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('loan_products')->cascadeOnDelete();
            $table->string('loan_no')->unique();
            $table->decimal('principal', 15, 2);
            // Snapshot of the product terms at approval: schedule
            // generation uses these frozen values, never re-reads the product.
            $table->decimal('interest_rate', 5, 2);
            $table->enum('interest_method', ['flat', 'declining']);
            $table->unsignedSmallInteger('term_months');
            $table->date('application_date');
            $table->date('disbursement_date')->nullable();
            $table->enum('status', ['applied', 'approved', 'disbursed', 'active', 'arrears', 'closed', 'written_off'])->default('applied');
            $table->decimal('outstanding_principal', 15, 2)->default('0.00');
            $table->decimal('outstanding_interest', 15, 2)->default('0.00');
            // User foreign keys are attached in the users migration
            // (000017): the users table is created after loans in the
            // contract order, so the constraints cannot be declared here.
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('disbursed_by')->nullable();
            $table->text('write_off_reason')->nullable();
            $table->unsignedBigInteger('write_off_by')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
