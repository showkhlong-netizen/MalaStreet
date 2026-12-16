<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentWebhookController;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Models\UploadedMedia;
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

        // Redesigned 3-mode kitchen channel pill bar (matches Omnichannel Inbox strip)
        $res->assertSee('kitchen-channel-tabs', false);
        $res->assertSee('kitchen-all-cycle-btn', false);
        $res->assertSee('kitchen-all-switch-pips', false);
        $res->assertSee('cycleKitchenAllSwitch()', false);
        $res->assertSee('ทั้งหมด');
        $res->assertSee('ออร์เดอร์ร้านทั้งหมด');
        $res->assertSee('แอพไรเดอร์ทั้งหมด');
        $res->assertSee('data-tab-group="inhouse"', false);
        $res->assertSee('data-tab-group="rider"', false);
        $res->assertSee('kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black', false);
        $res->assertSee('px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold', false);
        $res->assertSeeInOrder([
            'ออร์เดอร์หน้าร้าน',
            'ออร์เดอร์ Online-รับหน้าร้าน',
            'จัดส่ง Delivery',
            'GrabFood',
            'ShopeeFood',
            'LINE MAN',
        ]);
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

        // Compact Sidebar Chat inside Kitchen Display (Image 3 upgrade: switchable or combined + tactile pills & center-slide)
        $sideRes = $this->actingAs($this->adminUser)->get('/kitchen/chat');
        $sideRes->assertStatus(200);
        $sideRes->assertSee('inbox-channel-tabs', false);
        $sideRes->assertSee('inbox-online-switch', false);
        $sideRes->assertSee('pill-push-btn', false);
        $sideRes->assertSee('scrollTabToCenter', false);
        $sideRes->assertSee('ข้อความทั้งหมด');
        $sideRes->assertSee('Instagram');
        $sideRes->assertSee('Delivery ภายนอก');
        $sideRes->assertSee('มาจาก Instagram (ไอจี)');
        $sideRes->assertSee('มาจาก ShopeeFood');

        // Opening Instagram social thread directly in compact sidebar chat room (Image 1 clean layout + ☰ settings)
        $roomRes = $this->actingAs($this->adminUser)->get('/kitchen/chat?thread_key=instagram:sim_nongploy-ig');
        $roomRes->assertStatus(200);
        $roomRes->assertSee('NongPloy IG');
        $roomRes->assertSee('มาจาก Instagram (ไอจี)');
        $roomRes->assertSee('สั่งสามชั้นพันเห็ด 3 ไม้ทางไอจีค่ะ');
        $roomRes->assertSee('room-settings-menu-btn', false);
        $roomRes->assertSee('room-settings-menu', false);
        $roomRes->assertSee('ai-auto-reply-toggle-room', false);
        $roomRes->assertSee('openRoomQuickBillModal()', false);
        $roomRes->assertSee('openRoomContactModal()', false);
        $roomRes->assertSee('w-[14px] h-[14px] rounded-[4px]', false);
        $roomRes->assertSee('bg-[#F0F2F5] text-slate-800', false);

        // Opening an active order chat shows Order Sync Bar + 4-Step Progress Stepper & Share/Track pills
        $linkedOrd = Order::create([
            'order_no' => 'MS-LM-20261128-002-OVW',
            'queue_number' => 'LM02',
            'order_type' => 'online',
            'customer_name' => 'คุณทดสอบ สั่งส่ง',
            'pickup_time' => 'Delivery จัดส่งถึงบ้าน',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'promptpay',
            'subtotal' => 70,
            'total_amount' => 70,
        ]);

        $orderRoomRes = $this->actingAs($this->adminUser)->get('/kitchen/chat?order_no=' . $linkedOrd->order_no);
        $orderRoomRes->assertStatus(200);
        $orderRoomRes->assertSee('คิว LM02');
        $orderRoomRes->assertSee('แชร์ออเดอร์');
        $orderRoomRes->assertSee('ติดตามออเดอร์');
        $orderRoomRes->assertSee('room-order-timeline-strip', false);
        $orderRoomRes->assertSee('ดูรายการเต็ม');
        $orderRoomRes->assertSee('kitchen-order-detail-sheet', false);

        // Social conversation linked to an order also resolves and renders the Order Sync + Stepper Bar via thread_key
        $socialConv = SocialConversation::where('thread_key', 'instagram:sim_nongploy-ig')->first();
        $this->assertNotNull($socialConv);
        $socialConv->update([
            'linked_order_id' => $linkedOrd->id,
            'linked_order_no' => $linkedOrd->order_no,
        ]);
        $linkedSocialRes = $this->actingAs($this->adminUser)->get('/kitchen/chat?thread_key=instagram:sim_nongploy-ig');
        $linkedSocialRes->assertStatus(200);
        $linkedSocialRes->assertSee('คิว LM02');
        $linkedSocialRes->assertSee('room-order-timeline-strip', false);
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

    public function test_social_oauth_connect_flows_for_meta_tiktok_line_and_disconnect(): void
    {
        config([
            'services.meta.app_id' => '',
            'services.meta.app_secret' => '',
            'services.meta.config_id' => '',
            'services.tiktok.client_key' => '',
            'services.tiktok.client_secret' => '',
        ]);

        // 0. Both KDS and Omnichannel pages render 1-click OAuth UI
        $this->actingAs($this->adminUser)->get('/pos/kitchen')
            ->assertStatus(200)
            ->assertSee('เชื่อมต่อด้วย Facebook / IG')
            ->assertSee('เชื่อมต่อด้วย TikTok (OAuth)')
            ->assertSee('ออก LINE Token อัตโนมัติ', false);

        $this->actingAs($this->adminUser)->get('/omnichannel-chat')
            ->assertStatus(200)
            ->assertSee('เชื่อมต่อโซเชียล (OAuth)')
            ->assertSee('ซิงค์แชทจาก Facebook')
            ->assertDontSee('omni-sim-modal', false)
            ->assertDontSee('ทดสอบรับแชทโซเชียล / Delivery');

        // 1. Meta OAuth without App ID/Secret redirects cleanly with error flash
        $missingRes = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/redirect?return_to=omnichannel');
        $missingRes->assertRedirect();
        $missingRes->assertSessionHas('oauth_error');

        // Configure Meta + TikTok App credentials via Settings endpoint
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/integrations', [
                'omnichannel_meta_app_id' => 'meta_app_999',
                'omnichannel_meta_app_secret' => 'meta_sec_abc',
                'omnichannel_tiktok_client_key' => 'tt_key_123',
                'omnichannel_tiktok_client_secret' => 'tt_sec_456',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status.meta_app_configured', true)
            ->assertJsonPath('status.tiktok_app_configured', true);

        // 2. Meta OAuth Redirect + Callback + Multi-page Switching
        Http::fake([
            'https://graph.facebook.com/*/oauth/access_token*' => Http::response([
                'access_token' => 'user_long_token_xyz',
            ], 200),
            'https://graph.facebook.com/*/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'page_111',
                        'name' => 'หม่าล่าสตรีท สาขา 1',
                        'access_token' => 'page_tok_111',
                        'picture' => ['data' => ['url' => 'https://example.com/p1.png']],
                        'instagram_business_account' => ['id' => 'ig_111', 'username' => 'malastreet.bkk'],
                    ],
                    [
                        'id' => 'page_222',
                        'name' => 'หม่าล่าสตรีท สาขา 2',
                        'access_token' => 'page_tok_222',
                        'picture' => ['data' => ['url' => 'https://example.com/p2.png']],
                        'instagram_business_account' => ['id' => 'ig_222', 'username' => 'malastreet.branch2'],
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/*/me/businesses*' => Http::response([
                'data' => [[
                    'id' => 'biz_999',
                    'name' => 'เช่ากล้องโปร ปัตตานี',
                    'owned_pages' => [
                        'data' => [[
                            'id' => 'page_biz_ptn',
                            'name' => 'เช่ากล้องโปร ปัตตานี',
                            'access_token' => 'page_tok_biz_ptn',
                            'picture' => ['data' => ['url' => 'https://example.com/ptn.png']],
                        ]],
                    ],
                ]],
            ], 200),
            'https://graph.facebook.com/*/subscribed_apps' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/conversations*' => Http::response([
                'data' => [[
                    'id' => 't_real_901',
                    'updated_time' => '2026-12-13T12:50:00+0700',
                    'unread_count' => 2,
                    'participants' => [
                        'data' => [
                            ['id' => 'page_111', 'name' => 'หม่าล่าสตรีท สาขา 1'],
                            ['id' => 'psid_real_777', 'name' => 'คุณกิตติ เช่ากล้อง'],
                        ],
                    ],
                    'messages' => [
                        'data' => [
                            [
                                'id' => 'm_fb_real_2',
                                'message' => 'ยังมีกล้องว่างวันพรุ่งนี้ไหมครับ',
                                'created_time' => '2026-12-13T12:50:00+0700',
                                'from' => ['id' => 'psid_real_777', 'name' => 'คุณกิตติ เช่ากล้อง'],
                            ],
                            [
                                'id' => 'm_fb_real_1',
                                'message' => 'สวัสดีครับ',
                                'created_time' => '2026-12-13T12:49:00+0700',
                                'from' => ['id' => 'psid_real_777', 'name' => 'คุณกิตติ เช่ากล้อง'],
                            ],
                        ],
                    ],
                ]],
            ], 200),
            'https://open.tiktokapis.com/v2/oauth/token/' => Http::response([
                'access_token' => 'tt_acc_tok_999',
                'refresh_token' => 'tt_ref_tok_999',
                'open_id' => 'tt_open_888',
                'expires_in' => 86400,
            ], 200),
            'https://open.tiktokapis.com/v2/user/info/*' => Http::response([
                'data' => ['user' => ['open_id' => 'tt_open_888', 'display_name' => 'MalaStreet Official']],
            ], 200),
            'https://api.line.me/v2/oauth/accessToken' => Http::response([
                'access_token' => 'line_v2_tok_555',
                'expires_in' => 2592000,
            ], 200),
        ]);

        $metaRedir = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/redirect?return_to=omnichannel');
        $metaRedir->assertStatus(302);
        $metaLoc = (string) $metaRedir->headers->get('Location');
        $this->assertStringContainsString('https://www.facebook.com/', $metaLoc);
        $this->assertStringContainsString('pages_messaging', $metaLoc);
        $this->assertStringNotContainsString('instagram_basic', $metaLoc);
        $metaState = session('omni_meta_oauth_state');
        $this->assertNotEmpty($metaState);

        // With config_id configured, Meta Business Login sends config_id instead of conflicting scope list
        Setting::set('omnichannel_meta_config_id', 'cfg_998877', 'omnichannel');
        $cfgRedir = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/redirect?return_to=kitchen');
        $cfgRedir->assertStatus(302);
        $this->assertStringContainsString('config_id=cfg_998877', (string) $cfgRedir->headers->get('Location'));
        Setting::set('omnichannel_meta_config_id', '', 'omnichannel');

        // Tampered state must be rejected cleanly
        $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/callback?code=auth_code_1&state=tampered.state')
            ->assertRedirect()
            ->assertSessionHas('oauth_error');

        $bizRedir = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/redirect?return_to=kitchen&include_business=1');
        $bizRedir->assertStatus(302);
        $this->assertStringContainsString('business_management', (string) $bizRedir->headers->get('Location'));

        // Simulate concurrent polling wiping out session state before Meta redirects back
        session()->forget(['omni_meta_oauth_state', 'omni_meta_return_to']);

        $metaCb = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/callback?code=auth_code_1&state=' . urlencode($metaState));
        $metaCb->assertRedirect();
        $metaCb->assertSessionHas('oauth_success');

        $this->assertEquals('page_tok_111', Setting::get('omnichannel_fb_page_token'));
        $this->assertEquals('หม่าล่าสตรีท สาขา 1', Setting::get('omnichannel_fb_page_name'));
        $this->assertEquals('malastreet.bkk', Setting::get('omnichannel_ig_username'));
        $this->assertEquals('1', Setting::get('omnichannel_meta_webhook_subscribed'));
        $this->assertStringContainsString('เช่ากล้องโปร ปัตตานี', (string) Setting::get('omnichannel_meta_pages_cache'));

        // Switch active Page to สาขา 2
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/select-page', ['page_id' => 'page_222'])
            ->assertStatus(200)
            ->assertJsonPath('status.fb_page_name', 'หม่าล่าสตรีท สาขา 2')
            ->assertJsonPath('status.ig_username', 'malastreet.branch2');
        $this->assertEquals('page_tok_222', Setting::get('omnichannel_fb_page_token'));

        // Historical Facebook conversations should have been synced automatically without AI reply spam
        $this->assertDatabaseHas('social_conversations', [
            'thread_key' => 'facebook:psid_real_777',
            'customer_name' => 'คุณกิตติ เช่ากล้อง',
            'unread_count' => 2,
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'external_message_id' => 'm_fb_real_2',
            'message' => 'ยังมีกล้องว่างวันพรุ่งนี้ไหมครับ',
            'sender' => 'customer',
        ]);
        $this->assertEquals(2, ChatMessage::where('channel_thread_id', 'facebook:psid_real_777')->count());

        // On-demand Sync endpoint deduplicates existing messages cleanly
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('sync.messages', 0);

        // Toggle สาขา 1 ON as well so BOTH branches stay connected simultaneously
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/toggle-page', ['page_id' => 'page_111'])
            ->assertStatus(200)
            ->assertJsonPath('status.fb_connected_page_ids', ['page_222', 'page_111']);

        // Rapid multi-select via explicit page_ids array (used by instant no-reload pill UI)
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/toggle-page', ['page_ids' => ['page_111', 'page_biz_ptn']])
            ->assertStatus(200)
            ->assertJsonPath('status.fb_connected_page_ids', ['page_111', 'page_biz_ptn']);

        // Connect Hub UI shows wide layout + Page profile avatars, and thread pill shows ONLY Page avatar + Page name
        $this->actingAs($this->adminUser)->get('/omnichannel-chat?open_integrations=1')
            ->assertStatus(200)
            ->assertSee('max-w-5xl', false)
            ->assertSee('https://example.com/p1.png', false)
            ->assertSee('https://example.com/ptn.png', false)
            ->assertSee('หม่าล่าสตรีท สาขา 1')
            ->assertDontSee('มาจาก Facebook Page · หม่าล่าสตรีท สาขา 1');

        // Inbound webhook for page_111 stores page_id metadata and routes reply via page_tok_111
        $this->postJson('/webhooks/chat/meta', [
            'object' => 'page',
            'entry' => [[
                'id' => 'page_111',
                'messaging' => [[
                    'sender' => ['id' => 'fb_cust_branch1'],
                    'message' => ['mid' => 'm_b1_1', 'text' => 'สอบถามสาขา 1 ครับ'],
                ]],
            ]],
        ])->assertStatus(200)->assertJsonPath('processed', 1);

        $b1Conv = SocialConversation::where('thread_key', 'facebook:fb_cust_branch1')->first();
        $this->assertEquals('page_111', $b1Conv?->metadata['page_id'] ?? null);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'access_token=page_tok_111')
                && ($request->data()['recipient']['id'] ?? '') === 'fb_cust_branch1';
        });

        // 3. TikTok OAuth Redirect + Callback
        $ttRedir = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/tiktok/redirect?return_to=kitchen');
        $ttRedir->assertStatus(302);
        $this->assertStringContainsString('https://www.tiktok.com/v2/auth/authorize/', $ttRedir->headers->get('Location'));
        $ttState = session('omni_tiktok_oauth_state');

        $ttCb = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/tiktok/callback?code=tt_code_1&state=' . urlencode($ttState));
        $ttCb->assertRedirect();
        $ttCb->assertSessionHas('oauth_success');
        $this->assertEquals('tt_acc_tok_999', Setting::get('omnichannel_tiktok_access_token'));
        $this->assertEquals('MalaStreet Official', Setting::get('omnichannel_tiktok_display_name'));

        // 4. LINE OA Auto-Token via Channel ID + Secret
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/integrations/line-token', [
                'channel_id' => '200999888',
                'channel_secret' => 'line_sec_xyz',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status.line_configured', true);
        $this->assertEquals('line_v2_tok_555', Setting::get('omnichannel_line_channel_token'));

        // 5. Disconnect Meta & TikTok & LINE cleanly
        $this->actingAs($this->adminUser)->postJson('/pos/omnichannel-chat/oauth/disconnect', ['channel' => 'meta'])
            ->assertStatus(200)->assertJsonPath('status.fb_configured', false);
        $this->actingAs($this->adminUser)->postJson('/pos/omnichannel-chat/oauth/disconnect', ['channel' => 'tiktok'])
            ->assertStatus(200)->assertJsonPath('status.tiktok_configured', false);
        $this->actingAs($this->adminUser)->postJson('/pos/omnichannel-chat/oauth/disconnect', ['channel' => 'line'])
            ->assertStatus(200)->assertJsonPath('status.line_configured', false);
    }

    public function test_omnichannel_message_click_timestamps_and_delete_ai_focus_actions(): void
    {
        $threadKey = 'facebook:psid_click_999';

        $conv = SocialConversation::create([
            'thread_key' => $threadKey,
            'channel' => 'facebook',
            'external_user_id' => 'psid_click_999',
            'customer_name' => 'คุณต้น FB',
            'last_message' => 'ข้อความล่าสุด 2',
            'last_message_sender' => 'customer',
            'last_message_at' => now()->subMinute(),
            'unread_count' => 1,
            'metadata' => ['page_id' => 'page_111', 'page_name' => 'เช่ากล้องโปร ปัตตานี'],
        ]);

        $msg1 = ChatMessage::create([
            'session_id' => $threadKey,
            'customer_name' => 'คุณต้น FB',
            'sender' => 'customer',
            'message' => 'ร้านเปิดกี่โมงครับ',
            'channel' => 'facebook',
            'channel_thread_id' => $threadKey,
            'is_read' => true,
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(5),
        ]);

        $msg2 = ChatMessage::create([
            'session_id' => $threadKey,
            'customer_name' => 'คุณต้น FB',
            'sender' => 'customer',
            'message' => 'ข้อความล่าสุด 2',
            'channel' => 'facebook',
            'channel_thread_id' => $threadKey,
            'is_read' => false,
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        // 1. Inbox UI renders click-to-toggle timestamp + double-click monochrome message action modal + 7-line scrollable composer
        $this->actingAs($this->adminUser)->get('/omnichannel-chat?thread=' . urlencode($threadKey))
            ->assertStatus(200)
            ->assertSee('omni-msg-action-modal', false)
            ->assertSee('omni-msg-time', false)
            ->assertSee('openMessageActionModal', false)
            ->assertSee('<textarea id="omni-reply-input" rows="1"', false)
            ->assertSee('max-h-[120px]', false)
            ->assertSee('autoResizeReplyInput', false)
            ->assertSee('handleReplyInputKeydown', false)
            ->assertSee('ลบข้อความนี้')
            ->assertSee('คัดลอกข้อความ');

        // 2. messagesJson returns formatted Bangkok time_hm and time_full for each message
        $msgRes = $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/messages?thread_key=' . urlencode($threadKey));
        $msgRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($msgRes->json('messages.0.time_hm'));
        $this->assertNotEmpty($msgRes->json('messages.0.time_full'));
        $this->assertStringContainsString('น.', (string) $msgRes->json('messages.0.time_full'));

        // 3. AI Suggest accepts focus_message for drafting a reply from double-click menu
        $aiRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/ai-suggest', [
                'thread_key' => $threadKey,
                'focus_message' => 'ร้านเปิดกี่โมงครับ',
            ]);
        $aiRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($aiRes->json('suggestion'));

        // 4. Deleting the latest message deletes it from DB and refreshes SocialConversation.last_message
        $this->actingAs($this->adminUser)
            ->deleteJson('/pos/omnichannel-chat/messages/' . $msg2->id)
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('deleted_id', $msg2->id);

        $this->assertDatabaseMissing('chat_messages', ['id' => $msg2->id]);
        $this->assertDatabaseHas('chat_messages', ['id' => $msg1->id]);

        $conv->refresh();
        $this->assertEquals('ร้านเปิดกี่โมงครับ', $conv->last_message);
    }

    public function test_meta_rich_transfer_cards_system_notices_sender_names_and_bkk_timezone(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_camera_1']), 'omnichannel');
        Setting::set('omnichannel_fb_page_id', 'page_camera_1', 'omnichannel');
        Setting::set('omnichannel_fb_page_name', 'เช่ากล้องโปร ปัตตานี', 'omnichannel');
        Setting::set('omnichannel_fb_page_token', 'tok_cam_1', 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_camera_1' => [
                'id' => 'page_camera_1',
                'name' => 'เช่ากล้องโปร ปัตตานี',
                'access_token' => 'tok_cam_1',
                'avatar' => 'https://example.com/cam.png',
            ],
        ]), 'omnichannel');

        // Simulate real Meta Graph API responses:
        // - UTC +0000 timestamp (06:29 UTC -> must convert to 13:29 Asia/Bangkok!)
        // - Shop message from actual admin/page sender 'Mureed Mumtaz Ibnu Munib'
        // - Unsupported/empty PromptPay message fetched via secondary /{message-id} detail lookup
        // - Auto-generated Meta transfer notice & label notice & lead event notice
        Http::fake([
            'https://graph.facebook.com/*/page_camera_1/conversations*' => Http::sequence()
                // First request hits #100 on optional field -> verifies safe automatic fallback!
                ->push(['error' => ['message' => '(#100) Tried accessing nonexisting field (shares)', 'code' => 100]], 400)
                ->push([
                    'data' => [[
                        'id' => 't_cam_99',
                        'updated_time' => '2026-12-13T06:30:00+0000',
                        'unread_count' => 1,
                        'participants' => [
                            'data' => [
                                ['id' => 'page_camera_1', 'name' => 'เช่ากล้องโปร ปัตตานี'],
                                ['id' => 'psid_cust_haifa', 'name' => 'คุณไฮฟา'],
                            ],
                        ],
                        'messages' => [
                            'data' => [
                                [
                                    'id' => 'm_meta_lead_4',
                                    'message' => 'เราสร้างกิจกรรมของลูกค้าเป้าหมายให้กับคุณโดยอัตโนมัติโดยอิงตามการสนทนานี้',
                                    'created_time' => '2026-12-13T06:29:45+0000',
                                    'from' => ['id' => 'page_camera_1', 'name' => 'เช่ากล้องโปร ปัตตานี'],
                                ],
                                [
                                    'id' => 'm_meta_label_3',
                                    'message' => 'เพิ่มป้ายอัตโนมัติแล้ว: ตั้งระยะข้อมูลของลูกค้าเป็น "การรับข้อมูล" แล้ว',
                                    'created_time' => '2026-12-13T06:29:30+0000',
                                    'from' => ['id' => 'page_camera_1', 'name' => 'เช่ากล้องโปร ปัตตานี'],
                                ],
                                [
                                    'id' => 'm_meta_notice_2',
                                    'message' => 'Messenger automatically created a transfer request. Learn more',
                                    'created_time' => '2026-12-13T06:29:15+0000',
                                    'from' => ['id' => 'page_camera_1', 'name' => 'เช่ากล้องโปร ปัตตานี'],
                                ],
                                [
                                    'id' => 'm_meta_pp_1',
                                    'message' => '',
                                    'is_unsupported' => true,
                                    'created_time' => '2026-12-13T06:29:05+0000',
                                    'from' => ['id' => 'page_camera_1', 'name' => 'Mureed Mumtaz Ibnu Munib'],
                                ],
                                [
                                    'id' => 'm_meta_bill_0',
                                    'message' => "** ราคารวม\n= รวมทั้งสิ้น ฿500\n= คงเหลือที่ต้องชำระ ฿0",
                                    'created_time' => '2026-12-13T06:29:00+0000',
                                    'from' => ['id' => 'page_camera_1', 'name' => 'Mureed Mumtaz Ibnu Munib'],
                                ],
                            ],
                        ],
                    ]],
                ], 200),
            'https://graph.facebook.com/*/m_meta_pp_1*' => Http::response([
                'id' => 'm_meta_pp_1',
                'is_unsupported' => true,
                'attachments' => [
                    'data' => [[
                        'id' => 'att_pp_1',
                        'generic_template' => [
                            'title' => 'ส่งคำขอให้โอนแล้ว',
                            'subtitle' => 'PromptPay · เลขบัญชี 0959450849',
                        ],
                    ]],
                ],
            ], 200),
        ]);

        // Pre-seed one legacy synced row at wrong UTC time (06:29) to prove sync self-heals existing rows!
        ChatMessage::create([
            'session_id' => 'facebook:psid_cust_haifa',
            'channel' => 'facebook',
            'channel_thread_id' => 'facebook:psid_cust_haifa',
            'external_message_id' => 'm_meta_bill_0',
            'customer_name' => 'คุณไฮฟา',
            'sender' => 'shop',
            'message' => "** ราคารวม\n= รวมทั้งสิ้น ฿500\n= คงเหลือที่ต้องชำระ ฿0",
            'created_at' => '2026-12-13 06:29:00',
            'updated_at' => '2026-12-13 06:29:00',
        ]);

        $syncRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations');
        $syncRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('sync.messages', 4)
            ->assertJsonPath('sync.updated_messages', 1);

        // Verify Bangkok timezone conversion (06:29 UTC -> 13:29 Asia/Bangkok), sender_name, transfer_card & system notices!
        $msgRes = $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/messages?thread_key=' . urlencode('facebook:psid_cust_haifa'));
        $msgRes->assertStatus(200)
            ->assertJsonPath('messages.0.time_full', '13/12/2026 13:29 น.')
            ->assertJsonPath('messages.0.sender_display', 'Mureed Mumtaz Ibnu Munib')
            ->assertJsonPath('messages.1.message_type', 'transfer_card')
            ->assertJsonPath('messages.1.meta_payload.account_number', '0959450849')
            ->assertJsonPath('messages.2.message_type', 'system')
            ->assertJsonPath('messages.2.message', 'ระบบ Messenger สร้างคำขอโอนเงินให้อัตโนมัติ')
            ->assertJsonPath('messages.3.message_type', 'system')
            ->assertJsonPath('messages.4.message_type', 'system');

        // Verify UI renders the PromptPay card, centered Meta system notices, real admin sender name,
        // and does NOT display hardcoded 'ร้านหม่าล่าสตรีท' or '[ข้อความจาก Facebook]'!
        $uiRes = $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?thread=' . urlencode('facebook:psid_cust_haifa'));
        $uiRes->assertStatus(200)
            ->assertSee('ส่งคำขอให้โอนแล้ว')
            ->assertSee('0959450849')
            ->assertSee('PromptPay')
            ->assertSee('ส่งโดย Mureed Mumtaz Ibnu Munib')
            ->assertSee('ระบบ Messenger สร้างคำขอโอนเงินให้อัตโนมัติ')
            ->assertSee('เราสร้างกิจกรรมของลูกค้าเป้าหมายให้กับคุณโดยอัตโนมัติโดยอิงตามการสนทนานี้')
            ->assertSee('13/12/2026 13:29 น.')
            ->assertDontSee('[ข้อความจาก Facebook]')
            ->assertDontSee('ส่งโดย ร้านหม่าล่าสตรีท');
    }

    public function test_meta_bank_slip_cards_thread_correlation_and_ai_slip_detail_inspection(): void
    {
        $threadKey = 'facebook:26351836764460431';
        $slipMediaUrl = '/media/slips/test_kplus_slip_200.png';

        \App\Models\UploadedMedia::create([
            'media_key' => 'slips/test_kplus_slip_200.png',
            'mime_type' => 'image/png',
            'data_base64' => base64_encode('fake-slip-image-bytes'),
            'size_bytes' => 21,
        ]);

        SocialConversation::create([
            'thread_key' => $threadKey,
            'channel' => 'facebook',
            'external_user_id' => '26351836764460431',
            'customer_name' => 'Mazlan Nazmeefaris Benbaedin',
            'last_message' => 'Mazlan Nazmeefaris ส่งการชำระเงินจำนวน ฿200.00',
            'last_message_sender' => 'customer',
            'last_message_at' => '2026-12-13 12:48:00',
            'unread_count' => 1,
            'metadata' => ['page_id' => 'page_yala_1', 'page_name' => 'เช่ากล้องโปร ยะลา'],
        ]);

        // 1. Customer slip photo
        $slipImgMsg = ChatMessage::create([
            'session_id' => $threadKey,
            'channel' => 'facebook',
            'channel_thread_id' => $threadKey,
            'customer_name' => 'Mazlan Nazmeefaris Benbaedin',
            'sender' => 'customer',
            'message' => '',
            'image_url' => $slipMediaUrl,
            'created_at' => '2026-12-13 12:48:00',
            'updated_at' => '2026-12-13 12:48:00',
        ]);

        // 2. Legacy unsupported Facebook card right after slip
        ChatMessage::create([
            'session_id' => $threadKey,
            'channel' => 'facebook',
            'channel_thread_id' => $threadKey,
            'customer_name' => 'Mazlan Nazmeefaris Benbaedin',
            'sender' => 'customer',
            'message' => '[ข้อความจาก Facebook]',
            'created_at' => '2026-12-13 12:48:10',
            'updated_at' => '2026-12-13 12:48:10',
        ]);

        // 3. Meta verified payment text message
        $paymentMsg = ChatMessage::create([
            'session_id' => $threadKey,
            'channel' => 'facebook',
            'channel_thread_id' => $threadKey,
            'customer_name' => 'Mazlan Nazmeefaris Benbaedin',
            'sender' => 'customer',
            'message' => 'Mazlan Nazmeefaris ส่งการชำระเงินจำนวน ฿200.00',
            'created_at' => '2026-12-13 12:48:20',
            'updated_at' => '2026-12-13 12:48:20',
        ]);

        // Reading messages or opening UI self-heals legacy card + payment text into 'slip_card' with linked slip image
        $msgRes = $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/messages?thread_key=' . urlencode($threadKey));
        $msgRes->assertStatus(200)
            ->assertJsonPath('messages.1.message_type', 'slip_card')
            ->assertJsonPath('messages.1.meta_payload.amount', '200.00')
            ->assertJsonPath('messages.1.meta_payload.slip_image', $slipMediaUrl)
            ->assertJsonPath('messages.2.message_type', 'slip_card')
            ->assertJsonPath('messages.2.meta_payload.payer', 'Mazlan Nazmeefaris');

        $uiRes = $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?thread=' . urlencode($threadKey));
        $uiRes->assertStatus(200)
            ->assertSee('ตรวจสอบยืนยันสลิปธนาคารแล้ว')
            ->assertSee('ดูรายละเอียด')
            ->assertSee('฿200.00')
            ->assertDontSee('[ข้อความจาก Facebook]')
            ->assertDontSee('[การ์ดหรือสื่อพิเศษจาก Facebook');

        // Inspect slip via Gemini Vision endpoint extracts K+ bank details cleanly
        Setting::set('gemini_api_key', 'test-gemini-key', 'chat');
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'is_slip' => true,
                                'bank_name' => 'กสิกรไทย (K+)',
                                'amount' => '200.00',
                                'fee' => '0.00',
                                'paid_at' => '13 ธ.ค. 69 12:48 น.',
                                'sender_name' => 'นาย ซูเฟียน บ',
                                'receiver_name' => 'นาย มูนีบ สะแลแม',
                                'ref_no' => '016347124851CTF00512',
                                'summary' => 'โอนสำเร็จ 200.00 บาท เข้า นาย มูนีบ สะแลแม',
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $inspectRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/messages/' . $slipImgMsg->id . '/inspect-slip');
        $inspectRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('ai_scanned', true)
            ->assertJsonPath('slip_details.bank_name', 'กสิกรไทย (K+)')
            ->assertJsonPath('slip_details.amount', '200.00')
            ->assertJsonPath('slip_details.ref_no', '016347124851CTF00512');

        $slipImgMsg->refresh();
        $this->assertEquals('016347124851CTF00512', $slipImgMsg->meta_payload['slip_details']['ref_no'] ?? null);
    }

    public function test_auto_live_polling_light_sync_throttling_and_meta_webhook_is_echo(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_auto_1']), 'omnichannel');
        Setting::set('omnichannel_fb_page_id', 'page_auto_1', 'omnichannel');
        Setting::set('omnichannel_fb_page_name', 'เช่ากล้องโปร อัตโนมัติ', 'omnichannel');
        Setting::set('omnichannel_fb_page_token', 'tok_auto_1', 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_auto_1' => [
                'id' => 'page_auto_1',
                'name' => 'เช่ากล้องโปร อัตโนมัติ',
                'access_token' => 'tok_auto_1',
                'avatar' => 'https://example.com/auto.png',
            ],
        ]), 'omnichannel');

        // 1. UI renders auto-live polling & silent Meta background sync widgets
        $this->actingAs($this->adminUser)->get('/omnichannel-chat')
            ->assertStatus(200)
            ->assertSee('omni-live-sync-pill', false)
            ->assertSee('อัปเดตอัตโนมัติ')
            ->assertSee('runSilentMetaBackgroundSync', false)
            ->assertSee('refreshOmnichannelLive', false);

        // 2. Meta Webhook is_echo event (admin replies from phone/Business Suite) records cleanly as shop message
        $this->postJson('/webhooks/chat/meta', [
            'object' => 'page',
            'entry' => [[
                'id' => 'page_auto_1',
                'messaging' => [
                    [
                        'sender' => ['id' => 'cust_echo_55'],
                        'recipient' => ['id' => 'page_auto_1'],
                        'timestamp' => 1797154000000,
                        'message' => ['mid' => 'mid_cust_1', 'text' => 'มีเลนส์ 85mm ไหมครับ'],
                    ],
                    [
                        'sender' => ['id' => 'page_auto_1'],
                        'recipient' => ['id' => 'cust_echo_55'],
                        'timestamp' => 1797154005000,
                        'message' => ['mid' => 'mid_echo_shop_1', 'is_echo' => true, 'text' => 'มีครับ พร้อมให้เช่าได้เลย'],
                    ],
                ],
            ]],
        ])->assertStatus(200)->assertJsonPath('processed', 2);

        $this->assertDatabaseHas('chat_messages', [
            'channel_thread_id' => 'facebook:cust_echo_55',
            'sender' => 'shop',
            'external_message_id' => 'mid_echo_shop_1',
            'message' => 'มีครับ พร้อมให้เช่าได้เลย',
        ]);

        // Duplicate echo callback with same mid is deduplicated without adding duplicate rows
        $this->postJson('/webhooks/chat/meta', [
            'object' => 'page',
            'entry' => [[
                'id' => 'page_auto_1',
                'messaging' => [[
                    'sender' => ['id' => 'page_auto_1'],
                    'recipient' => ['id' => 'cust_echo_55'],
                    'message' => ['mid' => 'mid_echo_shop_1', 'is_echo' => true, 'text' => 'มีครับ พร้อมให้เช่าได้เลย'],
                ]],
            ]],
        ])->assertStatus(200);
        $this->assertEquals(1, ChatMessage::where('external_message_id', 'mid_echo_shop_1')->count());

        // 3. Background silent read (?silent=1) does NOT accidentally clear unread status
        $conv = SocialConversation::where('thread_key', 'facebook:cust_echo_55')->first();
        $conv->unread_count = 3;
        $conv->save();

        $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/messages?thread_key=' . urlencode('facebook:cust_echo_55') . '&silent=1')
            ->assertStatus(200);
        $conv->refresh();
        $this->assertEquals(3, $conv->unread_count);

        // 4. Light background sync works, fetches customer profile_pic, renders it across UI, & throttles duplicate hits
        Http::fake([
            'https://graph.facebook.com/*/page_auto_1/conversations*' => Http::response([
                'data' => [[
                    'id' => 't_auto_1',
                    'updated_time' => '2026-12-13T09:40:00+0000',
                    'unread_count' => 0,
                    'participants' => [
                        'data' => [
                            ['id' => 'page_auto_1', 'name' => 'เช่ากล้องโปร อัตโนมัติ'],
                            ['id' => 'cust_echo_55', 'name' => 'คุณต้น เช่าเลนส์'],
                        ],
                    ],
                    'messages' => [
                        'data' => [[
                            'id' => 'mid_light_new_1',
                            'message' => 'รับพรุ่งนี้เช้าครับ',
                            'created_time' => '2026-12-13T09:40:00+0000',
                            'from' => ['id' => 'cust_echo_55', 'name' => 'คุณต้น เช่าเลนส์'],
                        ]],
                    ],
                ]],
            ], 200),
            'https://graph.facebook.com/*/cust_echo_55*' => Http::response([
                'id' => 'cust_echo_55',
                'name' => 'คุณต้น เช่าเลนส์',
                'profile_pic' => 'https://example.com/cust-ton.jpg',
            ], 200),
            'https://api.line.me/v2/bot/profile/U_LINE_PIC_1' => Http::response([
                'userId' => 'U_LINE_PIC_1',
                'displayName' => 'คุณนิด LINE',
                'pictureUrl' => 'https://example.com/line-nid.jpg',
            ], 200),
        ]);

        $light1 = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations', ['light' => true]);
        $light1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('light', true)
            ->assertJsonPath('sync.messages', 1);

        // Immediate second light sync call within cooldown is throttled cleanly without hitting Meta again
        $light2 = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations', ['light' => true]);
        $light2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('throttled', true);

        $conv->refresh();
        $this->assertEquals('https://example.com/cust-ton.jpg', $conv->metadata['customer_avatar'] ?? null);

        $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/threads')
            ->assertStatus(200)
            ->assertJsonFragment(['customer_avatar' => 'https://example.com/cust-ton.jpg']);

        $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/messages?thread_key=' . urlencode('facebook:cust_echo_55'))
            ->assertStatus(200)
            ->assertJsonPath('customer_avatar', 'https://example.com/cust-ton.jpg');

        $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?thread=' . urlencode('facebook:cust_echo_55'))
            ->assertStatus(200)
            ->assertSee('https://example.com/cust-ton.jpg', false);

        // LINE Webhook resolves displayName & pictureUrl automatically
        Setting::set('omnichannel_line_channel_token', 'line-tok-pic-1', 'omnichannel');
        Setting::set('omnichannel_line_channel_secret', '', 'omnichannel');
        $this->postJson('/webhooks/chat/line', [
            'events' => [[
                'type' => 'message',
                'replyToken' => 'rt_pic_1',
                'source' => ['userId' => 'U_LINE_PIC_1'],
                'message' => ['id' => 'ml_pic_1', 'type' => 'text', 'text' => 'สวัสดีค่ะ'],
            ]],
        ])->assertStatus(200)->assertJsonPath('processed', 1);

        $lineConv = SocialConversation::where('thread_key', 'line:U_LINE_PIC_1')->first();
        $this->assertEquals('คุณนิด LINE', $lineConv?->customer_name);
        $this->assertEquals('https://example.com/line-nid.jpg', $lineConv?->metadata['customer_avatar'] ?? null);
    }

    public function test_old_thread_timestamp_healing_and_meta_pdf_mp4_png_media_reader(): void
    {
        config(['services.gemini.key' => 'test-gemini-media-key']);

        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_old_1']), 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_old_1' => [
                'id' => 'page_old_1',
                'name' => 'เช่ากล้องโปร ปัตตานี',
                'access_token' => 'tok_old_1',
            ],
        ]), 'omnichannel');

        $storedPdfUrl = UploadedMedia::storeBytes('test_support_feb.pdf', '%PDF-1.4 sample phishing test content', 'application/pdf');

        // Seed an old Meta conversation whose DB row still holds wrong UTC time (04:20 instead of 11:20 Bangkok)
        $sc = SocialConversation::create([
            'thread_key' => 'facebook:psid_maryse_old',
            'channel' => 'facebook',
            'external_user_id' => 'psid_maryse_old',
            'customer_name' => 'Maryse Lesire',
            'last_message' => 'เรียนผู้ใช้งาน...',
            'last_message_sender' => 'customer',
            'last_message_at' => '2026-02-22 04:20:00',
            'unread_count' => 1,
            'metadata' => [
                'page_id' => 'page_old_1',
                'page_name' => 'เช่ากล้องโปร ปัตตานี',
                'fb_conversation_id' => 't_old_feb_22',
                'customer_avatar' => 'https://example.com/maryse.jpg',
            ],
        ]);

        $wrongUtcRow = new ChatMessage([
            'session_id' => 'facebook:psid_maryse_old',
            'customer_name' => 'Maryse Lesire',
            'sender' => 'customer',
            'message' => 'เรียนผู้ใช้งาน (เวลาเก่า UTC)',
            'channel' => 'facebook',
            'channel_thread_id' => 'facebook:psid_maryse_old',
            'external_message_id' => 'mid_old_text_1',
            'is_read' => false,
        ]);
        $wrongUtcRow->created_at = '2026-02-22 04:20:00';
        $wrongUtcRow->updated_at = '2026-02-22 04:20:00';
        $wrongUtcRow->save();

        Http::fake([
            'https://graph.facebook.com/*/t_old_feb_22/messages*' => Http::response([
                'data' => [
                    [
                        'id' => 'mid_old_media_multi',
                        'created_time' => '2026-02-22T04:22:00+0000',
                        'from' => ['id' => 'psid_maryse_old', 'name' => 'Maryse Lesire'],
                        'message' => '',
                        'attachments' => [
                            'data' => [
                                [
                                    'id' => 'att_vid_1',
                                    'name' => 'camera_demo.mp4',
                                    'mime_type' => 'video/mp4',
                                    'size' => 1048576,
                                    'video_data' => ['url' => 'https://cdn.fbsbx.com/demo/camera_demo.mp4'],
                                ],
                                [
                                    'id' => 'att_png_1',
                                    'name' => 'slip_photo.png',
                                    'mime_type' => 'image/png',
                                    'size' => 51200,
                                    'image_data' => ['url' => 'https://cdn.fbsbx.com/demo/slip_photo.png'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'mid_old_pdf_1',
                        'created_time' => '2026-02-22T04:21:00+0000',
                        'from' => ['id' => 'psid_maryse_old', 'name' => 'Maryse Lesire'],
                        'message' => '',
                        'attachments' => [
                            'data' => [[
                                'id' => 'att_pdf_1',
                                'name' => 'กล่องจดหมายฝ่ายสนับสนุน.pdf',
                                'mime_type' => 'application/pdf',
                                'size' => 164864,
                                'file_url' => $storedPdfUrl,
                            ]],
                        ],
                    ],
                    [
                        'id' => 'mid_old_text_1',
                        'created_time' => '2026-02-22T04:20:00+0000',
                        'from' => ['id' => 'psid_maryse_old', 'name' => 'Maryse Lesire'],
                        'message' => 'เรียนผู้ใช้งาน โปรดตรวจสอบเอกสารแนบ',
                    ],
                ],
            ], 200),
            'https://generativelanguage.googleapis.com/v1beta/models/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'document_type' => 'เอกสารแอบอ้างสนับสนุน (Phishing)',
                                'summary' => 'เนื้อหาใน PDF อ้างว่าเป็นทีมสนับสนุน Meta แจ้งเตือนละเมิดลิขสิทธิ์และให้คลิกลิงก์',
                                'warning' => 'ระวังสแปม/Phishing แอบอ้าง Meta Support ห้ามกรอกรหัสผ่านในลิงก์จากเอกสารนี้',
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        // 1. Opening old thread heals wrong UTC timestamps (04:20 UTC -> 11:20 Bangkok) & imports PDF/MP4/PNG metadata
        $res = $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/messages?thread_key=' . urlencode('facebook:psid_maryse_old'));
        $res->assertStatus(200)
            ->assertJsonFragment(['time_full' => '22/02/2026 11:20 น.'])
            ->assertJsonFragment(['file_name' => 'กล่องจดหมายฝ่ายสนับสนุน.pdf', 'size_label' => '161 KiB', 'ext' => 'PDF'])
            ->assertJsonFragment(['video_url' => 'https://cdn.fbsbx.com/demo/camera_demo.mp4']);

        $pdfMsg = ChatMessage::where('external_message_id', 'mid_old_pdf_1')->first();
        $this->assertNotNull($pdfMsg);
        $this->assertEquals('22/02/2026 11:21 น.', $pdfMsg->created_at?->timezone('Asia/Bangkok')->format('d/m/Y H:i') . ' น.');

        // 2. Omnichannel Blade page renders healed Bangkok timestamp, PDF card size, MP4 filename, & media viewer modal
        $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?thread=' . urlencode('facebook:psid_maryse_old'))
            ->assertStatus(200)
            ->assertSee('22/02/2026 11:20 น.')
            ->assertSee('กล่องจดหมายฝ่ายสนับสนุน.pdf')
            ->assertSee('161 KiB')
            ->assertSee('camera_demo.mp4')
            ->assertSee('omni-media-viewer-modal', false);

        // 3. Same-origin media streaming endpoint serves PDF inline with safe nosniff header
        $streamRes = $this->actingAs($this->adminUser)
            ->get("/pos/omnichannel-chat/messages/{$pdfMsg->id}/media?idx=0");
        $streamRes->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('%PDF-1.4 sample phishing test content', $streamRes->getContent());

        // 4. AI Document Reader inspects PDF and flags phishing risk cleanly
        $aiRes = $this->actingAs($this->adminUser)
            ->postJson("/pos/omnichannel-chat/messages/{$pdfMsg->id}/inspect-file", ['attachment_index' => 0]);
        $aiRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('ai_scanned', true)
            ->assertJsonPath('file_summary.document_type', 'เอกสารแอบอ้างสนับสนุน (Phishing)');
        $this->assertStringContainsString('Phishing', (string) $aiRes->json('file_summary.warning'));

        // 5. Meta Webhook multi-attachment payload handles MP4 + JPG cleanly
        $this->postJson('/webhooks/chat/meta', [
            'object' => 'page',
            'entry' => [[
                'id' => 'page_old_1',
                'messaging' => [[
                    'sender' => ['id' => 'psid_maryse_old'],
                    'recipient' => ['id' => 'page_old_1'],
                    'timestamp' => 1797155600000,
                    'message' => [
                        'mid' => 'mid_hook_multi_1',
                        'text' => 'ส่งคลิปกับรูปภาพมาให้ตรวจครับ',
                        'attachments' => [
                            ['type' => 'video', 'payload' => ['url' => 'https://cdn.fbsbx.com/hook/lens_check.mp4']],
                            ['type' => 'image', 'payload' => ['url' => 'https://cdn.fbsbx.com/hook/box_photo.jpg']],
                        ],
                    ],
                ]],
            ]],
        ])->assertStatus(200)->assertJsonPath('processed', 1);

        $hookMsg = ChatMessage::where('external_message_id', 'mid_hook_multi_1')->first();
        $this->assertNotNull($hookMsg);
        $this->assertEquals('https://cdn.fbsbx.com/hook/lens_check.mp4', $hookMsg->meta_payload['video_url'] ?? null);
        $this->assertEquals('https://cdn.fbsbx.com/hook/box_photo.jpg', $hookMsg->image_url);

        // 6. Long URLs inside text or meta_payload.link wrap across multiple lines cleanly without truncating or corrupting href
        $longFbRedirectUrl = 'https://l.facebook.com/l.php?u=https%3A%2F%2Fs.shopee.co.th%2FAAHHITUOsp&h=AUCftbFm9Qu7OB3yi0ZyzTcygw4JTLongTokenValue1234567890';
        $longUrlMsg = ChatMessage::create([
            'session_id' => 'facebook:psid_maryse_old',
            'customer_name' => 'Maryse Lesire',
            'sender' => 'customer',
            'message' => 'https://s.shopee.co.th/AAHHITUOsp',
            'channel' => 'facebook',
            'channel_thread_id' => 'facebook:psid_maryse_old',
            'message_type' => 'text',
            'meta_payload' => ['link' => $longFbRedirectUrl],
        ]);

        $viewWithUrl = $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?thread=' . urlencode('facebook:psid_maryse_old'));
        $viewWithUrl->assertStatus(200)
            ->assertSee('https://s.shopee.co.th/AAHHITUOsp', false)
            ->assertSee('break-all [overflow-wrap:anywhere] whitespace-normal', false)
            ->assertSee(e($longFbRedirectUrl), false)
            ->assertSee('omni-right-panel', false)
            ->assertSee('btn-toggle-omni-right-panel', false)
            ->assertSee('omni-right-reopen-tab', false)
            ->assertSee('toggleOmniRightPanel', false);
        $this->assertStringNotContainsString('underline truncate', $viewWithUrl->getContent());

        // 7. Consecutive multi-photo messages group into a 2-column 1:1 square grid while modal viewer renders natural uncropped aspect ratio
        foreach (['album1.jpg', 'album2.jpg', 'album3.jpg'] as $idx => $fname) {
            $pm = new ChatMessage([
                'session_id' => 'facebook:psid_maryse_old',
                'customer_name' => 'Maryse Lesire',
                'sender' => 'customer',
                'message' => '',
                'image_url' => "https://example.com/{$fname}",
                'channel' => 'facebook',
                'channel_thread_id' => 'facebook:psid_maryse_old',
                'message_type' => 'text',
                'meta_payload' => [
                    'file_name' => $fname,
                    'ext' => 'JPG',
                    'size_label' => '112 KiB',
                    'attachments' => [[
                        'kind' => 'image',
                        'url' => "https://example.com/{$fname}",
                        'file_name' => $fname,
                        'ext' => 'JPG',
                        'size_label' => '112 KiB',
                    ]],
                ],
            ]);
            $pm->created_at = '2026-12-13 17:25:0' . $idx;
            $pm->updated_at = '2026-12-13 17:25:0' . $idx;
            $pm->save();
        }

        $viewAlbum = $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?thread=' . urlencode('facebook:psid_maryse_old'));
        $viewAlbum->assertStatus(200)
            ->assertSee('omni-album-group', false)
            ->assertSee('grid grid-cols-2 gap-0.5', false)
            ->assertSee('bg-transparent p-0', false)
            ->assertDontSee('bg-[#0084FF]/10', false)
            ->assertSee('aspect-square', false)
            ->assertSee('3 รูป')
            ->assertSee('btn-media-prev', false)
            ->assertSee('btn-media-next', false)
            ->assertSee('img.src = rawUrl || streamUrl', false)
            ->assertSee('max-h-[68vh] object-contain', false)
            ->assertSee('omni-all-cycle-btn', false)
            ->assertSee('omni-all-switch-pips', false)
            ->assertSee('cycleOmniAllSwitch', false)
            ->assertSee('โซเชียลทั้งหมด')
            ->assertSee('เดลิเวอรี่ทั้งหมด');

        // 8. Threads endpoint returns combined social + delivery counts and supports ?channel=social filter + synced platform tab groups
        $socialFilterRes = $this->actingAs($this->adminUser)
            ->getJson('/pos/omnichannel-chat/threads?channel=social');
        $socialFilterRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertArrayHasKey('social', $socialFilterRes->json('counts') ?? []);
        $this->assertGreaterThanOrEqual(1, (int) ($socialFilterRes->json('counts.social') ?? 0));

        $socialPageHtml = $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat?channel=social')
            ->assertStatus(200)
            ->assertSee('data-plat="facebook" data-plat-group="social"', false)
            ->assertSee('data-plat="grabfood" data-plat-group="delivery"', false)
            ->getContent();
        $this->assertMatchesRegularExpression('/data-plat="facebook"[^>]*inline-flex/', $socialPageHtml);
        $this->assertMatchesRegularExpression('/data-plat="grabfood"[^>]*hidden/', $socialPageHtml);

        $kitchenAllHtml = $this->actingAs($this->adminUser)
            ->get('/kitchen/chat')
            ->assertStatus(200)
            ->assertSee('inbox-all-cycle-btn', false)
            ->assertSee('inbox-all-switch-pips', false)
            ->assertSee('cycleInboxAllSwitch', false)
            ->assertSee('โซเชียลทั้งหมด')
            ->assertSee('เดลิเวอรี่ทั้งหมด')
            ->assertSee("['line', 'facebook', 'instagram', 'tiktok'].includes(rowChannel)", false)
            ->getContent();
        $this->assertMatchesRegularExpression('/data-inbox-channel="web"\s+data-plat-group="web"/s', $kitchenAllHtml);

        $kitchenSocialHtml = $this->actingAs($this->adminUser)
            ->get('/kitchen/chat?channel=social')
            ->assertStatus(200)
            ->getContent();
        $this->assertMatchesRegularExpression('/data-inbox-channel="facebook"\s+data-plat-group="social"[^>]*inline-flex/s', $kitchenSocialHtml);
        $this->assertMatchesRegularExpression('/data-inbox-channel="grabfood"\s+data-plat-group="delivery"[^>]*hidden/s', $kitchenSocialHtml);
    }

    public function test_meta_multipage_customer_avatar_fallbacks_and_no_global_starvation(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_yala_1', 'page_pattani_2']), 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_yala_1' => [
                'id' => 'page_yala_1',
                'name' => 'Studiopro - สตูดิโอโปร จำกัด',
                'access_token' => 'tok_yala_1',
            ],
            'page_pattani_2' => [
                'id' => 'page_pattani_2',
                'name' => 'เช่ากล้องโปร ปัตตานี',
                'access_token' => 'tok_pattani_2',
            ],
        ]), 'omnichannel');

        // Seed existing conversations whose earlier avatar attempts had failed (testing short retry cooldown)
        SocialConversation::create([
            'thread_key' => 'facebook:psid_yala_a',
            'channel' => 'facebook',
            'external_user_id' => 'psid_yala_a',
            'customer_name' => 'Apisit Waesm',
            'metadata' => ['page_id' => 'page_yala_1', 'customer_avatar_attempted_at' => now()->subMinutes(5)->timestamp],
        ]);
        SocialConversation::create([
            'thread_key' => 'facebook:psid_pattani_f',
            'channel' => 'facebook',
            'external_user_id' => 'psid_pattani_f',
            'customer_name' => 'Furqan Maha',
            'metadata' => ['page_id' => 'page_pattani_2', 'customer_avatar_attempted_at' => now()->subMinutes(5)->timestamp],
        ]);

        Http::fake([
            'https://graph.facebook.com/*/page_yala_1/conversations*' => Http::response([
                'data' => [[
                    'id' => 'conv_yala_a',
                    'updated_time' => '2026-12-13T11:30:00+0000',
                    'participants' => ['data' => [['id' => 'psid_yala_a', 'name' => 'Apisit Waesm']]],
                    'messages' => ['data' => [['id' => 'm_yala_1', 'message' => 'สอบถาม', 'created_time' => '2026-12-13T11:30:00+0000', 'from' => ['id' => 'psid_yala_a', 'name' => 'Apisit Waesm']]]],
                ]],
            ], 200),
            'https://graph.facebook.com/*/page_pattani_2/conversations*' => Http::response([
                'data' => [[
                    'id' => 'conv_pattani_f',
                    'updated_time' => '2026-12-13T11:35:00+0000',
                    'participants' => ['data' => [['id' => 'psid_pattani_f', 'name' => 'Furqan Maha']]],
                    'messages' => ['data' => [['id' => 'm_pat_1', 'message' => 'ยืนยันครับ', 'created_time' => '2026-12-13T11:35:00+0000', 'from' => ['id' => 'psid_pattani_f', 'name' => 'Furqan Maha']]]],
                ]],
            ], 200),
            // Primary profile_pic fails or omits pic, triggering /picture & conversation participants fallbacks
            'https://graph.facebook.com/*/psid_pattani_f/picture*' => Http::response([
                'data' => ['url' => 'https://platform-lookaside.fbsbx.com/avatar_furqan.jpg', 'is_silhouette' => false],
            ], 200),
            'https://graph.facebook.com/*/psid_pattani_f*' => Http::response(['id' => 'psid_pattani_f', 'name' => 'Furqan Maha'], 200),
            'https://graph.facebook.com/*/psid_yala_a/picture*' => Http::response([
                'data' => ['url' => 'https://platform-lookaside.fbsbx.com/sil.jpg', 'is_silhouette' => true],
            ], 200),
            'https://graph.facebook.com/*/psid_yala_a*' => Http::response(['error' => ['code' => 100, 'message' => 'Unsupported field']], 400),
            'https://graph.facebook.com/*/conv_yala_a*' => Http::response([
                'id' => 'conv_yala_a',
                'participants' => [
                    'data' => [[
                        'id' => 'psid_yala_a',
                        'name' => 'Apisit Waesm',
                        'picture' => ['data' => ['url' => 'https://platform-lookaside.fbsbx.com/avatar_apisit.jpg', 'is_silhouette' => false]],
                    ]],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations', ['light' => false]);
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('sync.avatars_fetched', 2);

        $scYala = SocialConversation::where('thread_key', 'facebook:psid_yala_a')->first();
        $scPattani = SocialConversation::where('thread_key', 'facebook:psid_pattani_f')->first();
        $this->assertEquals('https://platform-lookaside.fbsbx.com/avatar_apisit.jpg', $scYala?->metadata['customer_avatar'] ?? null);
        $this->assertEquals('https://platform-lookaside.fbsbx.com/avatar_furqan.jpg', $scPattani?->metadata['customer_avatar'] ?? null);

        $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat')
            ->assertStatus(200)
            ->assertSee('https://platform-lookaside.fbsbx.com/avatar_apisit.jpg', false)
            ->assertSee('https://platform-lookaside.fbsbx.com/avatar_furqan.jpg', false)
            ->assertSee('referrerpolicy="no-referrer"', false)
            ->assertSee('omniHandleImgFallback(this, true)', false);
    }

    public function test_thread_avatar_proxy_refreshes_expired_meta_cdn_and_serves_image_bytes(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_pat_proxy']), 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_pat_proxy' => [
                'id' => 'page_pat_proxy',
                'name' => 'เช่ากล้องโปร ปัตตานี',
                'access_token' => 'tok_proxy_1',
            ],
        ]), 'omnichannel');

        $expiredUrl = 'https://platform-lookaside.fbsbx.com/old_expired.jpg?ext=' . now()->subHours(2)->timestamp;
        SocialConversation::create([
            'thread_key' => 'facebook:psid_exp_1',
            'channel' => 'facebook',
            'external_user_id' => 'psid_exp_1',
            'customer_name' => 'Furqan Maha',
            'metadata' => [
                'page_id' => 'page_pat_proxy',
                'fb_conversation_id' => 'conv_exp_1',
                'customer_avatar' => $expiredUrl,
                'customer_avatar_fetched_at' => now()->subHours(3)->timestamp,
            ],
        ]);

        $tinyJpg = "\xff\xd8\xff\xe0\x00\x10JFIF\x00\x01\x01\x01\x00H\x00H\x00\x00\xff\xd9";
        Http::fake([
            'https://platform-lookaside.fbsbx.com/old_expired.jpg*' => Http::response('URL signature expired', 403),
            'https://graph.facebook.com/*/psid_exp_1*' => Http::response([
                'id' => 'psid_exp_1',
                'name' => 'Furqan Maha',
                'profile_pic' => 'https://platform-lookaside.fbsbx.com/fresh_avatar.jpg',
            ], 200),
            'https://platform-lookaside.fbsbx.com/fresh_avatar.jpg*' => Http::response($tinyJpg, 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $res = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/threads/avatar?thread_key=' . urlencode('facebook:psid_exp_1'));
        $res->assertStatus(200)
            ->assertHeader('Content-Type', 'image/jpeg');

        $sc = SocialConversation::where('thread_key', 'facebook:psid_exp_1')->first();
        $this->assertEquals('https://platform-lookaside.fbsbx.com/fresh_avatar.jpg', $sc?->metadata['customer_avatar'] ?? null);
    }

    public function test_meta_avatar_permission_error_fails_fast_and_surfaces_diagnostic_banner(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_perm_1']), 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_perm_1' => [
                'id' => 'page_perm_1',
                'name' => 'เช่ากล้องโปร ปัตตานี',
                'access_token' => 'tok_perm_1',
            ],
        ]), 'omnichannel');

        $graphCalls = 0;
        Http::fake(function ($req) use (&$graphCalls) {
            $url = $req->url();
            if (str_contains($url, '/page_perm_1/conversations')) {
                return Http::response([
                    'data' => [
                        [
                            'id' => 'conv_1',
                            'updated_time' => '2026-12-13T11:30:00+0000',
                            'participants' => ['data' => [['id' => 'psid_u1', 'name' => 'User One']]],
                            'messages' => ['data' => [['id' => 'm1', 'message' => 'hi', 'created_time' => '2026-12-13T11:30:00+0000', 'from' => ['id' => 'psid_u1', 'name' => 'User One']]]],
                        ],
                        [
                            'id' => 'conv_2',
                            'updated_time' => '2026-12-13T11:29:00+0000',
                            'participants' => ['data' => [['id' => 'psid_u2', 'name' => 'User Two']]],
                            'messages' => ['data' => [['id' => 'm2', 'message' => 'hello', 'created_time' => '2026-12-13T11:29:00+0000', 'from' => ['id' => 'psid_u2', 'name' => 'User Two']]]],
                        ],
                    ],
                ], 200);
            }

            $graphCalls++;
            return Http::response([
                'error' => [
                    'code' => 200,
                    'message' => '(#200) Requires Business Asset User Profile Access.',
                ],
            ], 400);
        });

        $res = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations', ['light' => false]);
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('sync.avatars_fetched', 0);

        $this->assertEquals(1, $graphCalls, 'Expected permission error on first customer to fail fast without probing second user');
        $this->assertStringContainsString('Business Asset User Profile Access', (string) $res->json('avatar_diag'));

        $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat')
            ->assertStatus(200)
            ->assertSee('Business Asset User Profile Access', false);
    }

    public function test_phase1_syncs_second_page_new_messages_even_when_first_page_hits_error_or_long_urls(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_pat_err', 'page_yala_new']), 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_pat_err' => [
                'id' => 'page_pat_err',
                'name' => 'เช่ากล้องโปร ปัตตานี',
                'access_token' => 'tok_pat_err',
            ],
            'page_yala_new' => [
                'id' => 'page_yala_new',
                'name' => 'เช่ากล้องโปร ยะลา',
                'access_token' => 'tok_yala_new',
            ],
        ]), 'omnichannel');

        $longExtId = 'm_' . str_repeat('a', 155);
        $longCdnImg = 'https://scontent.fbkk22-1.fna.fbcdn.net/v/t1.15752-9/' . str_repeat('z', 540) . '.jpg';

        Http::fake([
            'https://graph.facebook.com/*/page_pat_err/conversations*' => Http::response([
                'error' => ['code' => 190, 'message' => 'Error validating access token for Pattani'],
            ], 400),
            'https://graph.facebook.com/*/page_yala_new/conversations*' => Http::response([
                'data' => [[
                    'id' => 'conv_nurdin',
                    'updated_time' => '2026-12-13T12:00:00+0000', // 19:00 Asia/Bangkok
                    'unread_count' => 1,
                    'participants' => [
                        'data' => [
                            ['id' => 'page_yala_new', 'name' => 'เช่ากล้องโปร ยะลา'],
                            [
                                'id' => 'psid_nurdin',
                                'name' => 'Nurdin Dered',
                                'picture' => ['data' => ['url' => 'https://platform-lookaside.fbsbx.com/nurdin.jpg', 'is_silhouette' => false]],
                            ],
                        ],
                    ],
                    'messages' => [
                        'data' => [
                            [
                                'id' => $longExtId,
                                'message' => 'แล้วจะถ่ายกลางคืนควรใช้โหมดอะไรครับ',
                                'created_time' => '2026-12-13T12:00:00+0000',
                                'from' => ['id' => 'psid_nurdin', 'name' => 'Nurdin Dered'],
                                'attachments' => [
                                    'data' => [[
                                        'id' => 'att_long_1',
                                        'mime_type' => 'image/jpeg',
                                        'image_data' => ['url' => $longCdnImg],
                                    ]],
                                ],
                            ],
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $res = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations', ['light' => true]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('sync.conversations', 1)
            ->assertJsonPath('sync.messages', 1)
            ->assertJsonPath('sync.pages_synced', 1)
            ->assertJsonPath('sync.avatars_fetched', 1);

        $errors = $res->json('sync.errors') ?: [];
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('เช่ากล้องโปร ปัตตานี', $errors[0]);

        $sc = SocialConversation::where('thread_key', 'facebook:psid_nurdin')->first();
        $this->assertNotNull($sc);
        $this->assertEquals('Nurdin Dered', $sc->customer_name);
        $this->assertEquals('19:00', $sc->last_message_at?->timezone('Asia/Bangkok')->format('H:i'));
        $this->assertEquals('https://platform-lookaside.fbsbx.com/nurdin.jpg', $sc->metadata['customer_avatar'] ?? null);

        $savedMsg = ChatMessage::where('channel_thread_id', 'facebook:psid_nurdin')->first();
        $this->assertNotNull($savedMsg);
        $this->assertEquals($longCdnImg, $savedMsg->image_url);
        $this->assertEquals($longExtId, $savedMsg->external_message_id);
    }

    public function test_dual_mode_instagram_sync_webhook_and_routed_outbound_replies(): void
    {
        // Configure Mode 1 (Meta Page-Linked IG) + Mode 2 (Standalone IG App credentials)
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_yala_ig']), 'omnichannel');
        Setting::set('omnichannel_fb_page_token', 'tok_meta_page_ig', 'omnichannel');
        Setting::set('omnichannel_fb_page_id', 'page_yala_ig', 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_yala_ig' => [
                'id' => 'page_yala_ig',
                'name' => 'เช่ากล้องโปร ยะลา',
                'avatar' => 'https://example.com/yala.jpg',
                'ig_id' => 'ig_yala_100',
                'ig_username' => 'camerapro_yala',
                'ig_avatar' => 'https://example.com/yala_ig.jpg',
                'access_token' => 'tok_meta_page_ig',
            ],
        ]), 'omnichannel');

        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/integrations', [
                'omnichannel_ig_app_id' => 'ig_app_12345',
                'omnichannel_ig_app_secret' => 'ig_secret_999',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status.ig_app_configured', true);

        // Verify Meta OAuth button includes include_ig=1 and Standalone IG redirect targets instagram.com
        $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat')
            ->assertStatus(200)
            ->assertSee('include_ig=1', false)
            ->assertSee('เชื่อมบัญชี IG แยก (Instagram Login)', false);

        $redirectRes = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/instagram/redirect?return_to=omnichannel');
        $redirectRes->assertStatus(302);
        $location = (string) $redirectRes->headers->get('Location');
        $this->assertStringStartsWith('https://www.instagram.com/oauth/authorize', $location);
        $this->assertStringContainsString('instagram_business_manage_messages', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $authQuery);
        $signedState = (string) ($authQuery['state'] ?? '');
        $this->assertNotEmpty($signedState);

        Http::fake([
            'https://api.instagram.com/oauth/access_token' => Http::response([
                'access_token' => 'ig_short_tok_1',
                'user_id' => 'ig_acc_standalone_200',
            ], 200),
            'https://graph.instagram.com/access_token*' => Http::response([
                'access_token' => 'ig_long_tok_60d',
                'token_type' => 'bearer',
                'expires_in' => 5184000,
            ], 200),
            'https://graph.instagram.com/*/me?*' => Http::response([
                'user_id' => 'ig_acc_standalone_200',
                'username' => 'camerapro_special',
                'name' => 'สาขาพิเศษ IG แยก',
                'profile_picture_url' => 'https://example.com/special_ig.jpg',
            ], 200),
            'https://graph.instagram.com/*/me/conversations*' => Http::response([
                'data' => [[
                    'id' => 'conv_ig_direct_1',
                    'updated_time' => '2026-12-14T03:15:00+0000',
                    'unread_count' => 1,
                    'participants' => ['data' => [
                        ['id' => 'ig_acc_standalone_200', 'username' => 'camerapro_special'],
                        ['id' => 'ig_cust_standalone', 'username' => 'nong_ploy_ig', 'name' => 'Nong Ploy'],
                    ]],
                    'messages' => ['data' => [[
                        'id' => 'm_ig_dir_1',
                        'message' => 'ทักจากไอจีแยกครับ',
                        'created_time' => '2026-12-14T03:15:00+0000',
                        'from' => ['id' => 'ig_cust_standalone', 'username' => 'nong_ploy_ig', 'name' => 'Nong Ploy'],
                    ]]],
                ]],
            ], 200),
            'https://graph.facebook.com/*/page_yala_ig/conversations*' => function ($req) {
                $url = $req->url();
                if (str_contains($url, 'platform=instagram')) {
                    return Http::response([
                        'data' => [[
                            'id' => 'conv_ig_meta_1',
                            'updated_time' => '2026-12-14T03:20:00+0000',
                            'unread_count' => 1,
                            'participants' => ['data' => [
                                ['id' => 'ig_yala_100', 'username' => 'camerapro_yala'],
                                ['id' => 'ig_cust_meta', 'username' => 'film_lover_th', 'name' => 'Film Lover'],
                            ]],
                            'messages' => ['data' => [[
                                'id' => 'm_ig_meta_1',
                                'message' => 'ทักจากไอจีพ่วงเพจครับ',
                                'created_time' => '2026-12-14T03:20:00+0000',
                                'from' => ['id' => 'ig_cust_meta', 'username' => 'film_lover_th', 'name' => 'Film Lover'],
                            ]]],
                        ]],
                    ], 200);
                }

                return Http::response([
                    'data' => [[
                        'id' => 'conv_fb_yala_1',
                        'updated_time' => '2026-12-14T03:10:00+0000',
                        'participants' => ['data' => [['id' => 'fb_cust_1', 'name' => 'FB Buyer']]],
                        'messages' => ['data' => [[
                            'id' => 'm_fb_1',
                            'message' => 'ทักจากเฟซเพจครับ',
                            'created_time' => '2026-12-14T03:10:00+0000',
                            'from' => ['id' => 'fb_cust_1', 'name' => 'FB Buyer'],
                        ]]],
                    ]],
                ], 200);
            },
            'https://graph.facebook.com/v21.0/me/messages*' => Http::response(['message_id' => 'mid_out_meta_ig'], 200),
            'https://graph.instagram.com/v21.0/me/messages*' => Http::response(['message_id' => 'mid_out_direct_ig'], 200),
        ]);

        // Execute Mode 2 OAuth Callback
        $cbRes = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/instagram/callback?code=ig_auth_1&state=' . urlencode($signedState));
        $cbRes->assertStatus(302)
            ->assertSessionHas('oauth_success');

        // Run unified sync (pulls FB + Mode 1 Meta IG + Mode 2 Standalone IG together)
        $syncRes = $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/meta/sync-conversations', ['light' => false]);
        $syncRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('sync.conversations', 3)
            ->assertJsonPath('sync.ig_conversations', 2);

        $convMetaIg = SocialConversation::where('thread_key', 'instagram:ig_cust_meta')->first();
        $convDirectIg = SocialConversation::where('thread_key', 'instagram:ig_cust_standalone')->first();
        $this->assertNotNull($convMetaIg);
        $this->assertNotNull($convDirectIg);
        $this->assertEquals('meta_page', $convMetaIg->metadata['ig_source'] ?? null);
        $this->assertEquals('@camerapro_yala', $convMetaIg->metadata['page_name'] ?? null);
        $this->assertEquals('ig_direct', $convDirectIg->metadata['ig_source'] ?? null);
        $this->assertEquals('@camerapro_special', $convDirectIg->metadata['page_name'] ?? null);

        // Reply to Mode 1 IG routes via graph.facebook.com + page token
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/send', [
                'thread_key' => 'instagram:ig_cust_meta',
                'channel' => 'instagram',
                'message' => 'ตอบกลับ IG แบบพ่วงเพจครับ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('dispatch.dispatched', true)
            ->assertJsonPath('dispatch.provider', 'meta_instagram');

        // Reply to Mode 2 IG routes via graph.instagram.com + standalone token
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/send', [
                'thread_key' => 'instagram:ig_cust_standalone',
                'channel' => 'instagram',
                'message' => 'ตอบกลับ IG แบบล็อกอินแยกครับ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('dispatch.dispatched', true)
            ->assertJsonPath('dispatch.provider', 'instagram_direct');

        Http::assertSent(fn ($req) => str_contains($req->url(), 'graph.facebook.com/v21.0/me/messages') && ($req['recipient']['id'] ?? '') === 'ig_cust_meta');
        Http::assertSent(fn ($req) => str_contains($req->url(), 'graph.instagram.com/v21.0/me/messages') && ($req['recipient']['id'] ?? '') === 'ig_cust_standalone');
    }

    public function test_instagram_standalone_token_auto_refreshes_and_supports_multi_account_toggle_disconnect(): void
    {
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_pat_keep']), 'omnichannel');
        Setting::set('omnichannel_fb_page_token', 'tok_pat_keep', 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_pat_keep' => ['id' => 'page_pat_keep', 'name' => 'เช่ากล้องโปร ปัตตานี', 'access_token' => 'tok_pat_keep'],
        ]), 'omnichannel');

        Setting::set('omnichannel_ig_standalone_accounts', json_encode([
            'ig_refresh_id' => [
                'id' => 'ig_refresh_id',
                'username' => 'camerapro_ig_refresh',
                'name' => 'Camerapro Refresh',
                'access_token' => 'old_60d_token',
                'expires_at' => now()->addDays(5)->toIso8601String(),
                'refreshed_at' => now()->subDays(10)->toIso8601String(),
                'connected_at' => now()->subDays(45)->toIso8601String(),
            ],
        ]), 'omnichannel');
        Setting::set('omnichannel_ig_connected_ids', json_encode(['ig_refresh_id']), 'omnichannel');

        SocialConversation::create([
            'thread_key' => 'instagram:cust_ref_1',
            'channel' => 'instagram',
            'external_user_id' => 'cust_ref_1',
            'customer_name' => 'IG Refresh Customer',
            'metadata' => ['ig_source' => 'ig_direct', 'ig_account_id' => 'ig_refresh_id', 'page_name' => '@camerapro_ig_refresh'],
        ]);

        Http::fake([
            'https://graph.instagram.com/refresh_access_token*' => Http::response([
                'access_token' => 'new_refreshed_60d_token',
                'token_type' => 'bearer',
                'expires_in' => 5184000,
            ], 200),
            'https://graph.instagram.com/v21.0/me/messages*' => Http::response(['message_id' => 'mid_after_refresh'], 200),
        ]);

        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/send', [
                'thread_key' => 'instagram:cust_ref_1',
                'channel' => 'instagram',
                'message' => 'ทดสอบส่งหลังต่ออายุ Token',
            ])
            ->assertStatus(200)
            ->assertJsonPath('dispatch.dispatched', true)
            ->assertJsonPath('dispatch.external_message_id', 'mid_after_refresh');

        $storedAccounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true);
        $this->assertEquals('new_refreshed_60d_token', $storedAccounts['ig_refresh_id']['access_token'] ?? null);

        // Disconnecting standalone IG does not disconnect connected Meta Facebook Pages
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/oauth/disconnect', [
                'channel' => 'instagram_standalone',
                'account_id' => 'ig_refresh_id',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status.fb_configured', true)
            ->assertJsonPath('status.ig_connected_ids', []);
    }

    public function test_meta_unified_login_ig_suat_discovery_sync_webhook_and_outbound(): void
    {
        Setting::set('omnichannel_meta_app_id', '1182137620823969', 'omnichannel');
        Setting::set('omnichannel_meta_app_secret', 'meta_secret_unified', 'omnichannel');
        Setting::set('omnichannel_fb_connected_page_ids', json_encode(['page_pat_keep']), 'omnichannel');
        Setting::set('omnichannel_fb_page_token', 'tok_pat_keep', 'omnichannel');
        Setting::set('omnichannel_fb_page_id', 'page_pat_keep', 'omnichannel');
        Setting::set('omnichannel_fb_page_name', 'เช่ากล้องโปร ปัตตานี', 'omnichannel');
        Setting::set('omnichannel_meta_pages_tokens', json_encode([
            'page_pat_keep' => ['id' => 'page_pat_keep', 'name' => 'เช่ากล้องโปร ปัตตานี', 'access_token' => 'tok_pat_keep'],
        ]), 'omnichannel');

        $this->actingAs($this->adminUser)
            ->get('/omnichannel-chat')
            ->assertStatus(200)
            ->assertSee('mode=ig_unified', false)
            ->assertSee('เชื่อม IG (Unified Login)', false)
            ->assertSee('1882734516077603', false);

        $redirRes = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/redirect?return_to=omnichannel&mode=ig_unified');
        $redirRes->assertStatus(302);
        $loc = (string) $redirRes->headers->get('Location');
        $this->assertStringContainsString('config_id=1882734516077603', $loc);
        $this->assertStringContainsString('override_default_response_type=true', $loc);
        $this->assertStringContainsString('response_type=code', $loc);

        parse_str((string) parse_url($loc, PHP_URL_QUERY), $q);
        $signedState = (string) ($q['state'] ?? '');
        $this->assertNotEmpty($signedState);

        Http::fake([
            'https://graph.facebook.com/*/oauth/access_token*' => Http::response([
                'access_token' => 'suat_ig_never_expires_tok',
                'token_type' => 'bearer',
            ], 200),
            'https://graph.facebook.com/*/me/assigned_instagram_accounts*' => Http::response(['data' => []], 200),
            'https://graph.facebook.com/*/me?fields=id%2Cname%2Cclient_business_id*' => Http::response([
                'id' => 'sys_user_99',
                'client_business_id' => 'biz_yala_99',
            ], 200),
            'https://graph.facebook.com/*/biz_yala_99/*' => Http::response(['data' => []], 200),
            'https://graph.facebook.com/*/sys_user_99/*' => Http::response(['data' => []], 200),
            'https://graph.facebook.com/*/debug_token*' => Http::response([
                'data' => [
                    'is_valid' => true,
                    'type' => 'SYSTEM_USER',
                    'granular_scopes' => [[
                        'scope' => 'instagram_manage_messages',
                        'target_ids' => ['17841400999888777'],
                    ]],
                ],
            ], 200),
            'https://graph.facebook.com/*/me/accounts*' => Http::response(['data' => []], 200),
            'https://graph.facebook.com/*/17841400999888777?*' => Http::response([
                'id' => '17841400999888777',
                'username' => 'camerapro_ig_yala',
                'name' => 'เช่ากล้องโปร ยะลา IG',
                'profile_picture_url' => 'https://example.com/ig_yala_pfp.jpg',
            ], 200),
            'https://graph.facebook.com/*/17841400999888777/subscribed_apps*' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/17841400999888777/conversations*' => Http::response([
                'data' => [[
                    'id' => 'conv_unified_ig_1',
                    'updated_time' => '2026-12-14T04:05:00+0000',
                    'unread_count' => 1,
                    'participants' => ['data' => [
                        ['id' => '17841400999888777', 'username' => 'camerapro_ig_yala'],
                        ['id' => 'igsid_uni_cust_1', 'username' => 'suda_cam', 'name' => 'Suda Cam'],
                    ]],
                    'messages' => ['data' => [[
                        'id' => 'm_unified_ig_1',
                        'message' => 'สนใจเช่าเลนส์จาก IG Unified ครับ',
                        'created_time' => '2026-12-14T04:05:00+0000',
                        'from' => ['id' => 'igsid_uni_cust_1', 'username' => 'suda_cam', 'name' => 'Suda Cam'],
                    ]]],
                ]],
            ], 200),
            'https://graph.facebook.com/*/17841400999888777/messages' => Http::response([
                'message_id' => 'mid_unified_out_1',
            ], 200),
        ]);

        $cbRes = $this->actingAs($this->adminUser)
            ->get('/pos/omnichannel-chat/oauth/meta/callback?code=unified_auth_code&state=' . urlencode($signedState));
        $cbRes->assertStatus(302)
            ->assertSessionHas('oauth_success');

        // Existing FB page remains connected while Unified IG SUAT account is stored cleanly
        $this->assertEquals(['page_pat_keep'], json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true));
        $storedAccounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true);
        $this->assertEquals('meta_unified', $storedAccounts['17841400999888777']['auth_mode'] ?? null);
        $this->assertEquals('suat_ig_never_expires_tok', $storedAccounts['17841400999888777']['access_token'] ?? null);
        $this->assertArrayHasKey('expires_at', $storedAccounts['17841400999888777'] ?? []);
        $this->assertNull($storedAccounts['17841400999888777']['expires_at']);

        $conv = SocialConversation::where('thread_key', 'instagram:igsid_uni_cust_1')->first();
        $this->assertNotNull($conv);
        $this->assertEquals('meta_unified', $conv->metadata['ig_source'] ?? null);
        $this->assertEquals('17841400999888777', $conv->metadata['ig_account_id'] ?? null);

        // Outbound reply uses graph.facebook.com/{ig_id}/messages with SUAT (never graph.instagram.com)
        $this->actingAs($this->adminUser)
            ->postJson('/pos/omnichannel-chat/send', [
                'thread_key' => 'instagram:igsid_uni_cust_1',
                'channel' => 'instagram',
                'message' => 'ยินดีให้บริการครับ',
            ])
            ->assertStatus(200)
            ->assertJsonPath('dispatch.dispatched', true)
            ->assertJsonPath('dispatch.provider', 'meta_instagram_unified')
            ->assertJsonPath('dispatch.external_message_id', 'mid_unified_out_1');

        // Incoming webhook via Unified Login IG ID resolves meta_unified cleanly without page_id pollution
        $this->postJson('/webhooks/chat/meta', [
            'object' => 'instagram',
            'entry' => [[
                'id' => '17841400999888777',
                'messaging' => [[
                    'sender' => ['id' => 'igsid_uni_cust_1'],
                    'recipient' => ['id' => '17841400999888777'],
                    'timestamp' => 1797224400000,
                    'message' => ['mid' => 'mid_unified_wh_2', 'text' => 'นัดรับเย็นนี้เลยค่ะ'],
                ]],
            ]],
        ])->assertStatus(200)->assertJsonPath('processed', 1);

        $conv->refresh();
        $this->assertEquals('meta_unified', $conv->metadata['ig_source'] ?? null);
        $this->assertNull($conv->metadata['page_id'] ?? null);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'graph.facebook.com/v21.0/17841400999888777/messages'));
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'graph.instagram.com'));
    }

    public function test_kitchen_docked_slide_chat_panel_5_column_grid_and_card_layout(): void
    {
        $kitchenHtml = $this->actingAs($this->adminUser)
            ->get('/pos/kitchen')
            ->assertStatus(200)
            ->assertSee('btn-toggle-kitchen-right-panel', false)
            ->assertSee('พับแถบขวา')
            ->assertSee('kitchen-right-reopen-tab', false)
            ->assertSee('btn-kitchen-toolbar-open-chat', false)
            ->assertDontSee('btn-collapse-kitchen-right', false)
            ->assertDontSee('M11 19l-7-7 7-7M19 19l-7-7 7-7', false)
            ->assertSee('xl:w-[392px]', false)
            ->assertSee('2xl:w-[408px]', false)
            ->assertSee('btn-kitchen-grid-3', false)
            ->assertSee('btn-kitchen-grid-4', false)
            ->assertSee('btn-kitchen-grid-5', false)
            ->assertSee('xl:grid-cols-5', false)
            ->assertSee('kitchen-card-sheet', false)
            ->getContent();

        $this->assertStringContainsString('toggleKitchenRightPanel', $kitchenHtml);
        $this->assertStringContainsString('in-kitchen-embed', $this->actingAs($this->adminUser)->get('/kitchen/chat')->assertStatus(200)->getContent());
    }

    public function test_omnichannel_inbox_and_modals_scaled_down_2_levels_locking_layout(): void
    {
        $res = $this->actingAs($this->adminUser)->get('/omnichannel-chat');
        $res->assertStatus(200);

        // Left rail, header, top platform tabs & 3 columns scaled down 2 levels preserving exact structure
        $res->assertSee('w-[44px]', false);
        $res->assertSee('text-sm sm:text-[15px] font-black text-slate-900', false);
        $res->assertSee('omni-plat-tab pill-push-btn', false);
        $res->assertSee('px-2.5 py-1 rounded-lg text-[10px]', false);
        $res->assertSee('w-full md:w-[270px] xl:w-[292px]', false);
        $res->assertSee('w-[276px] xl:w-[298px]', false);
        $res->assertSee('text-[11px] leading-snug', false);

        // Modals (#omni-msg-action-modal, #omni-slip-detail-modal, #omni-media-viewer-modal) scaled down 2 levels
        $res->assertSee('bg-white rounded-xl max-w-sm w-full', false);
        $res->assertSee('bg-white rounded-xl max-w-md w-full', false);
        $res->assertSee('w-full max-w-2xl bg-white rounded-xl', false);

        // Integration hub modal (#integration-hub-modal) uses compact mode inside omnichannel_chat
        $res->assertSee('bg-white rounded-xl max-w-4xl xl:max-w-5xl w-full', false);
        $res->assertSee('const IS_COMPACT_MODAL = true;', false);
    }
}
