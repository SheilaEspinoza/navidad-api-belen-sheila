<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recursos', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('nombre', 60)->unique();
            $t->string('categoria');
            $t->unsignedInteger('cantidad');
            $t->unsignedInteger('stock_minimo');
            $t->string('estado');
            $t->unsignedInteger('cantidad_pendiente')->nullable();
            $t->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recursos');
    }
};
