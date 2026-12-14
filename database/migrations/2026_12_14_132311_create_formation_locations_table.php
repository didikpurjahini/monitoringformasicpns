<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFormationLocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
            Schema::create('formation_locations', function (Blueprint $table) {
                $table->id();
            
                $table->foreignId('formation_id')
                    ->constrained()
                    ->cascadeOnDelete();
            
                $table->string('province')->nullable();
                $table->string('regency')->nullable();
                $table->string('work_unit')->nullable();
            
                $table->timestamps();
            });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('formation_locations');
    }
}
