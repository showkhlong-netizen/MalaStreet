<?php

use App\Services\OmnichannelChatService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Upgrade existing Messenger payment/slip confirmation messages
     * (e.g. "ส่งการชำระเงินจำนวน ฿200.00") and paired legacy placeholders
     * into structured slip_card entries cleanly.
     */
    public function up(): void
    {
        if (!Schema::hasTable('chat_messages') || !Schema::hasColumn('chat_messages', 'message_type')) {
            return;
        }

        /** @var OmnichannelChatService $svc */
        $svc = app(OmnichannelChatService::class);

        $paymentRows = DB::table('chat_messages')
            ->where(function ($q) {
                $q->where('message', 'like', '%ส่งการชำระเงินจำนวน%')
                    ->orWhere('message', 'like', '%โอนเงินจำนวน%')
                    ->orWhere('message', 'like', '%sent a payment of%')
                    ->orWhere('message', 'like', '%ตรวจสอบยืนยันสลิปธนาคารแล้ว%');
            })
            ->get(['id', 'session_id', 'message', 'meta_payload', 'created_at']);

        $slipSessions = [];
        foreach ($paymentRows as $pr) {
            $parsed = $svc->classifyMetaPaymentSlipEvent((string) ($pr->message ?? ''));
            if (!$parsed) {
                continue;
            }
            $sess = (string) ($pr->session_id ?? '');
            $slipSessions[$sess][] = [
                'ts' => strtotime((string) ($pr->created_at ?? '')) ?: 0,
                'payer' => $parsed['payer'] ?? null,
                'amount' => $parsed['amount'] ?? null,
            ];

            $existingMeta = json_decode((string) ($pr->meta_payload ?? '{}'), true);
            if (!is_array($existingMeta)) {
                $existingMeta = [];
            }

            DB::table('chat_messages')
                ->where('id', $pr->id)
                ->update([
                    'message_type' => 'slip_card',
                    'message' => $parsed['message'],
                    'meta_payload' => json_encode(array_filter(array_merge($existingMeta, [
                        'card_type' => 'bank_slip_verified',
                        'title' => $parsed['title'],
                        'payer' => $parsed['payer'],
                        'amount' => $parsed['amount'],
                        'method' => $parsed['method'],
                        'raw_text' => $parsed['raw_text'],
                    ])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
        }

        if (empty($slipSessions)) {
            return;
        }

        $legacyCards = DB::table('chat_messages')
            ->where(function ($q) {
                $q->where('message', '[ข้อความจาก Facebook]')
                    ->orWhere('message', 'like', '[การ์ดหรือสื่อพิเศษจาก%')
                    ->orWhere('message', '[สื่อแนบจาก Facebook]');
            })
            ->get(['id', 'session_id', 'created_at', 'image_url']);

        foreach ($legacyCards as $lc) {
            $sess = (string) ($lc->session_id ?? '');
            $ts = strtotime((string) ($lc->created_at ?? '')) ?: 0;
            $matched = null;
            $bestDiff = PHP_INT_MAX;
            foreach ($slipSessions[$sess] ?? [] as $ev) {
                $diff = abs($ev['ts'] - $ts);
                if ($diff <= 900 && $diff < $bestDiff) {
                    $bestDiff = $diff;
                    $matched = $ev;
                }
            }
            if (!$matched) {
                continue;
            }

            $payer = $matched['payer'] ?? '';
            $amt = $matched['amount'] ?? '';
            DB::table('chat_messages')
                ->where('id', $lc->id)
                ->update([
                    'message_type' => 'slip_card',
                    'message' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว' . ($amt !== '' ? " · ฿{$amt}" : ''),
                    'meta_payload' => json_encode(array_filter([
                        'card_type' => 'bank_slip_verified',
                        'title' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว',
                        'payer' => $payer !== '' ? $payer : null,
                        'amount' => $amt !== '' ? $amt : null,
                        'method' => 'สลิปโอนเงินธนาคาร',
                        'note' => 'Meta API ส่งการ์ดสลิปยืนยันการโอนเป็นโหมดพิเศษ (ดูรายละเอียดสลิปหรือภาพเต็มใน Meta Business Suite)',
                    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
        }
    }

    public function down(): void
    {
        // Backfill intentionally left in readable slip_card format
    }
};
