<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropUnique('clientes_tax_id_unique');
            $table->dropColumn(['tax_id', 'phone', 'address', 'locality', 'notes']);
        });

        Schema::table('trabajadores', function (Blueprint $table) {
            $table->dropUnique('trabajadores_identity_number_unique');
            $table->dropColumn([
                'identity_number',
                'phone',
                'position',
                'hire_date',
                'remuneration_type',
                'agreed_rate',
            ]);
            $table->renameColumn('full_name', 'name');
        });
    }

    public function down(): void
    {
        Schema::table('trabajadores', function (Blueprint $table) {
            $table->renameColumn('name', 'full_name');
            $table->string('identity_number', 40)->nullable()->unique();
            $table->string('phone', 40)->nullable();
            $table->string('position', 120)->nullable();
            $table->date('hire_date')->nullable();
            $table->string('remuneration_type', 30)->default('mensual');
            $table->decimal('agreed_rate', 12, 2)->default(0);
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('tax_id', 40)->nullable()->unique();
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->string('locality', 120)->nullable();
            $table->text('notes')->nullable();
        });
    }
};
