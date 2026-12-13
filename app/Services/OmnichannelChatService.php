<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\CustomerReward;
use App\Models\InventoryDaily;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Models\UploadedMedia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OmnichannelChatService
{
    public function resolveGeminiKey(): ?string
    {
        $key = env('GEMINI_API_KEY') ?: config('services.gemini.key') ?: Setting::get('gemini_api_key');
        return $key ? trim((string) $key) : null;
    }

    /**
     * Hybrid Free-Tier AI Chat Reply shared across Web Chat, LINE OA, Meta (FB/IG), TikTok, and Admin Drafts.
     */
    public function generateSmartReply(
        ?string $userMessage,
        ?string $imageUrl,
        ?Order $order,
        string $threadOrSessionKey,
        ?int $excludeMessageId = null,
        ?string $channel = 'web'
    ): string {
        $instantReply = $this->tryZeroQuotaDbReply($userMessage, $imageUrl, $order);
        if (!empty($instantReply)) {
            return $instantReply;
        }

        $apiKey = $this->resolveGeminiKey();
        if (!empty($apiKey) && (!empty($userMessage) || !empty($imageUrl))) {
            try {
                $aiReply = $this->callGeminiChat(
                    $userMessage,
                    $imageUrl,
                    $order,
                    $threadOrSessionKey,
                    $apiKey,
                    $excludeMessageId,
                    $channel
                );
                if (!empty($aiReply)) {
                    return $aiReply;
                }
            } catch (\Throwable $e) {
                Log::warning('Omnichannel Gemini Chat AI Error, falling back to rule-based reply: ' . $e->getMessage());
            }
        }

        return $this->getRuleBasedReply($userMessage, $imageUrl, $order);
    }

    public function tryZeroQuotaDbReply(?string $userMessage, ?string $imageUrl, ?Order $order): ?string
    {
        if (!empty($imageUrl) || empty($userMessage)) {
            return null;
        }

        $userText = mb_strtolower(trim($userMessage), 'UTF-8');
        if (mb_strlen($userText, 'UTF-8') > 80) {
            return null;
        }

        if ((str_contains($userText, 'เปิดกี่โมง') || str_contains($userText, 'ปิดกี่โมง') || str_contains($userText, 'เวลาเปิด'))
            && !str_contains($userText, 'เมนู') && !str_contains($userText, 'สั่ง')) {
            return '📍 ร้านหม่าล่าสตรีท เปิดบริการทุกวัน 16:00 - 23:00 น. (อยู่หน้าตลาดสตรีทฟู้ด ใกล้สี่แยก มีที่จอดรถหน้าร้านครับ) 🍢🔥';
        }

        if (preg_match('/0[689]\d{8}/', str_replace(['-', ' '], '', $userText), $pm)
            && (str_contains($userText, 'แต้ม') || str_contains($userText, 'สะสม') || str_contains($userText, 'กี่แต้ม'))) {
            $reward = CustomerReward::where('phone', $pm[0])->first();
            $pts = $reward ? (int) $reward->points : 0;
            $need = max(0, 5 - $pts);
            return "เบอร์ {$pm[0]} มีแต้มสะสมปัจจุบัน {$pts} แต้มครับ (สะสมครบ 5 แต้มแลกฟรี 1 ไม้ • " . ($need === 0 ? 'พร้อมแลกฟรีได้เลย!' : "ขาดอีก {$need} แต้ม") . ') 🎁';
        }

        return null;
    }

    public function callGeminiChat(
        ?string $userMessage,
        ?string $imageUrl,
        ?Order $order,
        string $threadOrSessionKey,
        string $apiKey,
        ?int $excludeMessageId = null,
        ?string $channel = 'web'
    ): ?string {
        $products = Product::orderBy('sort_order')
            ->get(['name', 'price_per_stick', 'stock_sticks', 'is_available']);
        $menuStockSummary = $products
            ->filter(fn ($p) => $p->is_available && (int) $p->stock_sticks > 0)
            ->take(20)
            ->map(fn ($p) => "{$p->name} (฿" . number_format((float) $p->price_per_stick, 0) . "/ไม้, เหลือ {$p->stock_sticks})")
            ->implode(', ');
        $outOfStockList = $products
            ->filter(fn ($p) => !$p->is_available || (int) $p->stock_sticks <= 0)
            ->pluck('name')
            ->take(8)
            ->implode(', ');

        $rewardContext = '';
        if ($order) {
            $order->loadMissing('items');
            $itemsSummary = $order->items
                ? $order->items->map(fn ($it) => $it->product_name . ' x' . ($it->quantity_sticks ?? $it->quantity ?? 1))->implode(', ')
                : '-';
            $statusMap = [
                'pending' => 'รอร้านค้ายืนยันคำสั่งซื้อ',
                'confirmed' => 'ร้านรับออเดอร์แล้ว กำลังรอคิวขึ้นเตา',
                'cooking' => '🔥 กำลังย่างเตาถ่าน / ต้มซุปในครัว',
                'ready' => '🎉 ทำเสร็จแล้ว พร้อมให้รับที่หน้าร้านได้เลยครับ!',
                'completed' => '✅ ส่งมอบอาหารเรียบร้อยแล้ว',
                'cancelled' => '❌ ยกเลิกคำสั่งซื้อแล้ว',
            ];
            $statusText = $statusMap[$order->status] ?? $order->status;
            $orderTotal = $order->total_amount ?? $order->subtotal ?? 0;
            $payLabel = ($order->payment_status === 'paid') ? 'ชำระเงินแล้ว' : 'รอชำระเงิน';
            $orderContext = "ข้อมูลออเดอร์ของลูกค้าที่กำลังคุยอยู่:\n"
                . "- รหัสออเดอร์: {$order->order_no}\n"
                . "- หมายเลขคิว: คิวที่ {$order->queue_number}\n"
                . "- สถานะปัจจุบัน: {$statusText} ({$payLabel})\n"
                . '- ยอดรวม: ฿' . number_format((float) $orderTotal, 2) . "\n"
                . "- รายการอาหาร: {$itemsSummary}";

            if (!empty($order->customer_phone)) {
                $reward = CustomerReward::where('phone', $order->customer_phone)->first();
                if ($reward) {
                    $rewardContext = "\n- แต้มสะสมลูกค้า ({$order->customer_phone}): {$reward->points} แต้ม (ครบ 5 แต้มแลกฟรี 1 ไม้)";
                }
            }
        } else {
            $orderContext = 'ลูกค้ายังไม่มีออเดอร์ในระบบ กำลังเลือกดูเมนูหรือสอบถามข้อมูลทั่วไป';
            if (!empty($userMessage) && preg_match('/0[689]\d{8}/', str_replace(['-', ' '], '', $userMessage), $pm)) {
                $reward = CustomerReward::where('phone', $pm[0])->first();
                $pts = $reward ? (int) $reward->points : 0;
                $rewardContext = "\n- แต้มสะสมลูกค้า ({$pm[0]}): {$pts} แต้ม (ครบ 5 แต้มแลกฟรี 1 ไม้)";
            }
        }

        $channelMeta = SocialConversation::getChannelMeta($channel);
        $channelNote = ($channel && $channel !== 'web')
            ? "\n- ช่องทางที่ลูกค้าทักเข้ามา: {$channelMeta['label']}"
            : '';

        $systemInstruction = "คุณคือ \"น้องหม่าล่า\" แอดมิน AI อัจฉริยะประจำร้าน \"หม่าล่าสตรีท (Mala Street)\" 🍢🔥\n"
            . "ทำหน้าที่บริการลูกค้า พูดคุยสุภาพ อบอุ่น เป็นมิตร น่ารัก มีหางเสียง \"ครับ/ยินดีให้บริการครับ\" และใส่อีโมจิอาหาร เช่น 🍢🔥🌶️🍲✨ อย่างเหมาะสม\n\n"
            . "[ข้อมูลร้านค้า & สต็อกสดปัจจุบัน]\n"
            . "- ชื่อร้าน: ร้านหม่าล่าสตรีท (Mala Street)\n"
            . "- สโลแกน: เผ็ดชา ต้นตำรับ ไม้เดียว ปิ้งย่าง น้ำจิ้มสูตรพิเศษ\n"
            . "- เวลาเปิดบริการ: เปิดทุกวัน 16:00 - 23:00 น.\n"
            . "- พิกัด/ที่อยู่: หน้าตลาดสตรีทฟู้ด ใกล้สี่แยก มีที่จอดรถหน้าร้านสะดวกสบาย\n"
            . "- รูปแบบอาหาร: หม่าล่าปิ้งย่างเตาถ่าน, ต้มซุปหม่าล่า (ขั้นต่ำ 45 บาท ฟรีน้ำซุป หากไม่ถึง 45 บาท บวกค่าน้ำซุป 5 บาท), ของทานเล่น\n"
            . "- ระดับความเผ็ด: เผ็ดน้อย, เผ็ดกลาง, เผ็ดมาก, เผ็ดชาสะใจ (แยกพริกได้)\n"
            . '- เมนูพร้อมขาย & สต็อกสดตอนนี้: ' . ($menuStockSummary ?: 'เนื้อโคขุน, หมูสามชั้นพันเห็ดเข็มทอง, ลูกชิ้น, ไส้กรอกไก่') . "\n"
            . (!empty($outOfStockList) ? "- เมนูที่หมดชั่วคราว: {$outOfStockList}\n" : '')
            . "\n[ข้อมูลลูกค้า]\n"
            . "{$orderContext}{$rewardContext}{$channelNote}\n\n"
            . "[กฎการตอบ]\n"
            . "1. ตอบให้ตรงประเด็น ชัดเจน สุภาพ กระชับ (1-3 ประโยคเป็นหลัก ไม่ตอบยาวเกินไป)\n"
            . "2. หากลูกค้าถามเรื่องคิว สถานะออเดอร์ สต็อกสินค้าคงเหลือ หรือแต้มสะสม ให้ใช้ข้อมูลจริงข้างต้นตอบอย่างแม่นยำ\n"
            . "3. หากลูกค้าส่งรูปภาพ (เช่น สลิปโอนเงิน หรือรูปอาหาร) ให้ตรวจสอบรายละเอียดหลักในภาพแล้วตอบรับอย่างสุภาพ\n"
            . "4. หากลูกค้าถามเรื่องที่เกินขอบเขต หรือต้องการคุยกับเจ้าของร้าน ให้แจ้งว่าทางร้านบันทึกเรื่องไว้ให้แล้ว แอดมินจะติดต่อกลับโดยตรงครับ";

        $hasThreadCol = Schema::hasColumn('chat_messages', 'channel_thread_id');
        $historyQuery = ChatMessage::query();
        if ($order && !empty($order->order_no)) {
            $historyQuery->where('order_no', $order->order_no);
        } elseif ($hasThreadCol && str_contains($threadOrSessionKey, ':')) {
            $historyQuery->where('channel_thread_id', $threadOrSessionKey);
        } else {
            $historyQuery->where('session_id', $threadOrSessionKey);
        }
        if ($excludeMessageId) {
            $historyQuery->where('id', '<', $excludeMessageId);
        }
        $recentMsgs = $historyQuery
            ->orderBy('id', 'desc')
            ->take(4)
            ->get()
            ->reverse();

        $contents = [];
        foreach ($recentMsgs as $m) {
            $role = ($m->sender === 'customer') ? 'user' : 'model';
            $text = $m->message ?: ($m->image_url ? '[แนบรูปภาพ]' : '');
            if (!empty($text)) {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        $currentParts = [];
        if (!empty($userMessage)) {
            $currentParts[] = ['text' => $userMessage];
        }
        if (!empty($imageUrl)) {
            $parsedUrl = parse_url($imageUrl, PHP_URL_PATH) ?: $imageUrl;
            $relPath = ltrim($parsedUrl, '/');
            $localPath = public_path($relPath);
            $inlineMime = null;
            $inlineBase64 = null;

            if (is_file($localPath) && filesize($localPath) < 4000000) {
                $inlineMime = mime_content_type($localPath) ?: 'image/jpeg';
                $inlineBase64 = base64_encode(file_get_contents($localPath));
            } else {
                $mediaKey = str_starts_with($relPath, 'media/') ? substr($relPath, 6) : $relPath;
                $mediaRecord = UploadedMedia::findByKey($mediaKey);
                if ($mediaRecord && !empty($mediaRecord->data_base64)) {
                    $inlineMime = $mediaRecord->mime_type ?: 'image/jpeg';
                    $inlineBase64 = $mediaRecord->data_base64;
                }
            }

            if ($inlineBase64) {
                $currentParts[] = [
                    'inline_data' => [
                        'mime_type' => $inlineMime,
                        'data' => $inlineBase64,
                    ],
                ];
            } else {
                $currentParts[] = ['text' => '[ลูกค้าส่งรูปภาพ: ' . $imageUrl . ']'];
            }
        }

        if (empty($currentParts)) {
            return null;
        }

        $contents[] = [
            'role' => 'user',
            'parts' => $currentParts,
        ];

        $candidateModels = ['gemini-3.8-flash', 'gemini-3.5-flash-lite', 'gemini-2.5-flash', 'gemini-flash-lite-latest'];

        foreach ($candidateModels as $model) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(6)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemInstruction]],
                        ],
                        'contents' => $contents,
                        'generationConfig' => [
                            'temperature' => 0.7,
                            'maxOutputTokens' => 300,
                        ],
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    $replyText = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    if (!empty($replyText)) {
                        return trim($replyText);
                    }
                }
            } catch (\Throwable $ex) {
                Log::warning("Gemini chat model {$model} attempt failed: " . $ex->getMessage());
            }
        }

        return null;
    }

    public function getRuleBasedReply(?string $userMessage, ?string $imageUrl, ?Order $order): string
    {
        $userText = mb_strtolower($userMessage ?? '');

        if (str_contains($userText, 'ถึงไหน') || str_contains($userText, 'สถานะ') || str_contains($userText, 'คิว') || str_contains($userText, 'เสร็จยัง')) {
            $statusText = 'รอยืนยัน';
            $qNum = '-';
            if ($order) {
                $statusMap = [
                    'pending' => 'รอร้านค้ายืนยันคำสั่งซื้อ',
                    'confirmed' => 'ร้านรับออเดอร์แล้ว กำลังรอคิวขึ้นเตา',
                    'cooking' => '🔥 กำลังย่างเตาถ่าน / ต้มซุปในครัว',
                    'ready' => '🎉 ทำเสร็จแล้ว พร้อมให้รับที่หน้าร้านได้เลยครับ!',
                    'completed' => '✅ ส่งมอบอาหารเรียบร้อยแล้ว',
                ];
                $statusText = $statusMap[$order->status] ?? $order->status;
                $qNum = $order->queue_number;
            }
            return "ขณะนี้ออเดอร์คิว [{$qNum}] อยู่ในสถานะ: \"{$statusText}\" ครับ ทางร้านกำลังเร่งทำให้เต็มที่ครับ 🙏";
        } elseif (str_contains($userText, 'พริก') || str_contains($userText, 'เผ็ด') || str_contains($userText, 'ชา') || str_contains($userText, 'ซอส')) {
            return 'รับทราบครับ! ทางร้านแจ้งเตาปิ้งย่างเพื่อปรับความเผ็ดชาและรสชาติตามที่คุณลูกค้าต้องการเรียบร้อยครับ 🌶️🔥';
        } elseif (str_contains($userText, 'ที่อยู่') || str_contains($userText, 'ร้านอยู่') || str_contains($userText, 'พิกัด') || str_contains($userText, 'แผนที่')) {
            return '📍 ร้านหม่าล่าสตรีท ตั้งอยู่หน้าตลาดสตรีทฟู้ด ใกล้สี่แยก มีที่จอดรถหน้าร้านสะดวกสบาย เปิดทุกวัน 16:00 - 23:00 น. ครับ';
        } elseif (!empty($imageUrl)) {
            return 'ได้รับรูปภาพเรียบร้อยแล้วครับ ขอบคุณที่ส่งภาพให้ทางร้านตรวจสอบครับ 📸✨';
        } elseif (str_contains($userText, 'สวัสดี') || str_contains($userText, 'ดีครับ') || str_contains($userText, 'ดีค่ะ')) {
            return 'สวัสดีครับ! หากต้องการสอบถามรายการอาหาร หรือปรับเปลี่ยนอะไรในออเดอร์ แจ้งไว้ได้เลยนะครับ 🍢';
        }

        return 'รับทราบข้อความครับ ร้านหม่าล่าสตรีทได้รับข้อความของคุณแล้ว และยินดีดูแลคุณลูกค้าอย่างเต็มที่ครับ 🙏✨';
    }

    /**
     * Record an inbound social/delivery chat message, upsert SocialConversation, and optionally auto-reply with AI.
     */
    public function ingestInboundSocialMessage(array $params): array
    {
        $channel = strtolower(trim((string) ($params['channel'] ?? 'line')));
        $externalUserId = trim((string) ($params['external_user_id'] ?? ('guest_' . Str::random(8))));
        $threadKey = trim((string) ($params['thread_key'] ?? "{$channel}:{$externalUserId}"));
        $customerName = trim((string) ($params['customer_name'] ?? '')) ?: SocialConversation::getChannelMeta($channel)['label'] . ' User';
        $customerPhone = !empty($params['customer_phone']) ? trim((string) $params['customer_phone']) : null;
        $messageText = !empty($params['message']) ? trim((string) $params['message']) : null;
        $imageUrl = !empty($params['image_url']) ? trim((string) $params['image_url']) : null;
        $externalMessageId = !empty($params['external_message_id']) ? trim((string) $params['external_message_id']) : null;
        $replyToken = !empty($params['reply_token']) ? trim((string) $params['reply_token']) : null;
        $linkedOrder = $params['order'] ?? null;

        if (!$linkedOrder && !empty($params['order_no'])) {
            $linkedOrder = Order::where('order_no', $params['order_no'])->first();
        }

        $conversation = SocialConversation::firstOrNew(['thread_key' => $threadKey]);
        $conversation->channel = $channel;
        $conversation->external_user_id = $externalUserId;
        if (!$conversation->exists || empty($conversation->customer_name) || str_contains($conversation->customer_name, 'User')) {
            $conversation->customer_name = $customerName;
        }
        if ($customerPhone) {
            $conversation->customer_phone = $customerPhone;
        }
        if ($linkedOrder) {
            $conversation->linked_order_id = $linkedOrder->id;
            $conversation->linked_order_no = $linkedOrder->order_no;
        }
        if (!empty($params['metadata']) && is_array($params['metadata'])) {
            $conversation->metadata = array_merge($conversation->metadata ?? [], $params['metadata']);
        }
        $conversation->last_message = $messageText ?: '[ส่งรูปภาพ]';
        $conversation->last_message_sender = 'customer';
        $conversation->last_message_at = Carbon::now();
        $conversation->unread_count = (int) ($conversation->unread_count ?? 0) + 1;
        if (!$conversation->exists) {
            $conversation->is_ai_enabled = true;
        }
        $conversation->save();

        $msgData = [
            'session_id' => $threadKey,
            'order_id' => $linkedOrder?->id,
            'order_no' => $linkedOrder?->order_no,
            'customer_name' => $conversation->customer_name,
            'customer_phone' => $conversation->customer_phone,
            'sender' => 'customer',
            'message' => $messageText,
            'image_url' => $imageUrl,
            'is_read' => false,
        ];
        if (Schema::hasColumn('chat_messages', 'channel')) {
            $msgData['channel'] = $channel;
            $msgData['channel_thread_id'] = $threadKey;
            $msgData['sender_external_id'] = $externalUserId;
            $msgData['external_message_id'] = $externalMessageId;
        }
        if (Schema::hasColumn('chat_messages', 'sender_name')) {
            $msgData['sender_name'] = $conversation->customer_name;
            $msgData['message_type'] = $params['message_type'] ?? 'text';
            if (!empty($params['meta_payload'])) {
                $msgData['meta_payload'] = $params['meta_payload'];
            }
        }
        $inboundMsg = ChatMessage::create($msgData);

        $botMsg = null;
        $dispatchResult = null;
        $aiGlobalEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        if ($aiGlobalEnabled && $conversation->is_ai_enabled && (!empty($messageText) || !empty($imageUrl))) {
            $replyText = $this->generateSmartReply(
                $messageText,
                $imageUrl,
                $linkedOrder,
                $threadKey,
                $inboundMsg->id,
                $channel
            );

            if (!empty($replyText)) {
                $pageLabel = trim((string) ($conversation->metadata['page_name'] ?? ''));
                $botData = [
                    'session_id' => $threadKey,
                    'order_id' => $linkedOrder?->id,
                    'order_no' => $linkedOrder?->order_no,
                    'customer_name' => $conversation->customer_name,
                    'customer_phone' => $conversation->customer_phone,
                    'sender' => 'shop',
                    'message' => $replyText,
                    'is_read' => true,
                ];
                if (Schema::hasColumn('chat_messages', 'channel')) {
                    $botData['channel'] = $channel;
                    $botData['channel_thread_id'] = $threadKey;
                }
                if (Schema::hasColumn('chat_messages', 'sender_name')) {
                    $botData['sender_name'] = $pageLabel !== '' ? "ผู้ช่วย AI ({$pageLabel})" : 'ผู้ช่วย AI';
                    $botData['message_type'] = 'text';
                }
                $botMsg = ChatMessage::create($botData);

                $conversation->last_message = $replyText;
                $conversation->last_message_sender = 'shop';
                $conversation->last_message_at = Carbon::now();
                $conversation->save();

                $dispatchResult = $this->dispatchOutboundMessage(
                    $channel,
                    $externalUserId,
                    $replyText,
                    null,
                    $replyToken,
                    $conversation->metadata['page_id'] ?? null
                );
            }
        }

        return [
            'conversation' => $conversation->fresh(),
            'inbound_message' => $inboundMsg,
            'bot_reply' => $botMsg,
            'dispatch' => $dispatchResult,
        ];
    }

    /**
     * Dispatch an outbound admin/AI message to LINE OA, Meta (Facebook/Instagram), or TikTok when tokens exist.
     */
    public function dispatchOutboundMessage(
        string $channel,
        string $recipientId,
        ?string $messageText,
        ?string $imageUrl = null,
        ?string $replyToken = null,
        ?string $pageId = null
    ): array {
        $ch = strtolower(trim($channel));
        if ($ch === 'web' || in_array($ch, ['grabfood', 'shopeefood', 'lineman'], true)) {
            return ['dispatched' => false, 'reason' => 'local_only'];
        }

        $text = trim((string) $messageText);
        if ($text === '' && empty($imageUrl)) {
            return ['dispatched' => false, 'reason' => 'empty_payload'];
        }

        try {
            if ($ch === 'line') {
                $token = trim((string) Setting::get('omnichannel_line_channel_token', ''));
                if ($token === '') {
                    return ['dispatched' => false, 'reason' => 'missing_line_token'];
                }

                $messages = [];
                if ($text !== '') {
                    $messages[] = ['type' => 'text', 'text' => mb_substr($text, 0, 2000)];
                }
                if (!empty($imageUrl) && str_starts_with($imageUrl, 'https://')) {
                    $messages[] = [
                        'type' => 'image',
                        'originalContentUrl' => $imageUrl,
                        'previewImageUrl' => $imageUrl,
                    ];
                }

                if ($replyToken) {
                    $res = Http::withoutVerifying()->timeout(6)
                        ->withToken($token)
                        ->post('https://api.line.me/v2/bot/message/reply', [
                            'replyToken' => $replyToken,
                            'messages' => $messages,
                        ]);
                    return ['dispatched' => $res->successful(), 'status' => $res->status(), 'provider' => 'line_reply'];
                }

                if ($recipientId !== '' && !str_starts_with($recipientId, 'sim_')) {
                    $res = Http::withoutVerifying()->timeout(6)
                        ->withToken($token)
                        ->post('https://api.line.me/v2/bot/message/push', [
                            'to' => $recipientId,
                            'messages' => $messages,
                        ]);
                    return ['dispatched' => $res->successful(), 'status' => $res->status(), 'provider' => 'line_push'];
                }

                return ['dispatched' => false, 'reason' => 'simulated_or_no_recipient'];
            }

            if ($ch === 'facebook' || $ch === 'instagram') {
                $token = '';
                if (!empty($pageId)) {
                    $pagesTokens = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true);
                    if (is_array($pagesTokens) && !empty($pagesTokens[$pageId]['access_token'])) {
                        $token = trim((string) $pagesTokens[$pageId]['access_token']);
                    }
                }
                if ($token === '') {
                    $token = $ch === 'instagram'
                        ? trim((string) (Setting::get('omnichannel_ig_access_token', '') ?: Setting::get('omnichannel_fb_page_token', '')))
                        : trim((string) Setting::get('omnichannel_fb_page_token', ''));
                }

                if ($token === '' || $recipientId === '' || str_starts_with($recipientId, 'sim_')) {
                    return ['dispatched' => false, 'reason' => 'missing_meta_token_or_recipient'];
                }

                $payload = [
                    'recipient' => ['id' => $recipientId],
                    'messaging_type' => 'RESPONSE',
                    'message' => $text !== '' ? ['text' => mb_substr($text, 0, 2000)] : [
                        'attachment' => ['type' => 'image', 'payload' => ['url' => $imageUrl, 'is_reusable' => true]],
                    ],
                ];

                $res = Http::withoutVerifying()->timeout(6)
                    ->post("https://graph.facebook.com/v21.0/me/messages?access_token={$token}", $payload);

                return ['dispatched' => $res->successful(), 'status' => $res->status(), 'provider' => "meta_{$ch}"];
            }

            if ($ch === 'tiktok') {
                $token = $this->resolveValidTiktokToken();
                if ($token === '' || $recipientId === '' || str_starts_with($recipientId, 'sim_')) {
                    return ['dispatched' => false, 'reason' => 'missing_tiktok_token_or_recipient'];
                }

                $res = Http::withoutVerifying()->timeout(6)
                    ->withToken($token)
                    ->post('https://open.tiktokapis.com/v2/business/message/send/', [
                        'recipient' => ['open_id' => $recipientId],
                        'message' => ['text' => mb_substr($text, 0, 1000)],
                    ]);

                return ['dispatched' => $res->successful(), 'status' => $res->status(), 'provider' => 'tiktok'];
            }
        } catch (\Throwable $e) {
            Log::warning("Omnichannel outbound dispatch failed ({$ch}): " . $e->getMessage());
            return ['dispatched' => false, 'reason' => 'http_exception', 'error' => $e->getMessage()];
        }

        return ['dispatched' => false, 'reason' => 'unsupported_channel'];
    }

    private function resolveValidTiktokToken(): string
    {
        $token = trim((string) Setting::get('omnichannel_tiktok_access_token', ''));
        $refreshToken = trim((string) Setting::get('omnichannel_tiktok_refresh_token', ''));
        $expiresAtRaw = trim((string) Setting::get('omnichannel_tiktok_expires_at', ''));

        if ($token !== '' && $expiresAtRaw !== '') {
            try {
                if (Carbon::parse($expiresAtRaw)->gt(Carbon::now()->addMinutes(5))) {
                    return $token;
                }
            } catch (\Throwable $ignored) {
                return $token;
            }
        } elseif ($token !== '') {
            return $token;
        }

        $clientKey = trim((string) (Setting::get('omnichannel_tiktok_client_key') ?: config('services.tiktok.client_key', '')));
        $clientSecret = trim((string) (Setting::get('omnichannel_tiktok_client_secret') ?: config('services.tiktok.client_secret', '')));
        if ($refreshToken === '' || $clientKey === '' || $clientSecret === '') {
            return $token;
        }

        try {
            $res = Http::asForm()->withoutVerifying()->timeout(10)->post('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key' => $clientKey,
                'client_secret' => $clientSecret,
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ]);
            $newAccess = trim((string) ($res->json('access_token') ?? ''));
            if ($res->successful() && $newAccess !== '') {
                Setting::set('omnichannel_tiktok_access_token', $newAccess, 'omnichannel');
                if ($newRefresh = trim((string) ($res->json('refresh_token') ?? ''))) {
                    Setting::set('omnichannel_tiktok_refresh_token', $newRefresh, 'omnichannel');
                }
                $expiresIn = (int) ($res->json('expires_in') ?? 86400);
                Setting::set('omnichannel_tiktok_expires_at', Carbon::now()->addSeconds(max(60, $expiresIn))->toIso8601String(), 'omnichannel');
                return $newAccess;
            }
        } catch (\Throwable $e) {
            Log::warning('TikTok refresh token failed: ' . $e->getMessage());
        }

        return $token;
    }

    /**
     * Parse external delivery text or screenshot (GrabFood / ShopeeFood / LINE MAN) into matched menu items using Gemini AI + deterministic fallback.
     */
    public function parseExternalDeliveryOrder(?string $rawText, ?string $imageBase64, string $platform): array
    {
        $products = Product::where('is_available', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'price_per_stick', 'supports_grill', 'supports_soup']);

        $apiKey = $this->resolveGeminiKey();
        if (!empty($apiKey) && (!empty($rawText) || !empty($imageBase64))) {
            try {
                $menuListText = $products->map(fn ($p) => "id={$p->id}: {$p->name} (฿{$p->price_per_stick})")->implode("\n");
                $prompt = "คุณคือผู้ช่วยแปลงบิลออเดอร์จากแอป {$platform} เข้าสู่ระบบครัว Mala Street\n"
                    . "เมนูที่มีในร้าน (ใช้ product_id ให้ตรงกับรายการมากที่สุด หรือ null ถ้าไม่ตรงเลย):\n{$menuListText}\n\n"
                    . "วิเคราะห์ข้อความหรือรูปภาพบิล แล้วตอบกลับเป็น JSON เท่านั้นในโครงสร้าง:\n"
                    . '{"external_order_id":"...","customer_name":"...","notes":"...","items":[{"product_id":1,"product_name":"...","quantity_sticks":2,"unit_price":15,"cooking_type":"grill","spiciness_level":"medium"}]}'
                    . (!empty($rawText) ? "\n\nข้อความบิล:\n{$rawText}" : '');

                $parts = [['text' => $prompt]];
                if (!empty($imageBase64)) {
                    $mime = 'image/jpeg';
                    $cleanB64 = $imageBase64;
                    if (preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.*)$/s', $imageBase64, $m)) {
                        $mime = $m[1];
                        $cleanB64 = $m[2];
                    }
                    $parts[] = ['inline_data' => ['mime_type' => $mime, 'data' => $cleanB64]];
                }

                foreach (['gemini-3.8-flash', 'gemini-3.5-flash-lite', 'gemini-2.5-flash'] as $model) {
                    $res = Http::withoutVerifying()->timeout(10)
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                            'contents' => [['role' => 'user', 'parts' => $parts]],
                            'generationConfig' => ['temperature' => 0.1, 'responseMimeType' => 'application/json'],
                        ]);

                    if ($res->successful()) {
                        $txt = $res->json('candidates.0.content.parts.0.text');
                        $decoded = json_decode((string) $txt, true);
                        if (is_array($decoded) && !empty($decoded['items'])) {
                            return [
                                'source' => 'gemini_ai',
                                'external_order_id' => trim((string) ($decoded['external_order_id'] ?? '')),
                                'customer_name' => trim((string) ($decoded['customer_name'] ?? 'ลูกค้า ' . SocialConversation::getChannelMeta($platform)['label'])),
                                'notes' => trim((string) ($decoded['notes'] ?? '')),
                                'items' => collect($decoded['items'])->map(function ($it) use ($products) {
                                    $prod = !empty($it['product_id']) ? $products->firstWhere('id', (int) $it['product_id']) : null;
                                    if (!$prod && !empty($it['product_name'])) {
                                        $needle = mb_strtolower(trim((string) $it['product_name']));
                                        $prod = $products->first(fn ($p) => str_contains(mb_strtolower($p->name), $needle) || str_contains($needle, mb_strtolower($p->name)));
                                    }
                                    return [
                                        'product_id' => $prod?->id,
                                        'product_name' => $prod?->name ?: trim((string) ($it['product_name'] ?? 'เมนูจากแอป')),
                                        'quantity_sticks' => max(1, (int) ($it['quantity_sticks'] ?? 1)),
                                        'unit_price' => (float) ($it['unit_price'] ?? $prod?->price_per_stick ?? 15),
                                        'cooking_type' => ($it['cooking_type'] ?? 'grill') === 'soup' ? 'soup' : 'grill',
                                        'spiciness_level' => $it['spiciness_level'] ?? 'medium',
                                    ];
                                })->values()->all(),
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('External delivery AI parse failed: ' . $e->getMessage());
            }
        }

        // Deterministic regex fallback when Gemini key is absent or text-only notification arrives
        $lines = preg_split('/[\r\n,]+/', (string) $rawText);
        $parsedItems = [];
        $extOrderId = '';
        if (preg_match('/#?([A-Z]{1,4}-?\d{3,10})/i', (string) $rawText, $om)) {
            $extOrderId = strtoupper($om[1]);
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $qty = 1;
            if (preg_match('/(\d+)\s*(?:x|ไม้|ชิ้น)/iu', $line, $qm) || preg_match('/^(\d+)\s+/u', $line, $qm) || preg_match('/x\s*(\d+)/iu', $line, $qm)) {
                $qty = max(1, (int) $qm[1]);
            }
            $cleanLine = trim(preg_replace('/\b\d+\s*(?:x|ไม้|ชิ้น)?\b/iu', '', $line));
            if ($cleanLine === '') {
                continue;
            }
            $matchedProd = $products->first(function ($p) use ($cleanLine) {
                $pn = mb_strtolower($p->name);
                $cl = mb_strtolower($cleanLine);
                return str_contains($pn, $cl) || str_contains($cl, $pn);
            });
            if ($matchedProd) {
                $parsedItems[] = [
                    'product_id' => $matchedProd->id,
                    'product_name' => $matchedProd->name,
                    'quantity_sticks' => $qty,
                    'unit_price' => (float) $matchedProd->price_per_stick,
                    'cooking_type' => str_contains($line, 'ซุป') || str_contains($line, 'ต้ม') ? 'soup' : 'grill',
                    'spiciness_level' => str_contains($line, 'ไม่เผ็ด') ? 'none' : (str_contains($line, 'เผ็ดมาก') ? 'hot' : 'medium'),
                ];
            }
        }

        return [
            'source' => 'rule_parser',
            'external_order_id' => $extOrderId,
            'customer_name' => 'ลูกค้า ' . SocialConversation::getChannelMeta($platform)['label'],
            'notes' => '',
            'items' => $parsedItems,
        ];
    }

    /**
     * Create an actual Kitchen Display Order from External Delivery or Omnichannel Social Chat and deduct inventory cleanly.
     */
    public function createKitchenOrderFromChannel(array $payload): Order
    {
        $platform = strtolower(trim((string) ($payload['platform'] ?? 'grabfood')));
        $platformPrefixMap = [
            'grabfood' => 'GF',
            'shopeefood' => 'SF',
            'lineman' => 'LM',
            'line' => 'LN',
            'facebook' => 'FB',
            'instagram' => 'IG',
            'tiktok' => 'TT',
        ];
        $qPrefix = $platformPrefixMap[$platform] ?? 'DL';
        $channelLabel = SocialConversation::getChannelMeta($platform)['label'];
        $isExternalDelivery = in_array($platform, ['grabfood', 'shopeefood', 'lineman', 'other_delivery'], true);

        return DB::transaction(function () use ($payload, $platform, $qPrefix, $channelLabel, $isExternalDelivery) {
            $today = Carbon::today();
            $dayStart = $today->copy()->startOfDay();
            $dayEnd = $today->copy()->endOfDay();
            $datePrefix = $today->format('Ymd');

            $dailyCount = Order::whereBetween('created_at', [$dayStart, $dayEnd])
                ->where('queue_number', 'like', $qPrefix . '%')
                ->count();
            $queueNumber = $qPrefix . str_pad($dailyCount + 1, 2, '0', STR_PAD_LEFT);
            $orderNo = 'MS-' . $qPrefix . '-' . $datePrefix . '-' . str_pad($dailyCount + 1, 3, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(3));

            $subtotal = 0;
            $itemsInput = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            foreach ($itemsInput as $it) {
                $qty = max(1, (int) ($it['quantity_sticks'] ?? 1));
                $price = max(0, (float) ($it['unit_price'] ?? 0));
                $subtotal += ($qty * $price);
            }
            $totalAmount = isset($payload['total_amount']) && (float) $payload['total_amount'] > 0
                ? (float) $payload['total_amount']
                : $subtotal;

            $extOrderId = !empty($payload['external_order_id']) ? trim((string) $payload['external_order_id']) : null;
            $orderAttrs = [
                'order_no' => $orderNo,
                'queue_number' => $queueNumber,
                'order_type' => 'online',
                'customer_name' => trim((string) ($payload['customer_name'] ?? '')) ?: "ลูกค้า {$channelLabel}",
                'customer_phone' => !empty($payload['customer_phone']) ? trim((string) $payload['customer_phone']) : null,
                'pickup_time' => $isExternalDelivery
                    ? "Delivery ภายนอก ({$channelLabel})" . ($extOrderId ? " #{$extOrderId}" : '')
                    : "สั่งผ่านแชท {$channelLabel}",
                'status' => 'confirmed',
                'kitchen_step' => 1,
                'payment_method' => $isExternalDelivery ? 'promptpay' : ($payload['payment_method'] ?? 'promptpay'),
                'payment_status' => $isExternalDelivery ? 'paid' : ($payload['payment_status'] ?? 'unpaid'),
                'paid_at' => $isExternalDelivery ? Carbon::now() : null,
                'subtotal' => $subtotal,
                'total_amount' => $totalAmount,
                'notes' => trim((string) ($payload['notes'] ?? '')),
            ];

            if (Schema::hasColumn('orders', 'external_platform')) {
                $orderAttrs['external_platform'] = $platform;
                $orderAttrs['external_order_id'] = $extOrderId;
                $orderAttrs['external_payload'] = !empty($payload['raw_text']) ? mb_substr((string) $payload['raw_text'], 0, 2000) : null;
            }

            $order = Order::create($orderAttrs);

            foreach ($itemsInput as $it) {
                $qty = max(1, (int) ($it['quantity_sticks'] ?? 1));
                $price = max(0, (float) ($it['unit_price'] ?? 0));
                $prodId = !empty($it['product_id']) ? (int) $it['product_id'] : null;
                $prodName = trim((string) ($it['product_name'] ?? 'เมนูหม่าล่า'));

                $order->items()->create([
                    'product_id' => $prodId,
                    'product_name' => $prodName,
                    'quantity_sticks' => $qty,
                    'unit_price' => $price,
                    'subtotal' => $qty * $price,
                    'cooking_type' => ($it['cooking_type'] ?? 'grill') === 'soup' ? 'soup' : 'grill',
                    'grill_style' => 'brush',
                    'spiciness_level' => $it['spiciness_level'] ?? 'medium',
                ]);

                if ($prodId) {
                    $product = Product::find($prodId);
                    if ($product) {
                        $product->stock_sticks = max(0, (int) $product->stock_sticks - $qty);
                        $product->save();

                        $invDaily = InventoryDaily::whereDate('record_date', $today)
                            ->where('product_id', $product->id)
                            ->first();
                        if ($invDaily) {
                            $invDaily->sold_sticks = (int) $invDaily->sold_sticks + $qty;
                            $invDaily->expected_closing_sticks = max(
                                0,
                                ((int) $invDaily->opening_sticks + (int) $invDaily->added_sticks)
                                    - (int) $invDaily->sold_sticks
                                    - (int) $invDaily->waste_sticks
                            );
                            $invDaily->save();
                        }
                    }
                }
            }

            return $order->load('items');
        });
    }

    /**
     * Detect Meta system/activity notices (auto transfer notices, lead events, label changes, missed calls)
     * so they render as centered system logs instead of blue shop reply bubbles.
     */
    public function classifyMetaSystemNotice(?string $text): ?array
    {
        $clean = trim((string) $text);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/messenger automatically created a transfer request/i', $clean)
            || str_contains($clean, 'ระบบ Messenger สร้างคำขอโอนเงินให้อัตโนมัติ')) {
            $rawSub = str_contains($clean, 'ระบบ Messenger สร้างคำขอโอนเงินให้อัตโนมัติ')
                ? null
                : $clean;
            return [
                'system_event' => 'meta_transfer_request',
                'message' => 'ระบบ Messenger สร้างคำขอโอนเงินให้อัตโนมัติ',
                'sub_text' => $rawSub,
            ];
        }

        if (preg_match('/automatically created a lead event/i', $clean)
            || str_contains($clean, 'เราสร้างกิจกรรมของลูกค้าเป้าหมาย')) {
            return [
                'system_event' => 'meta_lead_event',
                'message' => 'เราสร้างกิจกรรมของลูกค้าเป้าหมายให้กับคุณโดยอัตโนมัติโดยอิงตามการสนทนานี้',
                'sub_text' => stripos($clean, 'automatically created') !== false ? $clean : null,
            ];
        }

        if (str_starts_with($clean, 'เพิ่มป้ายอัตโนมัติแล้ว:')
            || preg_match('/^(?:ตั้งระยะข้อมูลของลูกค้า|automatically added label|label added:|assigned this conversation|moved conversation|changed customer stage)/i', $clean)) {
            return [
                'system_event' => 'meta_activity_notice',
                'message' => $clean,
                'sub_text' => null,
            ];
        }

        if (preg_match('/^(?:you missed a|missed (?:an )?(?:audio|video) call|สายที่ไม่ได้รับ)/i', $clean)) {
            return [
                'system_event' => 'meta_call_event',
                'message' => str_starts_with($clean, 'แจ้งเตือนการโทร') ? $clean : 'แจ้งเตือนการโทรผ่าน Messenger: ' . $clean,
                'sub_text' => null,
            ];
        }

        return null;
    }

    /**
     * Parse raw Meta Graph API message payload (message text, attachments, generic_template, shares,
     * sticker, is_unsupported, and nearby PromptPay/transfer notices) into rich display structure.
     */
    public function parseMetaGraphMessage(array $m, array $context = []): array
    {
        $mText = trim((string) ($m['message'] ?? ''));
        $attachments = is_array($m['attachments']['data'] ?? null) ? $m['attachments']['data'] : [];
        $att0 = is_array($attachments[0] ?? null) ? $attachments[0] : [];
        $shares = is_array($m['shares']['data'] ?? null) ? $m['shares']['data'] : [];
        $share0 = is_array($shares[0] ?? null) ? $shares[0] : [];
        $tmpl = is_array($att0['generic_template'] ?? null) ? $att0['generic_template'] : [];
        $tmplEl0 = is_array($tmpl['elements'][0] ?? null)
            ? $tmpl['elements'][0]
            : (is_array($tmpl[0] ?? null) ? $tmpl[0] : $tmpl);

        $mime = strtolower(trim((string) ($att0['mime_type'] ?? '')));
        $stickerUrl = trim((string) ($m['sticker'] ?? ''));

        $imgUrl = $att0['image_data']['animated_gif_url']
            ?? $att0['image_data']['url']
            ?? $att0['image_data']['preview_url']
            ?? ($stickerUrl !== '' ? $stickerUrl : null)
            ?? ($tmplEl0['image_url'] ?? null)
            ?? ($share0['picture'] ?? null);
        if (empty($imgUrl) && !empty($att0['file_url']) && str_starts_with($mime, 'image/')) {
            $imgUrl = $att0['file_url'];
        }

        $isSticker = !empty($att0['image_data']['render_as_sticker']) || $stickerUrl !== '';
        $videoUrl = $att0['video_data']['url']
            ?? $att0['video_data']['src']
            ?? (str_starts_with($mime, 'video/') ? ($att0['file_url'] ?? null) : null);
        $fileUrl = (empty($imgUrl) && empty($videoUrl)) ? ($att0['file_url'] ?? null) : null;
        $fileName = trim((string) ($att0['name'] ?? ''));
        $isUnsupported = !empty($m['is_unsupported']);

        // System notice detection when there is plain system text without media
        if ($mText !== '' && empty($imgUrl) && empty($videoUrl) && empty($fileUrl)) {
            $notice = $this->classifyMetaSystemNotice($mText);
            if ($notice) {
                return [
                    'message_type' => 'system',
                    'message' => $notice['message'],
                    'image_url' => null,
                    'meta_payload' => array_filter([
                        'system_event' => $notice['system_event'],
                        'raw_text' => $mText,
                        'sub_text' => $notice['sub_text'],
                    ]),
                    'preview_text' => $notice['message'],
                ];
            }
        }

        // Gather rich structured text from generic_template, shares, and attachments
        $cardTitle = trim((string) ($tmplEl0['title'] ?? $tmpl['title'] ?? $share0['name'] ?? ''));
        $cardSubtitle = trim((string) ($tmplEl0['subtitle'] ?? $tmpl['subtitle'] ?? ''));
        $cardDesc = trim((string) ($share0['description'] ?? ''));
        $cardLink = trim((string) ($share0['link'] ?? ($tmplEl0['default_action']['url'] ?? ($tmplEl0['buttons'][0]['url'] ?? ''))));

        $structSegments = array_filter([
            $cardTitle,
            $cardSubtitle,
            $cardDesc,
            $fileName,
            $mText,
        ]);
        if (!empty($att0) || !empty($share0)) {
            $encoded = json_encode(['att' => $att0, 'share' => $share0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($encoded)) {
                $structSegments[] = $encoded;
            }
        }
        $blobText = implode(' ', $structSegments);

        $hasNearbyTransfer = !empty($context['has_nearby_transfer']);
        $looksLikeTransfer = ($hasNearbyTransfer && $mText === '' && empty($imgUrl) && empty($videoUrl) && empty($fileUrl))
            || (bool) preg_match('/promptpay|พร้อมเพย์|transfer request|คำขอให้โอน|ส่งคำขอให้โอน|payment request/iu', $blobText);

        if ($looksLikeTransfer && ($mText === '' || $cardTitle !== '' || $isUnsupported)) {
            $method = (stripos($blobText, 'promptpay') !== false || str_contains($blobText, 'พร้อมเพย์') || $hasNearbyTransfer)
                ? 'PromptPay'
                : 'โอนผ่านธนาคาร';

            $accountNo = '';
            if (preg_match('/(?:เลขบัญชี|account(?:\s*number)?|promptpay|พร้อมเพย์)\s*[:#]?\s*([0-9][0-9\- ]{7,15}[0-9])/iu', $blobText, $am)) {
                $accountNo = trim($am[1]);
            }

            $amount = '';
            if (preg_match('/(?:฿|THB|จำนวนเงิน|ยอดโอน)\s*([0-9,]+(?:\.[0-9]{1,2})?)/iu', $blobText, $pm)) {
                $amount = trim($pm[1]);
            }

            $rawKeys = array_values(array_unique(array_filter(array_merge(
                array_keys($m),
                !empty($att0) ? array_map(fn ($k) => 'att.' . $k, array_keys($att0)) : [],
                !empty($share0) ? array_map(fn ($k) => 'share.' . $k, array_keys($share0)) : []
            ))));

            return [
                'message_type' => 'transfer_card',
                'message' => 'ส่งคำขอให้โอนแล้ว · ' . $method . ($accountNo !== '' ? " · {$accountNo}" : ''),
                'image_url' => $imgUrl ?: null,
                'meta_payload' => array_filter([
                    'card_type' => 'promptpay_transfer',
                    'title' => $cardTitle !== '' ? $cardTitle : 'ส่งคำขอให้โอนแล้ว',
                    'method' => $method,
                    'account_number' => $accountNo !== '' ? $accountNo : null,
                    'amount' => $amount !== '' ? $amount : null,
                    'subtitle' => $cardSubtitle !== '' ? $cardSubtitle : null,
                    'link' => $cardLink !== '' ? $cardLink : null,
                    'is_unsupported' => $isUnsupported ?: null,
                    'note' => $accountNo === ''
                        ? 'Meta API ไม่ส่งเลขบัญชีส่วนตัวในข้อความอัตโนมัติ (ตรวจสอบเลขบัญชีเต็มได้ใน Meta Business Suite)'
                        : null,
                    'raw_fields' => !empty($rawKeys) ? implode(', ', array_slice($rawKeys, 0, 12)) : null,
                ]),
                'preview_text' => 'ส่งคำขอให้โอนแล้ว · ' . $method,
            ];
        }

        if ($mText !== '') {
            $shareMeta = ($cardTitle !== '' || $cardLink !== '' || $cardSubtitle !== '')
                ? array_filter([
                    'card_type' => 'share_card',
                    'title' => $cardTitle ?: null,
                    'subtitle' => $cardSubtitle ?: null,
                    'description' => $cardDesc ?: null,
                    'link' => $cardLink ?: null,
                ])
                : null;

            return [
                'message_type' => 'text',
                'message' => $mText,
                'image_url' => $imgUrl ?: null,
                'meta_payload' => $shareMeta,
                'preview_text' => $mText,
            ];
        }

        if ($imgUrl) {
            return [
                'message_type' => $isSticker ? 'attachment' : 'text',
                'message' => $isSticker ? '[สติกเกอร์]' : '',
                'image_url' => $imgUrl,
                'meta_payload' => $isSticker ? ['card_type' => 'sticker', 'is_sticker' => true] : null,
                'preview_text' => $isSticker ? '[ส่งสติกเกอร์]' : '[ส่งรูปภาพ]',
            ];
        }

        if ($videoUrl) {
            return [
                'message_type' => 'attachment',
                'message' => '[วิดีโอแนบ]',
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'video',
                    'video_url' => $videoUrl,
                    'file_name' => $fileName ?: 'วิดีโอ',
                    'mime_type' => $mime ?: null,
                ]),
                'preview_text' => '[ส่งวิดีโอ]',
            ];
        }

        if ($fileUrl) {
            return [
                'message_type' => 'attachment',
                'message' => '[ไฟล์แนบ: ' . ($fileName ?: 'เอกสาร') . ']',
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'file',
                    'file_url' => $fileUrl,
                    'file_name' => $fileName ?: 'เอกสาร',
                    'mime_type' => $mime ?: null,
                    'size' => $att0['size'] ?? null,
                ]),
                'preview_text' => '[ส่งไฟล์: ' . ($fileName ?: 'เอกสาร') . ']',
            ];
        }

        if ($cardTitle !== '' || $cardLink !== '') {
            $summary = $cardTitle !== '' ? $cardTitle : $cardLink;
            return [
                'message_type' => 'attachment',
                'message' => $summary,
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'share_card',
                    'title' => $cardTitle ?: null,
                    'subtitle' => $cardSubtitle ?: null,
                    'description' => $cardDesc ?: null,
                    'link' => $cardLink ?: null,
                ]),
                'preview_text' => $summary,
            ];
        }

        return [
            'message_type' => 'attachment',
            'message' => $isUnsupported
                ? '[การ์ดหรือสื่อพิเศษจาก Messenger (Meta API ไม่ส่งเนื้อหาการ์ด)]'
                : '[สื่อแนบจาก Facebook]',
            'image_url' => null,
            'meta_payload' => array_filter([
                'card_type' => 'unsupported',
                'is_unsupported' => $isUnsupported ?: null,
                'note' => 'Meta API ไม่ส่งข้อมูลเนื้อหาการ์ดนี้ผ่าน API กรุณาดูข้อความเต็มใน Meta Business Suite',
            ]),
            'preview_text' => '[การ์ดจาก Facebook]',
        ];
    }

    /**
     * Normalize any ChatMessage row (including legacy pre-migration Meta rows) into consistent UI data.
     */
    public function presentChatMessage(ChatMessage $m, ?string $pageName = null, ?string $channel = null): array
    {
        $arr = $m->toArray();
        $appTz = config('app.timezone', 'Asia/Bangkok') ?: 'Asia/Bangkok';
        $dt = $m->created_at ? $m->created_at->timezone($appTz) : null;
        $arr['time_hm'] = $dt ? $dt->format('H:i') . ' น.' : '';
        $arr['time_full'] = $dt ? $dt->format('d/m/Y H:i') . ' น.' : '';
        $arr['iso_at'] = $dt ? $dt->toIso8601String() : null;

        $msgType = trim((string) ($arr['message_type'] ?? 'text')) ?: 'text';
        $metaPayload = is_array($arr['meta_payload'] ?? null)
            ? $arr['meta_payload']
            : (is_string($arr['meta_payload'] ?? null) ? json_decode($arr['meta_payload'], true) : null);

        if ($msgType === 'text' && empty($arr['image_url']) && !empty($arr['message'])) {
            $sysNotice = $this->classifyMetaSystemNotice((string) $arr['message']);
            if ($sysNotice) {
                $msgType = 'system';
                $arr['message'] = $sysNotice['message'];
                $metaPayload = array_filter(array_merge($metaPayload ?? [], [
                    'system_event' => $sysNotice['system_event'],
                    'raw_text' => $m->message,
                    'sub_text' => $sysNotice['sub_text'],
                ]));
            } elseif (trim((string) $arr['message']) === '[ข้อความจาก Facebook]') {
                $msgType = 'attachment';
                $arr['message'] = '[การ์ดหรือสื่อพิเศษจาก Facebook (กดซิงค์แชทล่าสุดเพื่อดึงรายละเอียด)]';
                $metaPayload = $metaPayload ?: [
                    'card_type' => 'unsupported',
                    'note' => 'กด "ซิงค์แชทล่าสุด" เพื่อดึงฟิลด์ล่าสุดหรือดูรายละเอียดใน Meta Business Suite',
                ];
            }
        }

        $effChannel = strtolower(trim((string) ($channel ?? ($arr['channel'] ?? 'web')))) ?: 'web';
        $cleanPage = trim((string) ($pageName ?? ''));
        $rawSenderName = trim((string) ($arr['sender_name'] ?? ''));

        if (($arr['sender'] ?? 'customer') === 'shop') {
            $senderDisplay = $rawSenderName !== ''
                ? $rawSenderName
                : ($cleanPage !== '' ? $cleanPage : ($effChannel === 'web' ? 'ร้านหม่าล่าสตรีท' : 'แอดมินร้าน'));
        } else {
            $senderDisplay = trim((string) ($arr['customer_name'] ?? '')) ?: 'ลูกค้า';
        }

        $arr['message_type'] = $msgType;
        $arr['meta_payload'] = $metaPayload;
        $arr['sender_display'] = $senderDisplay;

        return $arr;
    }
}
