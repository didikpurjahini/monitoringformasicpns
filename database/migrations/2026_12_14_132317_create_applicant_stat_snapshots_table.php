<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateApplicantStatSnapshotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
            Schema::create('applicant_stat_snapshots', function (Blueprint $table) {
                $table->id();
            
                $table->foreignId('agency_id')
                    ->constrained()
                    ->cascadeOnDelete();
            
                $table->unsignedInteger('applicants')->nullable();
                $table->unsignedInteger('submitted')->nullable();
            
                $table->dateTime('captured_at');
            
                $table->timestamps();
            
                $table->index(['agency_id', 'captured_at']);
            });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('applicant_stat_snapshots');
    }
}
