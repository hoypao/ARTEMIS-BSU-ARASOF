<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_organizations', function (Blueprint $table) {
            $table->string('approval_reference', 150)->nullable()->after('proposal_summary');
            $table->text('collaboration_scope')->nullable()->after('approval_reference');
            $table->text('joint_committee')->nullable()->after('collaboration_scope');
            $table->string('evaluation_reference', 150)->nullable()->after('moa_expiry_date');
        });
    }

    public function down(): void
    {
        Schema::table('partner_organizations', function (Blueprint $table) {
            $table->dropColumn(['approval_reference','collaboration_scope','joint_committee','evaluation_reference']);
        });
    }
};
