<?php

namespace App\Services;

use App\Models\ApprovalRule;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockAdjustment;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

/**
 * Label & normalisasi audit log (spatie activitylog) untuk halaman Audit Log.
 * Hook stamp() dipanggil saat activity disimpan: catat IP & perangkat (web / mobile = request /api/*)
 * dan isi kolom event untuk log manual dari kata kerja deskripsinya ("membuat ..." -> created).
 */
class AuditLog
{
    /** event => [label aksi, kelas badge] */
    public const ACTIONS = [
        'created' => ['Buat', 'bg-status-progress-bg text-status-progress'],
        'updated' => ['Ubah', 'bg-status-pending-bg text-status-pending'],
        'deleted' => ['Hapus', 'bg-status-rejected-bg text-status-rejected'],
        'submitted' => ['Ajukan', 'bg-secondary-container text-on-secondary-container'],
        'approved' => ['Approve', 'bg-status-approved-bg text-status-approved'],
        'rejected' => ['Tolak', 'bg-status-rejected-bg text-status-rejected'],
        'posted' => ['Posting', 'bg-primary-container text-on-primary-container'],
        'sent' => ['Kirim', 'bg-status-progress-bg text-status-progress'],
        'cancelled' => ['Batal', 'bg-status-rejected-bg text-status-rejected'],
        'closed' => ['Tutup', 'bg-status-draft-bg text-status-draft'],
        'login' => ['Login', 'bg-surface-container text-on-surface-variant'],
        'logout' => ['Logout', 'bg-surface-container text-on-surface-variant'],
    ];

    /** Kelas model subjek => label modul. 'auth' = log login/logout (tanpa subjek). */
    public const MODULES = [
        Product::class => 'Produk',
        PurchaseOrder::class => 'Purchase Order',
        SalesOrder::class => 'Sales Order',
        StockOpname::class => 'Stock Opname',
        Transfer::class => 'Transfer Gudang',
        StockAdjustment::class => 'Stok Masuk/Keluar',
        ApprovalRule::class => 'Aturan Approval',
        Branch::class => 'Cabang',
        Warehouse::class => 'Gudang',
        Location::class => 'Lokasi Rak',
        Category::class => 'Kategori',
        Unit::class => 'Satuan',
        Supplier::class => 'Supplier',
        Customer::class => 'Customer',
        User::class => 'Pengguna',
        Role::class => 'Role',
        'settings' => 'Pengaturan Umum',
        'auth' => 'Autentikasi',
    ];

    private const VERBS = [
        'membuat' => 'created', 'memperbarui' => 'updated', 'mengajukan' => 'submitted', 'menyetujui' => 'approved',
        'disetujui' => 'approved', 'menolak' => 'rejected', 'memposting' => 'posted', 'mengirim' => 'sent', 'membatalkan' => 'cancelled',
        'menutup' => 'closed', 'memulai' => 'updated', 'mereservasi' => 'updated', 'login' => 'login', 'logout' => 'logout', 'permissions' => 'updated',
    ];

    public static function stamp(Activity $activity): void
    {
        $activity->event ??= self::VERBS[Str::before((string) $activity->description, ' ')] ?? null;
        if (! app()->runningInConsole() || app()->runningUnitTests()) {
            $activity->properties = collect($activity->properties)->merge([
                'ip' => request()->ip(),
                'device' => request()->is('api/*') ? 'mobile' : 'web',
            ]);
        }
    }

    public static function module(Activity $activity): string
    {
        return self::MODULES[$activity->subject_type ?? $activity->log_name] ?? Str::headline(class_basename((string) $activity->subject_type ?: $activity->log_name));
    }

    /** Nomor/kode dokumen subjek + url (bila model punya url()). */
    public static function document(Activity $activity): ?array
    {
        $subject = $activity->subject;
        if (! $subject) {
            return null;
        }

        return [
            'text' => $subject->number ?? $subject->sku ?? $subject->code ?? $subject->name ?? $subject->key ?? '#'.$subject->getKey(),
            'url' => method_exists($subject, 'url') ? $subject->url() : null,
        ];
    }

    /** Ringkasan: deskripsi log manual, atau "Ubah data Produk (harga pokok, stok minimum)" untuk log model. */
    public static function summary(Activity $activity): string
    {
        if (! in_array($activity->description, ['created', 'updated', 'deleted'], true)) {
            return Str::ucfirst($activity->description);
        }
        $fields = collect(self::changes($activity))->pluck('field')->take(3)->join(', ');

        return self::ACTIONS[$activity->description][0].' data '.self::module($activity).($fields ? " ($fields)" : '');
    }

    /** @return list<array{field: string, old: mixed, new: mixed}> */
    public static function changes(Activity $activity): array
    {
        $old = (array) ($activity->properties['old'] ?? []);
        $new = (array) ($activity->properties['attributes'] ?? []);

        return collect(array_keys($old + $new))
            ->reject(fn ($k) => in_array($k, ['password', 'remember_token', 'updated_at', 'created_at'], true))
            ->map(fn ($k) => ['field' => str_replace('_', ' ', Str::before($k, '.')), 'old' => self::format($old[$k] ?? null), 'new' => self::format($new[$k] ?? null)])
            ->values()->all();
    }

    private static function format(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }
}
