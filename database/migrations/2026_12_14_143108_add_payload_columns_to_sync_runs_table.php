<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPayloadColumnsToSyncRunsTable extends Migration
{
    public function up()
    {
        Schema::table('sync_runs', function (Blueprint $table) {

            if (!Schema::hasColumn('sync_runs', 'payload_path')) {
                $table->string('payload_path')->nullable();
            }

            if (!Schema::hasColumn('sync_runs', 'payload_sha256')) {
                $table->char('payload_sha256', 64)->nullable();
            }

        });
    }

    public function down()
    {
        Schema::table('sync_runs', function (Blueprint $table) {

            if (Schema::hasColumn('sync_runs', 'payload_sha256')) {
                $table->dropColumn('payload_sha256');
            }

            if (Schema::hasColumn('sync_runs', 'payload_path')) {
                $table->dropColumn('payload_path');
            }

        });
    }
}
