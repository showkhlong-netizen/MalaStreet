<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MyStore;
use App\Models\Order;
use App\Models\Setting;
use App\Services\GmailPushService;
use App\Services\TenantDatabaseManager;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentWebhookController extends Controller
{
    public static function getWebhookConfig(): array
    {
        $secret = Setting::get('android_payment_webhook_secret');
        if (empty($secret)) {
            $secret = 'ms_' . Str::random(24);
            Setting::set('android_payment_webhook_secret', $secret, 'payment');
        }

        $webhookUrl = url('/webhooks/android-payment');
        if (str_contains($webhookUrl, 'onrender.com') && str_starts_with($webhookUrl, 'http://')) {
            $webhookUrl = 'https://' . substr($webhookUrl, 7);
        }

        return [
            'webhook_url' => $webhookUrl,
            'secret' => $secret,
            'last_received_at' => Setting::get('android_webhook_last_received_at', ''),
            'last_amount' => Setting::get('android_webhook_last_amount', ''),
            'last_message' => Setting::get('android_webhook_last_message', ''),
            'last_matched_order_no' => Setting::get('android_webhook_last_matched_order_no', ''),
            'last_result' => Setting::get('android_webhook_last_result', ''),
        ];
    }

    public function getWebhookStatusJson(): JsonResponse
    {
        $pendingOrders = Order::where('payment_method', 'promptpay')
            ->where('payment_status', 'unpaid')
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('created_at', '>=', Carbon::now()->subMinutes(60))
            ->latest('id')
            ->take(10)
            ->get(['id', 'order_no', 'queue_number', 'customer_name', 'total_amount', 'status', 'created_at'])
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'order_no' => $o->order_no,
                'queue_number' => $o->queue_number,
                'customer_name' => $o->customer_name ?: 'ลูกค้าออนไลน์',
                'total_amount' => (float) $o->total_amount,
                'created_at_hm' => $o->created_at ? $o->created_at->timezone('Asia/Bangkok')->format('H:i') : '',
            ])
            ->values();

        return response()->json([
            'success' => true,
            'config' => self::getWebhookConfig(),
            'gmail_config' => GmailPushService::getPublicConfig(),
            'pending_orders' => $pendingOrders,
        ]);
    }

    /**
     * Receive bank/K PLUS/LINE notification from shop Android phone/tablet (MacroDroid/Automate)
     * or Google Apps Script fallback.
     */
    public function handleAndroidPayment(Request $request): JsonResponse
    {
        $config = self::getWebhookConfig();
        $rawBody = (string) $request->getContent();

        $decodedFallback = null;
        if ($rawBody !== '' && empty($request->all())) {
            $sanitizedJson = preg_replace('/[\r\n\t]+/', ' ', $rawBody);
            $decoded = json_decode($sanitizedJson, true);
            if (is_array($decoded)) {
                $decodedFallback = $decoded;
            }
        }

        $providedSecret = (string) (
            $request->header('X-Webhook-Secret')
            ?: $request->input('secret')
            ?: ($decodedFallback['secret'] ?? '')
            ?: $request->query('secret', '')
        );

        // Fallback if Android MacroDroid sent raw JSON text
        if ($providedSecret === '' && preg_match('/"secret"\s*:\s*"([^"]+)"/', $rawBody, $sm)) {
            $providedSecret = $sm[1];
        }

        if ($providedSecret === '' || !hash_equals($config['secret'], $providedSecret)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized webhook secret',
            ], 401);
        }

        $rawMessage = trim((string) (
            $request->input('message')
            ?? $request->input('text')
            ?? $request->input('notification')
            ?? $request->input('body')
            ?? ($decodedFallback['message'] ?? $decodedFallback['text'] ?? $decodedFallback['notification'] ?? $decodedFallback['body'] ?? '')
        ));

        if ($rawMessage === '' && preg_match('/"message"\s*:\s*"([\s\S]*)"\s*\}?\s*$/', $rawBody, $mm)) {
            $rawMessage = trim($mm[1]);
        }
        if ($rawMessage === '' && $rawBody !== '') {
            $rawMessage = trim($rawBody);
        }

        $explicitAmountRaw = $request->input('amount') ?? ($decodedFallback['amount'] ?? null);
        $explicitAmount = is_numeric($explicitAmountRaw) ? (float) $explicitAmountRaw : null;
        $source = (string) ($request->input('source') ?? ($decodedFallback['source'] ?? 'android'));
        if (!in_array($source, ['android', 'apps_script', 'gmail_push'], true)) {
            $source = 'android';
        }

        return response()->json(
            $this->processPaymentNotification($rawMessage, $explicitAmount, $source)
        );
    }

    /**
     * Shared core payment-notification parser & order matcher used by:
     * - Android MacroDroid webhook (/webhooks/android-payment)
     * - Google Apps Script fallback (/webhooks/android-payment)
     * - Real-time Gmail Push -> Pub/Sub webhook (/webhooks/gmail-push)
     */
    public function processPaymentNotification(
        string $rawMessage,
        ?float $explicitAmount = null,
        string $source = 'android',
        array $meta = []
    ): array {
        $isOutgoingTransfer = $this->looksLikeOutgoingTransfer($rawMessage);
        $parsedAmount = $isOutgoingTransfer
            ? null
            : ($explicitAmount !== null
                ? $explicitAmount
                : $this->extractAmountFromNotificationText($rawMessage));

        $nowStr = Carbon::now('Asia/Bangkok')->format('d/m/Y H:i:s');
        Setting::set('android_webhook_last_received_at', $nowStr, 'payment');
        Setting::set('android_webhook_last_message', Str::limit($rawMessage ?: ('Amount: ' . $parsedAmount), 250), 'payment');
        Setting::set('android_webhook_last_amount', $parsedAmount !== null ? number_format($parsedAmount, 2, '.', '') : '', 'payment');

        if ($isOutgoingTransfer) {
            Setting::set('android_webhook_last_matched_order_no', '', 'payment');
            Setting::set('android_webhook_last_result', 'ℹ️ ข้ามรายการโอนออก (ไม่ใช่เงินเข้าจากลูกค้า)', 'payment');

            return [
                'success' => true,
                'matched' => false,
                'ignored_outgoing' => true,
                'source' => $source,
                'message' => 'ข้ามรายการโอนออก (ไม่ใช่เงินเข้า)',
                'parsed_amount' => null,
            ];
        }

        if ($parsedAmount === null || $parsedAmount <= 0) {
            Setting::set('android_webhook_last_matched_order_no', '', 'payment');
            Setting::set('android_webhook_last_result', '⚠️ ไม่พบตัวเลขยอดเงินในข้อความแจ้งเตือน', 'payment');

            return [
                'success' => true,
                'matched' => false,
                'source' => $source,
                'message' => 'ไม่พบยอดเงินในข้อความแจ้งเตือน',
                'parsed_amount' => null,
            ];
        }

        $parsedSatang = (int) round($parsedAmount * 100);
        $mismatchHint = '';

        $matchedOrder = DB::transaction(function () use ($parsedSatang, $parsedAmount, &$mismatchHint) {
            $candidates = Order::where('payment_method', 'promptpay')
                ->where('payment_status', 'unpaid')
                ->whereIn('status', ['pending', 'confirmed', 'cooking'])
                ->where('created_at', '>=', Carbon::now()->subMinutes(60))
                ->latest('id')
                ->lockForUpdate()
                ->get();

            $found = $candidates->first(function (Order $order) use ($parsedSatang) {
                $expectedTransfer = ((float) ($order->paid_transfer_amount ?? 0)) > 0
                    ? (float) $order->paid_transfer_amount
                    : (float) $order->total_amount;
                return (int) round($expectedTransfer * 100) === $parsedSatang;
            });

            if (!$found) {
                if ($candidates->isNotEmpty()) {
                    $closest = $candidates->sortBy(fn (Order $o) => abs((float) $o->total_amount - $parsedAmount))->first();
                    $diff = round($parsedAmount - (float) $closest->total_amount, 2);
                    $diffLabel = $diff < 0
                        ? ('ขาด ฿' . number_format(abs($diff), 2))
                        : ('เกิน ฿' . number_format($diff, 2));
                    $mismatchHint = "⚠️ ยอดไม่ตรง! เงินเข้า ฿" . number_format($parsedAmount, 2) . " แต่บิล {$closest->order_no} (คิว {$closest->queue_number}) ยอด ฿" . number_format((float) $closest->total_amount, 2) . " ({$diffLabel})";
                }
                return null;
            }

            $found->payment_status = 'paid';
            $found->paid_at = Carbon::now();
            if ($found->status === 'pending') {
                $found->status = 'confirmed';
            }
            $found->save();

            return $found;
        });

        if (!$matchedOrder) {
            Setting::set('android_webhook_last_matched_order_no', '', 'payment');
            $resultMsg = $mismatchHint !== '' ? $mismatchHint : ('ℹ️ ได้รับยอด ฿' . number_format($parsedAmount, 2) . ' (ยังไม่มีบิลรอโอนที่ยอดตรงกัน)');
            Setting::set('android_webhook_last_result', $resultMsg, 'payment');

            return [
                'success' => true,
                'matched' => false,
                'source' => $source,
                'message' => $resultMsg,
                'parsed_amount' => round($parsedAmount, 2),
            ];
        }

        $sourceLabel = match ($source) {
            'gmail_push' => 'Gmail Push',
            'apps_script' => 'Apps Script',
            default => 'Android',
        };
        $okResult = "✅ ยอดตรงครบถ้วน ({$sourceLabel})! รับเงิน ฿" . number_format((float) $matchedOrder->total_amount, 2) . " -> ยืนยันบิล {$matchedOrder->order_no} (คิว {$matchedOrder->queue_number}) อัตโนมัติแล้ว";
        Setting::set('android_webhook_last_matched_order_no', $matchedOrder->order_no, 'payment');
        Setting::set('android_webhook_last_result', $okResult, 'payment');

        AuditLog::record(
            'payment',
            'webhook',
            "ยืนยันยอดโอนอัตโนมัติจาก {$sourceLabel}: ฿" . number_format((float) $matchedOrder->total_amount, 2),
            "คิว {$matchedOrder->queue_number} ({$matchedOrder->order_no})",
            array_merge([
                'order_id' => $matchedOrder->id,
                'source' => $source,
                'parsed_amount' => round($parsedAmount, 2),
                'raw_message' => Str::limit($rawMessage, 150),
            ], $meta)
        );

        return [
            'success' => true,
            'matched' => true,
            'source' => $source,
            'order_no' => $matchedOrder->order_no,
            'queue_number' => $matchedOrder->queue_number,
            'amount' => (float) $matchedOrder->total_amount,
            'message' => $okResult,
        ];
    }

    /**
     * Public Google Cloud Pub/Sub Push Webhook endpoint for Gmail API push notifications.
     */
    public function handleGmailPush(Request $request, GmailPushService $gmail): JsonResponse
    {
        $expectedToken = GmailPushService::getWebhookToken();
        $providedToken = (string) (
            $request->query('token')
            ?: $request->header('X-Webhook-Secret')
            ?: $request->input('token', '')
        );

        if ($providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized Gmail push token',
            ], 401);
        }

        $envelope = $request->json()->all();
        if (empty($envelope)) {
            $decoded = json_decode((string) $request->getContent(), true);
            $envelope = is_array($decoded) ? $decoded : [];
        }

        try {
            $result = $gmail->handlePushNotification($envelope, $this);
            return response()->json($result, 200);
        } catch (\Throwable $e) {
            Setting::set('gmail_push_last_result', 'ผิดพลาดขณะรับ Gmail Push: ' . Str::limit($e->getMessage(), 180), 'payment_gmail');
            // Return 200 on config/runtime errors to avoid infinite Pub/Sub retry loops
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Admin: Save Gmail Push / Google Cloud Pub/Sub configuration.
     */
    public function saveGmailPushConfig(Request $request, GmailPushService $gmail): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'client_id' => 'nullable|string|max:255',
            'client_secret' => 'nullable|string|max:255',
            'refresh_token' => 'nullable|string|max:1000',
            'pubsub_topic' => 'nullable|string|max:255',
            'sender_filter' => 'nullable|string|max:500',
        ]);

        $config = $gmail->saveConfig($validated);

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการตั้งค่า Gmail Push เรียบร้อยแล้ว',
            'gmail_config' => $config,
        ]);
    }

    /**
     * Admin: Redirect browser to Google OAuth2 consent screen (offline refresh token).
     */
    public function startGmailOAuth(Request $request, GmailPushService $gmail): RedirectResponse
    {
        $activeStore = TenantDatabaseManager::activeStore();
        $storeSlug = ($activeStore && !$activeStore->is_primary) ? (string) $activeStore->slug : '';

        try {
            $authUrl = $gmail->buildOAuthAuthorizationUrl($storeSlug);
            return redirect()->away($authUrl);
        } catch (\Throwable $e) {
            $params = ['tab' => 'cashier', 'gmail_error' => $e->getMessage()];
            if ($storeSlug !== '') {
                $params['_sc'] = $storeSlug;
            }
            return redirect()->route('admin.access.index', $params);
        }
    }

    /**
     * Admin: Google OAuth2 callback exchanging code for encrypted long-lived Refresh Token.
     */
    public function handleGmailOAuthCallback(Request $request, GmailPushService $gmail): RedirectResponse
    {
        $state = (string) $request->query('state', '');
        $decodedState = GmailPushService::verifySignedOAuthState($state);
        if ($decodedState === null) {
            return redirect()->route('admin.access.index', [
                'tab' => 'cashier',
                'gmail_error' => 'OAuth state ไม่ถูกต้องหรือหมดอายุ กรุณากดเชื่อมต่อใหม่อีกครั้ง',
            ]);
        }

        $storeSlug = trim((string) ($decodedState['store'] ?? ''));
        $redirectParams = ['tab' => 'cashier'];
        if ($storeSlug !== '') {
            $redirectParams['_sc'] = $storeSlug;
        }

        if ($request->filled('error')) {
            $redirectParams['gmail_error'] = 'ยกเลิกหรือถูกปฏิเสธสิทธิ์จาก Google: ' . (string) $request->query('error');
            return redirect()->route('admin.access.index', $redirectParams);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            $redirectParams['gmail_error'] = 'ไม่พบรหัสยืนยัน (code) จาก Google';
            return redirect()->route('admin.access.index', $redirectParams);
        }

        try {
            if ($storeSlug !== '') {
                $store = MyStore::where('slug', $storeSlug)->first();
                if (!$store) {
                    throw new \RuntimeException("ไม่พบร้านค้า [{$storeSlug}]");
                }
                TenantDatabaseManager::runOnStore($store, fn () => $gmail->exchangeAuthCodeForTokens($code));
            } else {
                $gmail->exchangeAuthCodeForTokens($code);
            }
            $redirectParams['gmail_ok'] = '1';
        } catch (\Throwable $e) {
            $redirectParams['gmail_error'] = $e->getMessage();
        }

        return redirect()->route('admin.access.index', $redirectParams);
    }

    /**
     * Admin: Manually start or renew the 7-day Gmail Pub/Sub watch.
     */
    public function renewGmailWatch(GmailPushService $gmail): JsonResponse
    {
        try {
            $res = $gmail->registerWatch();
            return response()->json([
                'success' => true,
                'message' => "เริ่ม/ต่ออายุ Gmail Watch สำเร็จ (หมดอายุ {$res['expires_at']})",
                'watch' => $res,
                'gmail_config' => GmailPushService::getPublicConfig(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'gmail_config' => GmailPushService::getPublicConfig(),
            ], 422);
        }
    }

    /**
     * Admin: Disconnect Gmail Push and wipe encrypted refresh token cleanly.
     */
    public function disconnectGmailPush(GmailPushService $gmail): JsonResponse
    {
        $gmail->disconnect();

        return response()->json([
            'success' => true,
            'message' => 'ยกเลิกการเชื่อมต่อ Gmail เรียบร้อยแล้ว',
            'gmail_config' => GmailPushService::getPublicConfig(),
        ]);
    }

    /**
     * Admin: Simulate a bank alert email flowing through the shared payment matcher.
     */
    public function testGmailPush(Request $request, GmailPushService $gmail): JsonResponse
    {
        $amount = is_numeric($request->input('amount')) ? (float) $request->input('amount') : 35.00;
        $sampleSubject = trim((string) $request->input('subject', 'แจ้งเตือนเงินเข้าบัญชี (ทดสอบ Gmail Push)'));
        $sampleBody = trim((string) $request->input('body', 'KBank: ได้รับเงินโอนเข้าบัญชี จำนวน ' . number_format($amount, 2, '.', '') . ' บาท'));

        if (!$gmail->matchesBankFilter('test@kasikornbank.com', $sampleSubject, $sampleBody)) {
            $msg = 'คำกรองอีเมลธนาคาร (Sender Filter) ไม่ตรงกับข้อความทดสอบ กรุณาตรวจสอบตัวกรอง';
            Setting::set('gmail_push_last_result', $msg, 'payment_gmail');
            return response()->json([
                'success' => false,
                'matched' => false,
                'message' => $msg,
                'gmail_config' => GmailPushService::getPublicConfig(),
            ]);
        }

        Setting::set('gmail_push_last_push_at', Carbon::now('Asia/Bangkok')->format('d/m/Y H:i:s'), 'payment_gmail');
        Setting::set('gmail_push_last_email_subject', Str::limit($sampleSubject, 180), 'payment_gmail');

        $result = $this->processPaymentNotification("{$sampleSubject} {$sampleBody}", null, 'gmail_push', [
            'simulated' => true,
        ]);
        Setting::set('gmail_push_last_result', (string) ($result['message'] ?? ''), 'payment_gmail');

        return response()->json(array_merge($result, [
            'gmail_config' => GmailPushService::getPublicConfig(),
        ]));
    }

    /**
     * Public status check endpoint polled by the customer's QR scan modal.
     */
    public function checkOrderPaymentStatus(string $orderNo): JsonResponse
    {
        $order = Order::where('order_no', $orderNo)
            ->select(['id', 'order_no', 'queue_number', 'payment_status', 'status', 'total_amount'])
            ->first();
        if (!$order) {
            return response()->json(['success' => false, 'paid' => false], 404);
        }

        return response()->json([
            'success' => true,
            'paid' => $order->payment_status === 'paid',
            'payment_status' => $order->payment_status,
            'status' => $order->status,
            'order_no' => $order->order_no,
            'queue_number' => $order->queue_number,
            'total_amount' => (float) $order->total_amount,
        ]);
    }

    private function looksLikeOutgoingTransfer(string $text): bool
    {
        if ($text === '') {
            return false;
        }
        $hasIncomingKeyword = (bool) preg_match('/(?:เงินเข้า|ได้รับ|รับเงิน|เข้าพร้อมเพย์|เข้าบัญชี|received|credited|deposit)/iu', $text);
        if ($hasIncomingKeyword) {
            return false;
        }
        return (bool) preg_match('/(?:โอนเงินสำเร็จ|โอนออก|ชำระเงินสำเร็จ|จ่ายบิล|หักบัญชี|withdrawal|debited|payment completed|transferred out)/iu', $text);
    }

    /**
     * Extract THB amount from Thai bank notification messages (K PLUS, KBank Live, SCB, etc.).
     */
    private function extractAmountFromNotificationText(string $text): ?float
    {
        if ($text === '') {
            return null;
        }

        // Priority 1: Amount right before บาท / บ. / THB (e.g., "เงินเข้า 35.00 บาท", "ได้รับ +37.00 บาท", "1,250.50 บ.")
        if (preg_match('/(\d{1,3}(?:,\d{3})*(?:\.\d{1,2})?|\d+(?:\.\d{1,2})?)\s*(?:บาท|บ\.|THB)/u', $text, $m)) {
            return (float) str_replace(',', '', $m[1]);
        }

        // Priority 2: Currency before amount (e.g., "฿37.00", "THB 37.00", "จำนวน 37.00")
        if (preg_match('/(?:฿|THB|จำนวน|ยอด|เงินเข้า)\s*\+?(\d{1,3}(?:,\d{3})*(?:\.\d{1,2})?|\d+(?:\.\d{1,2})?)/u', $text, $m)) {
            return (float) str_replace(',', '', $m[1]);
        }

        // Priority 3: Decimal amount like 35.00 or 1,250.50 (ignores times like 08:14 or account numbers with hyphens)
        if (preg_match('/(?<![\d:-])(\d{1,3}(?:,\d{3})*\.\d{2}|\d+\.\d{2})(?![\d:-])/', $text, $m)) {
            return (float) str_replace(',', '', $m[1]);
        }

        return null;
    }
}
