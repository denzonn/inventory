<?php

use App\Enums\MovementType;
use App\Models\Approval;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\ApprovalNotification;
use App\Services\DocumentNumberService;
use App\Services\PurchaseOrderService;
use App\Services\StockService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

function settingsPayload(array $overrides = []): array
{
    return array_merge([
        'tab' => 'persediaan',
        'company_name' => 'PT Inventra Sejahtera',
        'company_address' => 'Jl. Sudirman 1, Jakarta',
        'company_npwp' => '01.234.567.8-901.000',
        'document_reset' => 'monthly',
        'issue_method' => 'fefo',
        'expiry_alert_days' => 30,
        'default_allow_negative_stock' => 0,
        'tax_rate' => '11',
        'notify_approval_email' => 1,
    ], $overrides);
}

it('saves settings with logo, logs the change and only for pengaturan.update', function () {
    Storage::fake('public');
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->get('/settings')->assertOk()->assertSee('Metode Pengeluaran Default')->assertSee('PO/{CABANG}/{YYYY}/{MM}/{NNNN}');

    $this->put('/settings', settingsPayload(['tab' => 'perusahaan', 'tax_rate' => '12,5', 'expiry_alert_days' => 14, 'company_logo' => UploadedFile::fake()->image('logo.png')]))
        ->assertRedirect('/settings')->assertSessionHas('tab', 'perusahaan');

    expect(setting('company_name'))->toBe('PT Inventra Sejahtera')
        ->and(setting('tax_rate'))->toBe('12.5')
        ->and((int) setting('expiry_alert_days'))->toBe(14);
    Storage::disk('public')->assertExists(setting('company_logo'));

    $log = Activity::where('log_name', 'settings')->latest('id')->first();
    expect($log->event)->toBe('updated')
        ->and($log->causer_id)->toBe($admin->id)
        ->and($log->properties['attributes']['tax_rate'])->toBe('12.5')
        ->and($log->properties['device'])->toBe('web')
        ->and($log->properties['ip'])->toBe('127.0.0.1');

    $this->put('/settings', settingsPayload(['tax_rate' => 'abc']))->assertSessionHasErrors('tax_rate');
    $this->actingAs(userWithRole('manager-cabang'))->get('/settings')->assertForbidden();
    $this->put('/settings', settingsPayload())->assertForbidden();
});

it('applies the tax rate to new orders and the PO PDF uses the company identity', function () {
    Setting::put(['tax_rate' => '10', 'company_name' => 'PT Kop Surat', 'company_npwp' => '99.999']);

    expect(PurchaseOrderService::totals([['qty' => 2, 'price' => 50000]], true))->toMatchArray(['tax' => '10000.00', 'total' => '110000.00']);
    $this->actingAs(userWithRole('super-admin'))->get('/purchase-orders/create')->assertSee('data-tax-rate="10"', false);
    $html = view('partials.pdf-company')->render();
    expect($html)->toContain('NPWP: 99.999');
});

it('allocates stock out by FEFO or FIFO from settings', function () {
    $warehouse = Warehouse::factory()->create();
    $product = Product::factory()->create(['track_batch' => true]);
    $stock = app(StockService::class);
    $stock->receive($warehouse->id, $product, 10, MovementType::Opening, batchNo: 'OLD-LATE', expiredAt: today()->addDays(300)->toDateString());
    $stock->receive($warehouse->id, $product, 10, MovementType::Opening, batchNo: 'NEW-SOON', expiredAt: today()->addDays(20)->toDateString());

    expect($stock->issue($warehouse->id, $product, 3, MovementType::AdjustmentOut)->first()->batch_id)->toBe(Batch::firstWhere('batch_no', 'NEW-SOON')->id);
    Setting::put(['issue_method' => 'fifo']);
    expect($stock->issue($warehouse->id, $product, 3, MovementType::AdjustmentOut)->first()->batch_id)->toBe(Batch::firstWhere('batch_no', 'OLD-LATE')->id);
});

it('uses expiry alert days from settings on the expiry page', function () {
    Setting::put(['expiry_alert_days' => 7]);
    $this->actingAs(userWithRole('super-admin'))->get('/expiry')->assertOk()->assertSee('Expired ≤ 7 hari');
});

it('resets document numbers yearly without ever duplicating after switching', function () {
    $service = new DocumentNumberService;
    $dec = Carbon::create(2026, 12, 5);
    expect($service->next('PO', 'JKT', $dec))->toBe('PO/JKT/2026/12/0001');

    Setting::put(['document_reset' => 'yearly']);
    expect($service->next('PO', 'JKT', $dec))->toBe('PO/JKT/2026/12/0002')
        ->and($service->next('PO', 'JKT', Carbon::create(2026, 11, 5)))->toBe('PO/JKT/2026/11/0003')
        ->and($service->next('PO', 'JKT', Carbon::create(2027, 1, 5)))->toBe('PO/JKT/2027/01/0001');

    Setting::put(['document_reset' => 'monthly']);
    expect($service->next('PO', 'JKT', $dec))->toBe('PO/JKT/2026/12/0004');
});

it('turns approval emails on or off', function () {
    $approval = new Approval;
    expect((new ApprovalNotification($approval, 'requested'))->via(new User))->toBe(['database', 'mail']);
    Setting::put(['notify_approval_email' => false]);
    expect((new ApprovalNotification($approval, 'requested'))->via(new User))->toBe(['database']);
});

it('defaults allow-negative-stock for new warehouses from settings', function () {
    $this->actingAs(userWithRole('super-admin'));
    $this->get('/warehouses?create=1')->assertOk()->assertSee('aria-checked="false" aria-label="Izinkan Stok Minus"', false);
    Setting::put(['default_allow_negative_stock' => true]);
    $this->get('/warehouses?create=1')->assertSee('aria-checked="true" aria-label="Izinkan Stok Minus"', false);
});

it('lists audit logs with filters, diff, IP and device, scoped by branch', function () {
    $jkt = Branch::factory()->create(['name' => 'Jakarta']);
    $sby = Branch::factory()->create(['name' => 'Surabaya']);
    $budi = userWithRole('admin-gudang', $jkt);
    $andi = userWithRole('admin-gudang', $sby);
    $product = Product::factory()->create(['name' => 'Masker', 'min_stock' => 30]);

    $this->actingAs($budi);
    $product->update(['min_stock' => 50]);
    activity('auth')->causedBy($andi)->log('login');

    $admin = userWithRole('super-admin');
    $this->actingAs($admin);
    $this->get('/audit-logs')->assertOk()->assertSee('Ubah')->assertSee('Produk')->assertSee('127.0.0.1')->assertSee('min stock')
        ->assertSee('Perubahan Data (Sebelum → Sesudah)');
    $this->get('/audit-logs?event=updated&module='.urlencode(Product::class))->assertViewHas('logs', fn ($logs) => $logs->pluck('causer_id')->unique()->all() === [$budi->id]);
    $this->get('/audit-logs?module=auth')->assertViewHas('logs', fn ($logs) => $logs->count() === 1 && $logs->first()->event === 'login');
    $this->get('/audit-logs?user_id='.$andi->id)->assertViewHas('logs', fn ($logs) => $logs->count() === 1);
    $this->get('/audit-logs?range=1')->assertOk();
    $this->get('/audit-logs?event=bogus')->assertSessionHasErrors('event');

    // Manager dengan pengaturan.view hanya melihat aktivitas user di cabangnya.
    $manager = userWithRole('manager-cabang', $jkt);
    $manager->givePermissionTo('pengaturan.view');
    $this->actingAs($manager)->get('/audit-logs')->assertViewHas('logs', fn ($logs) => $logs->pluck('causer_id')->unique()->all() === [$budi->id]);
    $this->actingAs($budi)->get('/audit-logs')->assertForbidden();
});

it('activates every sidebar menu item', function () {
    $this->actingAs(userWithRole('super-admin'))->get('/dashboard')->assertOk()->assertDontSee('Segera hadir');
});
