<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $eventStatuses = ['draft', 'registration_open', 'registration_closed', 'completed', 'cancelled'];

        Schema::create('events', function (Blueprint $table) use ($eventStatuses) {
            $table->id();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');
            // Все даты — в UTC
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedInteger('max_participants');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->enum('status', $eventStatuses)->default('draft');
            $table->string('cancel_reason', 1000)->nullable();
            // Базовое имя файла изображения; версии: {image}-400.webp и {image}-1200.webp
            $table->string('image', 64)->nullable();
            // Версия записи для оптимистической блокировки
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('starts_at');
            $table->index(['status', 'registration_ends_at']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE events
            ADD CONSTRAINT events_max_participants_positive CHECK (max_participants > 0),
            ADD CONSTRAINT events_ends_after_starts CHECK (ends_at > starts_at),
            ADD CONSTRAINT events_registration_period_valid CHECK (registration_ends_at >= registration_starts_at),
            ADD CONSTRAINT events_cancel_reason_required CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL)
        SQL);

        // История смены статусов; changed_by = NULL означает «Система»
        Schema::create('event_status_changes', function (Blueprint $table) use ($eventStatuses) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->enum('from_status', $eventStatuses)->nullable();
            $table->enum('to_status', $eventStatuses);
            $table->foreignId('changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('comment', 1000)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event_id', 'created_at']);
        });

        // Регистрации команд на мероприятия
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->enum('status', [
                'confirmed', 'waitlisted', 'cancelled_by_team', 'removed_by_admin', 'event_cancelled', 'waitlist_expired',
            ]);
            // Учитываемый размер команды (денормализация, см. decisions.md):
            // для подтверждённой = число строк в registration_members, для листа ожидания — текущий состав
            $table->unsignedSmallInteger('team_size');
            // Время постановки в лист ожидания — порядок очереди (FIFO)
            $table->timestamp('waitlisted_at', 6)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 1000)->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index(['event_id', 'status', 'waitlisted_at']);
        });

        // Не более одной действующей (подтверждённой или в листе ожидания) регистрации команды на мероприятие
        DB::statement(<<<'SQL'
            ALTER TABLE event_registrations
            ADD COLUMN active_team_id BIGINT UNSIGNED
                GENERATED ALWAYS AS (IF(status IN ('confirmed', 'waitlisted'), team_id, NULL)) STORED,
            ADD UNIQUE INDEX event_registrations_active_unique (event_id, active_team_id),
            ADD CONSTRAINT event_registrations_team_size_positive CHECK (team_size > 0)
        SQL);

        // Снимок состава подтверждённой регистрации и отметки присутствия
        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('event_registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // NULL — присутствие ещё не отмечено
            $table->boolean('attended')->nullable();
            $table->timestamp('attendance_marked_at')->nullable();
            $table->timestamps();

            $table->unique(['registration_id', 'user_id']);
            $table->index(['user_id', 'attended']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_status_changes');
        Schema::dropIfExists('events');
    }
};
