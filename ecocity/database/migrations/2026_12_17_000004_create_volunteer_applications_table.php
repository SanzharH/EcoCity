<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Предварительные заявки волонтёров с публичной страницы /volunteer
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email', 191)->index();
            $table->string('phone', 12);
            $table->enum('participation_format', ['individual', 'team']);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete();
            // Удобное время — три независимых флага (1НФ, без списков в одном поле)
            $table->boolean('prefers_weekday_morning')->default(false);
            $table->boolean('prefers_weekday_evening')->default(false);
            $table->boolean('prefers_weekend')->default(false);
            $table->text('comment')->nullable();
            $table->timestamp('consented_at');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('reject_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            // Пользователь, созданный при одобрении
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE volunteer_applications
            ADD CONSTRAINT volunteer_applications_team_name_required
                CHECK (participation_format = 'individual' OR team_name IS NOT NULL),
            ADD CONSTRAINT volunteer_applications_time_selected
                CHECK (prefers_weekday_morning OR prefers_weekday_evening OR prefers_weekend)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
