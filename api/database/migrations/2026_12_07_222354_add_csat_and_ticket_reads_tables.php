<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedTinyInteger('satisfaction_rating')->nullable()->after('is_active');
            $table->text('satisfaction_comment')->nullable()->after('satisfaction_rating');
        });

        Schema::create('ticket_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_read_at');
            $table->unique(['user_id', 'ticket_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_reads');

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['satisfaction_rating', 'satisfaction_comment']);
        });
    }
};
