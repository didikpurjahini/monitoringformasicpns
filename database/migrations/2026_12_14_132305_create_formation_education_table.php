<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFormationEducationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
            Schema::create('formation_educations', function (Blueprint $table) {
                $table->id();
            
                $table->foreignId('formation_id')
                    ->constrained()
                    ->cascadeOnDelete();
            
                $table->string('education_level')->nullable();
                $table->string('study_program');
            
                $table->timestamps();
            
                $table->index('study_program');
            });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('formation_education');
    }
}
