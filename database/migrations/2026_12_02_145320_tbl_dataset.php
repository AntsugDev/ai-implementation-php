<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create("dataset", function (Blueprint $table) {
            $table->id();
            $table->string("prodotto")->nullable();
            $table->string("tipo")->nullable();
            $table->string("marca")->nullable();
            $table->float("prezzo")->nullable();
            $table->float("sconto_percentuale")->nullable();
            $table->integer("quantita_scaffale")->nullable();
            $table->integer("quantita_magazzino")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("dataset");
    }
};
