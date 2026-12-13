<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove simulated/mock omnichannel threads (sim_*) so only real customer chats remain.
     */
    public function up(): void
    {
        if (Schema::hasTable('chat_messages')) {
            DB::table('chat_messages')
                ->where(function ($q) {
                    $q->where('session_id', 'like', '%:sim_%')
                      ->orWhere('customer_name', 'like', 'คุณพลอย%');
                    if (Schema::hasColumn('chat_messages', 'channel_thread_id')) {
                        $q->orWhere('channel_thread_id', 'like', '%:sim_%');
                    }
                    if (Schema::hasColumn('chat_messages', 'sender_external_id')) {
                        $q->orWhere('sender_external_id', 'like', 'sim_%');
                    }
                })
                ->delete();
        }

        if (Schema::hasTable('social_conversations')) {
            DB::table('social_conversations')
                ->where(function ($q) {
                    $q->where('external_user_id', 'like', 'sim_%')
                      ->orWhere('thread_key', 'like', '%:sim_%')
                      ->orWhere('customer_name', 'like', 'คุณพลอย%');
                })
                ->delete();
        }
    }

    public function down(): void
    {
        // Mock data intentionally not restored
    }
};
