<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('rekam_medis_histori', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekam_medis_id')
                ->constrained('rekam_medis')
                ->onDelete('cascade');
            $table->enum('role_type', ['admin', 'admin_rs', 'perawat', 'dokter']);
            $table->text('diagnosis');
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained(); // User yang input
            $table->timestamps();

            // Unique constraint: satu rekam medis hanya bisa punya 1 histori per role
            $table->unique(['rekam_medis_id', 'role_type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('rekam_medis_histori');
    }
};
