<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('tax_id', 40)->nullable()->unique();
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->string('locality', 120)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maquinarias', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('type', 100);
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('identifier', 80)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('status', 30)->default('disponible')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('trabajadores', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 160);
            $table->string('identity_number', 40)->nullable()->unique();
            $table->string('phone', 40)->nullable();
            $table->string('position', 120)->nullable();
            $table->date('hire_date')->nullable();
            $table->string('remuneration_type', 30);
            $table->decimal('agreed_rate', 12, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('tax_id', 40)->nullable()->unique();
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->string('type', 100)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('trabajadores');
        Schema::dropIfExists('maquinarias');
        Schema::dropIfExists('clientes');
    }
};
