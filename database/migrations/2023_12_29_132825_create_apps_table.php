<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('apps')) {
            return;
        }

        Schema::create('apps', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('key')->nullable()->unique();
            $table->string('secret');
            $table->string('name')->nullable();
            $table->boolean('enabled')->default(true);
            $table->boolean('enable_client_messages')->default(false);
            $table->boolean('enable_user_authentication')->default(false);
            $table->integer('max_connections')->default(-1);
            $table->integer('max_backend_events_per_sec')->default(-1);
            $table->integer('max_client_events_per_sec')->default(-1);
            $table->integer('max_read_req_per_sec')->default(-1);
            $table->integer('max_presence_members_per_channel')->default(-1);
            $table->integer('max_presence_member_size_in_kb')->default(-1);
            $table->integer('max_channel_name_length')->default(-1);
            $table->integer('max_event_channels_at_once')->default(-1);
            $table->integer('max_event_name_length')->default(-1);
            $table->integer('max_event_payload_in_kb')->default(-1);
            $table->integer('max_event_batch_size')->default(-1);
            $table->json('webhooks')->nullable();
        });
    }

    public function down(): void
    {
        // Soketi may own this table and its credentials, even after rollback.
    }
};
