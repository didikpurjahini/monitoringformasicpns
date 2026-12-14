<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceAuditColumnsToApplicantStatSnapshotsTable extends Migration
{
    public function up()
    {
        Schema::table('applicant_stat_snapshots', function (Blueprint $table) {
            $table->string('source_name')->nullable()->after('captured_at');
            $table->text('source_url')->nullable()->after('source_name');
            $table->dateTime('source_published_at')->nullable()->after('source_url');
            $table->char('source_hash', 64)->nullable()->after('source_published_at');
        });
    }

    public function down()
    {
        Schema::table('applicant_stat_snapshots', function (Blueprint $table) {
            $table->dropColumn([
                'source_name',
                'source_url',
                'source_published_at',
                'source_hash',
            ]);
        });
    }
}
