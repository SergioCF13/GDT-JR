<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recibos_cobro', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 24)->nullable()->unique();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('total_amount', 14, 2);
            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('cobros', function (Blueprint $table) {
            $table->foreignId('recibo_cobro_id')
                ->nullable()
                ->after('servicio_id')
                ->constrained('recibos_cobro')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cobros', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recibo_cobro_id');
        });

        Schema::dropIfExists('recibos_cobro');
    }
};
