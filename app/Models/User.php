<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'favorite_reports' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_user');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    /**
     * Cabang yang boleh diakses: super-admin = semua, lainnya = cabang di branch_user.
     *
     * @return list<int>
     */
    public function accessibleBranchIds(): array
    {
        return $this->isSuperAdmin()
            ? Branch::pluck('id')->all()
            : $this->branches()->pluck('branches.id')->all();
    }

    /**
     * Gudang yang boleh diakses: gudang di cabang yang boleh diakses; kalau user punya
     * baris warehouse_user, dibatasi ke gudang-gudang itu saja.
     *
     * @return list<int>
     */
    public function accessibleWarehouseIds(): array
    {
        $query = Warehouse::whereIn('branch_id', $this->accessibleBranchIds());
        if (! $this->isSuperAdmin() && $this->warehouses()->exists()) {
            $query->whereIn('id', $this->warehouses()->pluck('warehouses.id'));
        }

        return $query->pluck('id')->all();
    }

    public function canAccessBranch(int $branchId): bool
    {
        return in_array($branchId, $this->accessibleBranchIds(), true);
    }

    public function canAccessWarehouse(int $warehouseId): bool
    {
        return in_array($warehouseId, $this->accessibleWarehouseIds(), true);
    }
}
