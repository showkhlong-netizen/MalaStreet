<?php

namespace App\Http\Controllers;

use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use Illuminate\View\View;

class AdminAccountingKitController extends Controller
{
    public function index(): View
    {
        $activeStore = TenantDatabaseManager::activeStore();
        $isTrust = $activeStore !== null
            && !$activeStore->is_primary
            && (new MyStoreTenantHydrator())->isTrustStoreModel($activeStore);

        if (!$isTrust) {
            abort(403, 'เมนูจัดการบัญชีเปิดใช้งานเฉพาะร้าน Trust เท่านั้น');
        }

        return view('admin.accounting.index', [
            'store' => $activeStore,
        ]);
    }
}
