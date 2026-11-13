<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('egresos', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 24)->nullable()->unique();
            $table->date('expense_date')->index();
            $table->string('category', 80)->index();
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->string('beneficiary', 160)->nullable();
            $table->foreignId('maquinaria_id')->nullable()->constrained('maquinarias')->nullOnDelete();
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egresos');
    }
};
