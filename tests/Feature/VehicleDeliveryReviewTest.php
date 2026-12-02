<?php

namespace Tests\Feature;

use App\Models\{Client, Permission, Role, SaleClosureApproval, User, Vehicle, VehicleInvoiceRecipient, VehicleSuspendedSale};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VehicleDeliveryReviewTest extends TestCase
{
    use DatabaseTransactions;

    private const PERMISSIONS = ['vehicle_access', 'sale_access', 'vehicle_documents_area_access'];

    private function login(array $permissions = self::PERMISSIONS, ?string $roleName = null): void
    {
        $role = Role::firstOrCreate(['title' => $roleName ?? uniqid('Delivery ')]);
        foreach ($permissions as $permission) $role->permissions()->syncWithoutDetaching(Permission::firstOrCreate(['title' => $permission])->id);
        $user = User::factory()->create(); $user->roles()->attach($role); $this->actingAs($user);
    }

    private function url(Vehicle $vehicle): string
    {
        return route('admin.vehicles.delivery-review', $vehicle);
    }

    public function test_empty_and_repeated_review_does_not_confirm_or_change_anything(): void
    {
        $this->login(); $v = Vehicle::create(['license' => 'TEST-D18']); $before = $v->fresh()->getAttributes();
        $counts = [VehicleInvoiceRecipient::count(), SaleClosureApproval::count()];
        for ($i = 0; $i < 2; $i++) {
            $this->get($this->url($v))->assertOk()->assertSee('Por confirmar')->assertSee('não autoriza a entrega')->assertDontSee('Guardar');
        }
        $this->assertSame($before, $v->fresh()->getAttributes());
        $this->assertSame($counts, [VehicleInvoiceRecipient::count(), SaleClosureApproval::count()]);
    }

    public function test_invoice_evidence_is_separate_from_flag_and_recipient_and_manual_checks(): void
    {
        $this->login(); $buyer = Client::create(['name' => 'Buyer18']); $other = Client::create(['name' => 'Recipient18']);
        $v = Vehicle::create(['license' => 'DOC-D18', 'client_id' => $buyer->id, 'is_invoiced' => true, 'ownership_documents_ready_at' => '2026-12-01 10:00:00']);
        VehicleInvoiceRecipient::create(['vehicle_id' => $v->id, 'client_id' => $other->id]);
        foreach (['valid', 'annulled', 'unknown'] as $kind) {
            $properties = $kind === 'unknown' ? [] : ['document_classification' => ['type' => 'sale_invoice']];
            if ($kind === 'annulled') $properties['document_annulment'] = ['reason' => 'Wrong'];
            $v->media()->create(['collection_name' => 'documents', 'name' => $kind, 'file_name' => $kind.'.pdf', 'disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => $properties, 'generated_conversions' => [], 'responsive_images' => []]);
        }
        $this->get($this->url($v))->assertOk()->assertSee('Buyer18')->assertSee('Recipient18')->assertSee('valid.pdf')->assertDontSee('annulled.pdf')->assertDontSee('unknown.pdf')->assertSee('01/12/2026 10:00')->assertSee('Por confirmar');
        $this->assertNull($v->fresh()->ownership_payments_completed_at);
        $this->assertNull($v->fresh()->sele_chekout);
    }

    public function test_recorded_payments_are_not_treated_as_confirmation_or_authorization(): void
    {
        $this->login(); $v = Vehicle::create(['license' => 'PAY-D18', 'pvp' => 100]);
        $v->client_payments()->create(['amount' => 100, 'payment_method_id' => \App\Models\PaymentMethod::create(['name' => 'D18 payment'])->id, 'paid_at' => '2026-12-02']);
        $v->sale_closure_approvals()->create(['trigger_type' => 'payment', 'status' => 'approved', 'closed_at' => now(), 'approved_at' => now(), 'sales_total' => 100, 'client_payments_total' => 100, 'trade_ins_total' => 0, 'outstanding_amount' => 0]);
        $this->get($this->url($v))->assertOk()->assertSee('Pagamentos de cliente registados')->assertSee('mesmo quando a diferença é zero')->assertSee('reservada aos perfis autorizados')->assertDontSee('Último pedido:');
        $this->getJson('/api/v1/backoffice/vehicles/'.$v->id.'/delivery-review')->assertForbidden();
        $review = app(\App\Services\VehicleDeliveryReviewService::class)->review($v, false);
        $this->assertEquals(100, $review['payment_totals']['client_payments_total']);
        $this->assertEquals(0, $review['payment_totals']['outstanding_amount']);
        $this->assertNull($review['approval']);
        $this->assertNull($v->fresh()->ownership_payments_completed_at);
    }

    public function test_authorized_approval_and_active_suspension_are_shown_without_conversion(): void
    {
        $this->login(self::PERMISSIONS, 'Stand Adm');
        $buyer = Client::create(['name' => 'SuspendedBuyer18']); $v = Vehicle::create(['license' => 'SUSP-D18']);
        $suspension = VehicleSuspendedSale::create(['vehicle_id' => $v->id, 'client_id' => $buyer->id, 'status' => VehicleSuspendedSale::STATUS_ACTIVE, 'suspended_at' => now()]);
        $v->sale_closure_approvals()->create(['trigger_type' => 'payment', 'status' => 'pending', 'closed_at' => now(), 'sales_total' => 100, 'client_payments_total' => 0, 'trade_ins_total' => 0, 'outstanding_amount' => 100]);
        $this->get($this->url($v))->assertOk()->assertSee('Existe uma suspensão ativa')->assertSee('Último pedido:')->assertSee('Pendente')->assertSee('não é uma nova conferência');
        $this->assertEquals(VehicleSuspendedSale::STATUS_ACTIVE, $suspension->fresh()->status);
        $this->assertNull($v->fresh()->sale_date);
    }

    public function test_all_permissions_and_workshop_restrictions_apply_to_page_and_api(): void
    {
        $v = Vehicle::create(['license' => 'GATE-D18']);
        foreach (self::PERMISSIONS as $missing) {
            $this->login(array_diff(self::PERMISSIONS, [$missing]));
            $this->get($this->url($v))->assertForbidden();
            $this->getJson('/api/v1/backoffice/vehicles/'.$v->id.'/delivery-review')->assertForbidden();
        }
        foreach (['Aux. oficina', 'Chefe oficina'] as $role) {
            $this->login(self::PERMISSIONS, $role);
            $this->get($this->url($v))->assertForbidden();
            $this->getJson('/api/v1/backoffice/vehicles/'.$v->id.'/delivery-review')->assertForbidden();
        }
    }
}
