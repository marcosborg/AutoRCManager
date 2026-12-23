<?php

namespace Tests\Feature;

use App\Models\OperationalUnit;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleLocation;
use App\Services\VehicleLocationReviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VehicleLocationReviewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_names_remain_separate_and_counts_are_distinct_and_read_only(): void
    {
        $one = Vehicle::create(['model' => 'TEST LOC 26', 'storage_location' => 'ST MARIA DA FEIRA']);
        $two = Vehicle::create(['model' => 'TEST LOC 26', 'storage_location' => 'SANTA MARIA DA FEIRA']);
        $deleted = Vehicle::create(['model' => 'TEST LOC 26', 'storage_location' => 'ONLY DELETED 26']);
        $deleted->delete();
        $unit = OperationalUnit::create(['name' => 'TEST UNIT 26', 'code' => 'TU26', 'is_internal' => true]);
        foreach ([1, 2] as $i) {
            VehicleLocation::create(['vehicle_id' => $one->id, 'operational_unit_id' => $unit->id, 'starts_at' => now()->subDay()]);
        }
        VehicleLocation::create(['vehicle_id' => $two->id, 'operational_unit_id' => $unit->id, 'starts_at' => now()->subDays(3), 'ends_at' => now()->subDay()]);
        $before = VehicleLocation::where('operational_unit_id', $unit->id)->get()->toArray();
        $groups = collect(app(VehicleLocationReviewService::class)->build(false));
        $first = $groups->where('source', 'storage')->firstWhere('name', 'ST MARIA DA FEIRA');
        $second = $groups->where('source', 'storage')->firstWhere('name', 'SANTA MARIA DA FEIRA');
        $this->assertNotSame($first['id'], $second['id']);
        $this->assertContains('SANTA MARIA DA FEIRA', $first['similar']);
        $this->assertContains($one->id, array_column($first['vehicles'], 'id'));
        $this->assertNotContains($two->id, array_column($first['vehicles'], 'id'));
        $this->assertNull($groups->firstWhere('name', 'ONLY DELETED 26'));
        $this->assertSame(1, $groups->where('source', 'unit')->firstWhere('name', 'TEST UNIT 26')['count']);
        $this->assertSame($before, VehicleLocation::where('operational_unit_id', $unit->id)->get()->toArray());
        $this->assertSame('ST MARIA DA FEIRA', $one->fresh()->storage_location);
    }

    public function test_page_links_to_exact_group_and_preserves_escaped_names(): void
    {
        $user = User::factory()->create();
        $user->roles()->sync([Role::where('title', 'Admin')->firstOrFail()->id]);
        $vehicle = Vehicle::create(['model' => 'TEST LOC DETAIL', 'storage_location' => '<script>LOCAL26</script>']);
        $group = collect(app(VehicleLocationReviewService::class)->build(true))->firstWhere('name', $vehicle->storage_location);
        $this->actingAs($user)->get(route('admin.vehicles.locations.review', ['group' => $group['id']]))
            ->assertOk()->assertSee('Conferir nomes dos locais')->assertSee($vehicle->storage_location)
            ->assertDontSee('<script>LOCAL26</script>', false)->assertSee(route('admin.vehicles.edit', $vehicle));
        $this->get(route('admin.vehicles.locations.review', ['group' => str_repeat('0',64)]))->assertNotFound();
        $this->post(route('admin.vehicles.locations.review'))->assertStatus(405);
    }

    public function test_access_is_denied_without_vehicle_permission(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.vehicles.locations.review'))->assertForbidden();
    }

    public function test_consignment_periods_and_destination_sources_stay_separate(): void
    {
        $vehicle = Vehicle::create(['model' => 'TEST CONSIGN 26']);
        $unit = OperationalUnit::create(['name' => 'DEST 26', 'code' => 'DST26', 'is_internal' => true]);
        $common = ['vehicle_id' => $vehicle->id, 'from_unit_id' => $unit->id, 'status' => 'active', 'starts_at' => now()->subDay()];
        \App\Models\VehicleConsignment::create($common + ['to_unit_name' => 'DEST 26']);
        \App\Models\VehicleConsignment::create($common + ['to_unit_id' => $unit->id]);
        \App\Models\VehicleConsignment::create(array_merge($common, ['to_unit_name' => 'FUTURE 26', 'starts_at' => now()->addDay()]));
        \App\Models\VehicleConsignment::create($common + ['to_unit_name' => 'ENDED 26', 'ends_at' => now()->subHour()]);
        \App\Models\VehicleConsignment::create(array_merge($common, ['to_unit_name' => 'CLOSED 26', 'status' => 'closed']));
        $before = \App\Models\VehicleConsignment::where('vehicle_id', $vehicle->id)->get()->toArray();
        $groups = collect(app(VehicleLocationReviewService::class)->build(true));
        $this->assertSame(1, $groups->where('source', 'consignment_manual')->firstWhere('name', 'DEST 26')['count']);
        $this->assertSame(1, $groups->where('source', 'consignment_unit')->firstWhere('name', 'DEST 26')['count']);
        foreach (['FUTURE 26','ENDED 26','CLOSED 26'] as $name) {
            $this->assertNull($groups->firstWhere('name', $name));
        }
        $this->assertSame($before, \App\Models\VehicleConsignment::where('vehicle_id', $vehicle->id)->get()->toArray());
        $hidden = app(VehicleLocationReviewService::class)->build(false);
        $this->assertEmpty(array_filter($hidden, fn ($g) => str_starts_with($g['source'], 'consignment')));
    }

    public function test_consignment_data_is_excluded_when_not_authorized(): void
    {
        $groups = app(VehicleLocationReviewService::class)->build(false);
        $this->assertEmpty(array_filter($groups, fn ($g) => str_starts_with($g['source'], 'consignment')));
    }

    public function test_export_preserves_exact_sources_and_names_and_honours_selected_group_and_permissions(): void
    {
        $role=Role::create(['title'=>uniqid('Location export ')]);
        $role->permissions()->attach(\App\Models\Permission::firstOrCreate(['title'=>'vehicle_access'])->id);
        $user=User::factory()->create();$user->roles()->attach($role);$this->actingAs($user);
        $one=Vehicle::create(['storage_location'=>' =LOCAL CSV','foreign_license'=>'EXPORTLOC1']);
        $two=Vehicle::create(['storage_location'=>'OTHER CSV','foreign_license'=>'EXPORTLOC2']);
        $unit=OperationalUnit::create(['name'=>'UNIT CSV','code'=>'UC'.uniqid(),'is_internal'=>true]);
        foreach([1,2] as $i)VehicleLocation::create(['vehicle_id'=>$one->id,'operational_unit_id'=>$unit->id,'starts_at'=>now()->subDay()]);
        \App\Models\VehicleConsignment::create(['vehicle_id'=>$one->id,'from_unit_id'=>$unit->id,'to_unit_name'=>'SECRET CONSIGN CSV','status'=>'active','starts_at'=>now()->subDay()]);
        $before=$one->fresh()->getAttributes();
        $groups=collect(app(VehicleLocationReviewService::class)->build(false));$group=$groups->firstWhere('name',' =LOCAL CSV');
        $url=route('admin.vehicles.locations.review');
        $response=$this->get($url.'?export=csv&group='.$group['id'])->assertOk()->assertDownload('conferencia-locais.csv');
        $stream=fopen('php://temp','w+');fwrite($stream,$response->streamedContent());rewind($stream);
        $this->assertCount(7,fgetcsv($stream,0,';', '"', ''));$row=fgetcsv($stream,0,';', '"', '');
        $this->assertSame("' =LOCAL CSV",$row[1]);$this->assertSame((string)$one->id,$row[2]);$this->assertSame('EXPORTLOC1',$row[4]);$this->assertFalse(fgetcsv($stream,0,';', '"', ''));fclose($stream);
        $all=$this->get($url.'?export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('EXPORTLOC2',$all);$this->assertStringNotContainsString('SECRET CONSIGN CSV',$all);
        $this->assertSame(2,substr_count($all,'EXPORTLOC1')); // Storage + distinct unit, not duplicated by overlapping rows.
        $this->assertSame($before,$one->fresh()->getAttributes());
        $this->getJson($url.'?export=invalid')->assertUnprocessable();
        $this->get($url.'?export=csv&group='.str_repeat('0',64))->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url.'?export=csv')->assertForbidden();
    }
}
