<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('excuse_letter_requests', function (Blueprint $table) {
            $table->string('adviser_email', 254)->nullable();
            $table->char('receipt_token_hash', 64)->nullable()->unique();
            $table->dateTime('forwarded_at')->nullable();
            $table->dateTime('acknowledged_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('excuse_letter_requests', function (Blueprint $table) {
            $table->dropUnique(['receipt_token_hash']);
            $table->dropColumn(['adviser_email','receipt_token_hash','forwarded_at','acknowledged_at']);
        });
    }
};
