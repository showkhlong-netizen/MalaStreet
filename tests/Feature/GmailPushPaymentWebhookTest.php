<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\GmailPushService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GmailPushPaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Gmail Test',
            'email' => 'gmail-admin@malastreet.com',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_cashier_tab_renders_android_and_gmail_push_channels(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/admin/access?tab=cashier')
            ->assertOk()
            ->assertSee('Android (MacroDroid)')
            ->assertSee('iPhone / Gmail Push')
            ->assertSee('wh-panel-android', false)
            ->assertSee('wh-panel-gmail', false)
            ->assertSee('cashier-gm-push-url', false)
            ->assertSee('cashier-gm-redirect-uri', false)
            ->assertSee('gmail-api-push@system.gserviceaccount.com', false)
            ->assertSee('In production');
    }

    public function test_save_config_encrypts_secrets_and_never_leaks_them_in_json(): void
    {
        $admin = $this->makeAdmin();

        $res = $this->actingAs($admin)->postJson('/pos/settings/gmail-push', [
            'enabled' => true,
            'client_id' => '12345.apps.googleusercontent.com',
            'client_secret' => 'GOCSPX-SUPER-SECRET-XYZ',
            'refresh_token' => '1//0gSUPER-REFRESH-TOKEN',
            'pubsub_topic' => 'projects/test-proj/topics/gmail-bank-push',
            'sender_filter' => 'kasikornbank,kbank,scb,เงินเข้า',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('gmail_config.enabled', true)
            ->assertJsonPath('gmail_config.has_client_secret', true)
            ->assertJsonPath('gmail_config.has_refresh_token', true)
            ->assertJsonPath('gmail_config.client_id', '12345.apps.googleusercontent.com');

        // Raw secrets must never appear in API JSON response
        $this->assertStringNotContainsString('GOCSPX-SUPER-SECRET-XYZ', $res->getContent());
        $this->assertStringNotContainsString('1//0gSUPER-REFRESH-TOKEN', $res->getContent());

        // Stored encrypted in settings table
        $this->assertStringStartsWith('enc:', (string) Setting::get('gmail_push_client_secret'));
        $this->assertStringStartsWith('enc:', (string) Setting::get('gmail_push_refresh_token'));
    }

    public function test_signed_oauth_state_validates_and_rejects_tampering(): void
    {
        $state = GmailPushService::buildSignedOAuthState('trust-demo');
        $decoded = GmailPushService::verifySignedOAuthState($state);
        $this->assertIsArray($decoded);
        $this->assertSame('trust-demo', $decoded['store']);

        $this->assertNull(GmailPushService::verifySignedOAuthState($state . 'tampered'));
        $this->assertNull(GmailPushService::verifySignedOAuthState('invalid-no-dot'));
    }

    public function test_gmail_push_webhook_verifies_token_matches_order_and_deduplicates(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->postJson('/pos/settings/gmail-push', [
            'enabled' => true,
            'client_id' => '12345.apps.googleusercontent.com',
            'client_secret' => 'GOCSPX-SECRET',
            'refresh_token' => '1//0gREFRESH',
            'pubsub_topic' => 'projects/test-proj/topics/gmail-bank-push',
            'sender_filter' => 'kasikornbank,kbank,เงินเข้า',
        ])->assertOk();
        Setting::set('gmail_push_last_history_id', '100', 'payment_gmail');
        $token = GmailPushService::getWebhookToken();

        // 1. Unauthorized token must return 401
        $this->postJson('/webhooks/gmail-push?token=wrong-token', [])
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $order = Order::create([
            'order_no' => 'MS-ONL-GM-001',
            'queue_number' => 'G11',
            'order_type' => 'online',
            'customer_name' => 'ลูกค้า iPhone',
            'status' => 'pending',
            'payment_method' => 'promptpay',
            'payment_status' => 'unpaid',
            'subtotal' => 85.50,
            'total_amount' => 85.50,
        ]);

        $promoBody = rtrim(strtr(base64_encode('ส่วนลดพิเศษ 50% วันนี้เท่านั้น 199.00 บาท'), '+/', '-_'), '=');
        $bankBody = rtrim(strtr(base64_encode('แจ้งเตือน KBank: มีเงินเข้าบัญชี จำนวน 85.50 บาท จาก PromptPay'), '+/', '-_'), '=');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.fake-access-token',
                'expires_in' => 3600,
            ], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/history*' => Http::response([
                'history' => [[
                    'messagesAdded' => [
                        ['message' => ['id' => 'msg_promo_1']],
                        ['message' => ['id' => 'msg_bank_1']],
                    ],
                ]],
                'historyId' => '105',
            ], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/msg_promo_1*' => Http::response([
                'id' => 'msg_promo_1',
                'payload' => [
                    'mimeType' => 'text/plain',
                    'headers' => [
                        ['name' => 'From', 'value' => 'promo@shop.example'],
                        ['name' => 'Subject', 'value' => 'โปรแรงประจำเดือน'],
                    ],
                    'body' => ['data' => $promoBody],
                ],
            ], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/msg_bank_1*' => Http::response([
                'id' => 'msg_bank_1',
                'payload' => [
                    'mimeType' => 'text/plain',
                    'headers' => [
                        ['name' => 'From', 'value' => 'noreply@kasikornbank.com'],
                        ['name' => 'Subject', 'value' => 'แจ้งเตือนเงินเข้าบัญชี K PLUS'],
                    ],
                    'body' => ['data' => $bankBody],
                ],
            ], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/watch' => Http::response([
                'historyId' => '106',
                'expiration' => (string) Carbon::now('Asia/Bangkok')->addDays(7)->getTimestampMs(),
            ], 200),
        ]);

        $pubsubEnvelope = [
            'message' => [
                'data' => base64_encode(json_encode([
                    'emailAddress' => 'shop@gmail.com',
                    'historyId' => '105',
                ])),
                'messageId' => 'pubsub-001',
            ],
        ];

        // 2. Valid Pub/Sub push matches the 85.50 THB order and marks paid + confirmed
        $this->postJson('/webhooks/gmail-push?token=' . urlencode($token), $pubsubEnvelope)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('bank_emails_checked', 1)
            ->assertJsonPath('matched_count', 1)
            ->assertJsonPath('matched_orders.0.order_no', 'MS-ONL-GM-001');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->status);

        // 3. Redelivered Pub/Sub message is deduplicated cleanly
        $this->postJson('/webhooks/gmail-push?token=' . urlencode($token), $pubsubEnvelope)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('bank_emails_checked', 0)
            ->assertJsonPath('matched_count', 0);
    }

    public function test_gmail_watch_renewal_command_and_disconnect(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->postJson('/pos/settings/gmail-push', [
            'enabled' => true,
            'client_id' => '12345.apps.googleusercontent.com',
            'client_secret' => 'GOCSPX-SECRET',
            'refresh_token' => '1//0gREFRESH',
            'pubsub_topic' => 'projects/test-proj/topics/gmail-bank-push',
        ])->assertOk();

        $futureMs = Carbon::now('Asia/Bangkok')->addDays(7)->getTimestampMs();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.tok'], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/watch' => Http::response([
                'historyId' => '222',
                'expiration' => (string) $futureMs,
            ], 200),
        ]);

        // Set watch expiring in 12 hours -> command MUST renew it
        Setting::set('gmail_push_watch_expiration_ms', (string) Carbon::now('Asia/Bangkok')->addHours(12)->getTimestampMs(), 'payment_gmail');
        Artisan::call('gmail:renew-watch');
        $this->assertSame((string) $futureMs, (string) Setting::get('gmail_push_watch_expiration_ms'));

        // Test simulated email endpoint matches order cleanly
        $order = Order::create([
            'order_no' => 'MS-ONL-GM-SIM',
            'queue_number' => 'G12',
            'order_type' => 'online',
            'customer_name' => 'ทดสอบจำลองอีเมล',
            'status' => 'pending',
            'payment_method' => 'promptpay',
            'payment_status' => 'unpaid',
            'subtotal' => 45.00,
            'total_amount' => 45.00,
        ]);
        $this->actingAs($admin)->postJson('/pos/settings/gmail-push/test', ['amount' => 45])
            ->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('order_no', 'MS-ONL-GM-SIM');
        $this->assertSame('paid', $order->fresh()->payment_status);

        // Disconnect clears token and disables Gmail Push
        $this->actingAs($admin)->postJson('/pos/settings/gmail-push/disconnect')
            ->assertOk()
            ->assertJsonPath('gmail_config.enabled', false)
            ->assertJsonPath('gmail_config.has_refresh_token', false);
    }
}
