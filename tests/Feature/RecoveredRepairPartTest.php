<?php

namespace Tests\Feature;

use App\Models\{AuditLog, DismantledPart, Permission, Repair, Role, User, Vehicle};
use App\Services\{RepairPartService, RepairPrecloseReviewService, VehicleProfitabilityService};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RecoveredRepairPartTest extends TestCase
{
    use DatabaseTransactions;

    private function login(array $permissions = ['repair_access', 'repair_edit']): void
    {
        $role = Role::create(['title' => uniqid('Recovered parts ')]);
        foreach ($permissions as $permission) {
            $role->permissions()->attach(Permission::firstOrCreate(['title' => $permission])->id);
        }
        $user = User::factory()->create();
        $user->roles()->attach($role);
        $this->actingAs($user);
    }

    private function repair(): Repair
    {
        return Repair::create(['vehicle_id' => Vehicle::create(['license' => uniqid('DEST-')])->id]);
    }

    private function inventory(?Vehicle $origin = null): DismantledPart
    {
        $origin ??= Vehicle::create(['license' => uniqid('SRC-')]);

        return DismantledPart::create([
            'vehicle_id' => $origin->id, 'description' => 'Alternador recuperado',
            'condition' => 'good', 'location' => 'Estante A', 'value' => '75.00',
            'created_by_id' => auth()->id(), 'submission_token' => (string) Str::uuid(),
        ]);
    }

    private function saveParts(Repair $repair, array $rows): TestResponse
    {
        return $this->put(route('admin.repairs.update', $repair), [
            'vehicle_id' => $repair->vehicle_id,
            'repair_parts_revision' => app(RepairPartService::class)->revision($repair),
            'repair_parts' => $rows,
        ]);
    }

    public function test_explicit_zero_is_preserved_and_only_an_internal_part_is_exempt_from_invoice_warning(): void
    {
        $this->login();
        $repair = $this->repair();
        $item = $this->inventory();
        $this->saveParts($repair, [
            ['dismantled_part_id' => $item->id, 'amount' => '0', 'part_name' => 'Nome incorreto'],
            ['part_name' => 'Filtro comprado', 'amount' => '8.50'],
        ])->assertSessionHasNoErrors();

        $internal = $repair->parts()->where('dismantled_part_id', $item->id)->sole();
        $external = $repair->parts()->whereNull('dismantled_part_id')->sole();
        $this->assertSame($item->description, $internal->part_name);
        $this->assertSame('0.00', $internal->amount);
        $this->assertSame('75.00', $item->fresh()->value);
        $this->assertEquals(8.5, app(VehicleProfitabilityService::class)->build($repair->vehicle)['workshop_parts']);

        $review = app(RepairPrecloseReviewService::class)->build($repair->fresh());
        $this->assertSame([$item->vehicle->license], array_column($review['parts']['recovered'], 'origin'));
        $this->assertSame([$external->id], array_column($review['parts']['rows'], 'id'));
        $this->assertContains('Número de fatura por confirmar', $review['parts']['rows'][0]['missing']);
        $this->get(route('admin.repairs.edit', $repair))->assertOk()->assertSee($item->vehicle->license);
    }

    public function test_edit_keeps_the_same_origin_and_rejects_substitution(): void
    {
        $this->login();
        $repair = $this->repair();
        $item = $this->inventory();
        $other = $this->inventory();
        $this->get(route('admin.repairs.edit', $repair))->assertOk()
            ->assertSee('Adicionar peça recuperada')->assertSee($item->vehicle->license);
        $this->saveParts($repair, [['dismantled_part_id' => $item->id, 'amount' => '0']])->assertSessionHasNoErrors();
        $part = $repair->parts()->sole();
        $row = ['id' => $part->id, 'amount' => '12.34', 'part_date' => '2026-12-23'];
        $this->saveParts($repair, [$row])->assertSessionHasNoErrors();
        $this->saveParts($repair, [$row])->assertSessionHasNoErrors();
        $this->saveParts($repair, [$row + ['dismantled_part_id' => $other->id]])->assertSessionHasErrors('repair_parts');
        $this->assertEquals($item->id, $repair->parts()->sole()->dismantled_part_id);
        $this->assertSame('12.34', $part->fresh()->amount);
        $this->assertSame(2, AuditLog::where('description', 'repair_part:changed')->where('subject_id', $part->id)->count());
        $item->vehicle->delete();
        $this->get(route('admin.repairs.edit', $repair))->assertOk()->assertSee($item->vehicle->license);
        $this->login(['repair_edit']);
        $this->get(route('admin.repairs.edit', $repair))->assertOk()
            ->assertDontSee('Adicionar peça recuperada')->assertDontSee('Viatura de origem <strong>'.$item->vehicle->license, false);
    }

    public function test_missing_amount_and_same_vehicle_are_rejected_without_saving_other_rows(): void
    {
        $this->login();
        $repair = $this->repair();
        $item = $this->inventory();
        $own = $this->inventory($repair->vehicle);
        foreach ([
            ['dismantled_part_id' => $item->id, 'amount' => ''],
            ['dismantled_part_id' => $own->id, 'amount' => '15.00'],
        ] as $invalid) {
            $this->saveParts($repair, [['part_name' => 'Filtro', 'amount' => '9.00'], $invalid])
                ->assertSessionHasErrors('repair_parts');
            $this->assertSame(0, $repair->parts()->count());
        }
    }

    public function test_one_active_application_only_and_cancellation_preserves_the_original_link_and_cost(): void
    {
        $this->login();
        $first = $this->repair();
        $second = $this->repair();
        $item = $this->inventory();
        $row = ['dismantled_part_id' => $item->id, 'amount' => '24.50'];
        $this->saveParts($first, [$row, $row])->assertSessionHasErrors('repair_parts');
        $this->assertSame(0, $first->parts()->count());
        $this->saveParts($first, [$row])->assertSessionHasNoErrors();
        $part = $first->parts()->sole();
        $this->saveParts($second, [$row])->assertSessionHasErrors('repair_parts');
        $this->assertSame(0, $second->parts()->count());
        $this->assertEquals(24.5, app(VehicleProfitabilityService::class)->build($first->vehicle)['workshop_parts']);

        $this->saveParts($first, [[
            'id' => $part->id, 'cancel' => 1, 'cancellation_reason' => 'Aplicação por engano',
        ] + $row])->assertSessionHasNoErrors();
        $this->assertSoftDeleted('repair_parts', ['id' => $part->id, 'dismantled_part_id' => $item->id]);
        $entry = AuditLog::where('description', 'repair_part:changed')->where('subject_id', $part->id)
            ->latest('id')->firstOrFail();
        $this->assertSame('Anulação', $entry->properties['operation']);
        $this->assertSame('Aplicação por engano', $entry->properties['reason']);
        $this->assertSame('24.50', $entry->properties['before']['amount']);
        $this->assertEquals(auth()->id(), $entry->user_id);
        $this->assertEquals(0, app(VehicleProfitabilityService::class)->build($first->vehicle->fresh())['workshop_parts']);
        $this->assertSame('75.00', $item->fresh()->value);
    }

    public function test_linking_requires_both_inventory_access_and_repair_edit(): void
    {
        $this->login(['repair_edit']);
        $repair = $this->repair();
        $item = $this->inventory();
        $rows = [['dismantled_part_id' => $item->id, 'amount' => '10.00']];
        $this->saveParts($repair, $rows)->assertForbidden();
        $this->login(['repair_access']);
        $this->saveParts($repair, $rows)->assertForbidden();
        $this->assertSame(0, $repair->parts()->count());
    }
}
