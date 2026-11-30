<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

/**
 * One login per non-owner role for local testing. The scope and user IDs are
 * fixed because every service's seed data refers to the same values.
 */
final class DemoUserSeeder extends Seeder
{
    public const RETAIL_ID = '10000000-0000-4000-8000-000000000001';

    public const WAREHOUSE_ID = '20000000-0000-4000-8000-000000000001';

    public const SUPPLIER_ID = '30000000-0000-4000-8000-000000000001';

    /** Also the courier's ID in the distribution service. */
    public const COURIER_ID = '40000000-0000-4000-8000-000000000001';

    public function run(): void
    {
        $password = config('gateway.demo.password');
        if (app()->isProduction() || ! is_string($password) || $password === '') {
            $this->command?->warn('Demo users skipped: set DEMO_PASSWORD in a non-production environment.');

            return;
        }

        foreach ($this->users() as [$username, $fullName, $role, $id]) {
            $user = User::query()->firstOrNew(['username' => $username]);
            if (! $user->exists) {
                if ($id !== null) {
                    $user->setAttribute('id', $id);
                }
                $user->fill(['password' => $password, 'full_name' => $fullName, 'is_active' => true]);
            }

            $column = $role->scopeColumn();
            if ($column !== null) {
                $user->setAttribute($column, match ($column) {
                    'retail_id' => self::RETAIL_ID,
                    'warehouse_id' => self::WAREHOUSE_ID,
                    'supplier_id' => self::SUPPLIER_ID,
                    default => throw new LogicException("Unknown scope column {$column}."),
                });
            }

            $user->save();
            $user->syncRoles([$role->value]);
        }
    }

    /** @return list<array{string, string, RoleName, ?string}> */
    private function users(): array
    {
        return [
            ['cashier', 'Demo Kasir', RoleName::Cashier, null],
            ['retail_manager', 'Demo Manajer Retail', RoleName::RetailManager, null],
            ['warehouse_manager', 'Demo Manajer Gudang', RoleName::WarehouseManager, null],
            ['supplier_admin', 'Demo Admin Supplier', RoleName::SupplierAdmin, null],
            ['courier', 'Demo Kurir', RoleName::Courier, self::COURIER_ID],
        ];
    }
}
