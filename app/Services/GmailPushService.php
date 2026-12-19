<?php

namespace App\Services;

use App\Http\Controllers\PaymentWebhookController;
use App\Models\AuditLog;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Real-time Gmail Push -> Google Cloud Pub/Sub -> Laravel Webhook service.
 * Designed for iPhone / iOS (and device-independent) stores without needing MacroDroid polling.
 * Uses pure Laravel HTTP Client (zero external Google SDK dependencies).
 */
class GmailPushService
{
    public const GMAIL_READONLY_SCOPE = 'https://www.googleapis.com/auth/gmail.readonly';
    public const DEFAULT_SENDER_FILTER = 'kasikornbank,kbank,scb,krungthai,bangkokbank,ttb,krungsri,gsb,เงินเข้า,รับโอน,received,credit';

    private const OAUTH_AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const GMAIL_API_BASE = 'https://gmail.googleapis.com/gmail/v1/users/me';

    /**
     * Get/generate the store-scoped webhook verification token for Google Cloud Pub/Sub push URL.
     */
    public static function getWebhookToken(): string
    {
        $token = (string) Setting::get('gmail_push_webhook_secret', '');
        if ($token === '') {
            $token = 'gm_' . Str::random(28);
            Setting::set('gmail_push_webhook_secret', $token, 'payment_gmail');
        }

        return $token;
    }

    /**
     * Build the safe public config payload (never exposes raw client_secret or refresh_token).
     */
    public static function getPublicConfig(?string $storeSlug = null): array
    {
        $slug = trim((string) ($storeSlug ?? ''));
        if ($slug === '') {
            $active = TenantDatabaseManager::activeStore();
            $slug = ($active && !$active->is_primary) ? (string) $active->slug : '';
        }

        $token = self::getWebhookToken();
        $pushUrl = url('/webhooks/gmail-push');
        $redirectUri = url('/pos/settings/gmail-oauth/callback');
        if (str_contains($pushUrl, 'onrender.com') && str_starts_with($pushUrl, 'http://')) {
            $pushUrl = 'https://' . substr($pushUrl, 7);
        }
        if (str_contains($redirectUri, 'onrender.com') && str_starts_with($redirectUri, 'http://')) {
            $redirectUri = 'https://' . substr($redirectUri, 7);
        }

        $query = ['token' => $token];
        if ($slug !== '') {
            $query['store'] = $slug;
        }
        $pushUrl .= '?' . http_build_query($query);

        $clientId = trim((string) Setting::get('gmail_push_client_id', ''));
        $hasClientSecret = self::decryptSetting('gmail_push_client_secret') !== '';
        $hasRefreshToken = self::decryptSetting('gmail_push_refresh_token') !== '';
        $pubsubTopic = trim((string) Setting::get('gmail_push_pubsub_topic', ''));
        $enabled = Setting::get('gmail_push_enabled', '0') === '1';
        $email = trim((string) Setting::get('gmail_push_email', ''));
        $senderFilter = trim((string) Setting::get('gmail_push_sender_filter', self::DEFAULT_SENDER_FILTER));
        if ($senderFilter === '') {
            $senderFilter = self::DEFAULT_SENDER_FILTER;
        }

        $expMs = (int) Setting::get('gmail_push_watch_expiration_ms', 0);
        $expAt = null;
        $needsRenewal = false;
        if ($expMs > 0) {
            $expCarbon = Carbon::createFromTimestampMs($expMs, 'Asia/Bangkok');
            $expAt = $expCarbon->format('d/m/Y H:i');
            $needsRenewal = $expCarbon->lte(Carbon::now('Asia/Bangkok')->addHours(48));
        }

        $status = 'incomplete';
        $statusLabel = 'ยังไม่ตั้งค่า Google Cloud';
        if ($clientId !== '' && $hasClientSecret && $pubsubTopic !== '') {
            if ($hasRefreshToken) {
                $status = $enabled ? 'connected' : 'paused';
                $statusLabel = $enabled
                    ? ($expAt ? "เชื่อมต่อแล้ว • Watch ถึง {$expAt}" : 'เชื่อมต่อแล้ว (รอเริ่ม Watch)')
                    : 'พักการทำงานชั่วคราว';
            } else {
                $status = 'needs_oauth';
                $statusLabel = 'รอเชื่อมต่อบัญชี Gmail';
            }
        }

        return [
            'enabled' => $enabled,
            'status' => $status,
            'status_label' => $statusLabel,
            'email' => $email,
            'client_id' => $clientId,
            'has_client_secret' => $hasClientSecret,
            'has_refresh_token' => $hasRefreshToken,
            'pubsub_topic' => $pubsubTopic,
            'sender_filter' => $senderFilter,
            'push_webhook_url' => $pushUrl,
            'oauth_redirect_uri' => $redirectUri,
            'webhook_token' => $token,
            'store_slug' => $slug,
            'last_history_id' => (string) Setting::get('gmail_push_last_history_id', ''),
            'watch_expiration_ms' => $expMs,
            'watch_expires_at' => $expAt,
            'watch_needs_renewal' => $needsRenewal,
            'watch_renewed_at' => (string) Setting::get('gmail_push_watch_renewed_at', ''),
            'last_push_at' => (string) Setting::get('gmail_push_last_push_at', ''),
            'last_email_subject' => (string) Setting::get('gmail_push_last_email_subject', ''),
            'last_result' => (string) Setting::get('gmail_push_last_result', ''),
        ];
    }

    /**
     * Save Google Cloud OAuth & Pub/Sub settings (keeps existing encrypted secrets if left blank).
     */
    public function saveConfig(array $input): array
    {
        if (array_key_exists('enabled', $input)) {
            Setting::set('gmail_push_enabled', $input['enabled'] ? '1' : '0', 'payment_gmail');
        }
        if (array_key_exists('client_id', $input)) {
            Setting::set('gmail_push_client_id', trim((string) ($input['client_id'] ?? '')), 'payment_gmail');
        }
        if (!empty($input['client_secret'])) {
            self::encryptAndSaveSetting('gmail_push_client_secret', trim((string) $input['client_secret']));
            Cache::forget($this->accessTokenCacheKey());
        }
        if (!empty($input['refresh_token'])) {
            self::encryptAndSaveSetting('gmail_push_refresh_token', trim((string) $input['refresh_token']));
            Cache::forget($this->accessTokenCacheKey());
        }
        if (array_key_exists('pubsub_topic', $input)) {
            Setting::set('gmail_push_pubsub_topic', trim((string) ($input['pubsub_topic'] ?? '')), 'payment_gmail');
        }
        if (array_key_exists('sender_filter', $input)) {
            $filter = trim((string) ($input['sender_filter'] ?? ''));
            Setting::set('gmail_push_sender_filter', $filter !== '' ? $filter : self::DEFAULT_SENDER_FILTER, 'payment_gmail');
        }

        // Ensure token always exists
        self::getWebhookToken();

        return self::getPublicConfig();
    }

    /**
     * Build signed OAuth state carrying store context safely across Google redirect.
     */
    public static function buildSignedOAuthState(string $storeSlug = ''): string
    {
        $payload = base64_encode(json_encode([
            'store' => trim($storeSlug),
            'nonce' => Str::random(16),
            'ts' => time(),
        ], JSON_UNESCAPED_UNICODE));
        $sig = hash_hmac('sha256', $payload, (string) config('app.key'));

        return rtrim(strtr($payload, '+/', '-_'), '=') . '.' . $sig;
    }

    /**
     * Verify signed OAuth state and return payload or null.
     */
    public static function verifySignedOAuthState(string $state): ?array
    {
        if (!str_contains($state, '.')) {
            return null;
        }
        [$b64, $sig] = explode('.', $state, 2);
        $padded = strtr($b64, '-_', '+/');
        $mod = strlen($padded) % 4;
        if ($mod > 0) {
            $padded .= str_repeat('=', 4 - $mod);
        }
        $expected = hash_hmac('sha256', $padded, (string) config('app.key'));
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $decoded = json_decode((string) base64_decode($padded, true), true);
        if (!is_array($decoded)) {
            return null;
        }
        // Expire state after 30 minutes
        if ((int) ($decoded['ts'] ?? 0) < (time() - 1800)) {
            return null;
        }

        return $decoded;
    }

    /**
     * Generate Google OAuth2 authorization URL with offline refresh token consent.
     */
    public function buildOAuthAuthorizationUrl(string $storeSlug = ''): string
    {
        $cfg = self::getPublicConfig($storeSlug);
        if ($cfg['client_id'] === '' || !$cfg['has_client_secret']) {
            throw new \RuntimeException('กรุณากรอก Google Cloud Client ID และ Client Secret แล้วบันทึกก่อนเชื่อมต่อ Gmail');
        }

        $state = self::buildSignedOAuthState($cfg['store_slug']);
        $params = [
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['oauth_redirect_uri'],
            'response_type' => 'code',
            'scope' => self::GMAIL_READONLY_SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ];

        return self::OAUTH_AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Exchange Google authorization code for access + refresh token, fetch Gmail email, and start watch.
     */
    public function exchangeAuthCodeForTokens(string $code): array
    {
        $clientId = trim((string) Setting::get('gmail_push_client_id', ''));
        $clientSecret = self::decryptSetting('gmail_push_client_secret');
        $redirectUri = self::getPublicConfig()['oauth_redirect_uri'];

        if ($clientId === '' || $clientSecret === '') {
            throw new \RuntimeException('ไม่พบ Client ID หรือ Client Secret ของ Google Cloud');
        }

        $resp = Http::asForm()->timeout(15)->post(self::OAUTH_TOKEN_URL, [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (!$resp->successful()) {
            $err = $resp->json('error_description') ?: $resp->json('error') ?: $resp->body();
            throw new \RuntimeException('แลก Token จาก Google ไม่สำเร็จ: ' . Str::limit((string) $err, 180));
        }

        $data = $resp->json() ?: [];
        $refreshToken = trim((string) ($data['refresh_token'] ?? ''));
        $accessToken = trim((string) ($data['access_token'] ?? ''));

        if ($refreshToken !== '') {
            self::encryptAndSaveSetting('gmail_push_refresh_token', $refreshToken);
        } elseif (self::decryptSetting('gmail_push_refresh_token') === '') {
            throw new \RuntimeException('Google ไม่ได้ส่ง Refresh Token กลับมา กรุณากดเชื่อมต่อใหม่อีกครั้ง (ต้องอนุญาตสิทธิ์เต็ม)');
        }

        if ($accessToken !== '') {
            Cache::put($this->accessTokenCacheKey(), $accessToken, now()->addMinutes(50));
        }

        Setting::set('gmail_push_enabled', '1', 'payment_gmail');

        // Fetch Gmail address via users/me/profile
        $email = '';
        if ($accessToken !== '') {
            $profileResp = Http::withToken($accessToken)->timeout(10)->get(self::GMAIL_API_BASE . '/profile');
            if ($profileResp->successful()) {
                $email = trim((string) $profileResp->json('emailAddress', ''));
                if ($email !== '') {
                    Setting::set('gmail_push_email', $email, 'payment_gmail');
                }
                $profileHistoryId = (string) $profileResp->json('historyId', '');
                if ($profileHistoryId !== '') {
                    Setting::set('gmail_push_last_history_id', $profileHistoryId, 'payment_gmail');
                }
            }
        }

        // Immediately register Pub/Sub watch if topic is configured
        $watchResult = null;
        $topic = trim((string) Setting::get('gmail_push_pubsub_topic', ''));
        if ($topic !== '') {
            try {
                $watchResult = $this->registerWatch();
            } catch (\Throwable $e) {
                Setting::set('gmail_push_last_result', 'เชื่อมต่อ Gmail แล้ว แต่เริ่ม Watch ไม่สำเร็จ: ' . Str::limit($e->getMessage(), 140), 'payment_gmail');
            }
        } else {
            Setting::set('gmail_push_last_result', 'เชื่อมต่อ Gmail สำเร็จแล้ว กรุณากรอก Pub/Sub Topic แล้วกด "ต่ออายุ Watch"', 'payment_gmail');
        }

        AuditLog::record('payment', 'gmail_oauth', 'เชื่อมต่อบัญชี Gmail Push สำเร็จ: ' . ($email ?: 'Gmail'), 'ตั้งค่าระบบตรวจยอดโอนอัตโนมัติ', [
            'email' => $email,
            'watch_registered' => $watchResult !== null,
        ]);

        return [
            'email' => $email,
            'watch' => $watchResult,
            'config' => self::getPublicConfig(),
        ];
    }

    /**
     * Fetch a fresh OAuth2 access token using the stored encrypted Refresh Token.
     */
    public function fetchAccessToken(bool $forceRefresh = false): string
    {
        $cacheKey = $this->accessTokenCacheKey();
        if (!$forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $clientId = trim((string) Setting::get('gmail_push_client_id', ''));
        $clientSecret = self::decryptSetting('gmail_push_client_secret');
        $refreshToken = self::decryptSetting('gmail_push_refresh_token');

        if ($clientId === '' || $clientSecret === '' || $refreshToken === '') {
            throw new \RuntimeException('ยังไม่ได้ตั้งค่า OAuth หรือยังไม่ได้เชื่อมต่อ Gmail');
        }

        $resp = Http::asForm()->timeout(15)->post(self::OAUTH_TOKEN_URL, [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if (!$resp->successful()) {
            $err = $resp->json('error_description') ?: $resp->json('error') ?: $resp->body();
            throw new \RuntimeException('ต่ออายุ Access Token ไม่สำเร็จ: ' . Str::limit((string) $err, 180));
        }

        $accessToken = trim((string) $resp->json('access_token', ''));
        if ($accessToken === '') {
            throw new \RuntimeException('Google ไม่ส่ง access_token กลับมา');
        }

        Cache::put($cacheKey, $accessToken, now()->addMinutes(50));

        return $accessToken;
    }

    /**
     * Register or renew Gmail users.watch pointing at the store's Google Cloud Pub/Sub Topic.
     * Gmail push watches expire after 7 days; call renewWatchIfExpiring() daily to keep alive forever.
     */
    public function registerWatch(): array
    {
        $topic = trim((string) Setting::get('gmail_push_pubsub_topic', ''));
        if ($topic === '') {
            throw new \RuntimeException('กรุณากรอก Google Cloud Pub/Sub Topic Name ก่อนเริ่ม Watch');
        }

        $accessToken = $this->fetchAccessToken();
        $resp = Http::withToken($accessToken)
            ->timeout(15)
            ->post(self::GMAIL_API_BASE . '/watch', [
                'topicName' => $topic,
                'labelIds' => ['INBOX'],
                'labelFilterBehavior' => 'INCLUDE',
            ]);

        if ($resp->status() === 401) {
            $accessToken = $this->fetchAccessToken(true);
            $resp = Http::withToken($accessToken)
                ->timeout(15)
                ->post(self::GMAIL_API_BASE . '/watch', [
                    'topicName' => $topic,
                    'labelIds' => ['INBOX'],
                    'labelFilterBehavior' => 'INCLUDE',
                ]);
        }

        if (!$resp->successful()) {
            $err = $resp->json('error.message') ?: $resp->body();
            throw new \RuntimeException('ลงทะเบียน Gmail Watch ไม่สำเร็จ: ' . Str::limit((string) $err, 180));
        }

        $historyId = (string) $resp->json('historyId', '');
        $expirationMs = (int) $resp->json('expiration', 0);
        $nowStr = Carbon::now('Asia/Bangkok')->format('d/m/Y H:i');

        if ($historyId !== '') {
            Setting::set('gmail_push_last_history_id', $historyId, 'payment_gmail');
        }
        if ($expirationMs > 0) {
            Setting::set('gmail_push_watch_expiration_ms', (string) $expirationMs, 'payment_gmail');
        }
        Setting::set('gmail_push_watch_renewed_at', $nowStr, 'payment_gmail');

        $expLabel = $expirationMs > 0
            ? Carbon::createFromTimestampMs($expirationMs, 'Asia/Bangkok')->format('d/m/Y H:i')
            : '-';
        Setting::set('gmail_push_last_result', "เริ่ม/ต่ออายุ Gmail Watch สำเร็จ (หมดอายุ {$expLabel})", 'payment_gmail');

        return [
            'history_id' => $historyId,
            'expiration_ms' => $expirationMs,
            'expires_at' => $expLabel,
            'renewed_at' => $nowStr,
        ];
    }

    /**
     * Auto-renew users.watch when missing or expiring within $withinHours (default 48h).
     */
    public function renewWatchIfExpiring(int $withinHours = 48, bool $force = false): array
    {
        $enabled = Setting::get('gmail_push_enabled', '0') === '1';
        $topic = trim((string) Setting::get('gmail_push_pubsub_topic', ''));
        $hasToken = self::decryptSetting('gmail_push_refresh_token') !== '';

        if (!$enabled || $topic === '' || !$hasToken) {
            return ['skipped' => true, 'reason' => 'not_configured_or_disabled'];
        }

        $expMs = (int) Setting::get('gmail_push_watch_expiration_ms', 0);
        $needsRenew = $force
            || $expMs <= 0
            || Carbon::createFromTimestampMs($expMs, 'Asia/Bangkok')->lte(Carbon::now('Asia/Bangkok')->addHours($withinHours));

        if (!$needsRenew) {
            return [
                'skipped' => true,
                'reason' => 'still_valid',
                'expires_at' => Carbon::createFromTimestampMs($expMs, 'Asia/Bangkok')->format('d/m/Y H:i'),
            ];
        }

        $result = $this->registerWatch();

        return array_merge(['skipped' => false, 'renewed' => true], $result);
    }

    /**
     * Process incoming Google Cloud Pub/Sub push notification envelope from Gmail.
     */
    public function handlePushNotification(array $envelope, PaymentWebhookController $matcher): array
    {
        $nowStr = Carbon::now('Asia/Bangkok')->format('d/m/Y H:i:s');
        Setting::set('gmail_push_last_push_at', $nowStr, 'payment_gmail');

        if (Setting::get('gmail_push_enabled', '0') !== '1') {
            return ['success' => true, 'ignored' => true, 'reason' => 'disabled'];
        }

        $rawData = (string) ($envelope['message']['data'] ?? '');
        if ($rawData === '') {
            return ['success' => true, 'ignored' => true, 'reason' => 'empty_pubsub_data'];
        }

        $decodedJson = base64_decode($rawData, true);
        $notification = is_string($decodedJson) ? json_decode($decodedJson, true) : null;
        if (!is_array($notification)) {
            return ['success' => true, 'ignored' => true, 'reason' => 'invalid_pubsub_payload'];
        }

        $pushHistoryId = (string) ($notification['historyId'] ?? '');
        $storedHistoryId = (string) Setting::get('gmail_push_last_history_id', '');
        $pushEmail = trim((string) ($notification['emailAddress'] ?? ''));

        $accessToken = $this->fetchAccessToken();
        $messageIds = $this->fetchNewMessageIds($accessToken, $storedHistoryId, $pushHistoryId);

        if ($pushHistoryId !== '' && ctype_digit($pushHistoryId)) {
            if ($storedHistoryId === '' || !ctype_digit($storedHistoryId) || (float) $pushHistoryId > (float) $storedHistoryId) {
                Setting::set('gmail_push_last_history_id', $pushHistoryId, 'payment_gmail');
            }
        }

        $processedIds = $this->getProcessedMessageIds();
        $matchedOrders = [];
        $checkedCount = 0;

        foreach ($messageIds as $msgId) {
            if ($msgId === '' || in_array($msgId, $processedIds, true)) {
                continue;
            }

            $msgResp = Http::withToken($accessToken)
                ->timeout(12)
                ->get(self::GMAIL_API_BASE . '/messages/' . urlencode($msgId), ['format' => 'full']);

            if (!$msgResp->successful()) {
                continue;
            }

            $msgData = $msgResp->json() ?: [];
            $parsed = self::extractEmailParts($msgData);
            $processedIds[] = $msgId;

            if (!$this->matchesBankFilter($parsed['from'], $parsed['subject'], $parsed['body'])) {
                continue;
            }

            $checkedCount++;
            Setting::set('gmail_push_last_email_subject', Str::limit($parsed['subject'] ?: $parsed['from'], 180), 'payment_gmail');

            $combinedText = trim($parsed['subject'] . ' ' . $parsed['body']);
            $result = $matcher->processPaymentNotification($combinedText, null, 'gmail_push', [
                'gmail_message_id' => $msgId,
                'gmail_from' => $parsed['from'],
                'gmail_subject' => $parsed['subject'],
                'gmail_email' => $pushEmail,
            ]);

            Setting::set('gmail_push_last_result', (string) ($result['message'] ?? ''), 'payment_gmail');

            if (!empty($result['matched'])) {
                $matchedOrders[] = $result;
            }
        }

        // Keep last 100 processed IDs (ring buffer to prevent duplicates on Pub/Sub redelivery)
        $processedIds = array_values(array_slice(array_unique($processedIds), -100));
        Setting::set('gmail_push_processed_ids_json', json_encode($processedIds, JSON_UNESCAPED_UNICODE), 'payment_gmail');

        // Self-heal: opportunistically renew watch if expiring within 24h (great for hosts without cron)
        try {
            $this->renewWatchIfExpiring(24, false);
        } catch (\Throwable $e) {
            // Do not fail webhook acknowledgement on renewal attempt
        }

        return [
            'success' => true,
            'history_id' => $pushHistoryId,
            'new_messages_found' => count($messageIds),
            'bank_emails_checked' => $checkedCount,
            'matched_count' => count($matchedOrders),
            'matched_orders' => $matchedOrders,
        ];
    }

    /**
     * Disconnect Gmail account & clear watch metadata cleanly.
     */
    public function disconnect(): void
    {
        Setting::set('gmail_push_enabled', '0', 'payment_gmail');
        Setting::set('gmail_push_refresh_token', '', 'payment_gmail');
        Setting::set('gmail_push_email', '', 'payment_gmail');
        Setting::set('gmail_push_last_history_id', '', 'payment_gmail');
        Setting::set('gmail_push_watch_expiration_ms', '0', 'payment_gmail');
        Setting::set('gmail_push_watch_renewed_at', '', 'payment_gmail');
        Setting::set('gmail_push_last_result', 'ยกเลิกการเชื่อมต่อ Gmail แล้ว', 'payment_gmail');
        Setting::set('gmail_push_processed_ids_json', '[]', 'payment_gmail');
        Cache::forget($this->accessTokenCacheKey());
    }

    /**
     * Fetch new inbox message IDs added since $storedHistoryId (falls back safely to recent inbox list).
     */
    private function fetchNewMessageIds(string $accessToken, string $storedHistoryId, string $pushHistoryId): array
    {
        $ids = [];
        if ($storedHistoryId !== '' && ctype_digit($storedHistoryId)) {
            $resp = Http::withToken($accessToken)
                ->timeout(12)
                ->get(self::GMAIL_API_BASE . '/history', [
                    'startHistoryId' => $storedHistoryId,
                    'historyTypes' => 'messageAdded',
                    'labelId' => 'INBOX',
                ]);

            if ($resp->successful()) {
                $historyRows = $resp->json('history', []);
                foreach ($historyRows as $row) {
                    foreach ($row['messagesAdded'] ?? [] as $added) {
                        $mid = (string) ($added['message']['id'] ?? '');
                        if ($mid !== '') {
                            $ids[] = $mid;
                        }
                    }
                }
                return array_values(array_unique($ids));
            }
            // On 404 (historyId expired), fall through to latest inbox list
        }

        $listResp = Http::withToken($accessToken)
            ->timeout(12)
            ->get(self::GMAIL_API_BASE . '/messages', [
                'labelIds' => 'INBOX',
                'maxResults' => 5,
            ]);

        if ($listResp->successful()) {
            foreach ($listResp->json('messages', []) as $m) {
                $mid = (string) ($m['id'] ?? '');
                if ($mid !== '') {
                    $ids[] = $mid;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Check whether an email matches the configured bank sender/keyword filter.
     */
    public function matchesBankFilter(string $from, string $subject, string $body): bool
    {
        $rawFilter = trim((string) Setting::get('gmail_push_sender_filter', self::DEFAULT_SENDER_FILTER));
        if ($rawFilter === '') {
            return true;
        }
        $keywords = array_filter(array_map(fn ($s) => mb_strtolower(trim($s), 'UTF-8'), explode(',', $rawFilter)));
        if (empty($keywords)) {
            return true;
        }
        $haystack = mb_strtolower("{$from} {$subject} {$body}", 'UTF-8');
        foreach ($keywords as $kw) {
            if ($kw !== '' && str_contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract From, Subject, and decoded plain-text body from a Gmail API message payload.
     */
    public static function extractEmailParts(array $msgData): array
    {
        $payload = is_array($msgData['payload'] ?? null) ? $msgData['payload'] : [];
        $headers = is_array($payload['headers'] ?? null) ? $payload['headers'] : [];
        $from = '';
        $subject = '';
        foreach ($headers as $h) {
            $name = strtolower((string) ($h['name'] ?? ''));
            if ($name === 'from') {
                $from = (string) ($h['value'] ?? '');
            } elseif ($name === 'subject') {
                $subject = (string) ($h['value'] ?? '');
            }
        }

        $body = self::extractTextFromPayloadPart($payload);
        if ($body === '' && !empty($msgData['snippet'])) {
            $body = html_entity_decode((string) $msgData['snippet'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $body = trim((string) preg_replace('/\s+/u', ' ', $body));

        return [
            'from' => $from,
            'subject' => $subject,
            'body' => Str::limit($body, 2000, ''),
        ];
    }

    private static function extractTextFromPayloadPart(array $part): string
    {
        $mime = strtolower((string) ($part['mimeType'] ?? ''));
        $bodyData = (string) ($part['body']['data'] ?? '');

        if ($mime === 'text/plain' && $bodyData !== '') {
            return self::decodeBase64Url($bodyData);
        }

        if (!empty($part['parts']) && is_array($part['parts'])) {
            // Prefer text/plain first
            foreach ($part['parts'] as $sub) {
                if (is_array($sub) && strtolower((string) ($sub['mimeType'] ?? '')) === 'text/plain') {
                    $txt = self::extractTextFromPayloadPart($sub);
                    if (trim($txt) !== '') {
                        return $txt;
                    }
                }
            }
            // Recurse into multipart containers / text/html fallback
            foreach ($part['parts'] as $sub) {
                if (is_array($sub)) {
                    $txt = self::extractTextFromPayloadPart($sub);
                    if (trim($txt) !== '') {
                        return $txt;
                    }
                }
            }
        }

        if ($mime === 'text/html' && $bodyData !== '') {
            $html = self::decodeBase64Url($bodyData);
            return strip_tags(preg_replace('/<(br|\/p|\/div|\/tr|\/li)[^>]*>/i', ' ', $html));
        }

        if ($bodyData !== '' && str_starts_with($mime, 'text/')) {
            return strip_tags(self::decodeBase64Url($bodyData));
        }

        return '';
    }

    private static function decodeBase64Url(string $data): string
    {
        $norm = strtr($data, '-_', '+/');
        $mod = strlen($norm) % 4;
        if ($mod > 0) {
            $norm .= str_repeat('=', 4 - $mod);
        }
        $decoded = base64_decode($norm, true);

        return is_string($decoded) ? $decoded : '';
    }

    private function getProcessedMessageIds(): array
    {
        $raw = json_decode((string) Setting::get('gmail_push_processed_ids_json', '[]'), true);

        return is_array($raw) ? array_values(array_map('strval', $raw)) : [];
    }

    private function accessTokenCacheKey(): string
    {
        $active = TenantDatabaseManager::activeStore();
        $scope = ($active && !$active->is_primary) ? ('store_' . $active->id) : 'primary';

        return 'gmail_push_access_token_' . $scope;
    }

    private static function encryptAndSaveSetting(string $key, string $plainValue): void
    {
        if ($plainValue === '') {
            Setting::set($key, '', 'payment_gmail');
            return;
        }
        Setting::set($key, 'enc:' . Crypt::encryptString($plainValue), 'payment_gmail');
    }

    private static function decryptSetting(string $key): string
    {
        $raw = (string) Setting::get($key, '');
        if ($raw === '') {
            return '';
        }
        if (str_starts_with($raw, 'enc:')) {
            try {
                return Crypt::decryptString(substr($raw, 4));
            } catch (\Throwable $e) {
                return '';
            }
        }

        return $raw;
    }
}
