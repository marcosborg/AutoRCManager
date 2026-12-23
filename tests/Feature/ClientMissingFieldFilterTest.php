<?php

namespace Tests\Feature;

use App\Models\{Client, Country, Role, User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ClientMissingFieldFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_specific_missing_field_filters_ajax_without_editing_clients(): void
    {
        $user=User::factory()->create();
        $user->roles()->sync([Role::where('title','Admin')->firstOrFail()->id]);
        $this->actingAs($user);
        $base=['name'=>'Filter Buyer','vat'=>'123456789','address'=>'Rua Exemplo','zip'=>'4000-001','location'=>'Porto','country_id'=>Country::firstOrFail()->id];
        $noVat=Client::create(array_replace($base,['vat'=>'  ']));
        $noAddress=Client::create(array_replace($base,['address'=>null]));
        $complete=Client::create($base);
        $noCountry=Client::create(array_replace($base,['country_id'=>null]));
        $archived=Client::create(array_replace($base,['vat'=>null]));$archived->delete();
        $before=Client::withTrashed()->whereIn('id',[$noVat->id,$noAddress->id,$complete->id,$noCountry->id,$archived->id])->get()->map->getAttributes()->all();
        $url=route('admin.clients.index');
        $this->get($url.'?incomplete=1&missing_field=vat')->assertOk()->assertSee('Dado por preencher');
        $headers=['X-Requested-With'=>'XMLHttpRequest'];
        $vat=$this->getJson($url.'?incomplete=1&missing_field=vat&length=-1',$headers)->assertOk()->json('data');
        $ids=array_column($vat,'id');$this->assertContains($noVat->id,$ids);$this->assertNotContains($noAddress->id,$ids);$this->assertNotContains($complete->id,$ids);$this->assertNotContains($archived->id,$ids);
        $country=$this->getJson($url.'?missing_field=country_id&length=-1',$headers)->assertOk()->json('data');
        $this->assertContains($noCountry->id,array_column($country,'id'));$this->assertNotContains($complete->id,array_column($country,'id'));
        $all=$this->getJson($url.'?incomplete=1&length=-1',$headers)->assertOk()->json('data');
        foreach([$noVat,$noAddress,$noCountry] as $client)$this->assertContains($client->id,array_column($all,'id'));
        $this->assertSame($before,Client::withTrashed()->whereIn('id',[$noVat->id,$noAddress->id,$complete->id,$noCountry->id,$archived->id])->get()->map->getAttributes()->all());
        $this->getJson($url.'?missing_field=not_a_field')->assertUnprocessable();
        $this->getJson($url.'?missing_field[]=vat')->assertUnprocessable();
        $this->actingAs(User::factory()->create())->get($url.'?missing_field=vat')->assertForbidden();
    }
}
