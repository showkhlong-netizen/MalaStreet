<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'price_per_stick' => 'decimal:2',
        'stock_sticks' => 'integer',
        'is_available' => 'boolean',
        'supports_grill' => 'boolean',
        'supports_soup' => 'boolean',
        'options_json' => 'array',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryDailies(): HasMany
    {
        return $this->hasMany(InventoryDaily::class)->orderByDesc('record_date');
    }

    /**
     * Get display name, automatically synced with RawMaterial if linked.
     */
    public function getDisplayNameAttribute(): string
    {
        return !empty($this->name) ? $this->name : ($this->rawMaterial?->name ?? '');
    }

    /**
     * Get display image URL, automatically synced with RawMaterial from Price Tracker.
     */
    public function getDisplayImageAttribute(): string
    {
        if (!empty($this->image_url) && str_contains($this->image_url, 'assets/trust/')) {
            $path = preg_replace('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '', $this->image_url);
            return str_starts_with($path, 'http') ? $path : asset(ltrim($path, '/'));
        }

        $rawImg = $this->rawMaterial?->image_url;
        if (!empty($rawImg) && !str_contains($rawImg, 'beef-premium.png')) {
            $path = preg_replace('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '', $rawImg);
            return str_starts_with($path, 'http') ? $path : asset(ltrim($path, '/'));
        }

        $itemName = $this->rawMaterial?->name ?: $this->name;
        if (!empty($itemName)) {
            if (str_contains($itemName, 'เนื้อ') || str_contains($itemName, 'โคขุน')) {
                return asset('assets/ingredients/beef-ribeye-sliced.png');
            } elseif (str_contains($itemName, 'สันใน')) {
                return asset('assets/ingredients/beef-ribeye-sliced.png');
            } elseif (str_contains($itemName, 'หมู') || str_contains($itemName, 'สามชั้น') || str_contains($itemName, 'เบาว์ราช')) {
                return asset('assets/ingredients/pork-belly-sliced.png');
            } elseif (str_contains($itemName, 'เอ็นไก่') || str_contains($itemName, 'ไก่ห่อ') || str_contains($itemName, 'ไก่ย่าง') || str_contains($itemName, 'เทอร์โบ') || str_contains($itemName, 'ดลไก่')) {
                return asset('assets/ingredients/chicken-tendon.png');
            } elseif (str_contains($itemName, 'ไส้กรอก') || str_contains($itemName, 'โบโลน่า') || str_contains($itemName, 'ค็อกเทล') || str_contains($itemName, 'ไก่ยอ') || str_contains($itemName, 'แหนม')) {
                return asset('assets/ingredients/sausage-smoked.png');
            } elseif (str_contains($itemName, 'ลูกชิ้น') || str_contains($itemName, 'ปูอัด') || str_contains($itemName, 'ปูไลน์') || str_contains($itemName, 'ทูนิมิ') || str_contains($itemName, 'เกี๊ยว')) {
                return asset('assets/ingredients/fishball-phuket.png');
            } elseif (str_contains($itemName, 'เต้าหู้') || str_contains($itemName, 'ฟองเต้าหู้') || str_contains($itemName, 'ชีส') || str_contains($itemName, 'ไข่')) {
                return asset('assets/ingredients/tofu-fried-roll.png');
            } elseif (str_contains($itemName, 'เห็ด')) {
                return asset('assets/ingredients/mushroom-fresh.png');
            } elseif (str_contains($itemName, 'ผัก')) {
                return asset('assets/ingredients/vegetable-greens.png');
            }
        }

        if (!empty($this->image_url) && !str_contains($this->image_url, 'beef-premium.png')) {
            $path = preg_replace('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '', $this->image_url);
            return str_starts_with($path, 'http') ? $path : asset(ltrim($path, '/'));
        }

        return asset('assets/menu/food-fallback.svg');
    }

    /**
     * Resolve effective Trust Cafe/Bistro option groups for this product.
     */
    public function getResolvedTrustOptionsAttribute(): array
    {
        $custom = self::sanitizeCustomOptions($this->options_json);
        if (!empty($custom)) {
            return $custom;
        }

        return self::defaultTrustOptionsForCategory(
            $this->category?->slug,
            $this->name
        );
    }

    /**
     * Sanitize and normalize product custom option groups array.
     */
    public static function sanitizeCustomOptions(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $groups = [];
        foreach ($raw as $gIdx => $group) {
            if (!is_array($group)) {
                continue;
            }
            $label = trim((string) ($group['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $type = ($group['type'] ?? 'single') === 'multi' ? 'multi' : 'single';
            $required = array_key_exists('required', $group) ? (bool) $group['required'] : ($type === 'single');
            $subtitle = trim((string) ($group['subtitle'] ?? ($type === 'multi' ? 'เลือกได้หลายรายการ' : 'เลือกอย่างใดอย่างหนึ่ง')));
            $rawChoices = is_array($group['choices'] ?? null) ? $group['choices'] : [];
            $choices = [];
            $hasDefault = false;

            foreach ($rawChoices as $cIdx => $choice) {
                $cLabel = is_array($choice)
                    ? trim((string) ($choice['label'] ?? ''))
                    : trim((string) $choice);
                if ($cLabel === '') {
                    continue;
                }
                $isDefault = is_array($choice) && !empty($choice['is_default']);
                if ($type === 'single' && $isDefault && $hasDefault) {
                    $isDefault = false;
                }
                if ($isDefault) {
                    $hasDefault = true;
                }
                $choices[] = [
                    'key' => is_array($choice) && !empty($choice['key'])
                        ? preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) $choice['key'])
                        : 'opt_' . ($gIdx + 1) . '_' . ($cIdx + 1),
                    'label' => $cLabel,
                    'is_default' => $isDefault,
                    'price_delta' => is_array($choice) ? max(0, (float) ($choice['price_delta'] ?? 0)) : 0,
                ];
            }

            if (empty($choices)) {
                continue;
            }
            if ($type === 'single' && $required && !$hasDefault) {
                $choices[0]['is_default'] = true;
            }

            $groups[] = [
                'key' => !empty($group['key'])
                    ? preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) $group['key'])
                    : 'group_' . ($gIdx + 1),
                'label' => $label,
                'subtitle' => $subtitle,
                'required' => $required,
                'type' => $type,
                'choices' => $choices,
            ];
        }

        return $groups;
    }

    /**
     * Coffee / Cafe / Bistro default option presets based on category & product name.
     */
    public static function defaultTrustOptionsForCategory(?string $categorySlug, ?string $productName = null): array
    {
        $slug = strtolower(trim((string) $categorySlug));
        $name = mb_strtolower((string) $productName);

        if ($slug === 'trust-soda' || str_contains($name, 'โซดา') || str_contains($name, 'soda')) {
            return [
                [
                    'key' => 'serve_style',
                    'label' => 'รูปแบบการเสิร์ฟ',
                    'subtitle' => 'เลือกอย่างใดอย่างหนึ่ง',
                    'required' => true,
                    'type' => 'single',
                    'choices' => [
                        ['key' => 'iced_cube', 'label' => 'เย็นใส่น้ำแข็ง', 'is_default' => true, 'price_delta' => 0],
                        ['key' => 'separate_ice', 'label' => 'แยกน้ำแข็ง', 'is_default' => false, 'price_delta' => 0],
                    ],
                ],
                [
                    'key' => 'sweetness',
                    'label' => 'ระดับความหวาน',
                    'subtitle' => 'ปรับความหวานตามสไตล์ร้าน',
                    'required' => true,
                    'type' => 'single',
                    'choices' => [
                        ['key' => 'no_sugar', 'label' => 'ไม่หวาน (0%)', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'less_sweet', 'label' => 'หวานน้อย (50%)', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'normal_sweet', 'label' => 'หวานปกติ (100%)', 'is_default' => true, 'price_delta' => 0],
                    ],
                ],
            ];
        }

        if ($slug === 'trust-dessert-toast' || str_contains($name, 'โทสต์') || str_contains($name, 'ขนม')) {
            return [
                [
                    'key' => 'toast_prep',
                    'label' => 'รูปแบบการเสิร์ฟ',
                    'subtitle' => 'เลือกอย่างใดอย่างหนึ่ง',
                    'required' => true,
                    'type' => 'single',
                    'choices' => [
                        ['key' => 'standard', 'label' => 'สูตรปกติของร้าน', 'is_default' => true, 'price_delta' => 0],
                        ['key' => 'separate_sauce', 'label' => 'แยกซอส / แยกน้ำผึ้ง', 'is_default' => false, 'price_delta' => 0],
                    ],
                ],
                [
                    'key' => 'sweetness',
                    'label' => 'ระดับความหวาน',
                    'subtitle' => 'ปรับซอสหวานได้ตามชอบ',
                    'required' => true,
                    'type' => 'single',
                    'choices' => [
                        ['key' => 'no_sugar', 'label' => 'ไม่ราดหวาน', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'less_sweet', 'label' => 'หวานน้อย', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'normal_sweet', 'label' => 'หวานปกติ', 'is_default' => true, 'price_delta' => 0],
                    ],
                ],
            ];
        }

        if ($slug === 'trust-food' || str_contains($name, 'กะเพรา') || str_contains($name, 'สปาเก็ตตี้')) {
            return [
                [
                    'key' => 'spice_level',
                    'label' => 'ระดับความเผ็ด',
                    'subtitle' => 'เลือกอย่างใดอย่างหนึ่ง',
                    'required' => true,
                    'type' => 'single',
                    'choices' => [
                        ['key' => 'no_chili', 'label' => 'ไม่เผ็ด', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'mild', 'label' => 'เผ็ดน้อย', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'medium', 'label' => 'เผ็ดปกติ', 'is_default' => true, 'price_delta' => 0],
                        ['key' => 'hot', 'label' => 'เผ็ดมาก', 'is_default' => false, 'price_delta' => 0],
                    ],
                ],
                [
                    'key' => 'food_note',
                    'label' => 'ตัวเลือกการเสิร์ฟ',
                    'subtitle' => 'เลือกได้หลายรายการ',
                    'required' => false,
                    'type' => 'multi',
                    'choices' => [
                        ['key' => 'normal_box', 'label' => 'สูตรปกติ', 'is_default' => false, 'price_delta' => 0],
                        ['key' => 'no_garlic', 'label' => 'ไม่ใส่กระเทียม/ผัก', 'is_default' => false, 'price_delta' => 0],
                    ],
                ],
            ];
        }

        // Default Coffee / Non-Coffee / Tea style
        return [
            [
                'key' => 'drink_style',
                'label' => 'รูปแบบเครื่องดื่ม',
                'subtitle' => 'เลือกอย่างใดอย่างหนึ่ง',
                'required' => true,
                'type' => 'single',
                'choices' => [
                    ['key' => 'iced', 'label' => 'เย็น (Iced)', 'is_default' => true, 'price_delta' => 0],
                    ['key' => 'hot', 'label' => 'ร้อน (Hot)', 'is_default' => false, 'price_delta' => 0],
                    ['key' => 'frappe', 'label' => 'ปั่น (Frappe)', 'is_default' => false, 'price_delta' => 0],
                ],
            ],
            [
                'key' => 'sweetness',
                'label' => 'ระดับความหวาน',
                'subtitle' => 'ระดับความหวานแบบกาแฟ/เครื่องดื่ม',
                'required' => true,
                'type' => 'single',
                'choices' => [
                    ['key' => 'no_sugar', 'label' => 'ไม่หวาน (0%)', 'is_default' => false, 'price_delta' => 0],
                    ['key' => 'less_sweet', 'label' => 'หวานน้อย (50%)', 'is_default' => false, 'price_delta' => 0],
                    ['key' => 'normal_sweet', 'label' => 'หวานปกติ (100%)', 'is_default' => true, 'price_delta' => 0],
                    ['key' => 'extra_sweet', 'label' => 'หวานมาก (125%)', 'is_default' => false, 'price_delta' => 0],
                ],
            ],
        ];
    }
}
