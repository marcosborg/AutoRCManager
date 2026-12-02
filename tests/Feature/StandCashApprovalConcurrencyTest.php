<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\{StandCashPaymentApprovalController, VehicleController};
use App\Models\{AccountOperation, PaymentMethod, Role, StandCashPaymentApproval, User, Vehicle, VehicleClientPayment};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Event, Gate};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StandCashApprovalConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): StandCashPaymentApproval
    {
        $user = User::factory()->create();
        $role = Role::create(['title' => 'Stand Adm']);
        $user->roles()->attach($role);
        $this->actingAs($user);
        Gate::define('vehicle_edit', fn () => true);
        $vehicle = Vehicle::create(['license' => 'TEST-APPROVAL-'.uniqid()]);
        $method = PaymentMethod::create(['name' => 'Approval test']);
        $payment = VehicleClientPayment::create(['vehicle_id'=>$vehicle->id,'payment_method_id'=>$method->id,
            'amount'=>12,'paid_at'=>now()->format(config('panel.date_format'))]);
        return StandCashPaymentApproval::create(['vehicle_id'=>$vehicle->id,'vehicle_client_payment_id'=>$payment->id,'status'=>'pending']);
    }

    private function reject(StandCashPaymentApproval $approval): void
    {
        app(StandCashPaymentApprovalController::class)->reject(new Request(['rejection_reason'=>'Test rejection']), $approval);
    }

    private function assertRejected(callable $action, int $status = 422): void
    {
        try { $action(); $this->fail('A stale or unauthorized operation was accepted.'); }
        catch (HttpException $e) { $this->assertSame($status, $e->getStatusCode()); }
    }

    public function test_stale_second_approval_cannot_create_a_second_movement(): void
    {
        $approval=$this->fixture();
        $first=$approval->fresh(); $stale=$approval->fresh();
        $before=$approval->payment->getAttributes();
        $controller=app(StandCashPaymentApprovalController::class);
        $controller->approve($first);
        $originalOperation=$approval->fresh()->cash_operation_id;
        $this->assertRejected(fn()=>$controller->approve($stale));
        $this->assertRejected(fn()=>$controller->approve($approval->fresh()));
        $operations=AccountOperation::where('vehicle_id',$approval->vehicle_id)->get();
        $this->assertCount(1,$operations);
        $this->assertEquals($originalOperation,$operations->first()->id);
        $this->assertEquals(12,$operations->first()->total);
        $this->assertSame($before,$approval->payment->fresh()->getAttributes());
        $this->assertSame('approved',$approval->fresh()->status);
    }

    public function test_stale_rejection_cannot_remove_an_approved_receipt(): void
    {
        $approval=$this->fixture(); $stale=$approval->fresh();
        app(StandCashPaymentApprovalController::class)->approve($approval);
        $this->assertRejected(fn()=>$this->reject($stale));
        $this->assertSame('approved',$approval->fresh()->status);
        $this->assertNotNull($approval->payment->fresh());
        $this->assertSame(1,AccountOperation::where('vehicle_id',$approval->vehicle_id)->count());
    }

    public function test_stale_approval_cannot_restore_a_rejected_receipt(): void
    {
        $approval=$this->fixture(); $stale=$approval->fresh();
        $this->reject($approval);
        $this->assertRejected(fn()=>app(StandCashPaymentApprovalController::class)->approve($stale));
        $this->assertSame('rejected',$approval->fresh()->status);
        $this->assertTrue(VehicleClientPayment::withTrashed()->findOrFail($approval->vehicle_client_payment_id)->trashed());
        $this->assertSame(0,AccountOperation::where('vehicle_id',$approval->vehicle_id)->count());
    }

    public function test_stale_approval_and_rejection_cannot_process_a_removed_receipt(): void
    {
        $approval=$this->fixture(); $stale=$approval->fresh();
        app(VehicleController::class)->destroyClientPayment(new Request(),$approval->vehicle,$approval->vehicle_client_payment_id);
        $this->assertRejected(fn()=>app(StandCashPaymentApprovalController::class)->approve($stale));
        $this->assertRejected(fn()=>$this->reject($stale));
        $this->assertTrue(StandCashPaymentApproval::withTrashed()->findOrFail($approval->id)->trashed());
        $this->assertTrue(VehicleClientPayment::withTrashed()->findOrFail($approval->vehicle_client_payment_id)->trashed());
        $this->assertSame(0,AccountOperation::where('vehicle_id',$approval->vehicle_id)->count());
    }

    public function test_removal_after_approval_removes_only_the_associated_movement(): void
    {
        $approval=$this->fixture();
        app(StandCashPaymentApprovalController::class)->approve($approval);
        $operationId=$approval->fresh()->cash_operation_id;
        $other=AccountOperation::create(['description'=>'Unrelated test movement','movement_type'=>'income','total'=>8,'vehicle_id'=>$approval->vehicle_id,'qty'=>1,'date'=>now()->toDateString()]);
        app(VehicleController::class)->destroyClientPayment(new Request(),$approval->vehicle,$approval->vehicle_client_payment_id);
        $this->assertTrue(AccountOperation::withTrashed()->findOrFail($operationId)->trashed());
        $this->assertNotNull($other->fresh());
        $this->assertSame(1,AccountOperation::where('vehicle_id',$approval->vehicle_id)->count());
    }

    public function test_failed_approval_rolls_back_the_new_movement(): void
    {
        $approval=$this->fixture();
        $event='eloquent.updating: '.StandCashPaymentApproval::class;
        Event::listen($event, function () { throw new \RuntimeException('Simulated approval save failure'); });
        try {
            app(StandCashPaymentApprovalController::class)->approve($approval);
            $this->fail('Expected failure was not raised.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated approval save failure',$e->getMessage());
        } finally { Event::forget($event); }
        $this->assertSame('pending',$approval->fresh()->status);
        $this->assertNull($approval->fresh()->cash_operation_id);
        $this->assertSame(0,AccountOperation::withTrashed()->where('vehicle_id',$approval->vehicle_id)->count());
    }

    public function test_failed_removal_rolls_back_the_movement_deletion(): void
    {
        $approval=$this->fixture();
        app(StandCashPaymentApprovalController::class)->approve($approval);
        $operationId=$approval->fresh()->cash_operation_id;
        $event='eloquent.deleting: '.StandCashPaymentApproval::class;
        Event::listen($event, function () { throw new \RuntimeException('Simulated removal failure'); });
        try {
            app(VehicleController::class)->destroyClientPayment(new Request(),$approval->vehicle,$approval->vehicle_client_payment_id);
            $this->fail('Expected failure was not raised.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated removal failure',$e->getMessage());
        } finally { Event::forget($event); }
        $this->assertNotNull(AccountOperation::find($operationId));
        $this->assertNotNull($approval->fresh());
        $this->assertNotNull(VehicleClientPayment::find($approval->vehicle_client_payment_id));
    }

    public function test_existing_authorization_is_preserved(): void
    {
        $approval=$this->fixture();
        $this->actingAs(User::factory()->create());
        $this->assertRejected(fn()=>app(StandCashPaymentApprovalController::class)->approve($approval),403);
        $this->assertRejected(fn()=>$this->reject($approval),403);
        Gate::define('vehicle_edit',fn()=>false);
        $this->assertRejected(fn()=>app(VehicleController::class)->destroyClientPayment(new Request(),$approval->vehicle,$approval->vehicle_client_payment_id),403);
        $this->assertSame('pending',$approval->fresh()->status);
        $this->assertSame(0,AccountOperation::where('vehicle_id',$approval->vehicle_id)->count());
    }
}
