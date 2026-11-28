<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialConversation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'last_message_at' => 'datetime',
        'unread_count' => 'integer',
        'is_ai_enabled' => 'boolean',
        'metadata' => 'array',
    ];

    public function linkedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'linked_order_id');
    }

    /**
     * Unified source metadata for Web, Social Chat, and External Delivery platforms.
     */
    public static function getChannelMeta(?string $channel): array
    {
        $key = strtolower(trim((string) $channel)) ?: 'web';

        $map = [
            'web' => [
                'key' => 'web',
                'label' => 'เว็บร้านค้า',
                'short' => 'เว็บ',
                'emoji' => '🌐',
                'pill_cls' => 'bg-rose-50 text-rose-700 border-rose-200',
                'badge_cls' => 'bg-[#E50914] text-white',
                'dot_cls' => 'bg-rose-500',
            ],
            'line' => [
                'key' => 'line',
                'label' => 'LINE OA',
                'short' => 'LINE',
                'emoji' => '💬',
                'pill_cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'badge_cls' => 'bg-[#06C755] text-white',
                'dot_cls' => 'bg-[#06C755]',
            ],
            'facebook' => [
                'key' => 'facebook',
                'label' => 'Facebook Page',
                'short' => 'FB',
                'emoji' => '📘',
                'pill_cls' => 'bg-blue-50 text-blue-700 border-blue-200',
                'badge_cls' => 'bg-[#1877F2] text-white',
                'dot_cls' => 'bg-[#1877F2]',
            ],
            'instagram' => [
                'key' => 'instagram',
                'label' => 'Instagram (ไอจี)',
                'short' => 'IG',
                'emoji' => '📸',
                'pill_cls' => 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200',
                'badge_cls' => 'bg-gradient-to-r from-[#F58529] via-[#DD2A7B] to-[#8134AF] text-white',
                'dot_cls' => 'bg-[#DD2A7B]',
            ],
            'tiktok' => [
                'key' => 'tiktok',
                'label' => 'TikTok DM',
                'short' => 'TikTok',
                'emoji' => '🎵',
                'pill_cls' => 'bg-slate-900 text-white border-slate-800',
                'badge_cls' => 'bg-slate-900 text-white',
                'dot_cls' => 'bg-slate-900',
            ],
            'grabfood' => [
                'key' => 'grabfood',
                'label' => 'GrabFood',
                'short' => 'Grab',
                'emoji' => '🟢',
                'pill_cls' => 'bg-emerald-50 text-[#008C3E] border-emerald-300',
                'badge_cls' => 'bg-[#00B14F] text-white',
                'dot_cls' => 'bg-[#00B14F]',
            ],
            'shopeefood' => [
                'key' => 'shopeefood',
                'label' => 'ShopeeFood',
                'short' => 'ShopeeFood',
                'emoji' => '🟠',
                'pill_cls' => 'bg-orange-50 text-[#C93B1E] border-orange-300',
                'badge_cls' => 'bg-[#EE4D2D] text-white',
                'dot_cls' => 'bg-[#EE4D2D]',
            ],
            'lineman' => [
                'key' => 'lineman',
                'label' => 'LINE MAN',
                'short' => 'LINE MAN',
                'emoji' => '🟩',
                'pill_cls' => 'bg-lime-50 text-[#059441] border-lime-300',
                'badge_cls' => 'bg-[#06C755] text-white',
                'dot_cls' => 'bg-[#06C755]',
            ],
        ];

        return $map[$key] ?? [
            'key' => $key,
            'label' => strtoupper($key),
            'short' => strtoupper($key),
            'emoji' => '💬',
            'pill_cls' => 'bg-slate-100 text-slate-700 border-slate-200',
            'badge_cls' => 'bg-slate-700 text-white',
            'dot_cls' => 'bg-slate-500',
        ];
    }
}
