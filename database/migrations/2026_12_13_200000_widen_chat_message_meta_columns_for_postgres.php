<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widen Meta CDN image URL and external message ID columns so PostgreSQL never truncates long Graph API values.
     */
    public function up(): void
    {
        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                if (Schema::hasColumn('chat_messages', 'image_url')) {
                    $table->text('image_url')->nullable()->change();
                }
                if (Schema::hasColumn('chat_messages', 'external_message_id')) {
                    $table->string('external_message_id', 255)->nullable()->change();
                }
                if (Schema::hasColumn('chat_messages', 'channel_thread_id')) {
                    $table->string('channel_thread_id', 255)->nullable()->change();
                }
                if (Schema::hasColumn('chat_messages', 'sender_name')) {
                    $table->string('sender_name', 255)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('social_conversations')) {
            Schema::table('social_conversations', function (Blueprint $table) {
                if (Schema::hasColumn('social_conversations', 'customer_name')) {
                    $table->string('customer_name', 255)->nullable()->change();
                }
                if (Schema::hasColumn('social_conversations', 'thread_key')) {
                    $table->string('thread_key', 255)->change();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                if (Schema::hasColumn('chat_messages', 'image_url')) {
                    $table->string('image_url', 500)->nullable()->change();
                }
                if (Schema::hasColumn('chat_messages', 'external_message_id')) {
                    $table->string('external_message_id', 120)->nullable()->change();
                }
                if (Schema::hasColumn('chat_messages', 'channel_thread_id')) {
                    $table->string('channel_thread_id', 140)->nullable()->change();
                }
                if (Schema::hasColumn('chat_messages', 'sender_name')) {
                    $table->string('sender_name', 120)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('social_conversations')) {
            Schema::table('social_conversations', function (Blueprint $table) {
                if (Schema::hasColumn('social_conversations', 'customer_name')) {
                    $table->string('customer_name', 120)->nullable()->change();
                }
                if (Schema::hasColumn('social_conversations', 'thread_key')) {
                    $table->string('thread_key', 140)->change();
                }
            });
        }
    }
};
