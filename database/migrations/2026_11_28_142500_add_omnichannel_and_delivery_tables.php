<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'external_platform')) {
                    $table->string('external_platform', 40)->nullable()->after('order_type')->index();
                }
                if (!Schema::hasColumn('orders', 'external_order_id')) {
                    $table->string('external_order_id', 100)->nullable()->after('external_platform')->index();
                }
                if (!Schema::hasColumn('orders', 'external_payload')) {
                    $table->text('external_payload')->nullable()->after('delivery_note');
                }
            });
        }

        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('chat_messages', 'channel')) {
                    $table->string('channel', 32)->default('web')->after('session_id')->index();
                }
                if (!Schema::hasColumn('chat_messages', 'channel_thread_id')) {
                    $table->string('channel_thread_id', 140)->nullable()->after('channel')->index();
                }
                if (!Schema::hasColumn('chat_messages', 'sender_external_id')) {
                    $table->string('sender_external_id', 120)->nullable()->after('ip_address');
                }
                if (!Schema::hasColumn('chat_messages', 'external_message_id')) {
                    $table->string('external_message_id', 120)->nullable()->after('sender_external_id')->index();
                }
            });
        }

        if (!Schema::hasTable('social_conversations')) {
            Schema::create('social_conversations', function (Blueprint $table) {
                $table->id();
                $table->string('channel', 32)->index(); // web, line, facebook, instagram, tiktok, grabfood, shopeefood, lineman
                $table->string('thread_key', 140)->unique();
                $table->string('external_user_id', 120)->nullable()->index();
                $table->string('customer_name', 120)->nullable();
                $table->string('customer_phone', 50)->nullable()->index();
                $table->unsignedBigInteger('linked_order_id')->nullable()->index();
                $table->string('linked_order_no', 100)->nullable()->index();
                $table->text('last_message')->nullable();
                $table->string('last_message_sender', 20)->nullable();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->integer('unread_count')->default(0);
                $table->boolean('is_ai_enabled')->default(true);
                $table->text('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('social_conversations')) {
            Schema::dropIfExists('social_conversations');
        }

        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                foreach (['external_message_id', 'sender_external_id', 'channel_thread_id', 'channel'] as $col) {
                    if (Schema::hasColumn('chat_messages', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['external_payload', 'external_order_id', 'external_platform'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
