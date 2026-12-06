<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reglas de avisos por proyecto (bloque A): "por este evento, avisar a este tipo de
     * destinatario". Evento y destinatario son enums en código. Si un proyecto nunca
     * guardó reglas, se usan las de config('arena.notifications.default_rules').
     */
    public function up(): void
    {
        Schema::create('project_notification_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_project')->constrained('projects')->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('recipient', 30);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_project', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_notification_rules');
    }
};
