<?php

namespace App\Enums;

/**
 * Modul permission. Nama permission = "{modul}.{aksi}", mis. "master.create", "purchase-order.approve".
 */
enum PermissionModule: string
{
    case Master = 'master';
    case Produk = 'produk';
    case Stok = 'stok';
    case Transfer = 'transfer';
    case Opname = 'opname';
    case PurchaseOrder = 'purchase-order';
    case SalesOrder = 'sales-order';
    case Approval = 'approval';
    case Laporan = 'laporan';
    case Pengaturan = 'pengaturan';

    /** Aksi => label kolom di matriks hak akses. */
    public const ACTIONS = [
        'view' => 'Lihat',
        'create' => 'Buat',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'approve' => 'Approve',
        'export' => 'Export',
    ];

    public function label(): string
    {
        return match ($this) {
            self::Master => 'Master Data',
            self::Produk => 'Produk',
            self::Stok => 'Stok',
            self::Transfer => 'Transfer',
            self::Opname => 'Opname',
            self::PurchaseOrder => 'PO',
            self::SalesOrder => 'SO',
            self::Approval => 'Approval',
            self::Laporan => 'Laporan',
            self::Pengaturan => 'Pengaturan',
        };
    }

    public function permission(string $action): string
    {
        return "{$this->value}.{$action}";
    }

    /** @return list<string> semua nama permission */
    public static function all(): array
    {
        $names = [];
        foreach (self::cases() as $module) {
            foreach (array_keys(self::ACTIONS) as $action) {
                $names[] = $module->permission($action);
            }
        }

        return $names;
    }
}
