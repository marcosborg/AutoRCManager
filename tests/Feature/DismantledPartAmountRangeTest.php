<?php

namespace Tests\Feature;

use App\Models\{DismantledPart, Permission, Role, User, Vehicle};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class DismantledPartAmountRangeTest extends TestCase
{
    use DatabaseTransactions;

    private function actor(): User
    {
        $role = Role::create(['title'=>uniqid('Inventory range ')]);
        $role->permissions()->attach(Permission::firstOrCreate(['title'=>'repair_access']));
        $user = User::factory()->create();
        $user->roles()->attach($role);
        return $user;
    }

    private function part(Vehicle $vehicle, User $user, $value, array $extra=[]): DismantledPart
    {
        return DismantledPart::create($extra + ['vehicle_id'=>$vehicle->id,
            'description'=>'Alternador', 'condition'=>'good', 'location'=>'Prateleira A',
            'value'=>$value,'created_by_id'=>$user->id,'submission_token'=>(string)Str::uuid()]);
    }

    public function test_inclusive_comma_limits_combine_with_origin_condition_location_and_search_without_writes(): void
    {
        $user=$this->actor(); $this->actingAs($user);
        $origin=Vehicle::create(['foreign_license'=>'RANGE-ORIGIN']);
        $other=Vehicle::create(['foreign_license'=>'RANGE-OTHER']);
        $low=$this->part($origin,$user,'25.50');
        $high=$this->part($origin,$user,'100.00');
        foreach ([null,'0.00','25.49','100.01'] as $value) $this->part($origin,$user,$value);
        $this->part($other,$user,'50.00');
        $this->part($origin,$user,'50.00',['condition'=>'untested']);
        $this->part($origin,$user,'50.00',['location'=>'Outro local']);
        $this->part($origin,$user,'50.00',['description'=>'Espelho']);
        $before=DismantledPart::orderBy('id')->get()->map->getAttributes()->all();
        $origin->delete(); // Archived origins remain consultable.
        $this->get(route('admin.dismantled-parts.index',['vehicle_id'=>$origin->id,'condition'=>'good',
            'location'=>'Prateleira A','search'=>'Alternador','amount_min'=>'25,50','amount_max'=>'100']))
            ->assertOk()->assertViewHas('parts',fn($p)=>$p->pluck('id')->all()===[$high->id,$low->id])
            ->assertSee('Origem arquivada')->assertSee('25,50')->assertSee('100,00');
        $this->assertSame($before,DismantledPart::orderBy('id')->get()->map->getAttributes()->all());
    }

    public function test_zero_is_a_value_but_undefined_is_not_and_one_sided_limits_work(): void
    {
        $user=$this->actor(); $this->actingAs($user);
        $origin=Vehicle::create(['license'=>'RANGE-ZERO']);
        $zero=$this->part($origin,$user,'0.00');
        $unknown=$this->part($origin,$user,null);
        $upper=$this->part($origin,$user,'50.00');
        $base=['vehicle_id'=>$origin->id];
        $this->get(route('admin.dismantled-parts.index',$base+['amount_max'=>'0']))
            ->assertOk()->assertViewHas('parts',fn($p)=>$p->pluck('id')->all()===[$zero->id]);
        $this->get(route('admin.dismantled-parts.index',$base+['amount_min'=>'50']))
            ->assertOk()->assertViewHas('parts',fn($p)=>$p->pluck('id')->all()===[$upper->id]);
        $this->get(route('admin.dismantled-parts.index',$base))
            ->assertOk()->assertViewHas('parts',fn($p)=>$p->contains('id',$unknown->id));
    }

    public function test_invalid_limits_are_rejected_and_permissions_still_apply(): void
    {
        $this->actingAs($this->actor());
        foreach ([['amount_min'=>'-1'],['amount_max'=>'abc'],['amount_min'=>['5']],
            ['amount_min'=>'100','amount_max'=>'25']] as $filters) {
            $this->getJson(route('admin.dismantled-parts.index',$filters))->assertUnprocessable();
        }
        $this->actingAs(User::factory()->create())->get(route('admin.dismantled-parts.index',['amount_min'=>0]))->assertForbidden();
    }

    public function test_export_includes_all_filtered_rows_and_safe_complete_history_without_writes(): void
    {
        $user=$this->actor(); $this->actingAs($user);
        $origin=Vehicle::create(['foreign_license'=>'EXPORT-ORIGIN']);
        for($i=0;$i<52;$i++) $this->part($origin,$user,'25.50',['reference'=>'=SUM(1;2)','notes'=>"Nota; com\nlinhas"]);
        $this->part($origin,$user,'100.01');
        $this->part($origin,$user,null);
        $origin->delete();
        $before=DismantledPart::orderBy('id')->get()->map->getAttributes()->all();
        $response=$this->get(route('admin.dismantled-parts.index',['vehicle_id'=>$origin->id,'condition'=>'good','location'=>'Prateleira A','search'=>'Alternador','amount_min'=>'25,50','amount_max'=>'100','page'=>2,'export'=>'csv']))->assertOk()->assertDownload('pecas-desmantelamento.csv');
        $stream=fopen('php://temp','w+');fwrite($stream,$response->streamedContent());rewind($stream);
        $header=fgetcsv($stream,0,';', '"', '');$this->assertCount(12,$header);
        $rows=[];while(($row=fgetcsv($stream,0,';', '"', ''))!==false)$rows[]=$row;fclose($stream);
        $this->assertCount(52,$rows);
        foreach($rows as $row){$this->assertSame('EXPORT-ORIGIN',$row[1]);$this->assertSame('Sim',$row[3]);$this->assertSame("'=SUM(1;2)",$row[4]);$this->assertSame('25,50',$row[8]);$this->assertSame("Nota; com\nlinhas",$row[9]);$this->assertSame($user->name,$row[10]);}
        $this->assertSame($before,DismantledPart::orderBy('id')->get()->map->getAttributes()->all());
        $this->getJson(route('admin.dismantled-parts.index',['export'=>'csv','amount_min'=>100,'amount_max'=>1]))->assertUnprocessable();
        $this->actingAs(User::factory()->create())->get(route('admin.dismantled-parts.index',['export'=>'csv']))->assertForbidden();
    }
}
