<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KitchenDeliveryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function seedAdminAndProducts(): array
    {
        $admin = User::create([
            'name' => 'Kitchen Admin',
            'email' => 'kitchen-admin@malastreet.com',
            'password' => Hash::make('password123'),
        ]);

        $cat = Category::create([
            'name' => 'เนื้อสัตว์',
            'slug' => 'meat',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $p1 = Product::create([
            'category_id' => $cat->id,
            'name' => 'หมูสามชั้นสไลซ์',
            'price_per_stick' => 15.00,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $p2 = Product::create([
            'category_id' => $cat->id,
            'name' => 'เห็ดเข็มทองพันเบคอน',
            'price_per_stick' => 20.00,
            'stock_sticks' => 30,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        return [$admin, $p1, $p2];
    }

    public function test_delivery_order_3_step_workflow_edit_timer_and_split_completion(): void
    {
        [$admin, $p1, $p2] = $this->seedAdminAndProducts();

        $order = Order::create([
            'order_no' => 'MS-ONL-20261116-501-DLV',
            'queue_number' => 'G10',
            'order_type' => 'online',
            'customer_name' => 'คุณเดลิเวอรี่',
            'customer_phone' => '081-222-3333',
            'pickup_time' => 'เดลิเวอรี่: 99/1 ถนนสุขุมวิท',
            'status' => 'confirmed',
            'payment_method' => 'promptpay',
            'payment_status' => 'paid',
            'subtotal' => 30.00,
            'total_amount' => 30.00,
        ]);

        $order->items()->create([
            'product_id' => $p1->id,
            'product_name' => $p1->name,
            'quantity_sticks' => 2,
            'unit_price' => 15.00,
            'subtotal' => 30.00,
            'cooking_type' => 'grill',
            'grill_style' => 'brush',
            'spiciness_level' => 'medium',
        ]);

        // Initial Step 1 UI shows รับออร์เดอร์, แก้ไข, and PIN cancel button
        $resStep1 = $this->actingAs($admin)->get('/pos/kitchen');
        $resStep1->assertStatus(200);
        $resStep1->assertSee('รับออร์เดอร์');
        $resStep1->assertSee('แก้ไข');
        $resStep1->assertSee('openPinCancelModal(' . $order->id . ')', false);

        // Step 1 Edit Order Items (add item p2 and recalculate total)
        $editRes = $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/items', [
            'items' => [
                [
                    'product_id' => $p1->id,
                    'product_name' => $p1->name,
                    'quantity_sticks' => 2,
                    'unit_price' => 15,
                    'cooking_type' => 'grill',
                    'grill_style' => 'brush',
                    'spiciness_level' => 'medium',
                ],
                [
                    'product_id' => $p2->id,
                    'product_name' => $p2->name,
                    'quantity_sticks' => 1,
                    'unit_price' => 20,
                    'cooking_type' => 'soup',
                    'soup_style' => 'mala_rich',
                    'spiciness_level' => 'hot',
                ],
            ],
            'pickup_time' => 'เดลิเวอรี่: 99/1 ถนนสุขุมวิท',
            'notes' => 'แยกน้ำจิ้มเพิ่ม',
        ]);
        $editRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals(50.00, (float) $order->fresh()->total_amount);
        $this->assertEquals(29, $p2->fresh()->stock_sticks);

        // Accept -> Step 2
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/kitchen-step', [
            'action' => 'accept',
        ])->assertStatus(200)->assertJson(['success' => true, 'kitchen_step' => 2]);

        $resStep2 = $this->actingAs($admin)->get('/pos/kitchen');
        $resStep2->assertStatus(200);
        $resStep2->assertSee('ปิ้งย่าง (ทาซอสหม่าล่า)');
        $resStep2->assertSee('เผ็ดกลาง');
        $resStep2->assertSee('ต้มซุปหม่าล่า');
        $resStep2->assertSee('Order no.');
        $resStep2->assertSee('ยอดรวม');
        $resStep2->assertSee('เริ่มทำออร์เดอร์');
        $resStep2->assertSee('พร้อมส่ง');
        $resStep2->assertSee("updateDeliveryStep(" . $order->id . ", 'back_to_step1')", false);
        $resStep2->assertSee('kitchen-push-btn', false);
        $resStep2->assertSee('text-[11px]', false);
        $resStep2->assertSee('applyOptimisticKitchenCardState', false);
        $resStep2->assertSee('kitchenMutationEpoch', false);

        // Start cooking -> 10-min countdown bar replaces button
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/kitchen-step', [
            'action' => 'start_cooking',
        ])->assertStatus(200)->assertJson(['success' => true, 'kitchen_step' => 2, 'status' => 'cooking']);

        $this->assertNotNull($order->fresh()->cooking_started_at);
        $resStep2Timer = $this->actingAs($admin)->get('/pos/kitchen');
        $resStep2Timer->assertStatus(200);
        $resStep2Timer->assertSee('delivery-countdown-pill');

        // Back to Step 1 works cleanly
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/kitchen-step', [
            'action' => 'back_to_step1',
        ])->assertStatus(200)->assertJson(['success' => true, 'kitchen_step' => 1]);
        $this->assertNull($order->fresh()->cooking_started_at);

        // Advance back to Step 2 -> Mark Ready -> Step 3
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/kitchen-step', ['action' => 'accept'])->assertStatus(200);
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/kitchen-step', ['action' => 'mark_ready'])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'kitchen_step' => 3, 'status' => 'ready']);

        $resStep3 = $this->actingAs($admin)->get('/pos/kitchen');
        $resStep3->assertStatus(200);
        $resStep3->assertSee('ไปที่โลเคชั่น');
        $resStep3->assertSee('ส่งออร์เดอร์สำเร็จ');

        // Complete Delivery with split payment + note
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/complete-delivery', [
            'cash_amount' => 20.00,
            'transfer_amount' => 30.00,
            'delivery_note' => 'ส่งหน้าบ้าน ฝากไว้ที่รปภ.',
        ])->assertStatus(200)->assertJson(['success' => true, 'status' => 'completed']);

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertEquals(20.00, (float) $order->paid_cash_amount);
        $this->assertEquals(30.00, (float) $order->paid_transfer_amount);
        $this->assertSame('ส่งหน้าบ้าน ฝากไว้ที่รปภ.', $order->delivery_note);
    }

    public function test_pin_1122_required_to_cancel_delivery_order_and_restores_stock(): void
    {
        [$admin, $p1] = $this->seedAdminAndProducts();

        $order = Order::create([
            'order_no' => 'MS-ONL-20261116-502-DLV',
            'queue_number' => 'G11',
            'order_type' => 'online',
            'customer_name' => 'คุณขอยกเลิก',
            'pickup_time' => 'เดลิเวอรี่: 12/3 ซอยอารีย์',
            'status' => 'pending',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'subtotal' => 45.00,
            'total_amount' => 45.00,
        ]);

        $order->items()->create([
            'product_id' => $p1->id,
            'product_name' => $p1->name,
            'quantity_sticks' => 3,
            'unit_price' => 15.00,
            'subtotal' => 45.00,
            'cooking_type' => 'grill',
            'spiciness_level' => 'medium',
        ]);

        // Wrong PIN rejected
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/cancel-with-pin', [
            'pin' => '9999',
        ])->assertStatus(422)->assertJson(['success' => false]);
        $this->assertSame('pending', $order->fresh()->status);

        // Correct PIN 1122 cancels order and restores 3 sticks
        $this->actingAs($admin)->postJson('/pos/orders/' . $order->id . '/cancel-with-pin', [
            'pin' => '1122',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertEquals(53, $p1->fresh()->stock_sticks);
    }

    public function test_kitchen_order_cards_default_1_to_1_5_ratio_and_isolated_expand_per_row(): void
    {
        [$admin, $p1, $p2] = $this->seedAdminAndProducts();

        $order = Order::create([
            'order_no' => 'MS-LM-20261214-001-RATIO',
            'queue_number' => 'LM01',
            'order_type' => 'online',
            'external_platform' => 'lineman',
            'external_order_id' => 'LM-999',
            'customer_name' => 'คุณทดสอบ สัดส่วน',
            'status' => 'confirmed',
            'kitchen_step' => 1,
            'payment_method' => 'promptpay',
            'payment_status' => 'paid',
            'subtotal' => 95.00,
            'total_amount' => 95.00,
            'notes' => 'แยกซอสหม่าล่าให้ด้วยครับ',
        ]);

        foreach (range(1, 5) as $idx) {
            $product = ($idx % 2 === 1) ? $p1 : $p2;
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name . ' #' . $idx,
                'quantity_sticks' => 1,
                'unit_price' => $product->price_per_stick,
                'subtotal' => $product->price_per_stick,
                'cooking_type' => 'grill',
                'grill_style' => 'brush',
                'spiciness_level' => 'medium',
            ]);
        }

        $res = $this->actingAs($admin)->get('/pos/kitchen');
        $res->assertStatus(200);

        // Grid uses items-start in both initial SSR & 3/4/5 column modes so expanding 1 card never stretches row peers
        $res->assertSee('id="kitchen-orders-grid" data-cols="4" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-start"', false);
        $res->assertSee('xl:grid-cols-5 gap-2.5 items-start', false);
        $res->assertSee('xl:grid-cols-3 gap-4 items-start', false);

        // Kitchen hub bar, tabs, toolbar & popups scaled down 2 levels cleanly; cards 1 level down keeping 1:1.5 ratio
        $res->assertSee('id="kitchen-external-hub-bar" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-2.5 sm:p-3 space-y-2"', false);
        $res->assertSee('text-[13.5px] font-black text-slate-900 tracking-tight whitespace-nowrap">รายการออเดอร์ในครัว</h2>', false);
        $res->assertSee('const IS_COMPACT_MODAL = true;', false);
        $res->assertSee('max-w-md w-full shadow-2xl overflow-hidden border border-slate-200', false);
        $res->assertSee('max-w-xs w-full p-4 sm:p-5 shadow-2xl border border-slate-100 text-center', false);
        $res->assertSee('height: clamp(56px, 29.5cqw, 129px) !important;', false);

        // Aspect ratio 1:1.5 (2 / 3) container-query compact rules & unrestricted expanded state
        $res->assertSee('container-type: inline-size;', false);
        $res->assertSee('aspect-ratio: 2 / 3;', false);
        $res->assertSee('aspect-ratio: auto !important;', false);

        // Cards start collapsed (data-expanded="false") with ดูเพิ่มเติม & hidden extra breakdown
        $res->assertSee('data-expanded="false"', false);
        $res->assertSee('id="kitchen-order-extra-summary-' . $order->id . '" class="hidden', false);
        $res->assertSee('id="toggle-kitchen-more-label-' . $order->id . '">ดูเพิ่มเติม</span>', false);

        // Toggle logic tracks expandedKitchenCards across syncs & flips text to แสดงน้อยลง
        $res->assertSee('const expandedKitchenCards = new Set();', false);
        $res->assertSee('reapplyKitchenExpandedCards();', false);
        $res->assertSee('แสดงน้อยลง');

        // Left pane scaled cleanly down with 5% left whitespace & chat panel glued to top regardless of expand/scroll
        $res->assertSee('padding-left: 5%;', false);
        $res->assertSee('id="kitchen-left-scale-wrap"', false);
        $res->assertSee('top: var(--app-header-h, 80px);', false);
        $res->assertSee('align-self: flex-start;', false);
        $res->assertSee('overflow-anchor: none;', false);
        $res->assertSee('syncKitchenHeaderOffset();', false);
        $res->assertDontSee('xl:top-[80px]', false);

        // Embedded /pos -> จอครัว iframe mode sets --app-header-h: 0px so chat sidebar sticks flush at y=0
        $embedRes = $this->actingAs($admin)->get('/pos/kitchen?embed=1');
        $embedRes->assertStatus(200);
        $embedRes->assertSee('--app-header-h: 0px !important;', false);
        $embedRes->assertSee('id="kitchen-side-chat-panel"', false);
    }
}
