<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSyncRunsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
            Schema::create('sync_runs', function (Blueprint $table) {
                $table->id();
            
                $table->string('event_id')->nullable();
                $table->string('status')->default('running');
            
                $table->unsignedInteger('records_received')->default(0);
                $table->text('error_message')->nullable();
            
                $table->dateTime('started_at');
                $table->dateTime('finished_at')->nullable();
                $table->string('payload_path')->nullable();
                $table->string('payload_sha256', 64)->nullable();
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
        Schema::dropIfExists('sync_runs');
    }
}
