<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;

/**
 * The hosted release is code-only. The first authorized write can provision
 * its own new tables. Never run migrations on a read or alter existing data.
 */
final class StudentRecordsSchema
{
    private static function create(string $table, \Closure $definition): void
    {
        if (Schema::hasTable($table)) {
            return;
        }
        try {
            Schema::create($table, $definition);
        } catch (QueryException $e) {
            // Concurrent first use on MySQL.
            if (($e->errorInfo[1] ?? null) !== 1050) {
                throw $e;
            }
        }
    }

    public static function training(): void
    {
        self::create('training_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120);
            $t->string('venue', 160);
            $t->string('troupe_name');
            $t->unsignedBigInteger('trainer_id')->nullable()->index();
            $t->date('session_date')->index();
            $t->time('starts_at');
            $t->time('ends_at');
            $t->unsignedSmallInteger('break_minutes')->default(0);
            $t->char('slot', 64)->unique();
            $t->string('sheet_path')->nullable();
            foreach (['created', 'closed', 'certified', 'uploaded'] as $action) {
                $t->unsignedBigInteger($action.'_by')->nullable();
                $t->dateTime($action.'_at')->nullable();
            }
        });
        self::create('training_roster', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('user_id')->index();
            $t->unique(['session_id', 'user_id']);
            foreach (['in', 'out'] as $part) {
                $t->dateTime('scan_'.$part)->nullable();
                $t->unsignedBigInteger('scan_'.$part.'_by')->nullable();
                $t->time('corrected_'.$part)->nullable();
            }
            $t->string('reason', 300)->nullable();
            $t->string('review_note', 300)->nullable();
            foreach (['excused', 'corrected', 'verified', 'returned'] as $action) {
                $t->unsignedBigInteger($action.'_by')->nullable();
                $t->dateTime($action.'_at')->nullable();
            }
        });
    }

    public static function trainingCancellations(): void
    {
        self::create('training_cancellations', function (Blueprint $t) {
            $t->unsignedBigInteger('session_id')->primary();
            $t->unsignedBigInteger('cancelled_by');
            $t->dateTime('cancelled_at');
            $t->string('reason', 300);
        });
    }

    public static function qrVerifications(): void
    {
        self::create('training_qr_verifications', function (Blueprint $t) {
            $t->unsignedBigInteger('roster_id')->primary();
            $t->unsignedBigInteger('verified_by');
            $t->dateTime('verified_at');
        });
    }

    public static function archive(): void
    {
        self::create('student_archive_actions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('officer_id');
            $t->string('action', 12);
            $t->dateTime('recorded_at');
        });
    }

    /** Only extend the existing enum. Older installations may already use a string column. */
    public static function archivedApplicationStatus(): void
    {
        $field = DB::selectOne("SHOW COLUMNS FROM applications LIKE 'status'");
        $enum = "enum('Pending','Under Review','Evaluation','Incomplete','Approved','Rejected')";
        if (str_contains($field->Type, "'Archived'") || preg_match('/^varchar\(([1-9][0-9]+)\)$/', $field->Type)) {
            return;
        }
        if ($field->Type !== $enum || $field->Null !== 'NO' || $field->Default !== 'Pending') {
            throw new \RuntimeException('Review the application status column before extending it.');
        }

        // Append at the end to retain all existing status ordinals. Never copy the table.
        DB::statement("ALTER TABLE applications
            MODIFY status ENUM('Pending','Under Review','Evaluation','Incomplete','Approved','Rejected','Archived')
            NOT NULL DEFAULT 'Pending', ALGORITHM=INPLACE, LOCK=NONE");
    }

    public static function budgets(): void
    {
        self::create('stipend_budget_revisions', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('budget_year');
            $t->string('campus', 32);
            $t->unsignedInteger('revision');
            $t->unique(['campus', 'budget_year', 'revision']);
            $t->decimal('allocation', 14, 2);
            $t->string('reference', 150);
            $t->unsignedBigInteger('officer_id');
            $t->dateTime('recorded_at');
        });
    }
}
