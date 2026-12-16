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
            $storeName = $store->name ?: ($isTrust ? 'TRUST.' : 'สาขาหน้าร้าน');
            $shortName = $store->short_name ?: ($isTrust ? 'TRUST.' : $storeName);
            $badge = $store->short_name ?: ($store->code ?: ($isTrust ? 'TRUST CAFE' : 'สาขาออนไลน์'));
            $tagline = $store->tagline ?: ($store->business_type ?: 'Specialty Coffee, Matcha & All-Day Bistro');
            $address = !empty($store->address)
                ? (string) $store->address
                : ($isTrust ? 'TRUST. Coffee & Bistro (เคาน์เตอร์รับออร์เดอร์หน้าร้าน)' : "หน้าร้าน {$shortName}");
            $pickupNote = !empty($store->address)
                ? ((string) $store->address . ' (แสดงหน้าจอนี้แก่พนักงาน)')
                : 'แจ้งหมายเลขคิวที่เคาน์เตอร์รับออร์เดอร์ของร้าน';
            $hours = 'เปิดบริการทุกวัน 07:30 – 20:00 น.';
            $phone = !empty($store->phone) ? (string) $store->phone : '089-999-8888';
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
            $storeName = 'ร้านหม่าล่าสตรีท (Mala Street)';
            $shortName = 'หม่าล่าสตรีท';
            $badge = 'ร้านหลัก';
            $tagline = 'หม่าล่าต้นตำรับ • ปิ้งย่าง • ต้มซุป';
            $address = 'สาขาสุขุมวิท (ระยะทาง 2.3 กม.)';
            $pickupNote = 'ซอยสตรีทฟู้ด หน้าตลาด ล็อค 12 (แสดงหน้าจอนี้แก่พนักงาน)';
            $hours = 'เปิดบริการทุกวัน 16:00 – 02:00 น.';
            $phone = Setting::get('store_phone', '') ?: '089-123-4567';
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
            'pickup_note' => $pickupNote,
            'hours' => $hours,
            'phone' => $phone,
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
     * Validate a storefront coupon or redeemed loyalty voucher code.
     */
    public static function resolveCouponDiscount(?string $rawCode, float $subtotal, float $soupExtraTotal = 0.0): array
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

        if ($code === 'DISC10') {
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

        if ($code === 'DISC20') {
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
}
