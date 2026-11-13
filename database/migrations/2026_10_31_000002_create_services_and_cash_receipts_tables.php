<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->string('service_number', 24)->nullable()->unique();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('maquinaria_id')->constrained('maquinarias')->restrictOnDelete();
            $table->date('work_date')->index();
            $table->string('service_type', 120);
            $table->string('location', 160)->nullable();
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 40);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_amount', 14, 2);
            $table->text('observations')->nullable();
            $table->string('status', 20)->default('pendiente')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cobros', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 24)->nullable()->unique();
            $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('movimientos_financieros', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 10)->index();
            $table->decimal('amount', 14, 2);
            $table->date('movement_date')->index();
            $table->string('category', 100);
            $table->string('description');
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->timestamp('voided_at')->nullable()->index();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_type', 'source_id']);
            $table->index(['movement_date', 'direction', 'voided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_financieros');
        Schema::dropIfExists('cobros');
        Schema::dropIfExists('servicios');
    }
};
