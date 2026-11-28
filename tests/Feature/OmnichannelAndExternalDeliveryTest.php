<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentWebhookController;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OmnichannelAndExternalDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin Omnichannel',
            'email' => 'admin-omni@malastreet.com',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_kitchen_display_replaces_old_banner_with_external_hub_and_preserves_channel_tabs(): void
    {
        $res = $this->actingAs($this->adminUser)->get('/pos/kitchen');
        $res->assertStatus(200);

        // Old duplicate top header must be removed
        $res->assertDontSee('จอคุมเตาย่าง &amp; หม้อซุป (Kitchen Display)');

        // New detailed external delivery & social hub bar must be rendered
        $res->assertSee('kitchen-external-hub-bar', false);
        $res->assertSee('ศูนย์รับออเดอร์ Delivery ภายนอก & รวมแชททุกแพลตฟอร์ม', false);
        $res->assertSee('GrabFood');
        $res->assertSee('ShopeeFood');
        $res->assertSee('LINE MAN');
        $res->assertSee('LINE OA');
        $res->assertSee('Instagram');
        $res->assertDontSee('หน้าต่างรวมแชททุกแพลตฟอร์ม');
        $res->assertSee('รับบิล Grab / Shopee / LINE MAN');
        $res->assertSee('Webhook & Token', false);

        // Existing channel tabs stay intact
        $res->assertSee('kitchen-channel-tabs', false);
        $res->assertSee('สั่งรับหน้าร้าน (ออนไลน์)');
        $res->assertSee('Delivery (จัดส่ง)');
        $res->assertSee('หน้าร้าน (POS)');
    }

    public function test_omnichannel_chat_window_and_sidebar_chat_show_multi_platform_threads_and_origin_badges(): void
    {
        // Simulate an Instagram DM customer
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/simulate', [
                'channel' => 'instagram',
                'customer_name' => 'NongPloy IG',
                'message' => 'สั่งสามชั้นพันเห็ด 3 ไม้ทางไอจีค่ะ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Simulate a ShopeeFood note thread
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/simulate', [
                'channel' => 'shopeefood',
                'customer_name' => 'Shopee Rider #SF99',
                'external_order_id' => 'SF-99',
                'message' => 'ออเดอร์ ShopeeFood ขอแยกน้ำจิ้มครับ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Dedicated Omnichannel Chat Window (Meta Business Suite UI + full-width platform tabs)
        $omniRes = $this->actingAs($this->adminUser)->get('/omnichannel-chat');
        $omniRes->assertStatus(200);
        $omniRes->assertSee('กล่องข้อความ');
        $omniRes->assertSee('ศูนย์รวมตอบแชททุกแพลตฟอร์ม (Omnichannel Inbox)');
        $omniRes->assertSee('omni-platform-tabs', false);
        $omniRes->assertSee('ข้อความทั้งหมด');
        $omniRes->assertSee('GrabFood');
        $omniRes->assertSee('LINE MAN');
        $omniRes->assertSee('ยังไม่ได้อ่าน');
        $omniRes->assertSee('สถานะคำสั่งซื้อ');
        $omniRes->assertSee('NongPloy IG');
        $omniRes->assertSee('มาจาก Instagram (ไอจี)');
        $omniRes->assertSee('Shopee Rider #SF99');
        $omniRes->assertSee('มาจาก ShopeeFood');

        // Compact Sidebar Chat inside Kitchen Display (Image 3 upgrade: switchable or combined)
        $sideRes = $this->actingAs($this->adminUser)->get('/kitchen/chat');
        $sideRes->assertStatus(200);
        $sideRes->assertSee('inbox-channel-tabs', false);
        $sideRes->assertSee('inbox-online-switch', false);
        $sideRes->assertSee('ข้อความทั้งหมด');
        $sideRes->assertSee('Instagram');
        $sideRes->assertSee('Delivery ภายนอก');
        $sideRes->assertSee('มาจาก Instagram (ไอจี)');
        $sideRes->assertSee('มาจาก ShopeeFood');

        // Opening Instagram social thread directly in compact sidebar chat room
        $roomRes = $this->actingAs($this->adminUser)->get('/kitchen/chat?thread_key=instagram:sim_nongploy-ig');
        $roomRes->assertStatus(200);
        $roomRes->assertSee('NongPloy IG');
        $roomRes->assertSee('มาจาก Instagram (ไอจี)');
        $roomRes->assertSee('สั่งสามชั้นพันเห็ด 3 ไม้ทางไอจีค่ะ');
    }

    public function test_webhooks_ingest_line_meta_facebook_instagram_and_tiktok_messages(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        Setting::set('chat_ai_auto_reply_enabled', '1', 'chat');
        Setting::set('omnichannel_meta_verify_token', 'mala-verify-token', 'omnichannel');
        Setting::set('omnichannel_line_channel_secret', 'line-test-secret', 'omnichannel');

        // 1. Meta Webhook verification GET
        $this->get('/webhooks/chat/meta?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=ABC')
            ->assertStatus(403);
        $this->get('/webhooks/chat/meta?hub_mode=subscribe&hub_verify_token=mala-verify-token&hub_challenge=CHALLENGE_OK')
            ->assertStatus(200)
            ->assertSeeText('CHALLENGE_OK');

        // 2. LINE Webhook signature check + ingest
        $linePayload = json_encode([
            'events' => [[
                'type' => 'message',
                'replyToken' => 'reply-tok-1',
                'source' => ['userId' => 'U1234567890'],
                'message' => ['id' => 'm-line-1', 'type' => 'text', 'text' => 'ร้านเปิดกี่โมงครับ'],
            ]],
        ]);

        $this->withHeaders(['X-Line-Signature' => 'invalid-sig', 'Content-Type' => 'application/json'])
            ->post('/webhooks/chat/line', [])
            ->assertStatus(401);

        $validSig = base64_encode(hash_hmac('sha256', $linePayload, 'line-test-secret', true));
        $this->call(
            'POST',
            '/webhooks/chat/line',
            [],
            [],
            [],
            ['HTTP_X_LINE_SIGNATURE' => $validSig, 'CONTENT_TYPE' => 'application/json'],
            $linePayload
        )->assertStatus(200)->assertJsonPath('processed', 1);

        $this->assertDatabaseHas('social_conversations', [
            'thread_key' => 'line:U1234567890',
            'channel' => 'line',
        ]);
        // Zero-quota/rule AI should have auto-replied in chat_messages
        $this->assertDatabaseHas('chat_messages', [
            'channel' => 'line',
            'channel_thread_id' => 'line:U1234567890',
            'sender' => 'shop',
        ]);

        // 3. Meta Instagram & Facebook webhooks
        $this->postJson('/webhooks/chat/meta', [
            'object' => 'instagram',
            'entry' => [[
                'messaging' => [[
                    'sender' => ['id' => 'IG998877'],
                    'message' => ['mid' => 'ig-mid-1', 'text' => 'มีโปรโมชั่นไหมคะ'],
                ]],
            ]],
        ])->assertStatus(200)->assertJsonPath('channel', 'instagram')->assertJsonPath('processed', 1);

        $this->postJson('/webhooks/chat/meta', [
            'object' => 'page',
            'entry' => [[
                'messaging' => [[
                    'sender' => ['id' => 'FB554433'],
                    'message' => ['mid' => 'fb-mid-1', 'text' => 'รับหน้าร้านรอคิวนานไหม'],
                ]],
            ]],
        ])->assertStatus(200)->assertJsonPath('channel', 'facebook')->assertJsonPath('processed', 1);

        // 4. TikTok DM webhook
        $this->postJson('/webhooks/chat/tiktok', [
            'user_openid' => 'tt_user_77',
            'text' => 'ปักหมุดร้านอยู่ตรงไหนครับ',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertDatabaseHas('social_conversations', ['thread_key' => 'instagram:IG998877', 'channel' => 'instagram']);
        $this->assertDatabaseHas('social_conversations', ['thread_key' => 'facebook:FB554433', 'channel' => 'facebook']);
        $this->assertDatabaseHas('social_conversations', ['thread_key' => 'tiktok:tt_user_77', 'channel' => 'tiktok']);

        // 5. Admin replies via Omnichannel endpoint
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/send', [
                'thread_key' => 'instagram:IG998877',
                'channel' => 'instagram',
                'message' => 'สวัสดีค่ะ มีโปร 10 แถม 1 ค่ะ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('chat_messages', [
            'channel' => 'instagram',
            'channel_thread_id' => 'instagram:IG998877',
            'sender' => 'shop',
            'message' => 'สวัสดีค่ะ มีโปร 10 แถม 1 ค่ะ',
        ]);
    }

    public function test_external_delivery_import_ai_parse_webhook_and_chat_order_deduct_stock_and_show_on_kds(): void
    {
        $category = Category::create([
            'name' => 'เนื้อสัตว์',
            'slug' => 'meat',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'สามชั้นพันเห็ด',
            'price_per_stick' => 25,
            'is_available' => true,
            'stock_sticks' => 40,
        ]);

        // 1. Parse raw GrabFood bill text (regex fallback when no Gemini key)
        $parseRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/external-delivery/parse-ai', [
                'platform' => 'grabfood',
                'raw_text' => "GrabFood #GF-889\nสามชั้นพันเห็ด x 3\nหมายเหตุ: ไม่โรยงา",
            ]);
        $parseRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNotEmpty($parseRes->json('parsed.items'));
        $this->assertEquals(3, $parseRes->json('parsed.items.0.quantity_sticks'));

        // 2. Import ShopeeFood order directly into KDS + deduct stock
        $importRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/external-delivery/import', [
                'platform' => 'shopeefood',
                'external_order_id' => 'SF-777',
                'customer_name' => 'ลูกค้า ShopeeFood',
                'notes' => 'เผ็ดชาลิ้น',
                'items' => [[
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity_sticks' => 4,
                    'unit_price' => 25,
                    'cooking_type' => 'grill',
                ]],
            ]);
        $importRes->assertStatus(200)->assertJsonPath('success', true);

        $product->refresh();
        $this->assertEquals(36, $product->stock_sticks);

        $this->assertDatabaseHas('orders', [
            'external_platform' => 'shopeefood',
            'external_order_id' => 'SF-777',
            'order_type' => 'online',
        ]);

        // Kitchen Display must show the external platform tag + delivery channel + external order ID
        $kdsRes = $this->actingAs($this->adminUser)->get('/pos/kitchen');
        $kdsRes->assertStatus(200);
        $kdsRes->assertSee('data-channel="delivery"', false);
        $kdsRes->assertSee('data-external-platform="shopeefood"', false);
        $kdsRes->assertSee('#SF-777');

        // 3. External Delivery Webhook with secret enforcement (LINE MAN)
        $this->postJson('/webhooks/delivery/order', [
            'platform' => 'lineman',
            'secret' => 'wrong-secret',
            'message' => 'สามชั้นพันเห็ด x 2',
        ])->assertStatus(401);

        $webhookSecret = PaymentWebhookController::getWebhookConfig()['secret'];
        $this->postJson('/webhooks/delivery/order', [
            'platform' => 'lineman',
            'secret' => $webhookSecret,
            'external_order_id' => 'LM-555',
            'message' => "LINE MAN Order #LM-555\nสามชั้นพันเห็ด x 2",
        ])->assertStatus(200)->assertJsonPath('platform', 'lineman');

        $product->refresh();
        $this->assertEquals(34, $product->stock_sticks);
        $this->assertDatabaseHas('orders', [
            'external_platform' => 'lineman',
            'external_order_id' => 'LM-555',
        ]);

        // 4. Create KDS Order directly from Instagram Chat thread
        SocialConversation::create([
            'thread_key' => 'instagram:ig_order_user',
            'channel' => 'instagram',
            'external_user_id' => 'ig_order_user',
            'customer_name' => 'คุณเมย์ IG',
            'last_message' => 'เอาสามชั้นพันเห็ด 5 ไม้ค่ะ',
            'unread_count' => 1,
        ]);

        $chatOrdRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/create-order', [
                'thread_key' => 'instagram:ig_order_user',
                'channel' => 'instagram',
                'customer_name' => 'คุณเมย์ IG',
                'items' => [[
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity_sticks' => 5,
                    'unit_price' => 25,
                    'cooking_type' => 'grill',
                ]],
            ]);
        $chatOrdRes->assertStatus(200)->assertJsonPath('success', true);

        $product->refresh();
        $this->assertEquals(29, $product->stock_sticks);

        $conv = SocialConversation::where('thread_key', 'instagram:ig_order_user')->first();
        $this->assertNotNull($conv?->linked_order_id);
        $this->assertEquals($chatOrdRes->json('order.order_no'), $conv->linked_order_no);
    }
}
