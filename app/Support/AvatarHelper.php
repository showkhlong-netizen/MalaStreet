<?php

namespace App\Support;

use App\Models\CustomerReward;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AvatarHelper
{
    public const MAX_AVATAR_BYTES = 307200; // 300 KB
    public const MAX_SHUFFLES = 2;

    /**
     * Iconic Avatar System is enabled ONLY for TRUST. store first.
     */
    public static function isEnabledForContext(array $ctx): bool
    {
        return !empty($ctx['is_trust']);
    }

    /**
     * Resolve customer membership tier ring & badge label (Bronze / Silver / Gold / Platinum).
     */
    public static function resolveMemberTier(int $totalOrders = 0, int $lifetimePoints = 0): array
    {
        $score = max($totalOrders, $lifetimePoints);
        if ($score >= 10) {
            return [
                'key' => 'platinum',
                'label' => 'Platinum',
                'ring_class' => 'ring-2 ring-amber-300 shadow-[0_0_10px_rgba(251,191,36,0.65)]',
                'badge_class' => 'bg-gradient-to-r from-slate-950 via-slate-800 to-amber-500 text-white border border-amber-300/60',
                'min_score' => 10,
            ];
        }
        if ($score >= 6) {
            return [
                'key' => 'gold',
                'label' => 'Gold',
                'ring_class' => 'ring-2 ring-amber-400 shadow-[0_0_6px_rgba(251,191,36,0.4)]',
                'badge_class' => 'bg-amber-100 text-amber-900 border border-amber-300',
                'min_score' => 6,
            ];
        }
        if ($score >= 3) {
            return [
                'key' => 'silver',
                'label' => 'Silver',
                'ring_class' => 'ring-2 ring-slate-400',
                'badge_class' => 'bg-slate-200 text-slate-800 border border-slate-300',
                'min_score' => 3,
            ];
        }

        return [
            'key' => 'bronze',
            'label' => 'Bronze',
            'ring_class' => 'ring-2 ring-amber-700/60',
            'badge_class' => 'bg-orange-50 text-amber-900 border border-amber-700/30',
            'min_score' => 0,
        ];
    }

    /**
     * Resolve customer points, order count, and tier from tenant DB.
     */
    public static function resolveCustomerStats(?string $phone): array
    {
        $cleanPhone = trim((string) $phone);
        $points = 0;
        $lifetimePoints = 0;
        $totalOrders = 0;

        if ($cleanPhone !== '' && $cleanPhone !== '089-123-4567') {
            $digits = preg_replace('/[^0-9]/', '', $cleanPhone);
            if (Schema::hasTable('customer_rewards')) {
                $reward = CustomerReward::where('customer_phone', $cleanPhone)
                    ->when($digits !== '' && $digits !== $cleanPhone, fn ($q) => $q->orWhere('customer_phone', $digits))
                    ->first();
                if ($reward) {
                    $points = max(0, (int) $reward->points);
                    $lifetimePoints = max(0, (int) $reward->total_stamps);
                }
            }
            if (Schema::hasTable('orders')) {
                $totalOrders = Order::where('order_type', 'online')
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($q) use ($cleanPhone, $digits) {
                        $q->where('customer_phone', $cleanPhone);
                        if ($digits !== '' && $digits !== $cleanPhone) {
                            $q->orWhere('customer_phone', $digits);
                        }
                    })
                    ->count();
            }
        }

        return [
            'points' => $points,
            'lifetime_points' => $lifetimePoints,
            'total_orders' => $totalOrders,
            'tier' => self::resolveMemberTier($totalOrders, $lifetimePoints),
        ];
    }

    /**
     * Lightweight monochrome SVG starter iconic avatars (until admin customizes library).
     */
    public static function defaultStarterAvatars(): array
    {
        $svgData = function (string $bg, string $fg, string $inner): string {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120">'
                . '<rect width="120" height="120" rx="60" fill="' . $bg . '"/>'
                . '<g fill="none" stroke="' . $fg . '" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</g>'
                . '</svg>';
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        };

        return [
            [
                'id' => 'starter_cafe_cup',
                'label' => 'Cafe Cup',
                'category' => 'คาเฟ่',
                'url' => $svgData('#09090B', '#FFFFFF', '<path d="M36 48h40v24a18 18 0 0 1-18 18h-4a18 18 0 0 1-18-18V48z"/><path d="M76 54h6a10 10 0 0 1 0 20h-6"/><path d="M46 30v8M56 26v12M66 30v8"/>'),
                'unlock_type' => 'free',
                'unlock_value' => 0,
                'is_default' => true,
                'is_pinned' => true,
                'is_hidden' => false,
                'is_starter' => true,
            ],
            [
                'id' => 'starter_coffee_bean',
                'label' => 'Coffee Bean',
                'category' => 'คาเฟ่',
                'url' => $svgData('#1E293B', '#FDE68A', '<ellipse cx="60" cy="60" rx="26" ry="34" transform="rotate(-24 60 60)"/><path d="M48 31c10 16 14 40 24 58"/>'),
                'unlock_type' => 'free',
                'unlock_value' => 0,
                'is_default' => false,
                'is_pinned' => false,
                'is_hidden' => false,
                'is_starter' => true,
            ],
            [
                'id' => 'starter_minimal_star',
                'label' => 'Starlight',
                'category' => 'มินิมอล',
                'url' => $svgData('#334155', '#FFFFFF', '<path d="M60 28l9.5 20.5 22 3-16 15.5 4 22-19.5-10.5L40.5 89l4-22-16-15.5 22-3L60 28z" fill="#FFFFFF" stroke="none"/>'),
                'unlock_type' => 'free',
                'unlock_value' => 0,
                'is_default' => false,
                'is_pinned' => false,
                'is_hidden' => false,
                'is_starter' => true,
            ],
            [
                'id' => 'starter_gold_crown',
                'label' => 'Trust VIP',
                'category' => 'VIP',
                'url' => $svgData('#09090B', '#FBBF24', '<path d="M26 78l7-34 27 18 27-18 7 34H26z"/><path d="M26 88h68"/>'),
                'unlock_type' => 'points',
                'unlock_value' => 5,
                'is_default' => false,
                'is_pinned' => false,
                'is_hidden' => false,
                'is_starter' => true,
            ],
        ];
    }

    public static function normalizeAvatar(array $row): array
    {
        $unlockType = in_array($row['unlock_type'] ?? 'free', ['free', 'points', 'orders'], true)
            ? (string) $row['unlock_type']
            : 'free';
        $unlockVal = $unlockType === 'free' ? 0 : max(1, (int) ($row['unlock_value'] ?? 1));

        return [
            'id' => trim((string) ($row['id'] ?? '')) ?: ('av_' . strtolower(Str::random(10))),
            'label' => trim((string) ($row['label'] ?? 'Iconic')) ?: 'Iconic',
            'category' => trim((string) ($row['category'] ?? 'ทั่วไป')) ?: 'ทั่วไป',
            'url' => trim((string) ($row['url'] ?? '')),
            'unlock_type' => $unlockType,
            'unlock_value' => $unlockVal,
            'is_default' => !empty($row['is_default']),
            'is_pinned' => !empty($row['is_pinned']),
            'is_hidden' => !empty($row['is_hidden']),
            'is_starter' => !empty($row['is_starter']),
        ];
    }

    /**
     * Load iconic avatar library & settings from current tenant DB.
     */
    public static function getLibraryConfig(): array
    {
        $rawJson = Setting::get('storefront_iconic_avatars_json', null);
        $hasCustom = $rawJson !== null && trim((string) $rawJson) !== '';

        if ($hasCustom) {
            $decoded = json_decode((string) $rawJson, true);
            $avatars = is_array($decoded)
                ? array_values(array_filter(array_map([self::class, 'normalizeAvatar'], array_filter($decoded, 'is_array')), fn ($a) => $a['url'] !== ''))
                : [];
        } else {
            $avatars = array_map([self::class, 'normalizeAvatar'], self::defaultStarterAvatars());
        }

        // Pinned items first, then default, preserving insertion order
        usort($avatars, function ($a, $b) {
            if ($a['is_pinned'] !== $b['is_pinned']) {
                return $a['is_pinned'] ? -1 : 1;
            }
            if ($a['is_default'] !== $b['is_default']) {
                return $a['is_default'] ? -1 : 1;
            }
            return 0;
        });

        $visible = array_values(array_filter($avatars, fn ($a) => empty($a['is_hidden'])));
        $defaultAvatar = null;
        foreach ($visible as $a) {
            if (!empty($a['is_default'])) {
                $defaultAvatar = $a;
                break;
            }
        }
        if (!$defaultAvatar && count($visible) > 0) {
            $defaultAvatar = $visible[0];
        }

        return [
            'has_custom' => $hasCustom,
            'avatars' => $avatars,
            'visible_avatars' => $visible,
            'default_avatar' => $defaultAvatar,
            'picker_on_first_visit' => Setting::get('avatar_picker_on_first_visit', '1') !== '0',
            'allow_customer_upload' => Setting::get('avatar_allow_customer_upload', '1') !== '0',
            'allow_customer_change' => Setting::get('avatar_allow_customer_change', '1') !== '0',
            'max_shuffles' => self::MAX_SHUFFLES,
            'max_size_kb' => 300,
        ];
    }

    public static function isAvatarUnlocked(array $avatar, int $points, int $totalOrders): bool
    {
        $type = $avatar['unlock_type'] ?? 'free';
        $req = max(0, (int) ($avatar['unlock_value'] ?? 0));
        if ($type === 'points') {
            return $points >= $req;
        }
        if ($type === 'orders') {
            return $totalOrders >= $req;
        }
        return true;
    }

    public static function saveLibraryAvatars(array $avatars): void
    {
        $clean = array_values(array_map([self::class, 'normalizeAvatar'], $avatars));
        Setting::set('storefront_iconic_avatars_json', json_encode($clean, JSON_UNESCAPED_UNICODE), 'storefront');
    }

    /**
     * Moderation log for customer-uploaded custom avatars (latest 60).
     */
    public static function getModerationLog(): array
    {
        $raw = json_decode((string) Setting::get('storefront_avatar_moderation_json', '[]'), true);
        return is_array($raw) ? array_values($raw) : [];
    }

    public static function recordCustomerCustomAvatar(array $entry): void
    {
        $log = self::getModerationLog();
        $ip = (string) ($entry['ip'] ?? '');
        $dk = (string) ($entry['device_key'] ?? '');
        $filtered = array_values(array_filter($log, function ($row) use ($ip, $dk) {
            if ($dk !== '' && ($row['device_key'] ?? '') === $dk) {
                return false;
            }
            if ($ip !== '' && ($row['ip'] ?? '') === $ip && empty($row['device_key'])) {
                return false;
            }
            return true;
        }));
        array_unshift($filtered, [
            'id' => 'mod_' . strtolower(Str::random(10)),
            'ip' => $ip,
            'device_key' => $dk,
            'customer_name' => (string) ($entry['customer_name'] ?? 'ลูกค้า'),
            'customer_phone' => (string) ($entry['customer_phone'] ?? ''),
            'avatar_url' => (string) ($entry['avatar_url'] ?? ''),
            'updated_at' => now('Asia/Bangkok')->toIso8601String(),
        ]);
        $filtered = array_slice($filtered, 0, 60);
        Setting::set('storefront_avatar_moderation_json', json_encode($filtered, JSON_UNESCAPED_UNICODE), 'storefront');
    }

    public static function removeModerationEntry(string $idOrIp, ?string $deviceKey = null): void
    {
        $log = self::getModerationLog();
        $remaining = array_values(array_filter($log, function ($row) use ($idOrIp, $deviceKey) {
            if (($row['id'] ?? '') === $idOrIp) {
                return false;
            }
            if ($deviceKey && ($row['device_key'] ?? '') === $deviceKey) {
                return false;
            }
            if (($row['ip'] ?? '') === $idOrIp && empty($deviceKey)) {
                return false;
            }
            return true;
        }));
        Setting::set('storefront_avatar_moderation_json', json_encode($remaining, JSON_UNESCAPED_UNICODE), 'storefront');
    }

    /**
     * Save/lookup phone-mapped customer avatar cache so reviews & rider chat show it easily.
     */
    public static function bindPhoneAvatar(?string $phone, string $avatarUrl, bool $isCustom = false): void
    {
        $clean = preg_replace('/[^0-9]/', '', trim((string) $phone));
        if ($clean === '') {
            return;
        }
        $key = 'customer_avatar_phone_' . md5($clean);
        Setting::set($key, json_encode([
            'avatar_url' => $avatarUrl,
            'is_custom' => $isCustom,
            'updated_at' => now('Asia/Bangkok')->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE), 'customer_profile');
    }

    public static function getPhoneAvatar(?string $phone): ?string
    {
        $clean = preg_replace('/[^0-9]/', '', trim((string) $phone));
        if ($clean === '') {
            return null;
        }
        $raw = Setting::get('customer_avatar_phone_' . md5($clean), null);
        if (!$raw) {
            return null;
        }
        $decoded = json_decode((string) $raw, true);
        $url = trim((string) ($decoded['avatar_url'] ?? ''));
        return $url !== '' ? $url : null;
    }

    public static function clearPhoneAvatar(?string $phone): void
    {
        $clean = preg_replace('/[^0-9]/', '', trim((string) $phone));
        if ($clean === '') {
            return;
        }
        Setting::set('customer_avatar_phone_' . md5($clean), '', 'customer_profile');
    }

    /**
     * Validate base64 image strictly <= 300 KB and store via UploadedMedia in Cloud DB.
     */
    public static function decodeAndStore300KB(string $base64Input, string $prefix = 'avatar'): array
    {
        $raw = trim($base64Input);
        if ($raw === '') {
            return ['ok' => false, 'message' => 'ไม่พบไฟล์รูปภาพ'];
        }
        $payload = $raw;
        if (preg_match('/^data:image\/[a-zA-Z0-9\+\-\.]+;base64,/', $payload)) {
            $payload = substr($payload, strpos($payload, ',') + 1);
        }
        $decoded = base64_decode($payload, true);
        if ($decoded === false || strlen($decoded) < 20) {
            return ['ok' => false, 'message' => 'ไฟล์รูปภาพไม่ถูกต้อง กรุณาอัปโหลดใหม่'];
        }
        if (strlen($decoded) > self::MAX_AVATAR_BYTES) {
            return ['ok' => false, 'message' => 'รูปภาพต้องมีขนาดไม่เกิน 300 KB (ระบบจะบีบอัดให้อัตโนมัติ)'];
        }
        $url = \App\Models\UploadedMedia::storeBase64('avatars', $raw, $prefix);
        if (!$url) {
            return ['ok' => false, 'message' => 'ไม่สามารถบันทึกรูปภาพได้'];
        }
        return ['ok' => true, 'url' => $url, 'size_kb' => (int) ceil(strlen($decoded) / 1024)];
    }
}
