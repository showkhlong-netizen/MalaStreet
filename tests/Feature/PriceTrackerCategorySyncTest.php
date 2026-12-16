<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PriceTrackerCategorySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_material_category_syncs_price_tracker_products_pos_and_online(): void
    {
        $admin = User::create([
            'name' => 'Admin Sync',
            'email' => 'sync-admin@malastreet.com',
            'password' => Hash::make('password123'),
        ]);

        $catPorkChicken = Category::create([
            'name' => 'เนื้อสัตว์ & ไก่',
            'slug' => 'pork-chicken',
            'icon' => '🍗',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $catVegetables = Category::create([
            'name' => 'ผัก',
            'slug' => 'vegetables',
            'icon' => '🥬',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $material = RawMaterial::create([
            'name' => 'เห็ดเข็มทองสด',
            'category_slug' => 'pork-chicken',
            'default_vendor' => 'ตลาดเช้า',
            'purchase_unit' => 'แพ็ค',
            'yield_sticks_per_unit' => 10,
            'latest_cost_price' => 45.00,
            'cost_per_stick' => 4.50,
            'current_stock_sticks' => 20,
        ]);

        PriceHistory::create([
            'raw_material_id' => $material->id,
            'vendor_name' => 'ตลาดเช้า',
            'purchase_unit_price' => 45.00,
            'purchase_unit' => 'แพ็ค',
            'yield_sticks_per_unit' => 10,
            'cost_per_stick' => 4.50,
            'recorded_at' => Carbon::today(),
        ]);

        $product = Product::create([
            'category_id' => $catPorkChicken->id,
            'raw_material_id' => $material->id,
            'name' => 'เห็ดเข็มทองสด',
            'price_per_stick' => 10.00,
            'stock_sticks' => 20,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        // Change category in Edit Modal (Image 1) from pork-chicken -> vegetables
        $updateRes = $this->actingAs($admin)->postJson('/admin/price-tracker/materials/' . $material->id, [
            'name' => 'เห็ดเข็มทองสด',
            'category_slug' => 'vegetables',
            'purchase_unit' => 'แพ็ค',
            'latest_cost_price' => 45.00,
            'yield_sticks_per_unit' => 10,
            'cost_per_stick' => 4.50,
            'default_vendor' => 'ตลาดเช้า',
        ]);

        $updateRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'material' => [
                    'id' => $material->id,
                    'category_slug' => 'vegetables',
                ],
            ]);

        // DB synced for BOTH RawMaterial AND linked Product
        $material->refresh();
        $product->refresh();
        $this->assertSame('vegetables', $material->category_slug);
        $this->assertSame($catVegetables->id, $product->category_id);

        // Price Tracker HTML matches between filter pills (data-cats) and edit modal (category_slug)
        $trackerRes = $this->actingAs($admin)->get('/admin/price-tracker');
        $trackerRes->assertStatus(200);
        $html = $trackerRes->getContent();
        $this->assertStringContainsString('data-cats="vegetables"', $html);
        $this->assertStringNotContainsString('data-cats="vegetables,pork-chicken"', $html);
        $this->assertStringContainsString('"category_slug":"vegetables"', $html);

        // Price Tracker JSON endpoint returns category_slug
        $trackerJson = $this->actingAs($admin)->getJson('/admin/price-tracker?json=1');
        $trackerJson->assertStatus(200);
        $matchedMat = collect($trackerJson->json('materials'))->firstWhere('id', $material->id);
        $this->assertNotNull($matchedMat);
        $this->assertSame('vegetables', $matchedMat['category_slug']);

        // POS & Online Storefront JSON reflect the new category immediately
        $posJson = $this->getJson('/pos?json=1');
        $posJson->assertStatus(200);
        $posProduct = collect($posJson->json('products'))->firstWhere('id', $product->id);
        $this->assertNotNull($posProduct);
        $this->assertSame('vegetables', $posProduct['category_slug']);

        $onlineJson = $this->getJson('/order?categories_json=1');
        $onlineJson->assertStatus(200);
        $onlineProduct = collect($onlineJson->json('products'))->firstWhere('id', $product->id);
        $this->assertNotNull($onlineProduct);
        $this->assertSame('vegetables', $onlineProduct['category_slug']);
    }

    public function test_price_tracker_excludes_stale_product_category_and_normalizes_uncategorized_slug(): void
    {
        $admin = User::create([
            'name' => 'Admin Sync Two',
            'email' => 'sync-admin2@malastreet.com',
            'password' => Hash::make('password123'),
        ]);

        $catBeef = Category::create([
            'name' => 'เนื้อโคขุน',
            'slug' => 'beef',
            'icon' => '🥩',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Category::create([
            'name' => 'ผัก',
            'slug' => 'vegetables',
            'icon' => '🥬',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        // Case A: Material explicitly assigned to 'vegetables', while linked Product still had stale 'beef'
        $matWithStaleProduct = RawMaterial::create([
            'name' => 'ผักบุ้งจีน',
            'category_slug' => 'vegetables',
            'purchase_unit' => 'กำ',
            'yield_sticks_per_unit' => 5,
            'latest_cost_price' => 20.00,
            'cost_per_stick' => 4.00,
            'current_stock_sticks' => 10,
        ]);
        PriceHistory::create([
            'raw_material_id' => $matWithStaleProduct->id,
            'vendor_name' => 'ตลาดเช้า',
            'purchase_unit_price' => 20.00,
            'purchase_unit' => 'กำ',
            'yield_sticks_per_unit' => 5,
            'cost_per_stick' => 4.00,
            'recorded_at' => Carbon::today(),
        ]);
        Product::create([
            'category_id' => $catBeef->id,
            'raw_material_id' => $matWithStaleProduct->id,
            'name' => 'ผักบุ้งจีน',
            'price_per_stick' => 10.00,
            'stock_sticks' => 10,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        // Case B: Material previously stored with 'uncategorized'
        $matUncategorized = RawMaterial::create([
            'name' => 'ผักกาดขาว',
            'category_slug' => 'uncategorized',
            'purchase_unit' => 'หัว',
            'yield_sticks_per_unit' => 8,
            'latest_cost_price' => 32.00,
            'cost_per_stick' => 4.00,
            'current_stock_sticks' => 8,
        ]);
        PriceHistory::create([
            'raw_material_id' => $matUncategorized->id,
            'vendor_name' => 'ตลาดเช้า',
            'purchase_unit_price' => 32.00,
            'purchase_unit' => 'หัว',
            'yield_sticks_per_unit' => 8,
            'cost_per_stick' => 4.00,
            'recorded_at' => Carbon::today(),
        ]);

        $res = $this->actingAs($admin)->get('/admin/price-tracker');
        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertStringNotContainsString('data-cats="vegetables,beef"', $html);
        $this->assertStringNotContainsString('data-cats="uncategorized"', $html);
        $this->assertStringContainsString('data-cats="vegetables"', $html);
    }

    public function test_price_tracker_inline_tab_switching_and_embed_workspaces(): void
    {
        $admin = User::create([
            'name' => 'Admin Workspace Tabs',
            'email' => 'tabs-admin@malastreet.com',
            'password' => Hash::make('password123'),
        ]);

        // Default price tracker page shows all 5 uniform buttons in one row (with 'จัดการต้นทุนและสต๊อก' far left)
        $defaultRes = $this->actingAs($admin)->get('/admin/price-tracker');
        $defaultRes->assertStatus(200);
        $defaultHtml = $defaultRes->getContent();
        $this->assertStringContainsString('grid-cols-1 sm:grid-cols-2 lg:grid-cols-5', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-btn-tracker"', $defaultHtml);
        $this->assertStringContainsString('จัดการต้นทุนและสต๊อก', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-btn-receipts"', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-btn-inventory"', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-btn-ledger"', $defaultHtml);
        $this->assertStringContainsString('id="pt-btn-create-material"', $defaultHtml);
        $this->assertLessThan(strpos($defaultHtml, 'id="pt-tab-btn-receipts"'), strpos($defaultHtml, 'id="pt-tab-btn-tracker"'));
        $this->assertStringContainsString('id="material-group-pills-bar"', $defaultHtml);
        $this->assertLessThan(strpos($defaultHtml, 'id="category-pills-bar"'), strpos($defaultHtml, 'id="material-group-pills-bar"'));
        $this->assertStringContainsString('1. วัตถุดิบ', $defaultHtml);
        $this->assertStringContainsString('2. วัตถุดิบโฮมเมท', $defaultHtml);
        $this->assertStringContainsString('3. ลูกชิ้น', $defaultHtml);
        $this->assertStringContainsString('4. พาชนะและทั่วไป', $defaultHtml);
        $this->assertStringContainsString('id="cat-dropdown-wrapper"', $defaultHtml);
        $this->assertStringContainsString('id="cat-dropdown-new-input"', $defaultHtml);
        $this->assertStringContainsString('id="cat-delete-confirm-modal"', $defaultHtml);
        $this->assertStringContainsString('id="vendor-presets-datalist"', $defaultHtml);
        $this->assertStringNotContainsString('ฟาร์มโคขุนกำแพงแสน', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-tracker-pane" class=""', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-ledger-pane" class="hidden', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-receipts-pane" class="hidden', $defaultHtml);
        $this->assertStringContainsString('id="pt-tab-inventory-pane" class="hidden', $defaultHtml);

        // Selecting ?tab=receipts exposes receipts pane and sets embed iframe src without leaving page
        $receiptsTabRes = $this->actingAs($admin)->get('/admin/price-tracker?tab=receipts');
        $receiptsTabRes->assertStatus(200);
        $receiptsTabHtml = $receiptsTabRes->getContent();
        $this->assertStringContainsString('id="pt-tab-tracker-pane" class="hidden"', $receiptsTabHtml);
        $this->assertStringContainsString('id="pt-tab-receipts-pane" class=" w-full', $receiptsTabHtml);
        $this->assertStringContainsString('embed=1', $receiptsTabHtml);

        // Selecting ?tab=ledger exposes price fluctuations table pane cleanly
        $ledgerTabRes = $this->actingAs($admin)->get('/admin/price-tracker?tab=ledger');
        $ledgerTabRes->assertStatus(200);
        $ledgerTabHtml = $ledgerTabRes->getContent();
        $this->assertStringContainsString('id="pt-tab-ledger-pane" class=" max-w-[1440px]', $ledgerTabHtml);
        $this->assertStringContainsString('id="price-ledger-section"', $ledgerTabHtml);

        // Embedded /admin/receipts?embed=1 hides main navbar & red hero banner while rendering workspace
        $embedReceiptsRes = $this->actingAs($admin)->get('/admin/receipts?embed=1');
        $embedReceiptsRes->assertStatus(200);
        $embedReceiptsHtml = $embedReceiptsRes->getContent();
        $this->assertStringNotContainsString('id="app-main-header"', $embedReceiptsHtml);
        $this->assertStringNotContainsString('from-[#430000]', $embedReceiptsHtml);
        $this->assertStringContainsString('ต้นทุนซื้อวัตถุดิบวันนี้', $embedReceiptsHtml);

        // Embedded /admin/inventory?embed=1 hides main navbar & red hero banner and keeps embed input on date filter
        $embedInventoryRes = $this->actingAs($admin)->get('/admin/inventory?embed=1');
        $embedInventoryRes->assertStatus(200);
        $embedInventoryHtml = $embedInventoryRes->getContent();
        $this->assertStringNotContainsString('id="app-main-header"', $embedInventoryHtml);
        $this->assertStringNotContainsString('from-[#340000]', $embedInventoryHtml);
        $this->assertStringContainsString('<input type="hidden" name="embed" value="1">', $embedInventoryHtml);
        $this->assertStringContainsString('ระบบสรุปยอดไม้คงเหลือของทุกรายการ (Inventory)', $embedInventoryHtml);
    }

    public function test_price_tracker_grid_columns_switcher_supports_3_4_and_5_with_anti_scatter_classes(): void
    {
        $admin = User::create([
            'name' => 'Grid Switcher Admin',
            'email' => 'grid-admin@malastreet.com',
            'password' => Hash::make('password123'),
        ]);

        $mat = RawMaterial::create([
            'name' => 'ไส้เป็ดแช่แข็งพรีเมียมคัดเกรด',
            'category_slug' => 'pork-chicken',
            'default_vendor' => 'แม็คโคร สาขาหลัก',
            'purchase_unit' => 'กิโลกรัม',
            'yield_sticks_per_unit' => 50,
            'latest_cost_price' => 180.00,
            'cost_per_stick' => 3.60,
            'current_stock_sticks' => 120,
        ]);

        PriceHistory::create([
            'raw_material_id' => $mat->id,
            'vendor_name' => 'แม็คโคร สาขาหลัก',
            'purchase_unit_price' => 180.00,
            'purchase_unit' => 'กิโลกรัม',
            'yield_sticks_per_unit' => 50,
            'cost_per_stick' => 3.60,
            'recorded_at' => Carbon::today(),
        ]);

        $res = $this->actingAs($admin)->get('/admin/price-tracker');
        $res->assertOk();

        // 3, 4, and 5 per row buttons exist and toggle both #materials-grid and #trust-store-menu-grid
        $res->assertSee('id="btn-grid-3"', false)
            ->assertSee('id="btn-grid-4"', false)
            ->assertSee('id="btn-grid-5"', false)
            ->assertSee('onclick="setPriceGridColumns(3)"', false)
            ->assertSee('onclick="setPriceGridColumns(4)"', false)
            ->assertSee('onclick="setPriceGridColumns(5)"', false)
            ->assertSee("document.getElementById('materials-grid')", false)
            ->assertSee("document.getElementById('trust-store-menu-grid')", false)
            ->assertSee('#materials-grid.grid-cols-3-mode', false)
            ->assertSee('#materials-grid.grid-cols-4-mode', false)
            ->assertSee('#materials-grid.grid-cols-5-mode', false)
            ->assertSee('@media (min-width: 768px)', false)
            ->assertSee("if (raw === '4' || raw === '5') savedCols = Number(raw);", false)
            ->assertSee('class="mat-top-row flex items-start justify-between gap-2"', false)
            ->assertSee('class="mat-price-box grid grid-cols-2 gap-2', false)
            ->assertSee('class="mat-history-block space-y-0.5', false)
            ->assertSee('class="mat-action-col flex flex-col items-center gap-1.5 shrink-0"', false);
    }
}
