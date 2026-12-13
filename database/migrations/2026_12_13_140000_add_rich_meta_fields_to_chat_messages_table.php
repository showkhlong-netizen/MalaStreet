<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add message_type, sender_name, and meta_payload columns to chat_messages
     * so Meta system notices, transfer/PromptPay cards, and real admin/page sender names render cleanly.
     */
    public function up(): void
    {
        if (!Schema::hasTable('chat_messages')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_messages', 'sender_name')) {
                $table->string('sender_name', 120)->nullable()->after('sender');
            }
            if (!Schema::hasColumn('chat_messages', 'message_type')) {
                $table->string('message_type', 32)->default('text')->after('message')->index();
            }
            if (!Schema::hasColumn('chat_messages', 'meta_payload')) {
                $table->text('meta_payload')->nullable()->after('image_url');
            }
        });

        // Backfill already-synced Meta system notices so they no longer look like shop chat bubbles
        $noticeRows = DB::table('chat_messages')
            ->where(function ($q) {
                $q->where('message', 'like', 'Messenger automatically created%')
                    ->orWhere('message', 'like', 'เพิ่มป้ายอัตโนมัติแล้ว:%')
                    ->orWhere('message', 'like', 'เราสร้างกิจกรรมของลูกค้าเป้าหมาย%')
                    ->orWhere('message', 'like', 'We automatically created a lead event%');
            })
            ->get(['id', 'session_id', 'message', 'created_at']);

        $transferThreads = [];
        foreach ($noticeRows as $nr) {
            $rawMsg = trim((string) ($nr->message ?? ''));
            $isTransferNotice = stripos($rawMsg, 'transfer request') !== false;
            $displayMsg = $rawMsg;
            $subText = '';

            if ($isTransferNotice) {
                $displayMsg = 'ระบบ Messenger สร้างคำขอโอนเงินให้อัตโนมัติ';
                $subText = $rawMsg;
                $transferThreads[(string) ($nr->session_id ?? '')][] = strtotime((string) ($nr->created_at ?? '')) ?: 0;
            }

            DB::table('chat_messages')
                ->where('id', $nr->id)
                ->update([
                    'message_type' => 'system',
                    'message' => $displayMsg,
                    'meta_payload' => json_encode(array_filter([
                        'system_event' => $isTransferNotice ? 'meta_transfer_request' : 'meta_activity_notice',
                        'raw_text' => $rawMsg,
                        'sub_text' => $subText !== '' ? $subText : null,
                    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
        }

        // Backfill legacy '[ข้อความจาก Facebook]' fallbacks that correlate with Meta transfer requests
        $fbPlaceholders = DB::table('chat_messages')
            ->where('message', '[ข้อความจาก Facebook]')
            ->get(['id', 'session_id', 'created_at']);

        foreach ($fbPlaceholders as $fp) {
            $sess = (string) ($fp->session_id ?? '');
            $ts = strtotime((string) ($fp->created_at ?? '')) ?: 0;
            $matchedTransfer = false;
            foreach ($transferThreads[$sess] ?? [] as $tTs) {
                if (abs($tTs - $ts) <= 300) {
                    $matchedTransfer = true;
                    break;
                }
            }

            if ($matchedTransfer) {
                DB::table('chat_messages')
                    ->where('id', $fp->id)
                    ->update([
                        'message_type' => 'transfer_card',
                        'message' => 'ส่งคำขอให้โอนแล้ว · PromptPay',
                        'meta_payload' => json_encode([
                            'card_type' => 'promptpay_transfer',
                            'title' => 'ส่งคำขอให้โอนแล้ว',
                            'method' => 'PromptPay',
                            'note' => 'Meta API ไม่ส่งเลขบัญชีส่วนตัวใน API (ดูเลขบัญชีเต็มได้ใน Meta Business Suite)',
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('chat_messages')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table) {
            foreach (['meta_payload', 'message_type', 'sender_name'] as $col) {
                if (Schema::hasColumn('chat_messages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
