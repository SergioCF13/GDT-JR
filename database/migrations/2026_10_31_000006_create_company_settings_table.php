<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 160)->default('Gestión de Maquinaria');
            $table->string('logo_path')->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('currency', 10)->default('Bs');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones');
    }
};
