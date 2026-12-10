<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cópia local de LOCALIZAPESSOA: servidores, docentes, estagiários (ativos) e docentes aposentados de cada setor
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pessoas', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes');
            $table->string('nompes')->nullable();
            $table->unsignedInteger('codset')->index();
            $table->string('tipvinext')->nullable();
            $table->string('nomfnc')->nullable();
            $table->string('codema')->nullable();
            $table->string('numtelfmt')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pessoas');
    }
};
