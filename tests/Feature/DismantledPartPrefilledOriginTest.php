<?php

namespace Tests\Feature;

use App\Models\{DismantledPart, Permission, Role, User, Vehicle};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DismantledPartPrefilledOriginTest extends TestCase
{
    use DatabaseTransactions;

    private function actor(bool $edit = true): User
    {
        $role = Role::create(['title' => uniqid('Prefilled origin ')]);
        foreach ($edit ? ['repair_access', 'repair_edit'] : ['repair_access'] as $permission) {
            $role->permissions()->attach(Permission::firstOrCreate(['title' => $permission]));
        }
        $user = User::factory()->create();
        $user->roles()->attach($role);
        return $user;
    }

    public function test_origin_outside_first_page_is_selected_without_writing_inventory(): void
    {
        $this->actingAs($this->actor());
        $origin = Vehicle::create(['foreign_license' => 'ORIGIN-PREFILL']);
        for ($i=0; $i<26; $i++) Vehicle::create(['foreign_license'=>'NEWER-'.$i]);
        $count = DismantledPart::count();
        $this->get(route('admin.dismantled-parts.index', ['vehicle_id'=>$origin->id]))
            ->assertOk()->assertSee('Registar peça desta viatura')
            ->assertSee(route('admin.dismantled-parts.create', ['vehicle_id'=>$origin->id]), false);
        $this->get(route('admin.dismantled-parts.create', ['vehicle_id'=>$origin->id]))
            ->assertOk()->assertViewHas('selectedVehicleId', (string)$origin->id)
            ->assertSee('value="'.$origin->id.'" selected', false)
            ->assertSee('ORIGIN-PREFILL');
        $this->assertSame($count, DismantledPart::count());
    }

    public function test_old_input_takes_precedence_after_validation_failure(): void
    {
        $this->actingAs($this->actor());
        $origin = Vehicle::create(['license'=>'OLD-ORIGIN']);
        $chosen = Vehicle::create(['license'=>'CHOSEN-ORIGIN']);
        $this->withSession(['_old_input'=>['vehicle_id'=>$chosen->id,'description'=>'Texto por guardar']])
            ->get(route('admin.dismantled-parts.create', ['vehicle_id'=>$origin->id]))
            ->assertOk()->assertViewHas('selectedVehicleId', $chosen->id)
            ->assertSee('value="'.$chosen->id.'" selected', false)->assertSee('Texto por guardar');
    }

    public function test_archived_invalid_and_unauthorised_origins_are_not_accepted(): void
    {
        $this->actingAs($this->actor());
        $origin = Vehicle::create(['foreign_license'=>'ARCHIVED-ORIGIN']);
        $origin->delete();
        $this->get(route('admin.dismantled-parts.index', ['vehicle_id'=>$origin->id]))
            ->assertOk()->assertDontSee('Registar peça desta viatura');
        foreach ([$origin->id, 2147483647, 'invalid'] as $id) {
            $this->getJson(route('admin.dismantled-parts.create', ['vehicle_id'=>$id]))
                ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');
        }
        $this->actingAs($this->actor(false))->get(route('admin.dismantled-parts.create'))->assertForbidden();
    }
}
