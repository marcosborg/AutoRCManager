<?php

namespace Tests\Feature;

use App\Models\GeneralState;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\WorkshopPrivacy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VehiclePriceReviewTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->sync([Role::where('title', 'Admin')->firstOrFail()->id]);
        return $user;
    }

    public function test_review_only_lists_stock_exceptions_without_changing_the_vehicle(): void
    {
        $sold = GeneralState::create(['name' => 'Vendido Stand']);
        $sold->delete();
        $base = ['model' => 'Review', 'destination_company' => 'freerent'];
        foreach ([
            ['minimum_price' => null],
            ['minimum_price' => '0,00', 'pvp' => '4000'],
            ['minimum_price' => '10.000,00 €', 'pvp' => '9999.99'],
            ['minimum_price' => '  '],
            ['minimum_price' => '100', 'pvp' => '100'],
            ['minimum_price' => '100', 'pvp' => null],
            ['minimum_price' => '100', 'pvp' => 'por definir'],
            ['minimum_price' => '100', 'pvp' => '1 200,50'],
            ['general_state_id' => $sold->id],
            ['sale_date' => now()->format(config('panel.date_format'))],
            ['destination_company' => 'auto_rafael'],
        ] as $i => $attributes) {
            $rows[] = Vehicle::create($attributes + ['license' => 'ZZ29'.sprintf('%02d', $i)] + $base);
        }
        $before = $rows[2]->fresh()->getAttributes();
        $url = route('admin.vehicles.prices.review', ['license' => 'zz29', 'company' => 'freerent']);
        $this->actingAs($this->admin())->get($url)->assertOk()
            ->assertViewHas('vehicles', fn ($list) => $list->pluck('id')->all() === [
                $rows[2]->id, $rows[0]->id, $rows[1]->id, $rows[3]->id,
            ])
            ->assertSee('Mínimo por preencher')->assertSee('PVP abaixo do mínimo')
            ->assertSee('9 999,99 €')->assertSee('10 000,00 €')
            ->assertSee(route('admin.vehicles.edit', $rows[2]).'#vehicle-preparation-sale');
        $this->get($url)->assertOk();
        $this->assertSame($before, $rows[2]->fresh()->getAttributes());
        $this->post($url)->assertStatus(405);
    }

    public function test_backoffice_returns_only_review_fields_to_authorized_integration(): void
    {
        $vehicle = Vehicle::create(['foreign_license' => 'FOREIGN29', 'minimum_price' => '0', 'purchase_price' => '123']);
        $url = '/api/v1/backoffice/vehicles/price-review?company=unassigned&license=foreign29';
        $this->getJson($url)->assertUnauthorized();
        $token = $this->admin()->createToken('integration:price-review')->plainTextToken;
        $this->withToken($token)->getJson($url)->assertOk()
            ->assertJsonPath('data.0.id', $vehicle->id)->assertJsonMissingPath('data.0.purchase_price');
    }

    public function test_access_control_and_filters(): void
    {
        $url = route('admin.vehicles.prices.review');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        foreach (WorkshopPrivacy::ROLES as $title) {
            $user = $this->admin();
            $user->roles()->attach(Role::firstOrCreate(['title' => $title])->id);
            $this->actingAs($user)->get($url)->assertForbidden();
            $this->get(route('admin.vehicles.index'))->assertDontSee('Conferir preços');
        }
        $this->actingAs($this->admin())->getJson($url.'?company=invalid')->assertUnprocessable();
        $this->get($url.'?license=NO-RESULT-29')->assertOk()->assertSee('Não há viaturas a conferir');
    }

    public function test_export_respects_stock_company_and_license_filters_beyond_one_page_without_writes(): void
    {
        $rows=[];
        for($i=0;$i<32;$i++) $rows[]=Vehicle::create(['foreign_license'=>'EXPORTPRICE'.sprintf('%03d',$i),'model'=>'=1+1','destination_company'=>'freerent','minimum_price'=>'10.000,00 €','pvp'=>'9.999,99']);
        Vehicle::create(['foreign_license'=>'EXPORTPRICE-OTHER','destination_company'=>'auto_rafael','minimum_price'=>'0']);
        Vehicle::create(['foreign_license'=>'EXPORTPRICE-SOLD','destination_company'=>'freerent','minimum_price'=>'0','sale_date'=>now()->format(config('panel.date_format'))]);
        Vehicle::create(['foreign_license'=>'EXPORTPRICE-OK','destination_company'=>'freerent','minimum_price'=>'100','pvp'=>'100']);
        $before=collect($rows)->map(fn($v)=>$v->fresh()->getAttributes())->all();
        $url=route('admin.vehicles.prices.review',['license'=>'EXPORTPRICE','company'=>'freerent','page'=>2,'export'=>'csv']);
        $response=$this->actingAs($this->admin())->get($url)->assertOk()->assertDownload('conferencia-precos.csv');
        $stream=fopen('php://temp','w+');fwrite($stream,$response->streamedContent());rewind($stream);
        $this->assertCount(8,fgetcsv($stream,0,';', '"', ''));
        $export=[];while(($row=fgetcsv($stream,0,';', '"', ''))!==false)$export[]=$row;fclose($stream);
        $this->assertCount(32,$export);
        foreach($export as $row){$this->assertSame("'=1+1",$row[3]);$this->assertSame('10000,00',$row[5]);$this->assertSame('9999,99',$row[6]);$this->assertSame('PVP abaixo do mínimo',$row[7]);}
        $this->assertSame($before,collect($rows)->map(fn($v)=>$v->fresh()->getAttributes())->all());
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_pvp_range_is_inclusive_handles_legacy_formats_and_preserves_export_filters(): void
    {
        $this->actingAs($this->admin());
        $rows=[];
        foreach(['9.999,99 €','10 000,00','0',null,'por definir','10000.01'] as $i=>$pvp){
            $rows[]=Vehicle::create(['foreign_license'=>'PVPRANGE'.$i,'destination_company'=>'freerent','minimum_price'=>'0','pvp'=>$pvp]);
        }
        $base=['license'=>'PVPRANGE','company'=>'freerent'];
        $range=$base+['amount_min'=>'9999,99','amount_max'=>'10000'];
        $this->get(route('admin.vehicles.prices.review',$range))->assertOk()
            ->assertViewHas('vehicles',fn($v)=>$v->pluck('id')->all()===[$rows[0]->id,$rows[1]->id]);
        $this->get(route('admin.vehicles.prices.review',$base+['amount_max'=>'0']))->assertOk()
            ->assertViewHas('vehicles',fn($v)=>$v->pluck('id')->all()===[$rows[2]->id]);
        $csv=$this->get(route('admin.vehicles.prices.review',$range+['export'=>'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('PVPRANGE0',$csv);$this->assertStringContainsString('PVPRANGE1',$csv);
        foreach([2,3,4,5] as $i)$this->assertStringNotContainsString('PVPRANGE'.$i,$csv);
        foreach([['amount_min'=>10,'amount_max'=>1],['amount_min'=>-1],['amount_max'=>['5']],['amount_max'=>'abc']] as $invalid){
            $this->getJson(route('admin.vehicles.prices.review',$base+$invalid))->assertUnprocessable();
        }
        $this->assertSame('9.999,99 €',$rows[0]->fresh()->getRawOriginal('pvp'));
    }
}
