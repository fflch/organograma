<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cópia local de LOCALIZAPESSOA (tipvinext = 'Servidor Designado') do replicado
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes');
            $table->string('nompes')->nullable();
            $table->unsignedInteger('codset')->index();
            $table->string('nomabvset')->nullable();
            $table->string('nomfnc')->nullable();
            $table->string('tipvinext')->nullable();
            $table->string('sitatl', 1)->nullable();
            $table->string('codfncetr')->nullable();
            $table->date('dtainivin')->nullable();
            $table->string('codema')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designacoes');
    }
};
