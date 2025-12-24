<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up()
    {
        Schema::create('rekam_medis', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('poli');
            $table->string('djpj');
            $table->text('diagnosis'); // Diagnosis dari admin
            $table->string('penjamin');
            $table->tinyInteger('sep')->default(1); // 1=Ya, 0=Tidak
            $table->tinyInteger('jenis')->default(1); // 1=Rawat Jalan, 0=Rawat Inap
            $table->enum('status_validasi', ['menunggu', 'sebagian', 'cocok', 'tidak_cocok'])
                ->default('menunggu');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rekam_medis');
    }
};
