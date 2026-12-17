<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->text('description')->nullable();
            // Капитан хранится одним столбцом — в команде физически не может быть двух капитанов.
            // У расформированной команды капитана нет (NULL).
            $table->foreignId('captain_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('disbanded_at')->nullable()->index();
            $table->timestamps();
        });

        // Ключ уникальности названия: нижний регистр, обрезанные края, схлопнутые пробелы.
        // Для расформированной команды ключ = NULL, а NULL в UNIQUE-индексе не конфликтуют —
        // так MySQL эмулирует частичный уникальный индекс «только среди активных команд».
        DB::statement(<<<'SQL'
            ALTER TABLE teams
            ADD COLUMN name_key VARCHAR(50)
                GENERATED ALWAYS AS (
                    IF(disbanded_at IS NULL, LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')), NULL)
                ) STORED AFTER name,
            ADD UNIQUE INDEX teams_name_key_unique (name_key)
        SQL);

        // История членства: запись не удаляется, а закрывается датой и причиной
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable()->index();
            $table->enum('leave_reason', ['left', 'removed_by_captain', 'removed_by_admin', 'blocked', 'team_disbanded'])->nullable();
            $table->timestamps();

            $table->index(['team_id', 'left_at']);
        });

        // Не более одного активного членства на пользователя: ключ = user_id только у открытой записи
        DB::statement(<<<'SQL'
            ALTER TABLE team_members
            ADD COLUMN active_user_id BIGINT UNSIGNED
                GENERATED ALWAYS AS (IF(left_at IS NULL, user_id, NULL)) STORED,
            ADD UNIQUE INDEX team_members_active_user_unique (active_user_id),
            ADD CONSTRAINT team_members_left_after_joined CHECK (left_at IS NULL OR left_at >= joined_at),
            ADD CONSTRAINT team_members_reason_with_left CHECK ((left_at IS NULL) = (leave_reason IS NULL))
        SQL);

        // Заявки на вступление в команду
        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'annulled'])->default('pending');
            $table->string('message', 1000)->nullable();
            $table->string('review_comment', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        // Не более одной заявки «на рассмотрении» от пользователя в одну команду
        DB::statement(<<<'SQL'
            ALTER TABLE team_join_requests
            ADD COLUMN pending_user_id BIGINT UNSIGNED
                GENERATED ALWAYS AS (IF(status = 'pending', user_id, NULL)) STORED,
            ADD UNIQUE INDEX team_join_requests_pending_unique (team_id, pending_user_id)
        SQL);

        // Приглашения: в БД хранится только SHA-256 хеш токена
        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE team_invites
            ADD CONSTRAINT team_invites_max_uses_positive CHECK (max_uses > 0),
            ADD CONSTRAINT team_invites_uses_within_limit CHECK (uses <= max_uses)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
