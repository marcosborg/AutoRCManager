<?php

namespace Tests\Feature;

use App\Models\{PartOrder, PartPayment, Permission, Role, Suplier, User};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PartPaymentAgendaTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function actor(bool $allowed = true): User
    {
        $role = Role::create(['title' => uniqid('Agenda22 ')]);
        if ($allowed) $role->permissions()->attach(Permission::firstOrCreate(['title' => 'part_payment_access'])->id);
        $user = User::factory()->create();
        $user->roles()->attach($role);
        return $user;
    }

    public function test_period_boundaries_use_portugal_date_and_do_not_change_payments(): void
    {
        // Still June 1 in UTC, already June 2 in Portugal.
        Carbon::setTestNow(Carbon::parse('2026-06-01 23:30:00', 'UTC'));
        $this->actingAs($this->actor());
        $supplier = Suplier::create(['name' => uniqid('Agenda supplier ')]);
        $order = PartOrder::create(['status' => 'ordered', 'priority' => 'normal']);
        $ids = [];
        foreach (['overdue' => '2026-06-01', 'today' => '2026-06-02', 'tomorrow' => '2026-06-03', 'day7' => '2026-06-09', 'later' => '2026-06-10', 'undated' => null] as $key => $date) {
            $ids[$key] = PartPayment::create(['part_order_id' => $order->id, 'suplier_id' => $supplier->id, 'amount' => 100,
                'payment_status' => $key === 'day7' ? 'partially_paid' : 'pending', 'due_date' => $date])->id;
        }
        foreach (['paid', 'cancelled'] as $status) {
            foreach (['2026-06-01', '2026-06-02', '2026-06-03', '2026-06-10', null] as $date) {
                PartPayment::create(['part_order_id' => $order->id, 'suplier_id' => $supplier->id, 'amount' => 100, 'payment_status' => $status, 'due_date' => $date]);
            }
        }
        $deleted = PartPayment::create(['part_order_id'=>$order->id,'suplier_id'=>$supplier->id,'amount'=>100,'payment_status'=>'pending','due_date'=>'2026-06-02']);
        $deleted->delete();
        $before = PartPayment::withTrashed()->where('suplier_id', $supplier->id)->get()->toArray();
        $expected = ['overdue'=>[$ids['overdue']], 'today'=>[$ids['today']], 'next7'=>[$ids['tomorrow'],$ids['day7']], 'later'=>[$ids['later']], 'undated'=>[$ids['undated']]];
        foreach ($expected as $period => $matches) {
            $params = ['agenda'=>$period, 'suplier_id'=>$supplier->id];
            $this->get(route('admin.part-payments.index', $params))->assertOk()
                ->assertViewHas('partPayments', fn($p)=>$p->pluck('id')->all() === $matches)
                ->assertViewHas('agendaCounts', fn($c)=>$c === ['all'=>16,'overdue'=>1,'today'=>1,'next7'=>2,'later'=>1,'undated'=>1]);
            $export = $this->get(route('admin.part-payments.index', $params + ['export'=>'csv','page'=>99]))->assertOk()->assertDownload();
            $stream = fopen('php://temp','r+'); fwrite($stream, substr($export->streamedContent(),3)); rewind($stream);
            fgetcsv($stream,0,';'); $exported=[]; while($row=fgetcsv($stream,0,';')) $exported[]=(int)$row[0]; fclose($stream);
            $this->assertSame($matches, $exported);
        }
        $this->get(route('admin.part-payments.index',['suplier_id'=>$supplier->id]))->assertOk()->assertViewHas('partPayments',fn($p)=>$p->total() === 16);
        $this->get(route('admin.part-payments.index',['suplier_id'=>$supplier->id,'overdue'=>1]))->assertOk()->assertViewHas('partPayments',fn($p)=>$p->pluck('id')->all() === [$ids['overdue']]);
        $this->assertSame($before, PartPayment::withTrashed()->where('suplier_id',$supplier->id)->get()->toArray());
    }

    public function test_filters_permissions_empty_periods_and_invalid_input(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 12:00:00','Europe/Lisbon'));
        $this->actingAs($this->actor());
        $supplier = Suplier::create(['name'=>uniqid('Agenda filters ')]);
        $order = PartOrder::create(['status'=>'ordered','priority'=>'normal']);
        foreach ([['pending',10],['partially_paid',20],['paid',20]] as [$status,$amount]) {
            PartPayment::create(['part_order_id'=>$order->id,'suplier_id'=>$supplier->id,'amount'=>$amount,'payment_status'=>$status,'due_date'=>'2026-12-02']);
        }
        $params=['agenda'=>'today','suplier_id'=>$supplier->id,'payment_status'=>'partially_paid','amount_min'=>'20,00','amount_max'=>'20,00'];
        $this->get(route('admin.part-payments.index',$params))->assertOk()->assertViewHas('partPayments',fn($p)=>$p->total()===1)
            ->assertViewHas('agendaCounts',fn($c)=>$c['all']===1 && $c['today']===1)->assertSee('Valor registado')
            ->assertDontSee('btn-xs btn-info', false)->assertDontSee('btn-xs btn-primary', false);
        $this->get(route('admin.part-payments.index',['agenda'=>'undated','suplier_id'=>$supplier->id]))->assertOk()->assertSee('Sem pagamentos para este período e filtros.');
        $this->getJson(route('admin.part-payments.index',['agenda'=>'invalid']))->assertUnprocessable();
        $this->actingAs($this->actor(false));
        $this->get(route('admin.part-payments.index',['agenda'=>'today']))->assertForbidden();
        $this->get(route('admin.part-payments.index',['agenda'=>'today','export'=>'csv']))->assertForbidden();
    }
}
