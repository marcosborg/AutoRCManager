<?php
namespace Tests\Feature;
use App\Models\{Permission, Role, User, RepairPart};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
class RepairPartsAmountRangeTest extends TestCase
{
    use DatabaseTransactions;
    public function test_report_and_export_reject_invalid_periods_and_non_text_filters(): void
    {
        $role=Role::create(['title'=>uniqid('ReportValidation')]);
        $role->permissions()->attach(Permission::firstOrCreate(['title'=>'repair_access'])->id);
        $user=User::factory()->create();$user->roles()->attach($role);$this->actingAs($user);
        $url=route('admin.repair-parts-report.index');
        foreach([[],['export'=>'csv']] as $mode){
            foreach([['date_from'=>'2026-02-30'],['date_to'=>'abc'],['date_from'=>'2026-12-10','date_to'=>'2026-12-01'],['supplier'=>['x']],['invoice_number'=>['x']],['name'=>['x']],['vehicle'=>['x']],['vehicle'=>str_repeat('x',101)]] as $invalid){
                $this->getJson($url.'?'.http_build_query($mode+$invalid))->assertUnprocessable();
            }
        }
        $this->from($url)->get($url.'?date_from=2026-12-10&date_to=2026-12-01')->assertRedirect($url)->assertSessionHasErrors(['date_to']);
        $this->get($url)->assertOk()->assertSee('A data final deve ser igual ou posterior à inicial.');
    }

    public function test_date_boundaries_and_all_filters_agree_between_report_and_export_without_writes(): void
    {
        $role=Role::create(['title'=>uniqid('ReportDates')]);$role->permissions()->attach(Permission::firstOrCreate(['title'=>'repair_access'])->id);
        $user=User::factory()->create();$user->roles()->attach($role);$this->actingAs($user);
        $vehicle=\App\Models\Vehicle::create(['foreign_license'=>'REPORTDATES']);$repair=\App\Models\Repair::create(['vehicle_id'=>$vehicle->id]);
        $supplier=uniqid('Period');$ids=[];
        foreach(['2026-12-01','2026-12-10','2026-12-11'] as $date)$ids[]=RepairPart::create(['repair_id'=>$repair->id,'supplier'=>$supplier,'part_name'=>'Alternador','invoice_number'=>'FT-123','amount'=>25,'part_date'=>$date])->id;
        $before=RepairPart::whereIn('id',$ids)->get()->toArray();
        $params=['supplier'=>' '.$supplier.' ','vehicle'=>'REPORTDATES','name'=>'Alternador','invoice_number'=>'FT-123','date_from'=>'2026-12-01','date_to'=>'2026-12-10','amount_min'=>'25','amount_max'=>'25'];
        $this->get(route('admin.repair-parts-report.index',$params))->assertOk()->assertViewHas('totalLines',2)->assertViewHas('totalAmount',50.0);
        $csv=$this->get(route('admin.repair-parts-report.index',$params+['export'=>'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('2026-12-01',$csv);$this->assertStringContainsString('2026-12-10',$csv);$this->assertStringNotContainsString('2026-12-11',$csv);
        $this->assertSame($before,RepairPart::whereIn('id',$ids)->get()->toArray());
    }
    public function test_ranges_filter_rows_and_totals_without_writes(): void
    {
        $role = Role::create(['title' => uniqid('Range')]);
        $role->permissions()->attach(Permission::firstOrCreate(['title' => 'repair_access'])->id);
        $user = User::factory()->create(); $user->roles()->sync([$role->id]); $this->actingAs($user);
        $supplier = uniqid('SUP'); $ids = [];
        $repair = \App\Models\Repair::create(['vehicle_id' => \App\Models\Vehicle::create([])->id]);
        foreach ([0, 10.49, 10.50, 20.75, 20.76] as $amount) $ids[] = RepairPart::create(['repair_id' => $repair->id, 'supplier' => $supplier, 'part_name' => 'Teste', 'amount' => $amount, 'part_date' => now()])->id;
        $before = RepairPart::whereIn('id', $ids)->get()->toArray();
        $params = ['supplier' => $supplier, 'amount_min' => '10,50', 'amount_max' => '20,75'];
        $this->get(route('admin.repair-parts-report.index', $params))->assertOk()
            ->assertViewHas('totalLines', 2)->assertViewHas('totalAmount', 31.25)
            ->assertViewHas('parts', fn ($p) => $p->pluck('id')->sort()->values()->all() === [$ids[2], $ids[3]]);
        $this->get(route('admin.repair-parts-report.index', ['supplier' => $supplier, 'amount_max' => 0]))->assertViewHas('totalLines', 1);
        foreach ([['amount_min' => -1], ['amount_max' => 'abc'], ['amount_min' => 20, 'amount_max' => 10]] as $invalid) $this->getJson(route('admin.repair-parts-report.index', $invalid))->assertUnprocessable();
        $this->assertSame($before, RepairPart::whereIn('id', $ids)->get()->toArray());
        for ($i = 0; $i < 53; $i++) RepairPart::create(['repair_id' => $repair->id, 'supplier' => $supplier, 'part_name' => '=1+1', 'amount' => 12, 'part_date' => now()]);
        $response = $this->get(route('admin.repair-parts-report.index', $params + ['export' => 'csv', 'page' => 2]))->assertOk()->assertDownload();
        $stream = fopen('php://temp', 'r+'); fwrite($stream, substr($response->streamedContent(), 3)); rewind($stream);
        $this->assertCount(9, fgetcsv($stream, 0, ';'));
        $rows = []; while (($row = fgetcsv($stream, 0, ';')) !== false) $rows[] = $row;
        fclose($stream); $this->assertCount(55, $rows);
        $this->assertCount(55, array_unique(array_column($rows, 0)));
        $this->assertSame("'=1+1", $rows[0][4]);
        $this->getJson(route('admin.repair-parts-report.index', ['export' => 'invalid']))->assertUnprocessable();
        $user->roles()->detach(); $this->actingAs($user->fresh())->get(route('admin.repair-parts-report.index'))->assertForbidden();
        $this->get(route('admin.repair-parts-report.index', ['export' => 'csv']))->assertForbidden();
    }
}
