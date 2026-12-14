<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('analytics_events')) {
            return;
        }

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('event_type', 32);
            $table->string('entity_type', 32)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('path', 255);
            $table->string('title', 255)->nullable();
            $table->string('locale', 8)->default('vi');
            $table->char('visitor_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event_type', 'created_at'], 'analytics_events_type_created_idx');
            $table->index(['event_type', 'entity_id', 'created_at'], 'analytics_events_type_entity_created_idx');
            $table->index(['event_type', 'path', 'created_at'], 'analytics_events_type_path_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
