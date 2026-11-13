<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('maquinaria_id')->nullable()->constrained('maquinarias')->nullOnDelete();
            $table->date('purchase_date')->index();
            $table->string('item_name', 160);
            $table->text('description')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_amount', 14, 2);
            $table->string('payment_status', 20)->default('pendiente')->index();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pagos_compras', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 24)->nullable()->unique();
            $table->foreignId('compra_id')->constrained('compras')->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('periodos_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trabajador_id')->constrained('trabajadores')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('agreed_amount', 14, 2);
            $table->decimal('deductions', 14, 2)->default(0);
            $table->decimal('total_due', 14, 2);
            $table->string('payment_status', 20)->default('pendiente')->index();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['trabajador_id', 'period_start', 'period_end']);
        });

        Schema::create('pagos_trabajadores', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 24)->nullable()->unique();
            $table->foreignId('periodo_pago_id')->constrained('periodos_pago')->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 14, 2);
            $table->string('payment_type', 20)->default('pago');
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_trabajadores');
        Schema::dropIfExists('periodos_pago');
        Schema::dropIfExists('pagos_compras');
        Schema::dropIfExists('compras');
    }
};
