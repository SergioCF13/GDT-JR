<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otros_ingresos', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 24)->nullable()->unique();
            $table->date('income_date')->index();
            $table->string('category', 100);
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->string('payer', 160)->nullable();
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otros_ingresos');
    }
};
