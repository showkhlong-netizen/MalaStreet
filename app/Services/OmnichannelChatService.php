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
use App\Support\StorefrontHelper;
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

        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyCfg = StorefrontHelper::getLoyaltyConfig();

        if ((str_contains($userText, 'เปิดกี่โมง') || str_contains($userText, 'ปิดกี่โมง') || str_contains($userText, 'เวลาเปิด'))
            && !str_contains($userText, 'เมนู') && !str_contains($userText, 'สั่ง')) {
            return "📍 {$storeCtx['name']} {$storeCtx['hours']} ({$storeCtx['address']}) ✨";
        }

        if (preg_match('/0[689]\d{8}/', str_replace(['-', ' '], '', $userText), $pm)
            && (str_contains($userText, 'แต้ม') || str_contains($userText, 'สะสม') || str_contains($userText, 'กี่แต้ม'))) {
            $reward = CustomerReward::where('customer_phone', $pm[0])->first();
            $pts = $reward ? (int) $reward->points : 0;
            $valPerPt = number_format($loyaltyCfg['point_value_baht'], 0);
            $worth = number_format($pts * $loyaltyCfg['point_value_baht'], 0);
            return "เบอร์ {$pm[0]} มีแต้มสะสมปัจจุบัน {$pts} แต้ม (แลกส่วนลดได้มูลค่า ฿{$worth} • 1 แต้ม = ฿{$valPerPt}) 🎁";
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
                $reward = CustomerReward::where('customer_phone', $order->customer_phone)->first();
                if ($reward) {
                    $pts = (int) $reward->points;
                    $loyaltyCfgTmp = StorefrontHelper::getLoyaltyConfig();
                    $worth = number_format($pts * $loyaltyCfgTmp['point_value_baht'], 0);
                    $rewardContext = "\n- แต้มสะสมลูกค้า ({$order->customer_phone}): {$pts} แต้ม (1 แต้ม = ฿" . number_format($loyaltyCfgTmp['point_value_baht'], 0) . " รวมมูลค่า ฿{$worth})";
                }
            }
        } else {
            $orderContext = 'ลูกค้ายังไม่มีออเดอร์ในระบบ กำลังเลือกดูเมนูหรือสอบถามข้อมูลทั่วไป';
        }

        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyCfg = StorefrontHelper::getLoyaltyConfig();
        if (empty($rewardContext) && !empty($userMessage) && preg_match('/0[689]\d{8}/', str_replace(['-', ' '], '', $userMessage), $pm)) {
            $reward = CustomerReward::where('customer_phone', $pm[0])->first();
            if ($reward) {
                $pts = (int) $reward->points;
                $worth = number_format($pts * $loyaltyCfg['point_value_baht'], 0);
                $rewardContext = "\n- แต้มสะสมลูกค้า ({$pm[0]}): {$pts} แต้ม (1 แต้ม = ฿" . number_format($loyaltyCfg['point_value_baht'], 0) . " รวมมูลค่า ฿{$worth})";
            }
        }

        $channelMeta = SocialConversation::getChannelMeta($channel);
        $channelNote = ($channel && $channel !== 'web')
            ? "\n- ช่องทางที่ลูกค้าทักเข้ามา: {$channelMeta['label']}"
            : '';

        if ($storeCtx['is_cloned']) {
            $systemInstruction = "คุณคือผู้ช่วยแอดมิน AI อัจฉริยะประจำร้าน \"{$storeCtx['name']}\" ☕✨\n"
                . "ทำหน้าที่บริการลูกค้า พูดคุยสุภาพ อบอุ่น เป็นมิตร มีหางเสียง \"ครับ/ยินดีให้บริการครับ\" และใช้อีโมจิคาเฟ่/บิสโทรอย่างเหมาะสม\n\n"
                . "[ข้อมูลร้านค้า & สต็อกสดปัจจุบัน]\n"
                . "- ชื่อร้าน: {$storeCtx['name']}\n"
                . "- สโลแกน: {$storeCtx['tagline']}\n"
                . "- เวลาเปิดบริการ: {$storeCtx['hours']}\n"
                . "- พิกัด/ที่อยู่: {$storeCtx['address']}\n"
                . "- ตัวเลือกปรับแต่งเครื่องดื่ม: เลือกความหวาน, ชนิดนม, ระดับความเข้มข้น และแยกน้ำแข็งได้\n"
                . '- เมนูพร้อมขาย & สต็อกสดตอนนี้: ' . ($menuStockSummary ?: 'เอสเปรสโซ่, ลาเต้, มัทฉะ, ชาไทย, โซดา, ขนมปังโทสต์') . "\n"
                . (!empty($outOfStockList) ? "- เมนูที่หมดชั่วคราว: {$outOfStockList}\n" : '')
                . "\n[ข้อมูลลูกค้า]\n"
                . "{$orderContext}{$rewardContext}{$channelNote}\n\n"
                . "[กฎการตอบ]\n"
                . "1. ตอบให้ตรงประเด็น ชัดเจน สุภาพ กระชับ (1-3 ประโยคเป็นหลัก ไม่ตอบยาวเกินไป)\n"
                . "2. หากลูกค้าถามเรื่องคิว สถานะออร์เดอร์ สต็อกสินค้า หรือแต้มสะสม ให้ใช้ข้อมูลจริงข้างต้นตอบอย่างแม่นยำ\n"
                . "3. หากลูกค้าส่งรูปภาพ (เช่น สลิปโอนเงิน) ให้ตรวจสอบรายละเอียดหลักในภาพแล้วตอบรับอย่างสุภาพ";
        } else {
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
        }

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
            $mType = (string) ($m->message_type ?? 'text');
            if ($mType === 'system') {
                continue;
            }
            $role = ($m->sender === 'customer') ? 'user' : 'model';
            $text = $m->message ?: ($m->image_url ? '[แนบรูปภาพ]' : '');
            if ($mType === 'slip_card' && !empty($text)) {
                $text = '[ระบบยืนยันสลิปธนาคารแล้ว: ' . $text . ']';
            }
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
            $resolvedImg = $this->resolveSafeExternalImage($imageUrl);
            if ($resolvedImg) {
                $currentParts[] = [
                    'inline_data' => [
                        'mime_type' => $resolvedImg['mime_type'],
                        'data' => $resolvedImg['data'],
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
        $storeCtx = StorefrontHelper::resolveContext();
        $userText = mb_strtolower($userMessage ?? '');

        if (str_contains($userText, 'ถึงไหน') || str_contains($userText, 'สถานะ') || str_contains($userText, 'คิว') || str_contains($userText, 'เสร็จยัง')) {
            $statusText = 'รอยืนยัน';
            $qNum = '-';
            if ($order) {
                $statusMap = [
                    'pending' => 'รอร้านค้ายืนยันคำสั่งซื้อ',
                    'confirmed' => 'ร้านรับออเดอร์แล้ว กำลังเตรียมตามคิว',
                    'cooking' => $storeCtx['is_cloned'] ? '☕ กำลังชง/จัดเตรียมรายการในเคาน์เตอร์' : '🔥 กำลังย่างเตาถ่าน / ต้มซุปในครัว',
                    'ready' => '🎉 ทำเสร็จแล้ว พร้อมให้รับที่หน้าร้านได้เลยครับ!',
                    'completed' => '✅ ส่งมอบเรียบร้อยแล้ว',
                ];
                $statusText = $statusMap[$order->status] ?? $order->status;
                $qNum = $order->queue_number;
            }
            return "ขณะนี้ออเดอร์คิว [{$qNum}] อยู่ในสถานะ: \"{$statusText}\" ครับ ทางร้านกำลังเร่งทำให้เต็มที่ครับ 🙏";
        } elseif (!$storeCtx['is_cloned'] && (str_contains($userText, 'พริก') || str_contains($userText, 'เผ็ด') || str_contains($userText, 'ชา') || str_contains($userText, 'ซอส'))) {
            return 'รับทราบครับ! ทางร้านแจ้งเตาปิ้งย่างเพื่อปรับความเผ็ดชาและรสชาติตามที่คุณลูกค้าต้องการเรียบร้อยครับ 🌶️🔥';
        } elseif ($storeCtx['is_cloned'] && (str_contains($userText, 'หวาน') || str_contains($userText, 'น้ำแข็ง') || str_contains($userText, 'นม') || str_contains($userText, 'โอ๊ต') || str_contains($userText, 'ช็อต'))) {
            return "รับทราบครับ! ทางบาร์ร้าน {$storeCtx['short_name']} บันทึกการปรับระดับความหวานและตัวเลือกตามที่คุณลูกค้าต้องการเรียบร้อยครับ ☕✨";
        } elseif (str_contains($userText, 'ที่อยู่') || str_contains($userText, 'ร้านอยู่') || str_contains($userText, 'พิกัด') || str_contains($userText, 'แผนที่')) {
            return "📍 {$storeCtx['name']} ({$storeCtx['address']}) {$storeCtx['hours']} ครับ";
        } elseif (!empty($imageUrl)) {
            return 'ได้รับรูปภาพเรียบร้อยแล้วครับ ขอบคุณที่ส่งภาพให้ทางร้านตรวจสอบครับ 📸✨';
        } elseif (str_contains($userText, 'สวัสดี') || str_contains($userText, 'ดีครับ') || str_contains($userText, 'ดีค่ะ')) {
            return $storeCtx['is_cloned']
                ? "สวัสดีครับ! ร้าน {$storeCtx['name']} ยินดีให้บริการครับ สอบถามเมนูหรือออร์เดอร์ได้เลยครับ ☕"
                : 'สวัสดีครับ! หากต้องการสอบถามรายการอาหาร หรือปรับเปลี่ยนอะไรในออเดอร์ แจ้งไว้ได้เลยนะครับ 🍢';
        }

        return "รับทราบข้อความครับ ร้าน {$storeCtx['name']} ได้รับข้อความของคุณแล้ว และยินดีดูแลคุณลูกค้าอย่างเต็มที่ครับ 🙏✨";
    }

    /**
     * Record an inbound social/delivery chat message, upsert SocialConversation, and optionally auto-reply with AI.
     */
    public function ingestInboundSocialMessage(array $params): array
    {
        $channel = strtolower(trim((string) ($params['channel'] ?? 'line')));
        $externalUserId = mb_strimwidth(trim((string) ($params['external_user_id'] ?? ('guest_' . Str::random(8)))), 0, 115, '', 'UTF-8');
        $threadKey = mb_strimwidth(trim((string) ($params['thread_key'] ?? "{$channel}:{$externalUserId}")), 0, 250, '', 'UTF-8');
        $customerName = mb_strimwidth(trim((string) ($params['customer_name'] ?? '')) ?: SocialConversation::getChannelMeta($channel)['label'] . ' User', 0, 240, '', 'UTF-8');
        $customerPhone = !empty($params['customer_phone']) ? mb_strimwidth(trim((string) $params['customer_phone']), 0, 48, '', 'UTF-8') : null;
        $messageText = !empty($params['message']) ? trim((string) $params['message']) : null;
        $imageUrl = !empty($params['image_url']) ? trim((string) $params['image_url']) : null;
        $rawExtMsgId = !empty($params['external_message_id']) ? trim((string) $params['external_message_id']) : '';
        $externalMessageId = $rawExtMsgId !== '' ? (strlen($rawExtMsgId) > 250 ? ('sha1:' . sha1($rawExtMsgId)) : $rawExtMsgId) : null;
        $replyToken = !empty($params['reply_token']) ? trim((string) $params['reply_token']) : null;
        $senderSide = ($params['sender'] ?? 'customer') === 'shop' ? 'shop' : 'customer';
        $msgType = (string) ($params['message_type'] ?? 'text');
        $eventAt = $params['created_at'] ?? Carbon::now(config('app.timezone', 'Asia/Bangkok') ?: 'Asia/Bangkok');
        $linkedOrder = $params['order'] ?? null;

        if (!$linkedOrder && !empty($params['order_no'])) {
            $linkedOrder = Order::where('order_no', $params['order_no'])->first();
        }

        $hasExtCol = Schema::hasColumn('chat_messages', 'external_message_id');
        if ($externalMessageId !== null && $hasExtCol) {
            $dupMsg = ChatMessage::where('external_message_id', $externalMessageId)->first();
            if ($dupMsg) {
                $conv = SocialConversation::where('thread_key', $threadKey)->first();
                return [
                    'conversation' => $conv,
                    'inbound_message' => $dupMsg,
                    'bot_message' => null,
                    'dispatch' => null,
                    'deduplicated' => true,
                ];
            }
        }

        if ($senderSide === 'shop' && $messageText !== null) {
            $recentMatch = ChatMessage::where('session_id', $threadKey)
                ->where('sender', 'shop')
                ->where('message', $messageText)
                ->where('created_at', '>=', Carbon::now()->subSeconds(30))
                ->latest('id')
                ->first();
            if ($recentMatch) {
                if ($externalMessageId !== null && $hasExtCol && empty($recentMatch->external_message_id)) {
                    $recentMatch->external_message_id = $externalMessageId;
                    $recentMatch->save();
                }
                $conv = SocialConversation::where('thread_key', $threadKey)->first();
                return [
                    'conversation' => $conv,
                    'inbound_message' => $recentMatch,
                    'bot_message' => null,
                    'dispatch' => null,
                    'deduplicated' => true,
                ];
            }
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
        if ($msgType !== 'system') {
            $conversation->last_message = $messageText ?: '[ส่งรูปภาพ]';
        }
        $conversation->last_message_sender = $senderSide;
        $conversation->last_message_at = $eventAt;
        if ($senderSide === 'customer') {
            $conversation->unread_count = (int) ($conversation->unread_count ?? 0) + 1;
        } else {
            $conversation->unread_count = 0;
        }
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
            'sender' => $senderSide,
            'message' => $messageText,
            'image_url' => $imageUrl,
            'is_read' => $senderSide === 'shop',
        ];
        if (Schema::hasColumn('chat_messages', 'channel')) {
            $msgData['channel'] = $channel;
            $msgData['channel_thread_id'] = $threadKey;
            $msgData['sender_external_id'] = $senderSide === 'shop' ? ($conversation->metadata['page_id'] ?? $externalUserId) : $externalUserId;
            $msgData['external_message_id'] = $externalMessageId;
        }
        if (Schema::hasColumn('chat_messages', 'sender_name')) {
            $defaultShopName = trim((string) ($conversation->metadata['page_name'] ?? '')) ?: 'แอดมินร้าน';
            $msgData['sender_name'] = $senderSide === 'shop'
                ? (trim((string) ($params['sender_name'] ?? '')) ?: $defaultShopName)
                : $conversation->customer_name;
            $msgData['message_type'] = $msgType;
            if (!empty($params['meta_payload'])) {
                $msgData['meta_payload'] = $params['meta_payload'];
            }
        }
        $inboundMsg = new ChatMessage($msgData);
        $inboundMsg->created_at = $eventAt;
        $inboundMsg->updated_at = $eventAt;
        $inboundMsg->save();

        $botMsg = null;
        $dispatchResult = null;
        $aiGlobalEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        if ($senderSide === 'customer' && $msgType !== 'system' && $aiGlobalEnabled && $conversation->is_ai_enabled && (!empty($messageText) || !empty($imageUrl))) {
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
                    $conversation->metadata['page_id'] ?? null,
                    is_array($conversation->metadata) ? $conversation->metadata : []
                );

                if (!empty($dispatchResult['external_message_id']) && $hasExtCol) {
                    $botMsg->external_message_id = $dispatchResult['external_message_id'];
                    $botMsg->save();
                }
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
        ?string $pageId = null,
        array $metaContext = []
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
                $igSource = strtolower(trim((string) ($metaContext['ig_source'] ?? '')));
                $igAccountId = trim((string) ($metaContext['ig_account_id'] ?? $pageId ?? ''));
                $standaloneRecord = $ch === 'instagram' ? $this->resolveInstagramAccountRecord($igAccountId) : null;
                $standaloneAuthMode = strtolower(trim((string) ($standaloneRecord['auth_mode'] ?? '')));
                $isUnifiedIg = $ch === 'instagram' && ($igSource === 'meta_unified' || $standaloneAuthMode === 'meta_unified');
                $isDirectIg = $ch === 'instagram' && !$isUnifiedIg && (
                    $igSource === 'ig_direct'
                    || ($standaloneRecord !== null && empty($metaContext['page_id']))
                );

                if ($isUnifiedIg || $isDirectIg) {
                    $resolvedAccId = $standaloneRecord['id'] ?? $igAccountId;
                    $igToken = $this->resolveValidInstagramAccountToken($resolvedAccId);
                    if ($igToken === '' || $recipientId === '' || str_starts_with($recipientId, 'sim_')) {
                        return [
                            'dispatched' => false,
                            'reason' => $isUnifiedIg ? 'missing_ig_unified_token_or_recipient' : 'missing_ig_direct_token_or_recipient',
                        ];
                    }

                    $igPayload = [
                        'recipient' => ['id' => $recipientId],
                        'message' => $text !== '' ? ['text' => mb_substr($text, 0, 1000)] : [
                            'attachment' => ['type' => 'image', 'payload' => ['url' => $imageUrl]],
                        ],
                    ];
                    $graphVer = trim((string) config('services.meta.graph_version', 'v21.0')) ?: 'v21.0';
                    $targetEndpoint = $isUnifiedIg
                        ? 'https://graph.facebook.com/' . $graphVer . '/' . ($resolvedAccId !== '' ? $resolvedAccId : 'me') . '/messages'
                        : "https://graph.instagram.com/{$graphVer}/me/messages";

                    $res = Http::withoutVerifying()->timeout(8)
                        ->withToken($igToken)
                        ->post($targetEndpoint, $igPayload);

                    return [
                        'dispatched' => $res->successful(),
                        'status' => $res->status(),
                        'provider' => $isUnifiedIg ? 'meta_instagram_unified' : 'instagram_direct',
                        'external_message_id' => trim((string) ($res->json('message_id') ?? '')) ?: null,
                    ];
                }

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

                return [
                    'dispatched' => $res->successful(),
                    'status' => $res->status(),
                    'provider' => "meta_{$ch}",
                    'external_message_id' => trim((string) ($res->json('message_id') ?? '')) ?: null,
                ];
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

    /**
     * Resolve a stored standalone / Unified Login Instagram account record (including target ID & auth mode).
     */
    public function resolveInstagramAccountRecord(string $igAccountId = ''): ?array
    {
        $accounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true);
        if (!is_array($accounts) || empty($accounts)) {
            return null;
        }

        $targetId = trim($igAccountId);
        if ($targetId === '') {
            $connected = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
            $targetId = is_array($connected) && !empty($connected) ? (string) $connected[0] : (string) array_key_first($accounts);
        }

        $acc = $accounts[$targetId] ?? null;
        if (!is_array($acc) || empty($acc['access_token'])) {
            return null;
        }

        return ['id' => $targetId] + $acc;
    }

    public function resolveValidInstagramAccountToken(string $igAccountId = ''): string
    {
        $record = $this->resolveInstagramAccountRecord($igAccountId);
        if ($record === null) {
            return '';
        }

        $targetId = (string) $record['id'];
        $token = trim((string) $record['access_token']);

        // Meta Unified Login SUAT belongs to graph.facebook.com and never expires.
        if (strtolower(trim((string) ($record['auth_mode'] ?? 'ig_direct'))) === 'meta_unified') {
            return $token;
        }

        $expiresAtRaw = trim((string) ($record['expires_at'] ?? ''));
        $refreshedAtRaw = trim((string) ($record['refreshed_at'] ?? ($record['connected_at'] ?? '')));

        $shouldRefresh = false;
        try {
            $now = Carbon::now();
            $alreadyExpired = $expiresAtRaw !== '' && Carbon::parse($expiresAtRaw)->lte($now);
            $oldEnoughToRefresh = $refreshedAtRaw === '' || Carbon::parse($refreshedAtRaw)->lte($now->copy()->subHours(24));
            $withinRefreshWindow = $expiresAtRaw !== '' && Carbon::parse($expiresAtRaw)->lte($now->copy()->addDays(14));
            $periodicRefresh = $refreshedAtRaw !== '' && Carbon::parse($refreshedAtRaw)->lte($now->copy()->subDays(7));
            $shouldRefresh = !$alreadyExpired && $oldEnoughToRefresh && ($withinRefreshWindow || $periodicRefresh);
        } catch (\Throwable $ignored) {
            $shouldRefresh = false;
        }

        if (!$shouldRefresh) {
            return $token;
        }

        try {
            $res = Http::withoutVerifying()->timeout(8)->get('https://graph.instagram.com/refresh_access_token', [
                'grant_type' => 'ig_refresh_token',
                'access_token' => $token,
            ]);
            $newToken = trim((string) ($res->json('access_token') ?? ''));
            if ($res->successful() && $newToken !== '') {
                $accounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
                $expiresIn = max(3600, (int) ($res->json('expires_in') ?? 5184000));
                $nowIso = Carbon::now()->toIso8601String();
                if (isset($accounts[$targetId]) && is_array($accounts[$targetId])) {
                    $accounts[$targetId]['access_token'] = $newToken;
                    $accounts[$targetId]['expires_at'] = Carbon::now()->addSeconds($expiresIn)->toIso8601String();
                    $accounts[$targetId]['refreshed_at'] = $nowIso;
                    Setting::set('omnichannel_ig_standalone_accounts', json_encode($accounts, JSON_UNESCAPED_UNICODE), 'omnichannel');
                }
                return $newToken;
            }
        } catch (\Throwable $e) {
            Log::warning("Instagram long-lived token refresh failed ({$targetId}): " . $e->getMessage());
        }

        return $token;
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
     * Format byte counts cleanly matching Meta Business Suite (e.g., 161 KiB, 2.4 MiB).
     */
    public function formatBytesSize(?int $bytes): string
    {
        if (!$bytes || $bytes <= 0) {
            return '';
        }
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024) . ' KiB';
        }
        return number_format($bytes / 1048576, 1) . ' MiB';
    }

    /**
     * SSRF-guarded loader for external Meta/LINE/UploadedMedia assets (images, PDFs, audio, video, text).
     */
    public function resolveSafeExternalMedia(string $url, bool $allowDocsAndVideo = false, int $maxBytes = 4000000): ?array
    {
        $cleanUrl = trim($url);
        if ($cleanUrl === '') {
            return null;
        }

        $parsedUrl = parse_url($cleanUrl);
        $relPath = ltrim((string) ($parsedUrl['path'] ?? $cleanUrl), '/');
        $localPath = public_path($relPath);

        if (is_file($localPath) && filesize($localPath) > 0 && filesize($localPath) <= $maxBytes) {
            $raw = (string) file_get_contents($localPath);
            return [
                'mime_type' => mime_content_type($localPath) ?: 'application/octet-stream',
                'raw_bytes' => $raw,
                'data' => base64_encode($raw),
            ];
        }

        $mediaKey = str_starts_with($relPath, 'media/') ? substr($relPath, 6) : $relPath;
        $mediaRecord = UploadedMedia::findByKey($mediaKey);
        if ($mediaRecord && !empty($mediaRecord->data_base64)) {
            $raw = base64_decode($mediaRecord->data_base64, true);
            if ($raw !== false && strlen($raw) <= $maxBytes) {
                return [
                    'mime_type' => $mediaRecord->mime_type ?: 'image/jpeg',
                    'raw_bytes' => $raw,
                    'data' => $mediaRecord->data_base64,
                ];
            }
        }

        if (strtolower((string) ($parsedUrl['scheme'] ?? '')) !== 'https') {
            return null;
        }
        $host = strtolower(trim((string) ($parsedUrl['host'] ?? '')));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return null;
        }
        $resolvedIp = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (filter_var($resolvedIp, FILTER_VALIDATE_IP) === false && function_exists('dns_get_record')) {
            $recs = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($recs) && !empty($recs)) {
                $resolvedIp = (string) ($recs[0]['ip'] ?? $recs[0]['ipv6'] ?? '');
            }
        }
        if ($resolvedIp === '' || filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }

        try {
            $res = Http::withoutVerifying()
                ->timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                    'Accept' => '*/*',
                ])
                ->get($cleanUrl);
            if (!$res->successful()) {
                return null;
            }
            $body = $res->body();
            if ($body === '' || strlen($body) > $maxBytes) {
                return null;
            }
            $contentType = strtolower(trim(explode(';', (string) $res->header('Content-Type'))[0]));
            if ($contentType === '' || $contentType === 'application/octet-stream') {
                $pathLower = strtolower((string) ($parsedUrl['path'] ?? ''));
                if (str_ends_with($pathLower, '.pdf')) {
                    $contentType = 'application/pdf';
                } elseif (preg_match('/\.(mp4|mov|webm)$/i', $pathLower)) {
                    $contentType = 'video/mp4';
                } elseif (preg_match('/\.(mp3|m4a|wav|ogg)$/i', $pathLower)) {
                    $contentType = 'audio/mpeg';
                } elseif (preg_match('/\.(png)$/i', $pathLower)) {
                    $contentType = 'image/png';
                } elseif (preg_match('/\.(jpe?g|webp|gif)$/i', $pathLower)) {
                    $contentType = 'image/jpeg';
                } elseif ($allowDocsAndVideo) {
                    $contentType = 'application/octet-stream';
                } else {
                    $contentType = 'image/jpeg';
                }
            }

            if (!$allowDocsAndVideo && !str_starts_with($contentType, 'image/')) {
                return null;
            }

            return [
                'mime_type' => $contentType,
                'raw_bytes' => $body,
                'data' => base64_encode($body),
            ];
        } catch (\Throwable $e) {
            Log::info('Omnichannel external media fetch skipped: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Summarize/read PDF, text, or image attachments via Gemini Multimodal API and cache in meta_payload.
     */
    public function inspectDocumentOrMediaFile(ChatMessage $message, int $attachmentIndex = 0): array
    {
        $meta = is_array($message->meta_payload) ? $message->meta_payload : [];
        $atts = is_array($meta['attachments'] ?? null) ? $meta['attachments'] : [];
        $picked = $atts[$attachmentIndex] ?? null;
        $targetUrl = trim((string) ($picked['url'] ?? ($meta['file_url'] ?? ($meta['video_url'] ?? ($meta['audio_url'] ?? ($message->image_url ?? ''))))));
        $targetName = trim((string) ($picked['file_name'] ?? ($meta['file_name'] ?? 'ไฟล์แนบ')));

        if ($targetUrl === '') {
            return [
                'ai_scanned' => false,
                'file_summary' => null,
                'meta_payload' => $meta,
                'message' => 'ไม่พบลิงก์ไฟล์แนบสำหรับอ่านข้อมูล',
            ];
        }

        if (!empty($meta['file_summary']) && is_array($meta['file_summary']) && ($meta['file_summary']['url'] ?? '') === $targetUrl) {
            return [
                'ai_scanned' => true,
                'cached' => true,
                'file_summary' => $meta['file_summary'],
                'meta_payload' => $meta,
                'message' => 'แสดงสรุปเนื้อหาไฟล์เรียบร้อยแล้ว',
            ];
        }

        $media = $this->resolveSafeExternalMedia($targetUrl, true, 4000000);
        if (!$media) {
            return [
                'ai_scanned' => false,
                'file_summary' => null,
                'meta_payload' => $meta,
                'message' => 'ไม่สามารถดาวน์โหลดไฟล์จาก Meta CDN เพื่ออ่านได้ (ลิงก์อาจหมดอายุ หรือไฟล์ใหญ่เกิน 4 MB — กด "ซิงค์แชทล่าสุด" เพื่อรีเฟรชลิงก์)',
            ];
        }

        $mime = strtolower((string) ($picked['mime_type'] ?? $media['mime_type']));
        $isPlainText = str_starts_with($mime, 'text/') || preg_match('/\.(txt|csv|log|json)$/i', $targetName);

        if ($isPlainText) {
            $excerpt = mb_substr(trim((string) $media['raw_bytes']), 0, 2000, 'UTF-8');
            $summaryObj = [
                'url' => $targetUrl,
                'document_type' => 'ไฟล์ข้อความ / ตาราง',
                'summary' => $excerpt !== '' ? $excerpt : 'ไฟล์ข้อความว่างเปล่า',
                'warning' => null,
            ];
            $meta['file_summary'] = $summaryObj;
            if (Schema::hasColumn('chat_messages', 'meta_payload')) {
                $message->meta_payload = $meta;
                $message->save();
            }
            return [
                'ai_scanned' => true,
                'cached' => false,
                'file_summary' => $summaryObj,
                'meta_payload' => $meta,
                'message' => 'อ่านเนื้อหาไฟล์ข้อความสำเร็จ',
            ];
        }

        $apiKey = $this->resolveGeminiKey();
        if (empty($apiKey)) {
            return [
                'ai_scanned' => false,
                'file_summary' => null,
                'meta_payload' => $meta,
                'message' => 'ยังไม่ได้ตั้งค่า GEMINI_API_KEY สำหรับให้ AI อ่านสรุป PDF/รูปภาพ (ยังเปิดดูหรือดาวน์โหลดไฟล์ได้ปกติ)',
            ];
        }

        $supportedInline = str_starts_with($mime, 'image/')
            || $mime === 'application/pdf'
            || str_ends_with(strtolower($targetName), '.pdf');

        if (!$supportedInline) {
            return [
                'ai_scanned' => false,
                'file_summary' => null,
                'meta_payload' => $meta,
                'message' => "ไฟล์ชนิด {$mime} เปิดเล่นหรือดาวน์โหลดได้โดยตรง (AI รองรับอ่านเนื้อหาจาก PDF, JPG, PNG และ TXT)",
            ];
        }

        $inlineMime = $mime === 'application/pdf' || str_ends_with(strtolower($targetName), '.pdf')
            ? 'application/pdf'
            : $mime;

        $prompt = "อ่านและสรุปเนื้อหาจากไฟล์/เอกสารนี้ ({$targetName}) เป็นภาษาไทยกระชับเข้าใจง่ายสำหรับแอดมินร้านค้า "
            . "และตรวจสอบด้วยว่ามีข้อความหลอกลวง/Phishing (เช่น แอบอ้างเป็น Meta Support ขอลิงก์ยืนยันบัญชี) หรือไม่ "
            . "ตอบกลับเป็น JSON เท่านั้น:\n"
            . '{"document_type":"ระบุประเภทเอกสาร เช่น บิล/สลิป/ใบเสนอราคา/จดหมายแจ้งเตือน","summary":"สรุปใจความสำคัญ 2-4 บรรทัด","warning":"ใส่คำเตือนถ้าพบความเสี่ยงสแปม/Phishing หรือเว้นว่างถ้าปลอดภัย"}';

        foreach (['gemini-2.5-flash', 'gemini-flash-lite-latest'] as $model) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(14)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'contents' => [[
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                                ['inline_data' => ['mime_type' => $inlineMime, 'data' => $media['data']]],
                            ],
                        ]],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'maxOutputTokens' => 500,
                        ],
                    ]);

                if (!$response->successful()) {
                    continue;
                }
                $rawText = trim((string) ($response->json('candidates.0.content.parts.0.text') ?? ''));
                $cleanedJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $rawText);
                $decoded = json_decode(trim((string) $cleanedJson), true);
                if (!is_array($decoded)) {
                    continue;
                }

                $summaryObj = array_filter([
                    'url' => $targetUrl,
                    'document_type' => trim((string) ($decoded['document_type'] ?? 'เอกสาร/สื่อแนบ')),
                    'summary' => trim((string) ($decoded['summary'] ?? '')),
                    'warning' => trim((string) ($decoded['warning'] ?? '')),
                ], fn ($v) => $v !== '' && $v !== null);

                $meta['file_summary'] = $summaryObj;
                if (Schema::hasColumn('chat_messages', 'meta_payload')) {
                    $message->meta_payload = $meta;
                    $message->save();
                }

                return [
                    'ai_scanned' => true,
                    'cached' => false,
                    'file_summary' => $summaryObj,
                    'meta_payload' => $meta,
                    'message' => 'AI อ่านสรุปไฟล์เรียบร้อยแล้ว',
                ];
            } catch (\Throwable $e) {
                Log::warning("Gemini file inspect error ({$model}): " . $e->getMessage());
            }
        }

        return [
            'ai_scanned' => false,
            'file_summary' => null,
            'meta_payload' => $meta,
            'message' => 'ไม่สามารถประมวลผลเนื้อหาไฟล์ด้วย AI ได้ในขณะนี้ กรุณากดเปิดไฟล์ดูโดยตรง',
        ];
    }

    /**
     * Load a chat image cleanly into base64 (local files, UploadedMedia, or SSRF-guarded HTTPS remote URLs).
     */
    public function resolveSafeExternalImage(string $imageUrl): ?array
    {
        $resolved = $this->resolveSafeExternalMedia($imageUrl, false, 4000000);
        if ($resolved) {
            return $resolved;
        }
        $cleanUrl = trim($imageUrl);
        if ($cleanUrl === '') {
            return null;
        }

        $parsedUrl = parse_url($cleanUrl);
        $relPath = ltrim((string) ($parsedUrl['path'] ?? $cleanUrl), '/');
        $localPath = public_path($relPath);

        if (is_file($localPath) && filesize($localPath) > 0 && filesize($localPath) < 4000000) {
            return [
                'mime_type' => mime_content_type($localPath) ?: 'image/jpeg',
                'data' => base64_encode((string) file_get_contents($localPath)),
            ];
        }

        $mediaKey = str_starts_with($relPath, 'media/') ? substr($relPath, 6) : $relPath;
        $mediaRecord = UploadedMedia::findByKey($mediaKey);
        if ($mediaRecord && !empty($mediaRecord->data_base64)) {
            return [
                'mime_type' => $mediaRecord->mime_type ?: 'image/jpeg',
                'data' => $mediaRecord->data_base64,
            ];
        }

        if (strtolower((string) ($parsedUrl['scheme'] ?? '')) !== 'https') {
            return null;
        }
        $host = strtolower(trim((string) ($parsedUrl['host'] ?? '')));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return null;
        }
        $resolvedIp = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }

        try {
            $res = Http::withoutVerifying()->timeout(6)->get($cleanUrl);
            if (!$res->successful()) {
                return null;
            }
            $body = $res->body();
            if ($body === '' || strlen($body) > 4000000) {
                return null;
            }
            $contentType = strtolower(trim(explode(';', (string) $res->header('Content-Type'))[0]));
            if (!str_starts_with($contentType, 'image/')) {
                $contentType = 'image/jpeg';
            }

            return [
                'mime_type' => $contentType,
                'data' => base64_encode($body),
            ];
        } catch (\Throwable $e) {
            Log::info('Omnichannel external image fetch skipped: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Inspect a customer slip image via Gemini Vision (if key configured) and cache structured fields in meta_payload.
     */
    public function inspectSlipImage(ChatMessage $message, ?string $fallbackImageUrl = null): array
    {
        $meta = is_array($message->meta_payload) ? $message->meta_payload : [];
        if (!empty($meta['slip_details']) && is_array($meta['slip_details'])) {
            return [
                'ai_scanned' => true,
                'cached' => true,
                'slip_details' => $meta['slip_details'],
                'meta_payload' => $meta,
                'message' => 'ดึงข้อมูลสลิปที่ตรวจสอบไว้เรียบร้อยแล้ว',
            ];
        }

        $imgUrl = trim((string) ($message->image_url ?: ($meta['slip_image'] ?? $fallbackImageUrl ?? '')));
        if ($imgUrl === '') {
            return [
                'ai_scanned' => false,
                'slip_details' => null,
                'meta_payload' => $meta,
                'message' => 'ไม่มีไฟล์ภาพสลิปจาก Meta API สำหรับข้อความนี้ (ดูภาพเต็มได้ใน Meta Business Suite)',
            ];
        }

        $apiKey = $this->resolveGeminiKey();
        if (empty($apiKey)) {
            return [
                'ai_scanned' => false,
                'slip_details' => null,
                'meta_payload' => $meta,
                'message' => 'ยังไม่ได้ตั้งค่า GEMINI_API_KEY สำหรับอ่านภาพสลิปอัตโนมัติ (ยังดูภาพสลิปและยอดยืนยันจาก Meta ได้ปกติ)',
            ];
        }

        $imgData = $this->resolveSafeExternalImage($imgUrl);
        if (!$imgData) {
            return [
                'ai_scanned' => false,
                'slip_details' => null,
                'meta_payload' => $meta,
                'message' => 'ไม่สามารถโหลดไฟล์ภาพสลิปจากลิงก์ภายนอกเพื่อสแกนได้ (ลิงก์อาจหมดอายุ)',
            ];
        }

        $prompt = "วิเคราะห์รูปภาพนี้ว่าเป็นสลิปโอนเงินธนาคารหรือไม่ แล้วตอบกลับเป็น JSON เท่านั้นห้ามมีข้อความอื่นล้อม:\n"
            . '{"is_slip":true,"bank_name":"","amount":"","fee":"","paid_at":"","sender_name":"","sender_bank":"","sender_account":"","receiver_name":"","receiver_bank":"","receiver_account":"","ref_no":"","summary":""}'
            . "\nหมายเหตุ: ใส่ข้อมูลที่อ่านเห็นจริงจากภาพเท่านั้น หากอ่านไม่ชัดให้เว้นค่าว่าง \"\"";

        foreach (['gemini-2.5-flash', 'gemini-flash-lite-latest'] as $model) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(12)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'contents' => [[
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                                ['inline_data' => ['mime_type' => $imgData['mime_type'], 'data' => $imgData['data']]],
                            ],
                        ]],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'maxOutputTokens' => 450,
                        ],
                    ]);

                if (!$response->successful()) {
                    continue;
                }
                $rawText = trim((string) ($response->json('candidates.0.content.parts.0.text') ?? ''));
                $cleanedJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $rawText);
                $decoded = json_decode(trim((string) $cleanedJson), true);
                if (!is_array($decoded)) {
                    continue;
                }

                $details = array_filter([
                    'is_slip' => (bool) ($decoded['is_slip'] ?? true),
                    'bank_name' => trim((string) ($decoded['bank_name'] ?? '')),
                    'amount' => trim((string) ($decoded['amount'] ?? '')),
                    'fee' => trim((string) ($decoded['fee'] ?? '')),
                    'paid_at' => trim((string) ($decoded['paid_at'] ?? '')),
                    'sender_name' => trim((string) ($decoded['sender_name'] ?? '')),
                    'sender_bank' => trim((string) ($decoded['sender_bank'] ?? '')),
                    'sender_account' => trim((string) ($decoded['sender_account'] ?? '')),
                    'receiver_name' => trim((string) ($decoded['receiver_name'] ?? '')),
                    'receiver_bank' => trim((string) ($decoded['receiver_bank'] ?? '')),
                    'receiver_account' => trim((string) ($decoded['receiver_account'] ?? '')),
                    'ref_no' => trim((string) ($decoded['ref_no'] ?? '')),
                    'summary' => trim((string) ($decoded['summary'] ?? '')),
                ], fn ($v) => $v !== '' && $v !== null);

                $meta['slip_details'] = $details;
                if (Schema::hasColumn('chat_messages', 'meta_payload')) {
                    $message->meta_payload = $meta;
                    $message->save();
                }

                return [
                    'ai_scanned' => true,
                    'cached' => false,
                    'slip_details' => $details,
                    'meta_payload' => $meta,
                    'message' => 'วิเคราะห์รายละเอียดสลิปสำเร็จเรียบร้อย',
                ];
            } catch (\Throwable $e) {
                Log::warning("Gemini slip inspect error ({$model}): " . $e->getMessage());
            }
        }

        return [
            'ai_scanned' => false,
            'slip_details' => null,
            'meta_payload' => $meta,
            'message' => 'บริการ AI ไม่สามารถวิเคราะห์ภาพสลิปนี้ได้ในขณะนี้',
        ];
    }

    /**
     * Detect Meta incoming bank-slip/payment confirmation text (e.g. "Mazlan Nazmeefaris ส่งการชำระเงินจำนวน ฿200.00").
     */
    public function classifyMetaPaymentSlipEvent(?string $text): ?array
    {
        $clean = trim((string) $text);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^(?<payer>.+?)\s*(?:ส่งการชำระเงินจำนวน|โอนเงินจำนวน|โอนเงินเข้าบัญชีจำนวน|sent a payment of|paid you)\s*(?:฿|THB)?\s*(?<amt>[0-9,]+(?:\.[0-9]{1,2})?)/iu', $clean, $m)) {
            $payer = trim((string) ($m['payer'] ?? ''));
            $amt = trim((string) ($m['amt'] ?? ''));
            return [
                'card_type' => 'bank_slip_verified',
                'title' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว',
                'payer' => $payer !== '' ? $payer : null,
                'amount' => $amt !== '' ? $amt : null,
                'method' => 'สลิปโอนเงินธนาคาร',
                'raw_text' => $clean,
                'message' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว · ' . ($payer !== '' ? "{$payer} " : '') . 'โอนเงินจำนวน ฿' . $amt,
            ];
        }

        if (preg_match('/ตรวจสอบยืนยันสลิปธนาคารแล้ว|bank\s*slip\s*verified/iu', $clean)) {
            $amt = '';
            if (preg_match('/(?:฿|THB|จำนวน)\s*([0-9,]+(?:\.[0-9]{1,2})?)/iu', $clean, $am)) {
                $amt = trim($am[1]);
            }
            $payer = '';
            if (preg_match('/(?:ตรวจสอบยืนยันสลิปธนาคารแล้ว\s*·?\s*)(.+?)\s*(?:โอนเงินจำนวน|โอน|จำนวน)/iu', $clean, $pm)) {
                $payer = trim($pm[1]);
            }
            return [
                'card_type' => 'bank_slip_verified',
                'title' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว',
                'payer' => $payer !== '' ? $payer : null,
                'amount' => $amt !== '' ? $amt : null,
                'method' => 'สลิปโอนเงินธนาคาร',
                'raw_text' => $clean,
                'message' => $clean,
            ];
        }

        return null;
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
    /**
     * Normalize a single Meta Graph attachment into typed media descriptor (image, video, audio, file).
     */
    private function classifyGraphAttachment(array $att): ?array
    {
        $mime = strtolower(trim((string) ($att['mime_type'] ?? '')));
        $name = trim((string) ($att['name'] ?? ''));
        $size = !empty($att['size']) ? (int) $att['size'] : null;
        $sizeLabel = $this->formatBytesSize($size);
        $ext = '';
        if ($name !== '' && str_contains($name, '.')) {
            $ext = strtoupper(pathinfo($name, PATHINFO_EXTENSION));
        } elseif ($mime !== '' && str_contains($mime, '/')) {
            $sub = strtoupper(explode('/', $mime)[1] ?? '');
            if ($sub !== '' && $sub !== 'OCTET-STREAM') {
                $ext = $sub === 'JPEG' ? 'JPG' : $sub;
            }
        }

        $imgUrl = $att['image_data']['animated_gif_url']
            ?? $att['image_data']['url']
            ?? $att['image_data']['preview_url']
            ?? null;
        if (!empty($imgUrl) || (!empty($att['file_url']) && (str_starts_with($mime, 'image/') || preg_match('/\.(jpe?g|png|gif|webp)$/i', $name)))) {
            return array_filter([
                'kind' => 'image',
                'url' => $imgUrl ?: ($att['file_url'] ?? null),
                'file_name' => $name ?: 'รูปภาพ',
                'ext' => $ext ?: 'IMAGE',
                'mime_type' => $mime ?: 'image/jpeg',
                'size' => $size,
                'size_label' => $sizeLabel ?: null,
                'is_sticker' => !empty($att['image_data']['render_as_sticker']) ?: null,
            ]);
        }

        $videoUrl = $att['video_data']['url']
            ?? $att['video_data']['src']
            ?? ((!empty($att['file_url']) && (str_starts_with($mime, 'video/') || preg_match('/\.(mp4|mov|webm|m4v)$/i', $name))) ? $att['file_url'] : null);
        if (!empty($videoUrl)) {
            return array_filter([
                'kind' => 'video',
                'url' => $videoUrl,
                'file_name' => $name ?: 'วิดีโอ.mp4',
                'ext' => $ext ?: 'MP4',
                'mime_type' => $mime ?: 'video/mp4',
                'size' => $size,
                'size_label' => $sizeLabel ?: null,
            ]);
        }

        if (!empty($att['file_url']) && (str_starts_with($mime, 'audio/') || preg_match('/\.(mp3|m4a|ogg|wav|aac)$/i', $name))) {
            return array_filter([
                'kind' => 'audio',
                'url' => $att['file_url'],
                'file_name' => $name ?: 'ไฟล์เสียง',
                'ext' => $ext ?: 'AUDIO',
                'mime_type' => $mime ?: 'audio/mpeg',
                'size' => $size,
                'size_label' => $sizeLabel ?: null,
            ]);
        }

        if (!empty($att['file_url'])) {
            return array_filter([
                'kind' => 'file',
                'url' => $att['file_url'],
                'file_name' => $name ?: 'เอกสารแนบ',
                'ext' => $ext ?: 'FILE',
                'mime_type' => $mime ?: null,
                'size' => $size,
                'size_label' => $sizeLabel ?: null,
            ]);
        }

        return null;
    }

    /**
     * Parse raw Meta Graph API message payload (message text, multi-attachments, generic_template, shares,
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

        $normalizedAtts = [];
        foreach ($attachments as $rawAtt) {
            if (!is_array($rawAtt)) continue;
            if ($item = $this->classifyGraphAttachment($rawAtt)) {
                $normalizedAtts[] = $item;
            }
        }

        $mime = strtolower(trim((string) ($att0['mime_type'] ?? '')));
        $stickerUrl = trim((string) ($m['sticker'] ?? ''));

        $primaryImage = null;
        $primaryVideo = null;
        $primaryAudio = null;
        $primaryFile = null;
        foreach ($normalizedAtts as $na) {
            if ($na['kind'] === 'image' && !$primaryImage) $primaryImage = $na;
            elseif ($na['kind'] === 'video' && !$primaryVideo) $primaryVideo = $na;
            elseif ($na['kind'] === 'audio' && !$primaryAudio) $primaryAudio = $na;
            elseif ($na['kind'] === 'file' && !$primaryFile) $primaryFile = $na;
        }

        $imgUrl = $primaryImage['url']
            ?? ($stickerUrl !== '' ? $stickerUrl : null)
            ?? ($tmplEl0['image_url'] ?? null)
            ?? ($share0['picture'] ?? null);
        $isSticker = !empty($primaryImage['is_sticker']) || $stickerUrl !== '';
        $videoUrl = $primaryVideo['url'] ?? null;
        $audioUrl = $primaryAudio['url'] ?? null;
        $fileUrl = $primaryFile['url'] ?? null;
        $fileName = trim((string) ($primaryFile['file_name'] ?? $primaryVideo['file_name'] ?? $primaryAudio['file_name'] ?? $att0['name'] ?? ''));
        $isUnsupported = !empty($m['is_unsupported']);

        // System notice & bank slip payment event detection when there is plain text without media
        if ($mText !== '' && empty($imgUrl) && empty($videoUrl) && empty($audioUrl) && empty($fileUrl)) {
            $slipEvent = $this->classifyMetaPaymentSlipEvent($mText);
            if ($slipEvent) {
                $slipImg = !empty($context['nearby_slip_image']) ? (string) $context['nearby_slip_image'] : null;
                return [
                    'message_type' => 'slip_card',
                    'message' => $slipEvent['message'],
                    'image_url' => null,
                    'meta_payload' => array_filter([
                        'card_type' => 'bank_slip_verified',
                        'title' => $slipEvent['title'],
                        'payer' => $slipEvent['payer'],
                        'amount' => $slipEvent['amount'],
                        'method' => $slipEvent['method'],
                        'slip_image' => $slipImg,
                        'raw_text' => $slipEvent['raw_text'],
                    ]),
                    'preview_text' => 'สลิปธนาคาร ฿' . ($slipEvent['amount'] ?: 'ยืนยันแล้ว'),
                ];
            }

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

        $hasAnyMedia = !empty($imgUrl) || !empty($videoUrl) || !empty($audioUrl) || !empty($fileUrl);
        $hasNearbySlip = !empty($context['has_nearby_slip_payment']);
        $hasNearbyTransfer = !empty($context['has_nearby_transfer']);
        $looksLikeSlipCard = ($hasNearbySlip && $mText === '' && !$hasAnyMedia)
            || (bool) preg_match('/ตรวจสอบยืนยันสลิป|bank\s*slip|สลิปธนาคาร|โอนเงินสำเร็จ|ส่งการชำระเงินจำนวน|sent a payment/iu', $blobText);

        if ($looksLikeSlipCard && ($mText === '' || $cardTitle !== '' || $isUnsupported)) {
            $payer = trim((string) ($context['nearby_slip_payer'] ?? ($m['from']['name'] ?? '')));
            $amount = trim((string) ($context['nearby_slip_amount'] ?? ''));
            if ($amount === '' && preg_match('/(?:฿|THB|จำนวนเงิน|ยอดโอน)\s*([0-9,]+(?:\.[0-9]{1,2})?)/iu', $blobText, $am)) {
                $amount = trim($am[1]);
            }
            $refNo = '';
            if (preg_match('/(?:เลขที่รายการ|ref(?:erence)?\.?|รหัสอ้างอิง)\s*[:#]?\s*([A-Za-z0-9]{8,28})/iu', $blobText, $rm)) {
                $refNo = trim($rm[1]);
            }
            $bankName = '';
            if (preg_match('/(กสิกรไทย|K\+|KBank|ไทยพาณิชย์|SCB|กรุงไทย|KTB|กรุงเทพ|BBL|กรุงศรี|BAY|ออมสิน|GSB|TTB)/iu', $blobText, $bm)) {
                $bankName = trim($bm[1]);
            }
            $slipImg = $imgUrl ?: (!empty($context['nearby_slip_image']) ? (string) $context['nearby_slip_image'] : null);

            return [
                'message_type' => 'slip_card',
                'message' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว' . ($amount !== '' ? " · ฿{$amount}" : ''),
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'bank_slip_verified',
                    'title' => $cardTitle !== '' ? $cardTitle : 'ตรวจสอบยืนยันสลิปธนาคารแล้ว',
                    'payer' => $payer !== '' ? $payer : null,
                    'amount' => $amount !== '' ? $amount : null,
                    'bank_name' => $bankName !== '' ? $bankName : null,
                    'ref_no' => $refNo !== '' ? $refNo : null,
                    'method' => 'สลิปโอนเงินธนาคาร',
                    'subtitle' => $cardSubtitle !== '' ? $cardSubtitle : null,
                    'link' => $cardLink !== '' ? $cardLink : null,
                    'slip_image' => $slipImg,
                    'is_unsupported' => $isUnsupported ?: null,
                    'note' => empty($slipImg)
                        ? 'Meta API ส่งการ์ดสลิปยืนยันการโอนมาเป็นโหมดพิเศษ (กด "ดูรายละเอียด" หรือเปิด Meta Business Suite เพื่อดูภาพสลิปแนบในกล่องนี้)'
                        : 'จับคู่ภาพสลิปในแชทนี้ให้อัตโนมัติแล้ว กด "ดูรายละเอียด" เพื่อสแกนข้อมูลสลิปได้เลย',
                ]),
                'preview_text' => 'สลิปธนาคาร ฿' . ($amount ?: 'ยืนยันแล้ว'),
            ];
        }

        $looksLikeTransfer = ($hasNearbyTransfer && $mText === '' && !$hasAnyMedia)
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
            $extraMeta = array_filter([
                'card_type' => ($cardTitle !== '' || $cardLink !== '' || $cardSubtitle !== '') ? 'share_card' : null,
                'title' => $cardTitle ?: null,
                'subtitle' => $cardSubtitle ?: null,
                'description' => $cardDesc ?: null,
                'link' => $cardLink ?: null,
                'file_url' => $fileUrl ?: null,
                'file_name' => $fileUrl ? $fileName : null,
                'ext' => $primaryFile['ext'] ?? null,
                'size' => $primaryFile['size'] ?? null,
                'size_label' => $primaryFile['size_label'] ?? null,
                'video_url' => $videoUrl ?: null,
                'audio_url' => $audioUrl ?: null,
                'attachments' => !empty($normalizedAtts) ? $normalizedAtts : null,
            ]);

            return [
                'message_type' => 'text',
                'message' => $mText,
                'image_url' => $imgUrl ?: null,
                'meta_payload' => !empty($extraMeta) ? $extraMeta : null,
                'preview_text' => $mText,
            ];
        }

        if ($imgUrl) {
            $imgMeta = array_filter([
                'card_type' => $isSticker ? 'sticker' : (count($normalizedAtts) > 1 ? 'gallery' : null),
                'is_sticker' => $isSticker ? true : null,
                'file_name' => $primaryFile['file_name'] ?? ($primaryImage['file_name'] ?? null),
                'ext' => $primaryFile['ext'] ?? ($primaryImage['ext'] ?? null),
                'size' => $primaryImage['size'] ?? null,
                'size_label' => $primaryImage['size_label'] ?? null,
                'file_url' => $fileUrl ?: null,
                'video_url' => $videoUrl ?: null,
                'audio_url' => $audioUrl ?: null,
                'attachments' => !empty($normalizedAtts) ? $normalizedAtts : null,
            ]);
            return [
                'message_type' => $isSticker ? 'attachment' : 'text',
                'message' => $isSticker ? '[สติกเกอร์]' : '',
                'image_url' => $imgUrl,
                'meta_payload' => !empty($imgMeta) ? $imgMeta : null,
                'preview_text' => $isSticker ? '[ส่งสติกเกอร์]' : (count($normalizedAtts) > 1 ? '[ส่งรูปภาพ ' . count($normalizedAtts) . ' รูป]' : '[ส่งรูปภาพ]'),
            ];
        }

        if ($videoUrl) {
            return [
                'message_type' => 'attachment',
                'message' => $primaryVideo['file_name'] ?? '[วิดีโอแนบ]',
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'video',
                    'video_url' => $videoUrl,
                    'file_name' => $primaryVideo['file_name'] ?? 'วิดีโอ.mp4',
                    'ext' => $primaryVideo['ext'] ?? 'MP4',
                    'mime_type' => $primaryVideo['mime_type'] ?? 'video/mp4',
                    'size' => $primaryVideo['size'] ?? null,
                    'size_label' => $primaryVideo['size_label'] ?? null,
                    'attachments' => $normalizedAtts,
                ]),
                'preview_text' => '[ส่งวิดีโอ]',
            ];
        }

        if ($audioUrl) {
            return [
                'message_type' => 'attachment',
                'message' => $primaryAudio['file_name'] ?? '[ข้อความเสียง]',
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'audio',
                    'audio_url' => $audioUrl,
                    'file_name' => $primaryAudio['file_name'] ?? 'ไฟล์เสียง',
                    'ext' => $primaryAudio['ext'] ?? 'AUDIO',
                    'mime_type' => $primaryAudio['mime_type'] ?? 'audio/mpeg',
                    'size' => $primaryAudio['size'] ?? null,
                    'size_label' => $primaryAudio['size_label'] ?? null,
                    'attachments' => $normalizedAtts,
                ]),
                'preview_text' => '[ส่งไฟล์เสียง]',
            ];
        }

        if ($fileUrl) {
            return [
                'message_type' => 'attachment',
                'message' => $fileName ?: '[ไฟล์แนบเอกสาร]',
                'image_url' => null,
                'meta_payload' => array_filter([
                    'card_type' => 'file',
                    'file_url' => $fileUrl,
                    'file_name' => $fileName ?: 'เอกสารแนบ',
                    'ext' => $primaryFile['ext'] ?? 'FILE',
                    'mime_type' => $primaryFile['mime_type'] ?? ($mime ?: null),
                    'size' => $primaryFile['size'] ?? ($att0['size'] ?? null),
                    'size_label' => $primaryFile['size_label'] ?? null,
                    'attachments' => $normalizedAtts,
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
     * Normalize all messages of a thread together so payment/slip confirmations and transfer notices
     * automatically correlate with nearby legacy/unsupported Facebook cards before rendering.
     */
    public function presentThreadMessages($messages, ?string $pageName = null, ?string $channel = null, ?string $customerAvatar = null)
    {
        $collection = collect($messages);
        $slipEvents = [];
        $transferEvents = [];
        $imageRows = [];

        foreach ($collection as $item) {
            $msgText = trim((string) ($item->message ?? ''));
            $mType = trim((string) ($item->message_type ?? 'text')) ?: 'text';
            $ts = $item->created_at ? $item->created_at->timestamp : 0;

            if (!empty($item->image_url)) {
                $imageRows[] = [
                    'id' => $item->id,
                    'ts' => $ts,
                    'url' => (string) $item->image_url,
                ];
            }

            if ($mType === 'slip_card' || ($msgText !== '' && ($slipParsed = $this->classifyMetaPaymentSlipEvent($msgText)))) {
                $meta = is_array($item->meta_payload ?? null) ? $item->meta_payload : [];
                $slipEvents[] = [
                    'ts' => $ts,
                    'payer' => $meta['payer'] ?? ($slipParsed['payer'] ?? ($item->customer_name ?? null)),
                    'amount' => $meta['amount'] ?? ($slipParsed['amount'] ?? null),
                ];
            }

            if ($mType === 'transfer_card' || preg_match('/transfer request|คำขอให้โอน|ระบบ Messenger สร้างคำขอโอน/iu', $msgText)) {
                $transferEvents[] = ['ts' => $ts];
            }
        }

        return $collection->map(function ($m) use ($pageName, $channel, $customerAvatar, $slipEvents, $transferEvents, $imageRows) {
            $ts = $m->created_at ? $m->created_at->timestamp : 0;
            $nearestImg = null;
            $bestImgDiff = PHP_INT_MAX;
            foreach ($imageRows as $ir) {
                $diff = abs($ir['ts'] - $ts);
                if ($diff <= 900 && $diff < $bestImgDiff) {
                    $bestImgDiff = $diff;
                    $nearestImg = $ir['url'];
                }
            }

            return $this->presentChatMessage($m, $pageName, $channel, [
                'slip_events' => $slipEvents,
                'transfer_events' => $transferEvents,
                'nearest_image' => $nearestImg,
                'customer_avatar' => $customerAvatar,
            ]);
        })->values();
    }

    /**
     * Normalize any ChatMessage row (including legacy pre-migration Meta rows) into consistent UI data.
     */
    public function presentChatMessage(ChatMessage $m, ?string $pageName = null, ?string $channel = null, array $threadContext = []): array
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

        $rawMsg = trim((string) ($arr['message'] ?? ''));
        $ts = $m->created_at ? $m->created_at->timestamp : 0;

        if ($msgType === 'text' && empty($arr['image_url']) && $rawMsg !== '') {
            if ($slipEvent = $this->classifyMetaPaymentSlipEvent($rawMsg)) {
                $msgType = 'slip_card';
                $arr['message'] = $slipEvent['message'];
                $metaPayload = array_filter(array_merge($metaPayload ?? [], [
                    'card_type' => 'bank_slip_verified',
                    'title' => $slipEvent['title'],
                    'payer' => $slipEvent['payer'],
                    'amount' => $slipEvent['amount'],
                    'method' => $slipEvent['method'],
                    'slip_image' => $metaPayload['slip_image'] ?? ($threadContext['nearest_image'] ?? null),
                    'raw_text' => $rawMsg,
                ]));
            } elseif ($sysNotice = $this->classifyMetaSystemNotice($rawMsg)) {
                $msgType = 'system';
                $arr['message'] = $sysNotice['message'];
                $metaPayload = array_filter(array_merge($metaPayload ?? [], [
                    'system_event' => $sysNotice['system_event'],
                    'raw_text' => $m->message,
                    'sub_text' => $sysNotice['sub_text'],
                ]));
            }
        }

        // Upgrade legacy or generic unsupported cards if paired in the same thread with a slip/transfer confirmation
        $isLegacyOrUnsupported = ($rawMsg === '[ข้อความจาก Facebook]'
            || str_starts_with($rawMsg, '[การ์ดหรือสื่อพิเศษจาก')
            || $rawMsg === '[สื่อแนบจาก Facebook]');

        if ($isLegacyOrUnsupported && $msgType !== 'slip_card' && $msgType !== 'transfer_card') {
            $matchedSlip = null;
            foreach ($threadContext['slip_events'] ?? [] as $ev) {
                if (abs(($ev['ts'] ?? 0) - $ts) <= 900) {
                    $matchedSlip = $ev;
                    break;
                }
            }

            if ($matchedSlip) {
                $amt = (string) ($matchedSlip['amount'] ?? '');
                $payer = (string) ($matchedSlip['payer'] ?? ($arr['customer_name'] ?? ''));
                $msgType = 'slip_card';
                $arr['message'] = 'ตรวจสอบยืนยันสลิปธนาคารแล้ว' . ($amt !== '' ? " · ฿{$amt}" : '');
                $metaPayload = array_filter([
                    'card_type' => 'bank_slip_verified',
                    'title' => 'ตรวจสอบยืนยันสลิปธนาคารแล้ว',
                    'payer' => $payer !== '' ? $payer : null,
                    'amount' => $amt !== '' ? $amt : null,
                    'method' => 'สลิปโอนเงินธนาคาร',
                    'slip_image' => $threadContext['nearest_image'] ?? null,
                    'note' => !empty($threadContext['nearest_image'])
                        ? 'จับคู่ภาพสลิปในแชทนี้ให้อัตโนมัติแล้ว กด "ดูรายละเอียด" เพื่อสแกนข้อมูลสลิปได้เลย'
                        : 'Meta API ส่งการ์ดสลิปยืนยันการโอนเป็นโหมดพิเศษ (ดูรายละเอียดสลิปหรือภาพเต็มได้ใน Meta Business Suite)',
                ]);
            } else {
                $matchedTransfer = false;
                foreach ($threadContext['transfer_events'] ?? [] as $ev) {
                    if (abs(($ev['ts'] ?? 0) - $ts) <= 900) {
                        $matchedTransfer = true;
                        break;
                    }
                }
                if ($matchedTransfer) {
                    $msgType = 'transfer_card';
                    $arr['message'] = 'ส่งคำขอให้โอนแล้ว · PromptPay';
                    $metaPayload = [
                        'card_type' => 'promptpay_transfer',
                        'title' => 'ส่งคำขอให้โอนแล้ว',
                        'method' => 'PromptPay',
                        'note' => 'Meta API ไม่ส่งเลขบัญชีส่วนตัวในข้อความอัตโนมัติ (ตรวจสอบเลขบัญชีเต็มได้ใน Meta Business Suite)',
                    ];
                } elseif ($rawMsg === '[ข้อความจาก Facebook]') {
                    $msgType = 'attachment';
                    $arr['message'] = '[การ์ดหรือสื่อพิเศษจาก Facebook (กดซิงค์แชทล่าสุดเพื่อดึงรายละเอียด)]';
                    $metaPayload = $metaPayload ?: [
                        'card_type' => 'unsupported',
                        'note' => 'กด "ซิงค์แชทล่าสุด" เพื่อดึงฟิลด์ล่าสุดหรือดูรายละเอียดใน Meta Business Suite',
                    ];
                }
            }
        }

        if ($msgType === 'slip_card' && empty($metaPayload['slip_image']) && !empty($threadContext['nearest_image'])) {
            $metaPayload['slip_image'] = $threadContext['nearest_image'];
        }

        // Ensure legacy/single attachment rows always expose normalized attachments[], ext, and size_label
        $fallbackAttUrl = trim((string) ($metaPayload['file_url'] ?? $metaPayload['video_url'] ?? $metaPayload['audio_url'] ?? ''));
        if ($fallbackAttUrl !== '' && empty($metaPayload['attachments'])) {
            $fallbackName = trim((string) ($metaPayload['file_name'] ?? 'ไฟล์แนบ'));
            if ($fallbackName === 'ไฟล์แนบ' && preg_match('/\[(?:ไฟล์แนบ|วิดีโอ|ไฟล์เสียง):\s*([^\]]+)\]/u', $rawMsg, $fm)) {
                $fallbackName = trim($fm[1]);
            }
            $ext = strtoupper(trim((string) ($metaPayload['ext'] ?? pathinfo((string) (parse_url($fallbackAttUrl, PHP_URL_PATH) ?: $fallbackName), PATHINFO_EXTENSION))));
            $kind = !empty($metaPayload['video_url']) ? 'video' : (!empty($metaPayload['audio_url']) ? 'audio' : 'file');
            if ($kind === 'file' && in_array($ext, ['MP4', 'MOV', 'WEBM', 'M4V'], true)) {
                $kind = 'video';
            } elseif ($kind === 'file' && in_array($ext, ['MP3', 'M4A', 'OGG', 'WAV', 'AAC'], true)) {
                $kind = 'audio';
            }
            $metaPayload['ext'] = $ext !== '' ? $ext : ($kind === 'video' ? 'MP4' : ($kind === 'audio' ? 'MP3' : 'FILE'));
            if (empty($metaPayload['size_label']) && !empty($metaPayload['size'])) {
                $metaPayload['size_label'] = $this->formatBytesSize((int) $metaPayload['size']);
            }
            $metaPayload['attachments'] = [array_filter([
                'kind' => $kind,
                'url' => $fallbackAttUrl,
                'file_name' => $fallbackName,
                'ext' => $metaPayload['ext'],
                'size' => $metaPayload['size'] ?? null,
                'size_label' => $metaPayload['size_label'] ?? null,
            ])];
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
        $arr['customer_avatar'] = !empty($threadContext['customer_avatar']) ? (string) $threadContext['customer_avatar'] : null;

        return $arr;
    }
}
