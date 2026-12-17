<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\VaccineStockBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VaccineManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_vaccine_inventory_shows_live_stock_and_excludes_expired_batches_from_available_doses(): void
    {
        $manager = $this->createVaccineManager();
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $opv = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);

        $this->createBatch($bcg, 'BCG-001', now()->addYear(), 1200);
        $this->createBatch($opv, 'OPV-002', now()->addDays(60), 200);
        $this->createBatch($bcg, 'BCG-OLD', now()->subDay(), 400);
        $this->createBatch($opv, 'OPV-EMPTY', now()->addYear(), 0);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'vaccine-manager']))
            ->assertOk()
            ->assertSee('href="'.route('role.vaccines.index', ['roleSlug' => 'vaccine-manager']).'"', false);

        $response = $this->get(route('role.vaccines.index', ['roleSlug' => 'vaccine-manager']))
            ->assertOk()
            ->assertSee('href="'.route('role.vaccines.create', ['roleSlug' => 'vaccine-manager']).'"', false)
            ->assertSee('Vaccine Inventory')
            ->assertSee('BCG-001')
            ->assertSee('OPV-002')
            ->assertSee('BCG-OLD')
            ->assertSee('OPV-EMPTY')
            ->assertSee('1,400')
            ->assertSee('0 doses')
            ->assertSee('Out of stock')
            ->assertSee('Expiring Soon')
            ->assertSee('Low Stock');

        $response->assertSeeInOrder(['BCG-OLD', '0 doses', 'Expired batch (400 on hand)', 'Out of stock']);
    }

    public function test_stock_entry_creates_a_batch_and_inventory_quantity(): void
    {
        $manager = $this->createVaccineManager();
        $vaccine = Vaccine::create(['vaccine_name' => 'Pentavalent', 'is_active' => true]);
        $receivedDate = today()->toDateString();
        $expiryDate = today()->addMonths(8)->toDateString();

        $this->actingAs($manager)
            ->post(route('role.vaccines.store', ['roleSlug' => 'vaccine-manager']), [
                'vaccine_id' => $vaccine->vaccine_id,
                'batch_number' => 'PENTA-2026-01',
                'manufacture_date' => today()->subMonths(2)->toDateString(),
                'expiry_date' => $expiryDate,
                'received_date' => $receivedDate,
                'quantity_on_hand' => 2500,
                'minimum_stock_level' => 3000,
            ])
            ->assertRedirect(route('role.vaccines.index', ['roleSlug' => 'vaccine-manager']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Vaccine stock batch added successfully.');

        $batch = VaccineStockBatch::query()->where('batch_number', 'PENTA-2026-01')->firstOrFail();
        $this->assertDatabaseHas('vaccine_stock', [
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 2500,
        ]);
        $this->assertSame(3000, $batch->minimum_stock_level);

        $this->get(route('role.vaccines.index', ['roleSlug' => 'vaccine-manager']))
            ->assertOk()
            ->assertSee('PENTA-2026-01')
            ->assertSee('2,500 doses');
    }

    public function test_stock_entry_rejects_expired_batches_and_non_positive_quantities(): void
    {
        $manager = $this->createVaccineManager();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);

        $this->actingAs($manager)
            ->from(route('role.vaccines.create', ['roleSlug' => 'vaccine-manager']))
            ->post(route('role.vaccines.store', ['roleSlug' => 'vaccine-manager']), [
                'vaccine_id' => $vaccine->vaccine_id,
                'batch_number' => 'BCG-EXPIRED',
                'expiry_date' => today()->subDay()->toDateString(),
                'quantity_on_hand' => 0,
            ])
            ->assertRedirect(route('role.vaccines.create', ['roleSlug' => 'vaccine-manager']))
            ->assertSessionHasErrors(['expiry_date', 'quantity_on_hand']);

        $this->assertDatabaseCount('vaccine_stock_batches', 0);
        $this->assertDatabaseCount('vaccine_stock', 0);
    }

    public function test_vaccine_inventory_uses_each_batches_minimum_stock_level_for_low_stock_filtering(): void
    {
        $manager = $this->createVaccineManager();
        $vaccine = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $this->createBatch($vaccine, 'OPV-LOW', now()->addMonths(6), 200, 250);
        $this->createBatch($vaccine, 'OPV-AVAILABLE', now()->addYear(), 300, 250);

        $this->actingAs($manager)
            ->get(route('role.vaccines.index', [
                'roleSlug' => 'vaccine-manager',
                'status' => 'low',
                'search' => 'OPV',
            ]))
            ->assertOk()
            ->assertSee('OPV-LOW')
            ->assertDontSee('OPV-AVAILABLE')
            ->assertSee('Showing 1–1 of 1 batches');
    }

    public function test_vaccine_inventory_requires_the_master_data_permission(): void
    {
        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.vaccines.index', ['roleSlug' => 'viewer']))
            ->assertForbidden();
    }

    public function test_local_vaccine_seed_data_is_available_in_the_stock_entry_form(): void
    {
        $manager = $this->createVaccineManager();
        $this->seed(\Database\Seeders\VaccineSeeder::class);

        $this->actingAs($manager)
            ->get(route('role.vaccines.create', ['roleSlug' => 'vaccine-manager']))
            ->assertOk()
            ->assertSee('Stock Details')
            ->assertSee('BCG')
            ->assertSee('OPV')
            ->assertSee('Pentavalent')
            ->assertSee('MR')
            ->assertSee('IPV');
    }

    private function createVaccineManager(): User
    {
        $permission = Permission::create(['name' => 'manage master data', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'vaccine-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createBatch(Vaccine $vaccine, string $batchNumber, \DateTimeInterface $expiryDate, int $quantity, int $minimumStockLevel = 500): void
    {
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => $batchNumber,
            'expiry_date' => $expiryDate,
            'minimum_stock_level' => $minimumStockLevel,
        ]);

        DB::table('vaccine_stock')->insert([
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => $quantity,
        ]);
    }
}
