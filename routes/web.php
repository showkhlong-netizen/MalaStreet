<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\AccessManagementController;
use App\Http\Controllers\AdminAccountingKitController;
use App\Http\Controllers\AdminUsersController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MyStoreController;
use App\Http\Controllers\OmnichannelController;
use App\Http\Controllers\OnlineOrderController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RiderController;
use App\Http\Controllers\SystemSyncController;
use App\Http\Middleware\EnforceDailyEmployeeLanding;
use App\Support\LoginLandingResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Real-Time Sync & Authoritative Thai Time Endpoint
Route::get('/system/sync-state', [SystemSyncController::class, 'syncState'])->name('system.sync_state');
Route::get('/system/audit-logs', [SystemSyncController::class, 'auditLogs'])->name('system.audit_logs')->middleware('auth');

// PWA App Entry (HTTP 200 OK for installability, redirects immediately to login or landing page)
Route::get('/app', function () {
    $target = route('login', [], false);
    if (Auth::check() && !session('is_logged_out', false)) {
        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $target = LoginLandingResolver::resolveLandingUrl($user, $profile);
    }
    return response(
        '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>หม่าล่าสตรีท POS</title><script>window.location.replace(' . json_encode($target) . ');</script></head><body style="background:#020617;color:#fff;font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;">กำลังเปิดแอป...</body></html>',
        200,
        ['Content-Type' => 'text/html; charset=UTF-8']
    );
})->name('pwa.entry');

// Landing redirect: Admin -> Store Overview (admin.dashboard), Employee (1st login of day) -> Employees Face Scan, Employee (later) -> POS
Route::get('/', function () {
    if (Auth::check() && !session('is_logged_out', false)) {
        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        return redirect()->to(LoginLandingResolver::resolveLandingUrl($user, $profile));
    }
    return redirect()->route('login');
});

// Authentication Routes (Login, Logout, User Switcher)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');
Route::post('/switch-user/{userId}', [AuthController::class, 'switchUser'])->name('switch_user')->middleware('auth');
Route::post('/register-request', [AccessControlController::class, 'submitRegistrationRequest'])->name('register.request');

// 1. บริการหน้าร้าน (In-Store POS & Kitchen Display) - ต้องเข้าสู่ระบบ (Requires Auth + RBAC Enforcement)
Route::prefix('pos')->name('pos.')->middleware(['auth', EnforceDailyEmployeeLanding::class, 'access.enforce'])->group(function () {
    Route::get('/', [PosController::class, 'index'])->name('index');
    Route::get('/2', [PosController::class, 'pos2'])->name('pos2');
    Route::post('/toggle-online-mode', [PosController::class, 'toggleOnlineMode'])->name('toggle_online');
    Route::get('/orders/live', [PosController::class, 'liveOrders'])->name('orders.live');
    Route::get('/drafts', [PosController::class, 'getDraftOrders'])->name('drafts.index');
    Route::post('/drafts/{order}/pay', [PosController::class, 'payDraftOrder'])->name('drafts.pay');
    Route::post('/drafts/{order}/approve', [PosController::class, 'approveDraftOrder'])->name('drafts.approve');
    Route::post('/drafts/{order}/assign-table', [PosController::class, 'assignDraftTable'])->name('drafts.assign_table');
    Route::get('/table-state', [PosController::class, 'getTableState'])->name('table_state.get');
    Route::post('/table-state', [PosController::class, 'saveTableState'])->name('table_state.save');
    Route::get('/member-lookup', [PosController::class, 'lookupMember'])->name('member.lookup');
    Route::post('/order', [PosController::class, 'storeOrder'])->name('order.store');
    Route::post('/settings/promptpay-qr', [PosController::class, 'savePromptPayQr'])->name('settings.promptpay_qr');
    Route::post('/settings/promptpay-qr/activate', [PosController::class, 'activatePromptPayQrPreset'])->name('settings.promptpay_qr.activate');
    Route::post('/settings/promptpay-qr/delete', [PosController::class, 'deletePromptPayQrPreset'])->name('settings.promptpay_qr.delete');
    Route::get('/settings/webhook-status', [PaymentWebhookController::class, 'getWebhookStatusJson'])->name('settings.webhook_status');
    Route::post('/settings/gmail-push', [PaymentWebhookController::class, 'saveGmailPushConfig'])->name('settings.gmail_push.save');
    Route::get('/settings/gmail-oauth/start', [PaymentWebhookController::class, 'startGmailOAuth'])->name('settings.gmail_oauth.start');
    Route::post('/settings/gmail-push/watch', [PaymentWebhookController::class, 'renewGmailWatch'])->name('settings.gmail_push.watch');
    Route::post('/settings/gmail-push/disconnect', [PaymentWebhookController::class, 'disconnectGmailPush'])->name('settings.gmail_push.disconnect');
    Route::post('/settings/gmail-push/test', [PaymentWebhookController::class, 'testGmailPush'])->name('settings.gmail_push.test');
    Route::get('/kitchen', [PosController::class, 'kitchen'])->name('kitchen');
    Route::get('/kitchen/history', [PosController::class, 'kitchenHistory'])->name('kitchen.history');
    Route::post('/orders/{order}/status', [PosController::class, 'updateStatus'])->name('order.status');
    Route::post('/orders/{order}/kitchen-step', [PosController::class, 'updateDeliveryKitchenStep'])->name('order.kitchen_step');
    Route::post('/orders/{order}/items', [PosController::class, 'updateOrderItems'])->name('order.update_items');
    Route::post('/orders/{order}/cancel-with-pin', [PosController::class, 'cancelOrderWithPin'])->name('order.cancel_pin');
    Route::post('/orders/{order}/complete-delivery', [PosController::class, 'completeDeliveryOrder'])->name('order.complete_delivery');
    Route::get('/kitchen/chat', [PosController::class, 'kitchenChat'])->name('kitchen.chat');
    Route::post('/kitchen/chat/send', [PosController::class, 'sendAdminChatMessage'])->name('kitchen.chat.send');
    Route::get('/kitchen/chat/messages', [PosController::class, 'getAdminChatMessages'])->name('kitchen.chat.messages');
    Route::post('/kitchen/chat/toggle-ai', [PosController::class, 'toggleChatAiAutoReply'])->name('kitchen.chat.toggle_ai');
    Route::post('/kitchen/chat/save-gemini-key', [PosController::class, 'saveChatGeminiKey'])->name('kitchen.chat.save_gemini_key');

    // 1.1 ศูนย์รวมแชททุกแพลตฟอร์ม (Omnichannel Hub) + นำเข้า Delivery ภายนอก (GrabFood / ShopeeFood / LINE MAN)
    Route::get('/omnichannel-chat', [OmnichannelController::class, 'omnichannelChat'])->name('omnichannel.chat');
    Route::get('/omnichannel-chat/threads', [OmnichannelController::class, 'threadsJson'])->name('omnichannel.threads');
    Route::get('/omnichannel-chat/threads/avatar', [OmnichannelController::class, 'streamThreadAvatar'])->name('omnichannel.threads.avatar');
    Route::get('/omnichannel-chat/messages', [OmnichannelController::class, 'messagesJson'])->name('omnichannel.messages');
    Route::delete('/omnichannel-chat/messages/{message}', [OmnichannelController::class, 'deleteMessage'])->name('omnichannel.messages.delete');
    Route::post('/omnichannel-chat/messages/{message}/inspect-slip', [OmnichannelController::class, 'inspectSlipMessage'])->name('omnichannel.messages.inspect_slip');
    Route::post('/omnichannel-chat/messages/{message}/inspect-file', [OmnichannelController::class, 'inspectFileMessage'])->name('omnichannel.messages.inspect_file');
    Route::get('/omnichannel-chat/messages/{message}/media', [OmnichannelController::class, 'streamMessageMedia'])->name('omnichannel.messages.media');
    Route::post('/omnichannel-chat/send', [OmnichannelController::class, 'sendReply'])->name('omnichannel.send');
    Route::post('/omnichannel-chat/ai-suggest', [OmnichannelController::class, 'aiSuggestReply'])->name('omnichannel.ai_suggest');
    Route::post('/omnichannel-chat/create-order', [OmnichannelController::class, 'createOrderFromChat'])->name('omnichannel.create_order');
    Route::post('/omnichannel-chat/simulate', [OmnichannelController::class, 'simulateInboundMessage'])->name('omnichannel.simulate');
    Route::post('/omnichannel-chat/integrations', [OmnichannelController::class, 'saveIntegrationSettings'])->name('omnichannel.integrations.save');
    Route::post('/omnichannel-chat/integrations/line-token', [OmnichannelController::class, 'issueLineTokenViaCredentials'])->name('omnichannel.integrations.line_token');
    Route::get('/omnichannel-chat/oauth/meta/redirect', [OmnichannelController::class, 'metaOAuthRedirect'])->name('omnichannel.oauth.meta.redirect');
    Route::get('/omnichannel-chat/oauth/meta/callback', [OmnichannelController::class, 'metaOAuthCallback'])->name('omnichannel.oauth.meta.callback');
    Route::post('/omnichannel-chat/oauth/meta/select-page', [OmnichannelController::class, 'metaSelectPage'])->name('omnichannel.oauth.meta.select_page');
    Route::post('/omnichannel-chat/oauth/meta/toggle-page', [OmnichannelController::class, 'metaTogglePage'])->name('omnichannel.oauth.meta.toggle_page');
    Route::post('/omnichannel-chat/oauth/meta/sync-conversations', [OmnichannelController::class, 'syncMetaConversations'])->name('omnichannel.oauth.meta.sync');
    Route::get('/omnichannel-chat/oauth/instagram/redirect', [OmnichannelController::class, 'instagramOAuthRedirect'])->name('omnichannel.oauth.instagram.redirect');
    Route::get('/omnichannel-chat/oauth/instagram/callback', [OmnichannelController::class, 'instagramOAuthCallback'])->name('omnichannel.oauth.instagram.callback');
    Route::post('/omnichannel-chat/oauth/instagram/toggle-account', [OmnichannelController::class, 'instagramToggleAccount'])->name('omnichannel.oauth.instagram.toggle_account');
    Route::get('/omnichannel-chat/oauth/tiktok/redirect', [OmnichannelController::class, 'tiktokOAuthRedirect'])->name('omnichannel.oauth.tiktok.redirect');
    Route::get('/omnichannel-chat/oauth/tiktok/callback', [OmnichannelController::class, 'tiktokOAuthCallback'])->name('omnichannel.oauth.tiktok.callback');
    Route::post('/omnichannel-chat/oauth/disconnect', [OmnichannelController::class, 'disconnectChannelOAuth'])->name('omnichannel.oauth.disconnect');
    Route::post('/external-delivery/parse-ai', [OmnichannelController::class, 'parseExternalDeliveryAi'])->name('external_delivery.parse_ai');
    Route::post('/external-delivery/import', [OmnichannelController::class, 'importExternalDelivery'])->name('external_delivery.import');
    // 3.6 ระบบผู้ใช้งาน & กติกาแต้มสะสมสมาชิก (Users & Loyalty Settings)
    Route::get('/users', [AdminUsersController::class, 'index'])->name('users.index');
    Route::post('/users/loyalty-settings', [AdminUsersController::class, 'saveLoyaltySettings'])->name('users.loyalty_settings');
    Route::post('/users/adjust-points', [AdminUsersController::class, 'adjustPoints'])->name('users.adjust_points');
    Route::get('/users/loyalty', [AdminUsersController::class, 'loyalty'])->name('users.loyalty');
    Route::post('/users/register-member', [AdminUsersController::class, 'registerMember'])->name('users.register_member');

    // 3.7 ระบบจัดการบัญชี (Standalone 4-Tab Kit เฉพาะร้าน Trust)
    Route::get('/accounting', [AdminAccountingKitController::class, 'index'])->name('accounting.index');
    Route::get('/accounting/sync', [AdminAccountingKitController::class, 'sync'])->name('accounting.sync');
    Route::post('/accounting/entries', [AdminAccountingKitController::class, 'saveManualEntries'])->name('accounting.entries.save');
    Route::post('/accounting/cash-state', [AdminAccountingKitController::class, 'saveCashState'])->name('accounting.cash_state.save');
    Route::post('/accounting/categories', [AdminAccountingKitController::class, 'saveCategories'])->name('accounting.categories.save');
});

// Top-level alias for Kitchen Chat & Omnichannel Chat Hub + External Webhooks
Route::post('/webhooks/android-payment', [PaymentWebhookController::class, 'handleAndroidPayment'])->name('webhooks.android_payment');
Route::post('/webhooks/gmail-push', [PaymentWebhookController::class, 'handleGmailPush'])->name('webhooks.gmail_push');
Route::get('/pos/settings/gmail-oauth/callback', [PaymentWebhookController::class, 'handleGmailOAuthCallback'])->name('pos.settings.gmail_oauth.callback')->middleware(['auth']);
Route::post('/webhooks/chat/line', [OmnichannelController::class, 'handleLineWebhook'])->name('webhooks.chat.line');
Route::get('/webhooks/chat/meta', [OmnichannelController::class, 'verifyMetaWebhook'])->name('webhooks.chat.meta.verify');
Route::post('/webhooks/chat/meta', [OmnichannelController::class, 'handleMetaWebhook'])->name('webhooks.chat.meta');
Route::post('/webhooks/chat/tiktok', [OmnichannelController::class, 'handleTiktokWebhook'])->name('webhooks.chat.tiktok');
Route::post('/webhooks/delivery/order', [OmnichannelController::class, 'handleDeliveryWebhook'])->name('webhooks.delivery.order');

// Cloud DB-backed persistent media routes (survive ephemeral container restarts/redeploys)
Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.*')->name('media.show');
Route::get('/assets/ingredients/custom/{filename}', [MediaController::class, 'customIngredient'])->where('filename', '.*');
Route::get('/uploads/{folder}/{filename}', [MediaController::class, 'uploadFallback'])->where(['folder' => 'categories|receipts|slips|hero', 'filename' => '.*']);

Route::get('/kitchen/chat', [PosController::class, 'kitchenChat'])->name('kitchen.chat')->middleware('auth');
Route::post('/kitchen/chat/send', [PosController::class, 'sendAdminChatMessage'])->name('kitchen.chat.send')->middleware('auth');
Route::get('/kitchen/chat/messages', [PosController::class, 'getAdminChatMessages'])->name('kitchen.chat.messages')->middleware('auth');
Route::post('/kitchen/chat/toggle-ai', [PosController::class, 'toggleChatAiAutoReply'])->name('kitchen.chat.toggle_ai')->middleware('auth');
Route::post('/kitchen/chat/save-gemini-key', [PosController::class, 'saveChatGeminiKey'])->name('kitchen.chat.save_gemini_key')->middleware('auth');
Route::get('/omnichannel-chat', [OmnichannelController::class, 'omnichannelChat'])->name('kitchen.omnichannel_chat')->middleware('auth');

// 2. บริการออนไลน์ สั่งออเดอร์ ชำระในแอปทันที สั่งมารับเองหน้าร้าน (Grab Food 100% Style)
Route::prefix('order')->name('online.')->group(function () {
    Route::get('/', [OnlineOrderController::class, 'index'])->name('index');
    Route::get('/hub', [OnlineOrderController::class, 'hub'])->name('hub');
    Route::get('/checkout', [OnlineOrderController::class, 'checkout'])->name('checkout');
    Route::get('/customer-profile', [OnlineOrderController::class, 'getCustomerProfile'])->name('customer_profile.show');
    Route::post('/customer-profile', [OnlineOrderController::class, 'saveCustomerProfile'])->name('customer_profile.save');
    // 2.0 ตรวจสอบคูปอง / คูปองแต้มสะสมแบบเรียลไทม์
    Route::post('/validate-coupon', [OnlineOrderController::class, 'validateCoupon'])->name('validate_coupon');
    Route::post('/submit', [OnlineOrderController::class, 'storeOrder'])->name('submit');
    Route::get('/payment-status/{orderNo}', [PaymentWebhookController::class, 'checkOrderPaymentStatus'])->name('payment_status');
    Route::get('/track/{order_no}', [OnlineOrderController::class, 'track'])->name('track');
    Route::get('/status/{order_no}', [OnlineOrderController::class, 'statusJson'])->name('status');

    // 2.1 หน้าแชทลูกค้า (Shopee-Style Customer Chat Synced with Orders)
    Route::get('/chat', [OnlineOrderController::class, 'chat'])->name('chat');
    Route::get('/chat/messages', [OnlineOrderController::class, 'getChatMessages'])->name('chat.messages');
    Route::post('/chat/send', [OnlineOrderController::class, 'sendChatMessage'])->name('chat.send');
    Route::post('/chat/upload-image', [OnlineOrderController::class, 'uploadChatImage'])->name('chat.upload_image');

    // 2.2 หน้าเช็คแต้มสะสม & รีวิวอาหาร (Loyalty Points: ซื้อ 1 ครั้ง = 1 แต้ม, ครบ 5 ฟรี 1 ไม้, รีวิว = +1 แต้ม)
    Route::get('/rewards', [OnlineOrderController::class, 'rewards'])->name('rewards');
    Route::post('/rewards/lookup', [OnlineOrderController::class, 'lookupRewards'])->name('rewards.lookup');
    Route::post('/rewards/upload-image', [OnlineOrderController::class, 'uploadReviewImage'])->name('rewards.upload_image');
    Route::post('/rewards/review', [OnlineOrderController::class, 'submitReview'])->name('rewards.review');
    Route::post('/rewards/redeem', [OnlineOrderController::class, 'redeemReward'])->name('rewards.redeem');

    // 2.3 ตั้งค่าภาพปกหน้าร้าน (Hero Banner Settings for Mobile)
    Route::post('/hero-banner', [OnlineOrderController::class, 'updateHeroBanner'])->name('hero_banner.update');
    Route::post('/hero-banner/upload', [OnlineOrderController::class, 'uploadHeroBannerImage'])->name('hero_banner.upload');
    Route::delete('/hero-banner/history', [OnlineOrderController::class, 'deleteHeroBannerHistory'])->name('hero_banner.delete_history');

    // 2.4 ตั้งค่ารูปโปรไฟล์/โลโก้ร้าน & แถบโปรโมชั่น (Profile Logo & Promo Banner Settings)
    Route::post('/profile-logo', [OnlineOrderController::class, 'updateProfileLogo'])->name('profile_logo.update');
    Route::post('/profile-logo/upload', [OnlineOrderController::class, 'uploadProfileLogoImage'])->name('profile_logo.upload');
    Route::delete('/profile-logo/history', [OnlineOrderController::class, 'deleteProfileLogoHistory'])->name('profile_logo.delete_history');
    Route::post('/toggle-promo-banner', [OnlineOrderController::class, 'togglePromoBanner'])->name('toggle_promo_banner');
    Route::post('/toggle-loyalty-banner', [OnlineOrderController::class, 'toggleLoyaltyBanner'])->name('toggle_loyalty_banner');
    Route::post('/store-settings', [OnlineOrderController::class, 'saveStoreSettings'])->name('store_settings.save');

    // 2.5 ระบบจัดการโปรโมชั่น & ป๊อปอัปแจ้งเตือน (Baht/Percent, Selected Menus, Poster <= 1 MB)
    Route::get('/promotions', [OnlineOrderController::class, 'listPromotions'])->name('promotions.list');
    Route::post('/promotions', [OnlineOrderController::class, 'savePromotion'])->name('promotions.save');
    Route::delete('/promotions/{id}', [OnlineOrderController::class, 'deletePromotion'])->name('promotions.delete');
    Route::post('/promotions/popup-settings', [OnlineOrderController::class, 'savePromotionPopupSettings'])->name('promotions.popup_settings');

    // 2.6 ระบบภาพไอคอนนิก / อวาตาร์ผู้ใช้งาน (เฉพาะ TRUST., <= 300 KB, Tier Ring, Shuffle 2 ครั้ง)
    Route::get('/avatars/state', [OnlineOrderController::class, 'getAvatarState'])->name('avatars.state');
    Route::post('/avatars/select', [OnlineOrderController::class, 'selectCustomerAvatar'])->name('avatars.select');
    Route::post('/avatars/shuffle', [OnlineOrderController::class, 'shuffleCustomerAvatar'])->name('avatars.shuffle');
    Route::post('/avatars/admin/upload', [OnlineOrderController::class, 'adminUploadAvatar'])->name('avatars.admin.upload');
    Route::post('/avatars/admin/update/{id}', [OnlineOrderController::class, 'adminUpdateAvatar'])->name('avatars.admin.update');
    Route::delete('/avatars/admin/{id}', [OnlineOrderController::class, 'adminDeleteAvatar'])->name('avatars.admin.delete');
    Route::post('/avatars/admin/settings', [OnlineOrderController::class, 'adminSaveAvatarSettings'])->name('avatars.admin.settings');
    Route::post('/avatars/admin/use-as-shop', [OnlineOrderController::class, 'adminUseAvatarAsShopLogo'])->name('avatars.admin.use_as_shop');
    Route::get('/avatars/admin/moderation', [OnlineOrderController::class, 'adminAvatarModeration'])->name('avatars.admin.moderation');
    Route::post('/avatars/admin/reset-customer', [OnlineOrderController::class, 'adminResetCustomerAvatar'])->name('avatars.admin.reset_customer');
});

// 3. ระบบหลังบ้าน (Backend Admin & Financial / Inventory Systems) - ต้องเข้าสู่ระบบ (Requires Auth + RBAC Enforcement)
Route::prefix('admin')->name('admin.')->middleware(['auth', EnforceDailyEmployeeLanding::class, 'access.enforce'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/clear-mock', [DashboardController::class, 'clearMockTestData'])->name('dashboard.clear_mock');
    Route::post('/settings/toggle-online-mode', [DashboardController::class, 'toggleOnlineMode'])->name('settings.toggle_online');

    // 3.1 ระบบสแกนใบเสร็จ & ตรวจจับราคาขึ้นลง แปลงเป็นชิ้นหรือไม้
    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');
    Route::post('/receipts/upload-image', [ReceiptController::class, 'uploadImage'])->name('receipts.upload_image');
    Route::post('/receipts/scan-ocr', [ReceiptController::class, 'scanOcr'])->name('receipts.scan_ocr');
    Route::post('/receipts/save-gemini-key', [ReceiptController::class, 'saveGeminiKey'])->name('receipts.save_gemini_key');
    Route::get('/price-tracker', [ReceiptController::class, 'priceTracker'])->name('receipts.price_tracker');
    Route::redirect('/receipts/price-tracker', '/admin/price-tracker');
    Route::post('/price-tracker/materials', [ReceiptController::class, 'storePriceTrackerMaterial'])->name('receipts.price_tracker.store_material');
    Route::post('/price-tracker/materials/batch-delete', [ReceiptController::class, 'destroyPriceTrackerMaterials'])->name('receipts.price_tracker.batch_delete');
    Route::delete('/price-tracker/materials', [ReceiptController::class, 'destroyPriceTrackerMaterials'])->name('receipts.price_tracker.destroy_materials');
    Route::delete('/price-tracker/materials/{rawMaterial}', [ReceiptController::class, 'destroyPriceTrackerMaterial'])->name('receipts.price_tracker.destroy_material');
    Route::post('/price-tracker/materials/{rawMaterial}', [ReceiptController::class, 'updatePriceTrackerMaterial'])->name('receipts.price_tracker.update_material');
    Route::post('/price-tracker/materials/{rawMaterial}/toggle-approval', [ReceiptController::class, 'toggleMaterialApproval'])->name('receipts.price_tracker.toggle_material_approval');
    Route::post('/price-tracker/materials/{rawMaterial}/toggle-recommended', [ReceiptController::class, 'toggleMaterialRecommended'])->name('receipts.price_tracker.toggle_material_recommended');
    Route::post('/price-tracker/upload-image', [ReceiptController::class, 'uploadMaterialImage'])->name('receipts.price_tracker.upload_image');
    Route::post('/price-tracker/hero-banner', [ReceiptController::class, 'updatePriceTrackerHero'])->name('receipts.price_tracker.update_hero');
    Route::post('/price-tracker/store-menu', [ReceiptController::class, 'storeStoreMenuProduct'])->name('receipts.store_menu.store');
    Route::post('/price-tracker/store-menu/{product}', [ReceiptController::class, 'updateStoreMenuProduct'])->name('receipts.store_menu.update');
    Route::post('/categories', [ReceiptController::class, 'storeCategory'])->name('categories.store');
    Route::post('/categories/{category}/update', [ReceiptController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [ReceiptController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/categories/{category}/delete', [ReceiptController::class, 'destroyCategory'])->name('categories.destroy.post');
    Route::post('/categories/{category}/toggle-approval', [ReceiptController::class, 'toggleCategoryApproval'])->name('categories.toggle_approval');

    // 3.2 ระบบบันทึกฟิกคอส รายรับรายจ่ายทั่วไป
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // 3.3 ระบบสรุปยอดไม้คงเหลือของทุกรายการ ยกมา บวกวันนี้ หักยอดขาย
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::post('/inventory/reconcile', [InventoryController::class, 'reconcile'])->name('inventory.reconcile');

    // 3.4 ระบบจัดการพนักงาน ร้านหม่าล่า (สแกนหน้าเข้างาน & สรุปยอดเงินเดือน)
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees/clock-in', [EmployeeController::class, 'clockIn'])->name('employees.clock_in');
    Route::post('/employees/store-location', [EmployeeController::class, 'updateStoreLocation'])->name('employees.update_location');
    Route::get('/employees/payslip/{month?}', [EmployeeController::class, 'payslip'])->name('employees.payslip');
    Route::get('/employees/sync-data', [EmployeeController::class, 'syncData'])->name('employees.sync_data');

    // 3.5 ระบบการเข้าถึง & สิทธิ์การใช้งาน (Access Control & Permissions)
    Route::get('/access', [AccessControlController::class, 'index'])->name('access.index');
    Route::post('/access/save', [AccessControlController::class, 'save'])->name('access.save');
    Route::post('/access/employee/save', [AccessControlController::class, 'saveEmployeeData'])->name('access.save_employee');
    Route::post('/access/users/store', [AccessControlController::class, 'storeUser'])->name('access.store_user');
    Route::post('/access/users/delete/{id}', [AccessControlController::class, 'deleteUser'])->name('access.delete_user');
    Route::post('/access/users/{id}/toggle-status', [AccessControlController::class, 'toggleStatus'])->name('access.users.toggle_status');
    Route::post('/access/users/clear-test', [AccessControlController::class, 'clearTestUsers'])->name('access.clear_test_users');
    Route::post('/access/settings', [AccessControlController::class, 'updateSettings'])->name('access.update_settings');
    Route::post('/access/register-requests/{id}/approve', [AccessControlController::class, 'approveRegistrationRequest'])->name('access.register_requests.approve');
    Route::post('/access/register-requests/{id}/reject', [AccessControlController::class, 'rejectRegistrationRequest'])->name('access.register_requests.reject');
    // 3.6 ระบบผู้ใช้งาน & กติกาแต้มสะสมสมาชิก (Users & Loyalty Settings)
    Route::get('/users', [AdminUsersController::class, 'index'])->name('users.index');
    Route::post('/users/loyalty-settings', [AdminUsersController::class, 'saveLoyaltySettings'])->name('users.loyalty_settings');
    Route::post('/users/adjust-points', [AdminUsersController::class, 'adjustPoints'])->name('users.adjust_points');
    Route::get('/users/loyalty', [AdminUsersController::class, 'loyalty'])->name('users.loyalty');
    Route::post('/users/register-member', [AdminUsersController::class, 'registerMember'])->name('users.register_member');

    // 3.7 ระบบจัดการบัญชี (Standalone 4-Tab Kit เฉพาะร้าน Trust)
    Route::get('/accounting', [AdminAccountingKitController::class, 'index'])->name('accounting.index');
    Route::get('/accounting/sync', [AdminAccountingKitController::class, 'sync'])->name('accounting.sync');
    Route::post('/accounting/entries', [AdminAccountingKitController::class, 'saveManualEntries'])->name('accounting.entries.save');
    Route::post('/accounting/cash-state', [AdminAccountingKitController::class, 'saveCashState'])->name('accounting.cash_state.save');
    Route::post('/accounting/categories', [AdminAccountingKitController::class, 'saveCategories'])->name('accounting.categories.save');
});

// 3.8 ระบบไรเดอร์เฉพาะร้าน TRUST. (Mobile-First 3 Frames: ส่งออเดอร์/Map, แชทไรเดอร์ Admin-Only, กระเป๋าเงิน COD)
Route::prefix('rider')->name('rider.')->middleware(['auth', EnforceDailyEmployeeLanding::class])->group(function () {
    Route::get('/', [RiderController::class, 'index'])->name('index');
    Route::get('/dispatch', [RiderController::class, 'dispatchFrame'])->name('dispatch');
    Route::get('/chat', [RiderController::class, 'chatFrame'])->name('chat');
    Route::get('/wallet', [RiderController::class, 'walletFrame'])->name('wallet');
    Route::get('/state', [RiderController::class, 'stateJson'])->name('state');
    Route::post('/toggle-online', [RiderController::class, 'toggleOnline'])->name('toggle_online');
    Route::post('/store-pin', [RiderController::class, 'saveStorePin'])->name('store_pin');
    Route::post('/orders/{order}/step', [RiderController::class, 'updateOrderStep'])->name('orders.step');
    Route::post('/orders/{order}/photo', [RiderController::class, 'uploadOrderPhoto'])->name('orders.photo');
    Route::post('/orders/{order}/location', [RiderController::class, 'updateLocation'])->name('orders.location');
    Route::post('/orders/{order}/deliver', [RiderController::class, 'deliverOrder'])->name('orders.deliver');
    Route::post('/orders/{order}/issue', [RiderController::class, 'reportIssue'])->name('orders.issue');
    Route::post('/orders/{order}/cancel', [RiderController::class, 'cancelOrder'])->name('orders.cancel');
    Route::post('/cod/remit', [RiderController::class, 'remitCod'])->name('cod.remit');
    Route::get('/chat/messages', [RiderController::class, 'getChatMessages'])->name('chat.messages');
    Route::post('/chat/send', [RiderController::class, 'sendChatMessage'])->name('chat.send');
});

// Shortcut alias for employees & access - ต้องเข้าสู่ระบบ (Requires Auth)
Route::middleware(['auth'])->group(function () {
    Route::post('/pos/cart-panel-size', [PosController::class, 'saveCartPanelSize'])->name('pos.cart_panel_size');
    Route::get('/attendance-photos/{filename}', [EmployeeController::class, 'showAttendancePhoto'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('attendance.photo');
    Route::get('/uploads/attendance/{filename}', [EmployeeController::class, 'showAttendancePhoto'])
        ->where('filename', '[A-Za-z0-9._-]+');
});

Route::get('/employees', function () {
    return redirect()->route('admin.employees.index');
})->middleware(['auth', EnforceDailyEmployeeLanding::class]);
Route::get('/access', function (\Illuminate\Http\Request $request) {
    return redirect()->route('admin.access.index', $request->query());
})->name('access.index')->middleware(['auth', EnforceDailyEmployeeLanding::class]);

// 4. ระบบจัดการสิทธิ์การเข้าถึงแยกสาขา & ระบบรีเซ็ทข้อมูล (ถังสำรอง 30 วัน)
Route::middleware(['auth', 'access.enforce'])->group(function () {
    Route::get('/access/kit', [AccessManagementController::class, 'index'])->name('access.kit.index');
    Route::get('/access/live-status', [AccessManagementController::class, 'getLiveActiveStatus'])->name('access.live-status');

    // จัดการสิทธิ์พนักงาน & ผูกสาขา
    Route::post('/access/users/{user}/permissions', [AccessManagementController::class, 'savePermissions'])->name('access.permissions.save');
    Route::post('/access/users/{user}/permissions/reset', [AccessManagementController::class, 'resetPermissions'])->name('access.permissions.reset');
    Route::post('/access/users/{user}/permissions/copy', [AccessManagementController::class, 'copyPermissions'])->name('access.permissions.copy');

    // เพิ่ม / แก้ไข / เปิด-ระงับ / ลบพนักงาน
    Route::post('/access/users', [AccessManagementController::class, 'storeUser'])->name('access.users.store');
    Route::put('/access/users/{user}', [AccessManagementController::class, 'updateUser'])->name('access.users.update');
    Route::post('/access/users/{user}/status', [AccessManagementController::class, 'toggleUserStatus'])->name('access.users.status');
    Route::delete('/access/users/{user}', [AccessManagementController::class, 'deleteUser'])->name('access.users.delete');

    // อนุมัติ / ปฏิเสธ คำขอสมัครใช้งานพนักงานใหม่
    Route::post('/access/requests/{accessRequest}/approve', [AccessManagementController::class, 'approveAccessRequest'])->name('access.requests.approve');
    Route::post('/access/requests/{accessRequest}/reject', [AccessManagementController::class, 'rejectAccessRequest'])->name('access.requests.reject');

    // ระบบรีเซ็ทข้อมูล & ถังสำรองฉุกเฉิน 30 วัน (Data Reset Hub)
    Route::get('/access/reset/stats', [AccessManagementController::class, 'getResetStats'])->name('access.reset.stats');
    Route::get('/access/reset/export-customers', [AccessManagementController::class, 'exportCustomersBackupCsv'])->name('access.reset.export-customers');
    Route::post('/access/reset/execute', [AccessManagementController::class, 'executeDataReset'])->name('access.reset.execute');
    Route::post('/access/reset/{snapshot}/restore', [AccessManagementController::class, 'restoreDataResetSnapshot'])->name('access.reset.restore');
    Route::post('/access/reset/restore-all', [AccessManagementController::class, 'restoreAllDataResetSnapshots'])->name('access.reset.restore-all');
    Route::delete('/access/reset/{snapshot}/purge', [AccessManagementController::class, 'purgeDataResetSnapshot'])->name('access.reset.purge');
});

// 5. ระบบ MyStore (เฉพาะ Super Admin เท่านั้น) + หน้า Login และพื้นที่ทำงานแยกอิสระต่อร้าน
Route::middleware(['auth', 'super.admin'])->prefix('mystore')->name('mystore.')->group(function () {
    Route::get('/', [MyStoreController::class, 'index'])->name('index');
    Route::get('/source-preview', [MyStoreController::class, 'sourcePreview'])->name('source_preview');
    Route::post('/stores', [MyStoreController::class, 'store'])->name('stores.store');
    Route::get('/stores/{store}', [MyStoreController::class, 'show'])->name('stores.show');
    Route::put('/stores/{store}', [MyStoreController::class, 'update'])->name('stores.update');
    Route::delete('/stores/{store}', [MyStoreController::class, 'destroy'])->name('stores.destroy');
    Route::post('/stores/{store}/status', [MyStoreController::class, 'toggleStatus'])->name('stores.status');
    Route::post('/stores/{store}/sync-modules', [MyStoreController::class, 'syncModules'])->name('stores.sync_modules');
    Route::post('/stores/{store}/deploy', [MyStoreController::class, 'deploy'])->name('stores.deploy');
    Route::get('/stores/{store}/blueprint', [MyStoreController::class, 'blueprint'])->name('stores.blueprint');
    Route::get('/exit-tenant', [MyStoreController::class, 'exitTenant'])->name('exit_tenant');

    // เฉพาะ Root Super Admin (salaemaemunib@gmail.com) เท่านั้นที่แต่งตั้ง/ถอดถอน Super Admin ได้
    Route::post('/super-admins', [MyStoreController::class, 'updateSuperAdmins'])
        ->middleware('super.admin:root')
        ->name('super_admins.update');
});

// พื้นที่เข้าสู่ระบบและใช้งานของแต่ละร้านที่โคลนแยกอิสระ (/s/{slug}/...)
Route::prefix('s/{slug}')->name('mystore.store.')->group(function () {
    Route::get('/login', [MyStoreController::class, 'showStoreLogin'])->name('login');
    Route::post('/login', [MyStoreController::class, 'submitStoreLogin'])->name('login.submit');
    Route::post('/logout', [MyStoreController::class, 'logoutStore'])->name('logout');
    Route::get('/enter', [MyStoreController::class, 'enterStoreRuntime'])->name('enter');
    Route::get('/order', [MyStoreController::class, 'redirectStoreOnlineOrder'])->name('order');
    Route::get('/workspace', [MyStoreController::class, 'storeWorkspace'])->name('workspace');
});
