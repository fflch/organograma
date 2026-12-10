<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cópia local da tabela SETOR do replicado (atualizada por organograma:atualizar)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setores', function (Blueprint $table) {
            $table->unsignedInteger('codset')->primary();
            $table->string('tipset')->nullable();
            $table->string('nomabvset')->nullable();
            $table->string('nomset')->nullable();
            $table->unsignedInteger('codsetspe')->nullable();
            $table->string('codhieset')->nullable()->index();
            $table->integer('ordhztogn')->nullable();
            $table->string('stavalogn', 1)->nullable();
            $table->date('dtacriset')->nullable();
            $table->date('dtadtvset')->nullable();
            $table->string('codema')->nullable();
            $table->string('numtelref')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setores');
    }
};
