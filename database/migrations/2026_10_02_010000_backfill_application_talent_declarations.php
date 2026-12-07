<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('applications as a')
            ->join('application_types as t', 't.type_id', '=', 'a.type_id')
            ->leftJoin('performer_profiles as p', 'p.user_id', '=', 'a.user_id')
            ->leftJoin('performer_talents as pt', function ($join) {
                $join->on('pt.profile_id', '=', 'p.profile_id')->on('pt.category_id', '=', 'a.talent_category_id');
            })
            ->where('t.code', 'audition_recruitment')
            ->whereNotNull('a.talent_category_id')
            ->select('a.application_id', 'a.talent_category_id', 'pt.proficiency_level')
            ->get();

        foreach ($rows as $row) {
            DB::table('application_talent_declarations')->updateOrInsert(
                ['application_id' => $row->application_id, 'category_id' => $row->talent_category_id],
                [
                    'proficiency_level' => $row->proficiency_level ?: 'Intermediate',
                    'is_primary' => true,
                    'source' => 'Legacy Application Backfill',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('application_talent_declarations')->where('source', 'Legacy Application Backfill')->delete();
    }
};
