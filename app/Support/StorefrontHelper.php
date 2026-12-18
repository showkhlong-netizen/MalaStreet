<?php

namespace App\Support;

use App\Models\MyStore;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use Illuminate\Support\Facades\Schema;

class StorefrontHelper
{
    public const TRUST_DEFAULT_LAT = 6.5986936;
    public const TRUST_DEFAULT_LNG = 101.3435207;
    public const TRUST_DEFAULT_ADDRESS = 'มหาวิทยาลัยฟาฏอนี ต.เขาตูม อ.ยะรัง จ.ปัตตานี 94160';
    public const TRUST_DEFAULT_BRANCH = 'สาขาหลัก (มหาวิทยาลัยฟาฏอนี)';
    public const TRUST_DEFAULT_MAP_URL = 'https://www.google.com/maps/place/%E0%B8%A1%E0%B8%AB%E0%B8%B2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A5%E0%B8%B1%E0%B8%A2%E0%B8%9F%E0%B8%B2%E0%B8%8F%E0%B8%AD%E0%B8%99%E0%B8%B5/@6.6006789,101.3429998,27a,75y,110.75h,62.57t/data=!3m7!1e1!3m5!1sEq6dpSS-5ZqGfmOmSPc8Zw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D27.430001330448697%26panoid%3DEq6dpSS-5ZqGfmOmSPc8Zw%26yaw%3D110.74806799994232!7i16384!8i8192!4m6!3m5!1s0x31b3752fbe66afa3:0x4544604609b0485f!8m2!3d6.5986936!4d101.3435207!16s%2Fg%2F1ym_l4ws3?entry=ttu&g_ep=EgoyMDI2MTIxNS4wIKXMDSoASAFQAw%3D%3D';

    /**
     * Resolve active store branding, copy, theme tokens, and media URLs
     * consistently across Customer 3-in-1 Hub, online screens, chat AI, and admin.
     */
    public static function resolveContext(): array
    {
        $activeStore = TenantDatabaseManager::activeStore();
        $store = $activeStore;

        if (!$store) {
            try {
                if (Schema::connection(TenantDatabaseManager::centralConnectionName())->hasTable('my_stores')) {
                    $store = MyStore::where('is_primary', true)->first();
                }
            } catch (\Throwable $e) {
                $store = null;
            }
        }

        $isCloned = $store !== null && !$store->is_primary;
        $isTrust = $isCloned && (new MyStoreTenantHydrator())->isTrustStoreModel($store);

        $defaultPrimaryHero = asset('assets/online/hero-banner-ref.png');
        $defaultTrustHero = asset('assets/trust/trust-cafe-cover.jpg');
        $defaultPrimaryLogo = asset('assets/brand/logo-card.png');
        $defaultTrustLogo = asset('assets/trust/coffee-espresso.jpg');

        $hasStoreCover = !empty($store?->cover_image_url);
        if ($hasStoreCover) {
            $coverUrl = (string) $store->cover_image_url;
            $hasCustomCover = true;
        } elseif ($isTrust) {
            $coverUrl = file_exists(public_path('assets/trust/trust-cafe-cover.jpg'))
                ? $defaultTrustHero
                : $defaultPrimaryHero;
            $hasCustomCover = true;
        } else {
            $coverUrl = Setting::get('online_hero_banner_image') ?: $defaultPrimaryHero;
            if (str_contains($coverUrl, '/uploads/hero/')) {
                $parsedPath = parse_url($coverUrl, PHP_URL_PATH);
                if ($parsedPath && !file_exists(public_path(ltrim($parsedPath, '/')))) {
                    $savedB64 = Setting::get('online_hero_banner_base64');
                    if ($savedB64) {
                        $coverUrl = $savedB64;
                    }
                }
            }
            $hasCustomCover = false;
        }

        if (!empty($store?->logo_url)) {
            $logoUrl = (string) $store->logo_url;
        } elseif ($isTrust) {
            $logoUrl = file_exists(public_path('assets/trust/coffee-espresso.jpg'))
                ? $defaultTrustLogo
                : $defaultPrimaryLogo;
        } else {
            $logoUrl = Setting::get('online_profile_logo_image') ?: $defaultPrimaryLogo;
            if (str_contains($logoUrl, '/uploads/logo/')) {
                $parsedPath = parse_url($logoUrl, PHP_URL_PATH);
                if ($parsedPath && !file_exists(public_path(ltrim($parsedPath, '/')))) {
                    $savedB64 = Setting::get('online_profile_logo_base64');
                    if ($savedB64) {
                        $logoUrl = $savedB64;
                    }
                }
            }
        }

        $watermarkUrl = $store?->watermark_logo_url ?: null;
        $rawThemeHex = trim((string) ($store?->theme_color ?: ''));

        if ($isCloned) {
            $storeName = Setting::get('store_info_name', '') ?: ($store->name ?: ($isTrust ? 'TRUST.' : 'สาขาหน้าร้าน'));
            $shortName = $store->short_name ?: ($isTrust ? 'TRUST.' : $storeName);
            $badge = $store->short_name ?: ($store->code ?: ($isTrust ? 'TRUST CAFE' : 'สาขาออนไลน์'));
            $tagline = $store->tagline ?: ($store->business_type ?: 'Specialty Coffee, Matcha & All-Day Bistro');
            $defaultAddr = $isTrust
                ? self::TRUST_DEFAULT_ADDRESS
                : (!empty($store->address) ? (string) $store->address : "หน้าร้าน {$shortName}");
            $address = trim((string) Setting::get('store_info_address', '')) ?: (!empty($store->address) ? (string) $store->address : $defaultAddr);
            $branchName = trim((string) Setting::get('store_branch_name', '')) ?: ($isTrust ? self::TRUST_DEFAULT_BRANCH : "สาขาหลัก ({$shortName})");
            $branchCount = max(1, (int) Setting::get('store_branch_count', '1'));
            $pickupNote = $address . ' (แสดงหน้าจอนี้แก่พนักงาน)';
            $hours = trim((string) Setting::get('store_info_hours', '')) ?: 'เปิดบริการทุกวัน 07:30 – 20:00 น.';
            $phone = trim((string) Setting::get('store_phone', '')) ?: (!empty($store->phone) ? (string) $store->phone : '089-999-8888');
            $deliveryNote = trim((string) Setting::get('store_delivery_note', '')) ?: 'ส่งเร็วถึงที่ภายใน ~15–20 นาที';
            $defaultLat = $isTrust ? self::TRUST_DEFAULT_LAT : 6.5411;
            $defaultLng = $isTrust ? self::TRUST_DEFAULT_LNG : 101.2804;
            $rawLat = Setting::get('rider_store_lat', '');
            $rawLng = Setting::get('rider_store_lng', '');
            $storeLat = is_numeric($rawLat) ? (float) $rawLat : $defaultLat;
            $storeLng = is_numeric($rawLng) ? (float) $rawLng : $defaultLng;
            $defaultMapUrl = $isTrust
                ? self::TRUST_DEFAULT_MAP_URL
                : sprintf('https://www.google.com/maps/search/?api=1&query=%.7F,%.7F', $storeLat, $storeLng);
            $mapUrl = trim((string) Setting::get('store_map_url', '')) ?: $defaultMapUrl;
            $unit = 'รายการ';
            $primaryHex = ($isTrust || $rawThemeHex === '' || strtoupper($rawThemeHex) === '#D97706')
                ? '#0F172A'
                : $rawThemeHex;
            $accentHex = $isTrust ? '#D97706' : $primaryHex;

            $theme = [
                'primary' => $primaryHex,
                'primary_hover' => '#020617',
                'accent' => $accentHex,
                'hero_bg' => '#0F172A',
                'logo_bg' => '#0F172A',
                'pill_bg' => '#0F172A',
                'pill_border' => '#0F172A',
                'soft_bg' => '#FFFBEB',
                'soft_border' => '#FDE68A',
                'text_accent' => '#B45309',
                'badge_bg' => '#FEF3C7',
                'badge_text_cls' => 'text-amber-800',
                'chat_bubble' => '#0F172A',
                'card_gradient' => 'from-[#0F172A] via-[#1E293B] to-[#020617]',
                'card_border' => 'border-slate-700/70',
                'card_subtext' => 'text-amber-200',
                'card_eyebrow' => strtoupper($shortName) . ' LOYALTY CARD',
                'header_gradient' => 'from-[#0F172A] via-[#1E293B] to-[#0F172A]',
            ];

            $copy = [
                'search_placeholder' => 'ค้นหาเมนูเครื่องดื่มและอาหาร...',
                'default_item_desc' => 'วัตถุดิบคัดพิเศษ ปรุงและชงสดใหม่ทุกแก้ว',
                'kitchen_preparing' => 'กำลังเตรียมออร์เดอร์ในบาร์/ครัว',
                'kitchen_cooking_step' => 'กำลังชงเครื่องดื่ม / ปรุงเมนูสดใหม่...',
                'thank_you' => "ขอบพระคุณที่อุดหนุน {$shortName}",
                'kitchen_sent' => "ออร์เดอร์ถูกส่งเข้าเคาน์เตอร์ {$shortName} เรียบร้อยแล้ว",
                'chat_welcome' => "สวัสดีครับคุณลูกค้า! ร้าน {$storeName} ยินดีให้บริการครับ ☕✨ หากต้องการสอบถามเมนู ปรับระดับความหวาน/ชนิดนม หรือติดตามออร์เดอร์ พิมพ์บอกได้เลยครับ",
                'order_confirm_chat' => "สวัสดีครับคุณ %s ร้าน {$storeName} ได้รับคำสั่งซื้อคิว [%s] (%s) เรียบร้อยแล้วครับ! กำลังเตรียมเมนูสดใหม่ให้ตามคิว หากต้องการปรับความหวานหรือขอเพิ่มเติม พิมพ์บอกได้เลยครับ ☕✨",
                'reviews_subtitle' => 'กาแฟพรีเมียม ชงสดแก้วต่อแก้ว บริการประทับใจ',
                'sample_reviews' => [
                    ['name' => 'คุณณัฐดนัย', 'stars' => '★★★★★', 'comment' => '"อเมริกาโน่และมัทฉะหอมละมุนมาก สั่งรับหน้าร้านไม่ต้องรอคิวเลยครับ"'],
                    ['name' => 'คุณพิมพ์ชนก', 'stars' => '★★★★★', 'comment' => '"โทสต์กรอบนอกนุ่มใน เครื่องดื่มปรับหวานน้อยได้ตรงเป๊ะ ประทับใจค่ะ"'],
                ],
                'quick_questions' => [
                    ['label' => '☕ ออร์เดอร์ถึงขั้นตอนไหนแล้ว?', 'text' => 'ออร์เดอร์ของฉันถึงขั้นตอนไหนแล้วครับ?'],
                    ['label' => '🧊 ปรับระดับความหวาน / แยกน้ำแข็ง', 'text' => 'ขอปรับระดับความหวานน้อย หรือแยกน้ำแข็งให้หน่อยครับ'],
                    ['label' => '🥛 สอบถามเปลี่ยนเป็นนมโอ๊ต', 'text' => 'สามารถปรับเปลี่ยนเมนูเป็นนมโอ๊ตหรือเพิ่มช็อตกาแฟได้ไหมครับ?'],
                    ['label' => '📍 พิกัดร้าน & เวลาเปิด-ปิด', 'text' => 'ร้านอยู่พิกัดไหน เปิด-ปิดกี่โมงครับ?'],
                ],
                'favorite_chips' => ['เอสเปรสโซ่เย็น', 'ลาเต้เย็น', 'มัทฉะลาเต้', 'ชาไทยเย็น', 'ยูซุน้ำผึ้งโซดา', 'ฮันนี่โทสต์', 'สปาเก็ตตี้คาโบนาร่า'],
                'review_placeholder' => 'บอกเล่าความหอมละมุนของกาแฟ เมนูโปรด หรือความประทับใจ...',
                'photo_label' => 'แนบรูปภาพเครื่องดื่ม/เมนูอาหาร (ระบบจะบีบอัดและแปลงเป็น URL):',
                'photo_btn' => 'เลือกรูปภาพเมนู',
                'rating_default_title' => "บัตรสะสมแต้ม {$shortName}",
            ];
        } else {
            $storeName = Setting::get('store_info_name', '') ?: 'ร้านหม่าล่าสตรีท (Mala Street)';
            $shortName = 'หม่าล่าสตรีท';
            $badge = 'ร้านหลัก';
            $tagline = 'หม่าล่าต้นตำรับ • ปิ้งย่าง • ต้มซุป';
            $address = trim((string) Setting::get('store_info_address', '')) ?: 'สาขาสุขุมวิท (ซอยสตรีทฟู้ด หน้าตลาด ล็อค 12)';
            $branchName = trim((string) Setting::get('store_branch_name', '')) ?: 'สาขาหลัก (สุขุมวิท)';
            $branchCount = max(1, (int) Setting::get('store_branch_count', '1'));
            $pickupNote = 'ซอยสตรีทฟู้ด หน้าตลาด ล็อค 12 (แสดงหน้าจอนี้แก่พนักงาน)';
            $hours = trim((string) Setting::get('store_info_hours', '')) ?: 'เปิดบริการทุกวัน 16:00 – 02:00 น.';
            $phone = trim((string) Setting::get('store_phone', '')) ?: '089-123-4567';
            $deliveryNote = trim((string) Setting::get('store_delivery_note', '')) ?: 'ส่งเร็วถึงที่ภายใน ~15–20 นาที';
            $rawLat = Setting::get('rider_store_lat', '');
            $rawLng = Setting::get('rider_store_lng', '');
            $storeLat = is_numeric($rawLat) ? (float) $rawLat : 13.736717;
            $storeLng = is_numeric($rawLng) ? (float) $rawLng : 100.523186;
            $mapUrl = trim((string) Setting::get('store_map_url', '')) ?: sprintf('https://www.google.com/maps/search/?api=1&query=%.7F,%.7F', $storeLat, $storeLng);
            $unit = 'ไม้';

            $theme = [
                'primary' => '#D90012',
                'primary_hover' => '#B8000F',
                'accent' => '#D90012',
                'hero_bg' => '#400306',
                'logo_bg' => '#900000',
                'pill_bg' => '#E60018',
                'pill_border' => '#E60018',
                'soft_bg' => '#FFF0F1',
                'soft_border' => '#FAD4D8',
                'text_accent' => '#D90012',
                'badge_bg' => '#FFE4E6',
                'badge_text_cls' => 'text-rose-700',
                'chat_bubble' => '#D90012',
                'card_gradient' => 'from-[#850308] via-[#A80B12] to-[#400204]',
                'card_border' => 'border-rose-900/40',
                'card_subtext' => 'text-rose-200',
                'card_eyebrow' => 'Mala Street Loyalty Card',
                'header_gradient' => 'from-[#4A0408] via-[#8B0912] to-[#4A0408]',
            ];

            $copy = [
                'search_placeholder' => 'ค้นหาชื่อเมนูหม่าล่า...',
                'default_item_desc' => 'วัตถุดิบคัดพิเศษ ย่างหอมเครื่องหม่าล่าต้นตำรับ',
                'kitchen_preparing' => 'กำลังปิ้งย่างในครัว',
                'kitchen_cooking_step' => 'กำลังย่างเตาถ่านและปรุงตามสั่ง...',
                'thank_you' => 'ขอบพระคุณที่อุดหนุนหม่าล่าสตรีท',
                'kitchen_sent' => 'ออเดอร์ถูกส่งเข้าครัวหม่าล่าสตรีทเรียบร้อยแล้ว',
                'chat_welcome' => 'สวัสดีครับคุณลูกค้า! ร้านหม่าล่าสตรีทยินดีให้บริการครับ 🔥 หากมีข้อสงสัยเกี่ยวกับออเดอร์ สอบถามระดับความเผ็ดชา หรือขออะไรเพิ่มเติมพิมพ์ไว้ในนี้ได้เลยครับ 🍢',
                'order_confirm_chat' => 'สวัสดีครับคุณ %s ร้านหม่าล่าสตรีทได้รับคำสั่งซื้อคิว [%s] (%s) เรียบร้อยแล้วครับ! กำลังเร่งย่างเตาถ่านให้ตามคิว หากต้องการสอบถามระดับความเผ็ดหรือขอสิ่งใดเพิ่มเติม พิมพ์บอกได้เลยครับ 🔥🍢',
                'reviews_subtitle' => 'เผ็ดชา หอมเครื่องหม่าล่าต้นตำรับ',
                'sample_reviews' => [
                    ['name' => 'คุณธนกร', 'stars' => '★★★★★', 'comment' => '"เนื้อโคขุนพรีเมียมนุ่มมาก พริกหม่าล่าหอมชาลิ้นสุดๆ"'],
                    ['name' => 'คุณศิริพร', 'stars' => '★★★★★', 'comment' => '"สามชั้นพันเห็ดเข็มทองย่างมาพอดี ส่งไวมากค่ะ"'],
                ],
                'quick_questions' => [
                    ['label' => '🍢 ออเดอร์ถึงขั้นตอนไหนแล้ว?', 'text' => 'ออเดอร์ของฉันถึงคิวทำหรือยังครับ?'],
                    ['label' => '🌶️ ขอเพิ่มพริกหม่าล่าพิเศษ', 'text' => 'ขอเพิ่มผงพริกหม่าล่าเผ็ดชาเป็นพิเศษให้หน่อยครับ'],
                    ['label' => '🥡 ขอแยกน้ำซุป / ผงพริก', 'text' => 'ขอแยกน้ำซุปหม่าล่า และแยกผงพริกโรยครับ'],
                    ['label' => '📍 พิกัดร้าน & ที่จอดรถ', 'text' => 'ร้านอยู่พิกัดไหน มีที่จอดรถไหมครับ?'],
                ],
                'favorite_chips' => ['หมูสามชั้น', 'เอ็นไก่', 'เต้าหู้ชีส', 'เนื้อริบอาย', 'เห็ดเข็มทองพันเบคอน', 'ซุปหม่าล่าเข้มข้น', 'เผ็ดชาสะใจ'],
                'review_placeholder' => 'บอกเล่ารสชาติ ความเผ็ดชา หรือความประทับใจ...',
                'photo_label' => 'แนบรูปภาพอาหาร (ระบบจะบีบอัดและแปลงเป็น URL):',
                'photo_btn' => 'เลือกรูปภาพอาหาร',
                'rating_default_title' => 'บัตรสะสมแต้มหม่าล่า',
            ];
        }

        $deliveryCfg = self::getDeliveryFeeConfig();

        return [
            'store' => $store,
            'store_id' => $store?->id,
            'store_slug' => $store?->slug ?: 'primary',
            'is_cloned' => $isCloned,
            'is_trust' => $isTrust,
            'name' => $storeName,
            'short_name' => $shortName,
            'badge' => $badge,
            'tagline' => $tagline,
            'address' => $address,
            'branch_name' => $branchName,
            'branch_count' => $branchCount,
            'pickup_note' => $pickupNote,
            'hours' => $hours,
            'phone' => $phone,
            'delivery_note' => $deliveryNote,
            'map_url' => $mapUrl,
            'store_lat' => round($storeLat, 7),
            'store_lng' => round($storeLng, 7),
            'delivery_config' => $deliveryCfg,
            'delivery_fee_summary' => self::formatDeliveryFeeSummary($deliveryCfg),
            'unit' => $unit,
            'cover_image_url' => $coverUrl,
            'has_custom_cover' => $hasCustomCover,
            'logo_url' => $logoUrl,
            'watermark_logo_url' => $watermarkUrl,
            'theme' => $theme,
            'copy' => $copy,
        ];
    }

    /**
     * Resolve loyalty configuration persisted inside the current store database.
     */
    public static function getLoyaltyConfig(): array
    {
        return [
            'enabled' => Setting::get('loyalty_points_enabled', '1') === '1',
            'points_per_order' => max(0, (int) Setting::get('loyalty_points_per_order', '1')),
            'point_value_baht' => max(1, (float) Setting::get('loyalty_point_value_baht', '5')),
            'min_points_to_redeem' => max(1, (int) Setting::get('loyalty_min_points_to_redeem', '1')),
            'max_points_per_redeem' => max(0, (int) Setting::get('loyalty_max_points_per_redeem', '0')),
            'review_bonus_enabled' => Setting::get('loyalty_review_bonus_enabled', '1') === '1',
            'review_bonus_points' => max(0, (int) Setting::get('loyalty_review_bonus_points', '1')),
        ];
    }

    /**
     * Compute THB discount value for a RewardRedemption voucher cleanly across old & new schemas.
     */
    public static function computeVoucherDiscountBaht(RewardRedemption $redemption, ?array $loyaltyConfig = null): float
    {
        $cfg = $loyaltyConfig ?? self::getLoyaltyConfig();
        $hasCol = Schema::hasColumn('reward_redemptions', 'discount_amount');
        if ($hasCol && $redemption->discount_amount !== null && (float) $redemption->discount_amount > 0) {
            return round((float) $redemption->discount_amount, 2);
        }

        if (preg_match('/฿\s*([\d,]+(?:\.\d+)?)/u', (string) $redemption->reward_title, $m)) {
            $parsed = (float) str_replace(',', '', $m[1]);
            if ($parsed > 0) {
                return round($parsed, 2);
            }
        }

        $pts = max(1, (int) ($redemption->points_spent ?: 1));
        return round($pts * $cfg['point_value_baht'], 2);
    }

    /**
     * Starter fallback promotions used only before an admin explicitly saves promotions.
     */
    public static function defaultStarterPromotions(): array
    {
        return [
            [
                'id' => 'default_disc10',
                'title' => 'ส่วนลดพิเศษ ฿10',
                'code' => 'DISC10',
                'description' => 'ลดทันที ฿10 เมื่อสั่งซื้อขั้นต่ำ ฿150',
                'discount_type' => 'baht',
                'discount_value' => 10.0,
                'min_order_amount' => 150.0,
                'max_discount_baht' => null,
                'apply_scope' => 'all',
                'product_ids' => [],
                'poster_url' => null,
                'start_date' => null,
                'end_date' => null,
                'is_active' => true,
                'show_in_popup' => false,
                'is_default' => true,
            ],
            [
                'id' => 'default_disc20',
                'title' => 'ส่วนลดคุ้มค่า ฿20',
                'code' => 'DISC20',
                'description' => 'ลดทันที ฿20 เมื่อสั่งซื้อขั้นต่ำ ฿300',
                'discount_type' => 'baht',
                'discount_value' => 20.0,
                'min_order_amount' => 300.0,
                'max_discount_baht' => null,
                'apply_scope' => 'all',
                'product_ids' => [],
                'poster_url' => null,
                'start_date' => null,
                'end_date' => null,
                'is_active' => true,
                'show_in_popup' => false,
                'is_default' => true,
            ],
        ];
    }

    /**
     * Normalize a raw promotion record stored in tenant settings.
     */
    public static function normalizePromotion(array $row): array
    {
        $type = ($row['discount_type'] ?? 'baht') === 'percent' ? 'percent' : 'baht';
        $value = round(max(0.0, (float) ($row['discount_value'] ?? 0)), 2);
        if ($type === 'percent') {
            $value = min(100.0, $value);
        }
        $scope = ($row['apply_scope'] ?? 'all') === 'selected' ? 'selected' : 'all';
        $productIds = array_values(array_unique(array_filter(array_map('intval', (array) ($row['product_ids'] ?? [])), fn ($id) => $id > 0)));
        if ($scope !== 'selected') {
            $productIds = [];
        }
        $startDate = trim((string) ($row['start_date'] ?? ''));
        $endDate = trim((string) ($row['end_date'] ?? ''));
        $maxDiscRaw = $row['max_discount_baht'] ?? null;
        $maxDisc = ($maxDiscRaw !== null && $maxDiscRaw !== '' && (float) $maxDiscRaw > 0)
            ? round((float) $maxDiscRaw, 2)
            : null;
        $posterUrl = trim((string) ($row['poster_url'] ?? ''));

        return [
            'id' => trim((string) ($row['id'] ?? '')) ?: ('promo_' . substr(md5(uniqid('', true)), 0, 10)),
            'title' => trim((string) ($row['title'] ?? 'โปรโมชั่นพิเศษ')),
            'code' => strtoupper(trim((string) ($row['code'] ?? ''))),
            'description' => trim((string) ($row['description'] ?? '')),
            'discount_type' => $type,
            'discount_value' => $value,
            'min_order_amount' => round(max(0.0, (float) ($row['min_order_amount'] ?? 0)), 2),
            'max_discount_baht' => $maxDisc,
            'apply_scope' => $scope,
            'product_ids' => $productIds,
            'poster_url' => $posterUrl !== '' ? $posterUrl : null,
            'start_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ? $startDate : null,
            'end_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ? $endDate : null,
            'is_active' => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
            'show_in_popup' => array_key_exists('show_in_popup', $row) ? (bool) $row['show_in_popup'] : true,
            'is_default' => !empty($row['is_default']),
        ];
    }

    /**
     * Resolve whether a promotion is currently active and within its optional date window.
     */
    public static function isPromotionCurrentlyActive(array $promo, ?string $todayYmd = null): bool
    {
        if (empty($promo['is_active'])) {
            return false;
        }
        $today = $todayYmd ?: \Carbon\Carbon::now('Asia/Bangkok')->format('Y-m-d');
        if (!empty($promo['start_date']) && $today < $promo['start_date']) {
            return false;
        }
        if (!empty($promo['end_date']) && $today > $promo['end_date']) {
            return false;
        }
        return true;
    }

    /**
     * Resolve storefront promotions & auto-popup notification settings from tenant DB.
     */
    public static function getPromotionsConfig(): array
    {
        $rawJson = Setting::get('online_promotions_json', null);
        $hasCustomStorePromos = $rawJson !== null && trim((string) $rawJson) !== '';

        if ($hasCustomStorePromos) {
            $decoded = json_decode((string) $rawJson, true);
            $promotions = is_array($decoded)
                ? array_values(array_map([self::class, 'normalizePromotion'], array_filter($decoded, 'is_array')))
                : [];
        } else {
            $promotions = array_map([self::class, 'normalizePromotion'], self::defaultStarterPromotions());
        }

        $today = \Carbon\Carbon::now('Asia/Bangkok')->format('Y-m-d');
        $activePromotions = array_values(array_filter(
            $promotions,
            fn (array $p) => self::isPromotionCurrentlyActive($p, $today)
        ));
        $popupPromotions = array_values(array_filter(
            $activePromotions,
            fn (array $p) => !empty($p['show_in_popup'])
        ));

        $popupInterval = (int) Setting::get('online_promo_popup_interval_minutes', '5');
        $popupInterval = max(1, min(1440, $popupInterval ?: 5));

        return [
            'has_custom' => $hasCustomStorePromos,
            'promotions' => $promotions,
            'active_promotions' => $activePromotions,
            'popup_promotions' => $popupPromotions,
            'popup_enabled' => Setting::get('online_promo_popup_enabled', '1') !== '0',
            'popup_on_open' => Setting::get('online_promo_popup_on_open', '1') !== '0',
            'popup_interval_enabled' => Setting::get('online_promo_popup_interval_enabled', '0') === '1',
            'popup_interval_minutes' => $popupInterval,
        ];
    }

    /**
     * Calculate discount for a single promotion against cart subtotal and optional cart item list.
     */
    public static function calculatePromotionDiscount(array $promo, float $subtotal, array $cartItems = []): array
    {
        $code = strtoupper(trim((string) ($promo['code'] ?? '')));
        $today = \Carbon\Carbon::now('Asia/Bangkok')->format('Y-m-d');

        if (empty($promo['is_active'])) {
            return [
                'valid' => false,
                'code' => $code,
                'discount' => 0.0,
                'eligible_subtotal' => 0.0,
                'redemption' => null,
                'promotion' => $promo,
                'message' => 'โปรโมชั่น ' . ($promo['title'] ?: $code) . ' ถูกปิดใช้งานชั่วคราว',
            ];
        }
        if (!empty($promo['start_date']) && $today < $promo['start_date']) {
            return [
                'valid' => false,
                'code' => $code,
                'discount' => 0.0,
                'eligible_subtotal' => 0.0,
                'redemption' => null,
                'promotion' => $promo,
                'message' => 'โปรโมชั่น ' . ($promo['title'] ?: $code) . ' ยังไม่ถึงวันเริ่มใช้งาน (' . $promo['start_date'] . ')',
            ];
        }
        if (!empty($promo['end_date']) && $today > $promo['end_date']) {
            return [
                'valid' => false,
                'code' => $code,
                'discount' => 0.0,
                'eligible_subtotal' => 0.0,
                'redemption' => null,
                'promotion' => $promo,
                'message' => 'โปรโมชั่น ' . ($promo['title'] ?: $code) . ' หมดอายุแล้ว',
            ];
        }

        $applyScope = ($promo['apply_scope'] ?? 'all') === 'selected' ? 'selected' : 'all';
        $allowedIds = array_values(array_unique(array_map('intval', (array) ($promo['product_ids'] ?? []))));
        $eligibleSubtotal = max(0.0, $subtotal);

        if ($applyScope === 'selected') {
            if (empty($allowedIds)) {
                return [
                    'valid' => false,
                    'code' => $code,
                    'discount' => 0.0,
                    'eligible_subtotal' => 0.0,
                    'redemption' => null,
                    'promotion' => $promo,
                    'message' => 'โปรโมชั่นนี้ยังไม่ได้กำหนดเมนูที่ร่วมรายการ',
                ];
            }
            if (empty($cartItems)) {
                return [
                    'valid' => false,
                    'code' => $code,
                    'discount' => 0.0,
                    'eligible_subtotal' => 0.0,
                    'redemption' => null,
                    'promotion' => $promo,
                    'message' => 'กรุณาเลือกเมนูที่ร่วมรายการลงตะกร้าก่อนใช้โค้ด ' . $code,
                ];
            }
            $eligibleSubtotal = 0.0;
            foreach ($cartItems as $ci) {
                $pid = (int) ($ci['product_id'] ?? 0);
                if (!in_array($pid, $allowedIds, true)) {
                    continue;
                }
                if (isset($ci['subtotal']) && is_numeric($ci['subtotal'])) {
                    $eligibleSubtotal += max(0.0, (float) $ci['subtotal']);
                } else {
                    $qty = max(0, (int) ($ci['quantity'] ?? $ci['quantity_sticks'] ?? 0));
                    $unitPrice = max(0.0, (float) ($ci['unit_price'] ?? 0));
                    $eligibleSubtotal += ($qty * $unitPrice);
                }
            }
            if ($eligibleSubtotal <= 0) {
                return [
                    'valid' => false,
                    'code' => $code,
                    'discount' => 0.0,
                    'eligible_subtotal' => 0.0,
                    'redemption' => null,
                    'promotion' => $promo,
                    'message' => 'ตะกร้าของคุณไม่มีเมนูที่ร่วมรายการโปรโมชั่น ' . ($promo['title'] ?: $code),
                ];
            }
        }

        $minOrder = max(0.0, (float) ($promo['min_order_amount'] ?? 0));
        if ($minOrder > 0 && $eligibleSubtotal + 0.001 < $minOrder) {
            $scopeText = $applyScope === 'selected' ? 'ยอดเมนูที่ร่วมรายการ' : 'ยอดสั่งซื้อ';
            return [
                'valid' => false,
                'code' => $code,
                'discount' => 0.0,
                'eligible_subtotal' => round($eligibleSubtotal, 2),
                'redemption' => null,
                'promotion' => $promo,
                'message' => "โค้ด {$code} ใช้ได้เมื่อ{$scopeText}ขั้นต่ำ ฿" . number_format($minOrder, 0),
            ];
        }

        $discountType = ($promo['discount_type'] ?? 'baht') === 'percent' ? 'percent' : 'baht';
        $discountValue = max(0.0, (float) ($promo['discount_value'] ?? 0));
        if ($discountType === 'percent') {
            $discount = round($eligibleSubtotal * (min(100.0, $discountValue) / 100.0), 2);
            if (!empty($promo['max_discount_baht']) && (float) $promo['max_discount_baht'] > 0) {
                $discount = min($discount, round((float) $promo['max_discount_baht'], 2));
            }
            $label = rtrim(rtrim(number_format($discountValue, 2, '.', ''), '0'), '.') . '%';
        } else {
            $discount = round($discountValue, 2);
            $label = '฿' . number_format($discountValue, 0);
        }

        $discount = round(min($discount, $eligibleSubtotal), 2);
        return [
            'valid' => $discount > 0,
            'code' => $code,
            'discount' => $discount,
            'eligible_subtotal' => round($eligibleSubtotal, 2),
            'redemption' => null,
            'promotion' => $promo,
            'message' => $discount > 0
                ? "ใช้โปรโมชั่น {$code} (ลด {$label} = -฿" . number_format($discount, 0) . ') สำเร็จ'
                : 'ไม่สามารถคำนวณส่วนลดจากโค้ดนี้ได้',
        ];
    }

    /**
     * Validate a storefront coupon, custom promotion, or redeemed loyalty voucher code.
     */
    public static function resolveCouponDiscount(?string $rawCode, float $subtotal, float $soupExtraTotal = 0.0, array $cartItems = []): array
    {
        $code = strtoupper(trim((string) $rawCode));
        if ($code === '') {
            return [
                'valid' => false,
                'code' => '',
                'discount' => 0.0,
                'redemption' => null,
                'message' => 'กรุณาระบุโค้ดส่วนลด',
            ];
        }

        $promoCfg = self::getPromotionsConfig();
        foreach ($promoCfg['promotions'] as $promo) {
            if (strtoupper(trim((string) ($promo['code'] ?? ''))) === $code) {
                return self::calculatePromotionDiscount($promo, $subtotal, $cartItems);
            }
        }

        if (empty($promoCfg['has_custom']) && $code === 'DISC10') {
            if ($subtotal < 150) {
                return [
                    'valid' => false,
                    'code' => $code,
                    'discount' => 0.0,
                    'redemption' => null,
                    'message' => 'โค้ด DISC10 ใช้ได้เมื่อสั่งขั้นต่ำ ฿150',
                ];
            }
            return [
                'valid' => true,
                'code' => $code,
                'discount' => 10.0,
                'redemption' => null,
                'message' => 'ใช้โค้ดส่วนลด DISC10 (-฿10) สำเร็จ',
            ];
        }

        if (empty($promoCfg['has_custom']) && $code === 'DISC20') {
            if ($subtotal < 300) {
                return [
                    'valid' => false,
                    'code' => $code,
                    'discount' => 0.0,
                    'redemption' => null,
                    'message' => 'โค้ด DISC20 ใช้ได้เมื่อสั่งขั้นต่ำ ฿300',
                ];
            }
            return [
                'valid' => true,
                'code' => $code,
                'discount' => 20.0,
                'redemption' => null,
                'message' => 'ใช้โค้ดส่วนลด DISC20 (-฿20) สำเร็จ',
            ];
        }

        if ($code === 'FREESHIP') {
            if ($subtotal < 400) {
                return [
                    'valid' => false,
                    'code' => $code,
                    'discount' => 0.0,
                    'redemption' => null,
                    'message' => 'โค้ด FREESHIP ใช้ได้เมื่อสั่งขั้นต่ำ ฿400',
                ];
            }
            $disc = min(30.0, $soupExtraTotal > 0 ? $soupExtraTotal : 30.0);
            return [
                'valid' => true,
                'code' => $code,
                'discount' => $disc,
                'redemption' => null,
                'message' => "ใช้โค้ด FREESHIP (-฿{$disc}) สำเร็จ",
            ];
        }

        if (Schema::hasTable('reward_redemptions')) {
            $redemption = RewardRedemption::whereRaw('UPPER(voucher_code) = ?', [$code])
                ->where('status', 'active')
                ->first();

            if ($redemption) {
                if ($redemption->expires_at && $redemption->expires_at->isPast()) {
                    return [
                        'valid' => false,
                        'code' => $code,
                        'discount' => 0.0,
                        'redemption' => null,
                        'message' => 'คูปองแลกแต้มนี้หมดอายุแล้ว',
                    ];
                }

                $voucherBaht = self::computeVoucherDiscountBaht($redemption);
                $disc = min($voucherBaht, max(0.0, $subtotal + $soupExtraTotal));

                return [
                    'valid' => true,
                    'code' => $redemption->voucher_code,
                    'discount' => $voucherBaht,
                    'capped_discount' => $disc,
                    'redemption' => $redemption,
                    'message' => 'ใช้คูปองแลกแต้ม ' . $redemption->voucher_code . ' ลดทันที ฿' . number_format($voucherBaht, 0),
                ];
            }
        }

        return [
            'valid' => false,
            'code' => $code,
            'discount' => 0.0,
            'redemption' => null,
            'message' => 'ไม่พบโค้ดส่วนลดนี้ หรือคูปองถูกใช้งานไปแล้ว',
        ];
    }

    /**
     * Build query params to keep standalone /order URLs pinned to cloned store when needed.
     */
    public static function storeQueryParams(array $ctx): array
    {
        return !empty($ctx['is_cloned']) && !empty($ctx['store_slug'])
            ? ['store' => $ctx['store_slug']]
            : [];
    }

    /**
     * Resolve per-store delivery fee configuration from tenant settings.
     */
    public static function getDeliveryFeeConfig(): array
    {
        $enabled = Setting::get('delivery_fee_enabled', '1') !== '0';
        $freeKm = max(0.0, (float) Setting::get('delivery_free_km', '1'));
        $ratePerKm = max(0.0, (float) Setting::get('delivery_rate_per_km', '5'));
        $baseFee = max(0.0, (float) Setting::get('delivery_base_fee', '0'));
        $maxKm = max(0.0, (float) Setting::get('delivery_max_km', '0'));
        $roundingMode = Setting::get('delivery_rounding_mode', 'ceil') === 'exact' ? 'exact' : 'ceil';

        $rawTiers = json_decode((string) Setting::get('delivery_fee_tiers_json', '[]'), true);
        $tiers = [];
        if (is_array($rawTiers)) {
            foreach ($rawTiers as $t) {
                if (!is_array($t)) {
                    continue;
                }
                $upTo = isset($t['up_to_km']) && $t['up_to_km'] !== '' && $t['up_to_km'] !== null
                    ? max(0.0, (float) $t['up_to_km'])
                    : null;
                $rate = max(0.0, (float) ($t['rate_per_km'] ?? 0));
                $tiers[] = ['up_to_km' => $upTo, 'rate_per_km' => $rate];
            }
            usort($tiers, function ($a, $b) {
                if ($a['up_to_km'] === null && $b['up_to_km'] === null) return 0;
                if ($a['up_to_km'] === null) return 1;
                if ($b['up_to_km'] === null) return -1;
                return $a['up_to_km'] <=> $b['up_to_km'];
            });
        }

        return [
            'enabled' => $enabled,
            'free_km' => round($freeKm, 2),
            'rate_per_km' => round($ratePerKm, 2),
            'base_fee' => round($baseFee, 2),
            'max_km' => round($maxKm, 2),
            'rounding_mode' => $roundingMode,
            'tiers' => $tiers,
        ];
    }

    /**
     * Extract accurate latitude/longitude from a Google Maps URL (preferring place marker !3d/!4d).
     */
    public static function extractLatLngFromGoogleMapsUrl(string $url): ?array
    {
        $u = trim($url);
        if ($u === '') {
            return null;
        }
        // Prefer exact place pin (!3dlat!4dlng) over street-view camera center (@lat,lng)
        if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $u, $m)) {
            return self::normalizeLatLng((float) $m[1], (float) $m[2]);
        }
        if (preg_match('/[?&](?:q|query|destination|ll|daddr)=(-?\d+\.\d+)(?:,|%2C)\s*(-?\d+\.\d+)/i', $u, $m)) {
            return self::normalizeLatLng((float) $m[1], (float) $m[2]);
        }
        if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $u, $m)) {
            return self::normalizeLatLng((float) $m[1], (float) $m[2]);
        }
        if (preg_match('/^\s*(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)\s*$/', $u, $m)) {
            return self::normalizeLatLng((float) $m[1], (float) $m[2]);
        }
        return null;
    }

    protected static function normalizeLatLng(float $lat, float $lng): ?array
    {
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }
        return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
    }

    /**
     * Calculate Haversine distance in kilometers between two GPS coordinates.
     */
    public static function calculateDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
        return round($earthRadiusKm * $c, 2);
    }

    /**
     * Compute distance-based delivery fee from store origin using free km + optional tiered rates.
     */
    public static function calculateDeliveryFee(float $distanceKm, ?array $cfg = null): array
    {
        $cfg = $cfg ?? self::getDeliveryFeeConfig();
        $dist = max(0.0, $distanceKm);
        $exceedsMax = $cfg['max_km'] > 0 && $dist > $cfg['max_km'];

        if (empty($cfg['enabled'])) {
            return [
                'distance_km' => round($dist, 2),
                'billable_km' => 0.0,
                'fee' => 0.0,
                'is_free' => true,
                'exceeds_max' => $exceedsMax,
            ];
        }

        $freeKm = max(0.0, (float) $cfg['free_km']);
        if ($dist <= $freeKm) {
            return [
                'distance_km' => round($dist, 2),
                'billable_km' => 0.0,
                'fee' => 0.0,
                'is_free' => true,
                'exceeds_max' => $exceedsMax,
            ];
        }

        $excess = $dist - $freeKm;
        $billableExcess = $cfg['rounding_mode'] === 'exact' ? $excess : (float) ceil($excess - 1e-9);
        $effectiveEnd = $freeKm + $billableExcess;

        $tiers = !empty($cfg['tiers']) && is_array($cfg['tiers'])
            ? $cfg['tiers']
            : [['up_to_km' => null, 'rate_per_km' => (float) $cfg['rate_per_km']]];

        $fee = max(0.0, (float) $cfg['base_fee']);
        $cursor = $freeKm;
        $matchedAny = false;
        foreach ($tiers as $tier) {
            $upTo = isset($tier['up_to_km']) && $tier['up_to_km'] !== null ? (float) $tier['up_to_km'] : null;
            $rate = max(0.0, (float) ($tier['rate_per_km'] ?? 0));
            $segEnd = $upTo === null ? $effectiveEnd : min($upTo, $effectiveEnd);
            if ($segEnd > $cursor) {
                $fee += ($segEnd - $cursor) * $rate;
                $cursor = $segEnd;
                $matchedAny = true;
            }
            if ($cursor >= $effectiveEnd) {
                break;
            }
        }
        if (!$matchedAny || $cursor < $effectiveEnd) {
            $fee += ($effectiveEnd - $cursor) * max(0.0, (float) $cfg['rate_per_km']);
        }

        $finalFee = (float) round($fee);
        return [
            'distance_km' => round($dist, 2),
            'billable_km' => round($billableExcess, 2),
            'fee' => $finalFee,
            'is_free' => $finalFee <= 0,
            'exceeds_max' => $exceedsMax,
        ];
    }

    /**
     * Format human-readable delivery fee rule summary for Store Info & Checkout.
     */
    public static function formatDeliveryFeeSummary(?array $cfg = null): string
    {
        $cfg = $cfg ?? self::getDeliveryFeeConfig();
        if (empty($cfg['enabled'])) {
            return 'ส่งฟรีทุกระยะทาง';
        }
        $parts = [];
        $freeKm = (float) $cfg['free_km'];
        if ($freeKm > 0) {
            $parts[] = 'ฟรี ' . rtrim(rtrim(number_format($freeKm, 2), '0'), '.') . ' กม. แรก';
        }
        if (!empty($cfg['tiers']) && is_array($cfg['tiers'])) {
            $prev = $freeKm;
            foreach ($cfg['tiers'] as $t) {
                $rate = (float) ($t['rate_per_km'] ?? 0);
                $upTo = isset($t['up_to_km']) && $t['up_to_km'] !== null ? (float) $t['up_to_km'] : null;
                $prevLabel = rtrim(rtrim(number_format($prev, 2), '0'), '.');
                $rateLabel = rtrim(rtrim(number_format($rate, 2), '0'), '.');
                if ($upTo !== null) {
                    $upLabel = rtrim(rtrim(number_format($upTo, 2), '0'), '.');
                    $parts[] = "{$prevLabel}–{$upLabel} กม. ฿{$rateLabel}/กม.";
                    $prev = $upTo;
                } else {
                    $parts[] = ">{$prevLabel} กม. ฿{$rateLabel}/กม.";
                }
            }
        } else {
            $rateLabel = rtrim(rtrim(number_format((float) $cfg['rate_per_km'], 2), '0'), '.');
            $parts[] = ($freeKm > 0 ? 'เกิน ' : '') . "กม.ละ ฿{$rateLabel}";
        }
        if ((float) $cfg['base_fee'] > 0) {
            $parts[] = 'เริ่มต้น ฿' . rtrim(rtrim(number_format((float) $cfg['base_fee'], 2), '0'), '.');
        }
        return implode(' • ', $parts);
    }
}
