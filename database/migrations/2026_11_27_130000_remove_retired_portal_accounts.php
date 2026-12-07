<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $accounts = DB::table('users')
                ->whereIn('role', ['pathfit_faculty', 'college_dean', 'tao_central'])
                ->lockForUpdate()
                ->get(['user_id', 'email']);

            if ($accounts->isEmpty()) {
                return;
            }

            DB::table('login_attempts')->whereIn('email', $accounts->pluck('email'))->delete();

            // Account-owned records follow existing foreign keys. Applications,
            // appeal records and their history retain their rows and outcomes.
            DB::table('users')->whereIn('user_id', $accounts->pluck('user_id'))->delete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Deleted portal accounts cannot be restored by a rollback.');
    }
};
