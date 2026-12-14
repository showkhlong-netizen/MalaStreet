<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Pos2TabAndSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminAndCatalog(): array
    {
        $admin = User::create([
            'name' => 'Admin POS Switcher',
            'email' => 'admin-pos2@malastreet.com',
            'password' => Hash::make('password123'),
        ]);

        $category = Category::create([
            'name' => 'เนื้อสัตว์',
            'slug' => 'beef',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'เนื้อโคขุนพรีเมียม',
            'price_per_stick' => 25.00,
            'stock_sticks' => 40,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        return [$admin, $category, $product];
    }

    public function test_navbar_renames_cashier_to_pos_and_adds_pos2_tab(): void
    {
        [$admin] = $this->createAdminAndCatalog();

        $posRes = $this->actingAs($admin)->get(route('pos.index'));
        $posRes->assertStatus(200);
        $posRes->assertSee('id="nav-tab-pos"', false);
        $posRes->assertSee('id="nav-tab-pos2"', false);
        $posRes->assertSee('>POS</span>', false);
        $posRes->assertSee('>POS 2</span>', false);
        $posRes->assertSee('href="' . route('pos.index') . '"', false);
        $posRes->assertSee('href="' . route('pos.pos2') . '"', false);
        $posRes->assertDontSee('แคชเชียร์หน้าร้าน');

        $pos2Res = $this->actingAs($admin)->get(route('pos.pos2'));
        $pos2Res->assertStatus(200);
        $pos2Res->assertSee('id="nav-tab-pos"', false);
        $pos2Res->assertSee('id="nav-tab-pos2"', false);
        $pos2Res->assertDontSee('แคชเชียร์หน้าร้าน');
    }

    public function test_pos2_renders_exact_cashier_structure_and_syncs_live_with_pos_and_kitchen(): void
    {
        [$admin, , $product] = $this->createAdminAndCatalog();

        Setting::set('online_order_status', 'preview');

        $pos2Res = $this->actingAs($admin)->get(route('pos.pos2'));
        $pos2Res->assertStatus(200);
        $pos2Res->assertSee('POS 2 &amp; สั่งอาหารออนไลน์ - หม่าล่าสตรีท POS', false);
        $pos2Res->assertSee('id="pos-hero-banner-section"', false);
        $pos2Res->assertSee('mala_pos_sync_channel', false);
        $pos2Res->assertSee('mala_receipt_sync_channel', false);
        $pos2Res->assertSee('mala_category_sync_channel', false);
        $pos2Res->assertSee('refreshPosMenuLive', false);
        $pos2Res->assertSee('togglePosOnlineServiceSwitch', false);
        $pos2Res->assertSee('savePosCartSizeGlobal', false);
        $pos2Res->assertSee('broadcastPosOrderCreated', false);
        $pos2Res->assertSee(route('pos.order.store'), false);
        $pos2Res->assertSee('เนื้อโคขุนพรีเมียม');

        // JSON live sync feeds for POS and POS 2 stay identical before and after order submission
        $posJsonBefore = $this->actingAs($admin)->getJson('/pos?json=1');
        $pos2JsonBefore = $this->actingAs($admin)->getJson('/pos/2?json=1');

        $posJsonBefore->assertStatus(200)->assertJson(['success' => true]);
        $pos2JsonBefore->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame($posJsonBefore->json(), $pos2JsonBefore->json());
        $this->assertSame(40, $pos2JsonBefore->json('products.0.stock_sticks'));

        // Submit POS order -> stock deduction & kitchen queue sync to both POS and POS 2
        $orderRes = $this->actingAs($admin)->postJson(route('pos.order.store'), [
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'cooking_type' => 'grill',
                'grill_style' => 'brush',
                'soup_style' => null,
                'spiciness_level' => 'medium',
                'special_instructions' => 'ปิ้งสุกพอดี',
            ]],
            'customer_name' => 'ลูกค้า POS 2',
            'order_type' => 'pos',
            'payment_method' => 'cash',
        ]);
        $orderRes->assertStatus(200)->assertJson(['success' => true]);

        $posJsonAfter = $this->actingAs($admin)->getJson('/pos?json=1');
        $pos2JsonAfter = $this->actingAs($admin)->getJson('/pos/2?json=1');
        $this->assertSame(37, $posJsonAfter->json('products.0.stock_sticks'));
        $this->assertSame(37, $pos2JsonAfter->json('products.0.stock_sticks'));
        $this->assertSame($posJsonAfter->json(), $pos2JsonAfter->json());

        // Toggle online mode reflects on both POS and POS 2, and embed mode renders cleanly
        $this->actingAs($admin)->postJson(route('pos.toggle_online'), ['mode' => 'live'])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'mode' => 'live']);

        $this->actingAs($admin)->get(route('pos.pos2', ['embed' => 1]))->assertStatus(200);
    }

    public function test_pos2_shares_rbac_permission_and_instant_pane_switcher_configuration(): void
    {
        [$admin] = $this->createAdminAndCatalog();

        $posPerm = AccessControlService::getRoutePermissionRequirement('pos.index');
        $pos2Perm = AccessControlService::getRoutePermissionRequirement('pos.pos2');

        $this->assertNotNull($posPerm);
        $this->assertNotNull($pos2Perm);
        $this->assertSame('pos.orders.view', $posPerm['key']);
        $this->assertSame($posPerm['key'], $pos2Perm['key']);
        $this->assertSame('POS', $posPerm['label']);
        $this->assertSame('POS 2', $pos2Perm['label']);

        $pos2Html = $this->actingAs($admin)->get(route('pos.pos2'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('const PRIMARY_KEY = "pos2";', $pos2Html);
        $this->assertStringContainsString('const SECONDARY_KEY = "kitchen";', $pos2Html);
        $this->assertStringContainsString('if (targetKey !== PRIMARY_KEY && targetKey !== SECONDARY_KEY)', $pos2Html);

        // Verify navbar active state highlights POS on /pos and POS 2 on /pos/2
        $posHtml = $this->actingAs($admin)->get(route('pos.index'))->assertStatus(200)->getContent();
        $this->assertMatchesRegularExpression('/id="nav-tab-pos"[^>]*class="[^"]*bg-rose-600/s', $posHtml);
        $this->assertMatchesRegularExpression('/id="nav-tab-pos2"[^>]*class="[^"]*text-slate-400/s', $posHtml);
        $this->assertMatchesRegularExpression('/id="nav-tab-pos2"[^>]*class="[^"]*bg-rose-600/s', $pos2Html);
        $this->assertMatchesRegularExpression('/id="nav-tab-pos"[^>]*class="[^"]*text-slate-400/s', $pos2Html);
    }
}
