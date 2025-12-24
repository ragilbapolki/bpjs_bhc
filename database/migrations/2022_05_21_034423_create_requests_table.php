<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->string('method');
            $table->string('uri');
            $table->ipAddress('ip')->nullable();
            $table->timestamp('visit_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('requests');
    }
}
