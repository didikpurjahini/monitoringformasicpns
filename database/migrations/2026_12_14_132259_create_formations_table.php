<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFormationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
       
            Schema::create('formations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agency_id')
                    ->constrained()
                    ->cascadeOnDelete();
            
                $table->string('external_id')->unique();
                $table->string('position_name');
                $table->string('formation_type')->default('CPNS');
            
                $table->unsignedInteger('quota')->default(0);
                $table->string('status')->nullable();
            
                $table->json('raw_payload')->nullable();
            
                $table->timestamps();
            
                $table->index('position_name');
                $table->index('quota');
            });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('formations');
    }
}
