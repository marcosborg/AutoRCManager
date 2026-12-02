<?php

namespace Tests\Feature;

use App\Models\{Client, Permission, Role, User, Vehicle, VehicleInvoiceRecipient};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VehicleInvoiceRecipientTest extends TestCase
{
    use DatabaseTransactions;

    private function login(array $permissions = ['vehicle_access', 'sale_access', 'vehicle_documents_area_access', 'vehicle_edit'], ?string $roleName = null): User
    {
        $role = Role::create(['title' => $roleName ?? uniqid('Recipient ')]);
        foreach ($permissions as $permission) $role->permissions()->attach(Permission::firstOrCreate(['title' => $permission])->id);
        $user = User::factory()->create();
        $user->roles()->attach($role);
        $this->actingAs($user);
        return $user;
    }

    private function vehicle(): Vehicle
    {
        return Vehicle::create(['license' => uniqid('REC17'), 'client_id' => Client::create(['name' => 'Original buyer'])->id, 'pvp' => 12345, 'is_invoiced' => false])->fresh();
    }

    private function url(Vehicle $vehicle): string
    {
        return route('admin.vehicles.documents.invoice-recipient', $vehicle);
    }

    public function test_old_record_is_unconfirmed_and_reading_creates_nothing(): void
    {
        $this->login(); $v = $this->vehicle(); $before = $v->getAttributes();
        $this->get($this->url($v))->assertOk()->assertSee('Por confirmar')->assertSee('Original buyer');
        $this->assertSame(0, VehicleInvoiceRecipient::where('vehicle_id', $v->id)->count());
        $this->assertSame($before, $v->fresh()->getAttributes());
    }

    public function test_separate_recipient_preserves_sale_and_records_author_and_history_without_duplicates(): void
    {
        $user = $this->login(); $v = $this->vehicle(); $before = $v->getAttributes();
        $other = Client::create(['name' => 'Invoice company']);
        $this->post($this->url($v), ['mode' => 'other', 'client_id' => $other->id])->assertRedirect($this->url($v));
        $this->post($this->url($v), ['mode' => 'other', 'client_id' => $other->id])->assertRedirect();
        $r = VehicleInvoiceRecipient::where('vehicle_id', $v->id)->firstOrFail();
        $this->assertEquals($other->id, $r->client_id);
        $this->assertCount(1, $r->history);
        $this->assertSame($user->id, $r->history[0]['user_id']);
        $this->assertNotEmpty($r->history[0]['at']);
        $this->assertSame($before, $v->fresh()->getAttributes());
        $this->post($this->url($v), ['mode' => 'unconfirmed'])->assertRedirect();
        $this->assertNull($r->fresh()->client_id);
        $this->assertSame('Invoice company', $r->fresh()->history[1]['previous_name']);
    }

    public function test_confirming_buyer_saves_explicit_recipient_even_after_buyer_changes(): void
    {
        $this->login(); $v = $this->vehicle(); $buyer = $v->client_id;
        $this->post($this->url($v), ['mode' => 'buyer'])->assertRedirect();
        $v->update(['client_id' => Client::create(['name' => 'New buyer'])->id]);
        $this->assertEquals($buyer, VehicleInvoiceRecipient::where('vehicle_id', $v->id)->firstOrFail()->client_id);
        $this->get($this->url($v))->assertOk()->assertSee('Original buyer')->assertSee('New buyer');
    }

    public function test_invalid_archived_and_missing_clients_are_rejected(): void
    {
        $this->login(); $v = $this->vehicle();
        $this->postJson($this->url($v), ['mode' => 'other', 'client_id' => 99999999])->assertUnprocessable();
        $this->postJson($this->url($v), ['mode' => 'invalid'])->assertUnprocessable();
        $client = Client::create(['name' => 'Archived']); $client->delete();
        $this->postJson($this->url($v), ['mode' => 'other', 'client_id' => $client->id])->assertUnprocessable();
        $v->update(['client_id' => null]);
        $this->postJson($this->url($v), ['mode' => 'buyer'])->assertUnprocessable();
    }

    public function test_single_choice_saves_client_without_a_buyer_and_preserves_vehicle(): void
    {
        $this->login(); $v = $this->vehicle(); $v->update(['client_id' => null]);
        $before = $v->fresh()->getAttributes();
        $client = Client::create(['name' => 'Chosen invoice recipient']);
        $this->get($this->url($v))->assertOk()->assertDontSee('value="buyer"', false);
        $this->post($this->url($v), ['recipient_choice' => 'client:'.$client->id, 'mode' => 'buyer'])
            ->assertSessionHasNoErrors()->assertRedirect($this->url($v));
        $this->assertEquals($client->id, VehicleInvoiceRecipient::where('vehicle_id', $v->id)->firstOrFail()->client_id);
        $this->assertSame($before, $v->fresh()->getAttributes());
        $this->get($this->url($v))->assertOk()->assertSee('Chosen invoice recipient');
        $this->postJson($this->url($v), ['recipient_choice' => 'client:invalid'])->assertUnprocessable();
        $this->post($this->url($v), ['recipient_choice' => 'unconfirmed'])->assertSessionHasNoErrors();
        $this->assertNull(VehicleInvoiceRecipient::where('vehicle_id', $v->id)->firstOrFail()->client_id);
    }

    public function test_permissions_apply_to_read_write_and_api(): void
    {
        $v = $this->vehicle();
        $this->login(['vehicle_access', 'sale_access', 'vehicle_documents_area_access']);
        $this->get($this->url($v))->assertOk()->assertDontSee('Guardar destinatário');
        $this->post($this->url($v), ['mode' => 'buyer'])->assertForbidden();
        foreach (['vehicle_access', 'sale_access', 'vehicle_documents_area_access'] as $missing) {
            $this->login(array_diff(['vehicle_access', 'sale_access', 'vehicle_documents_area_access', 'vehicle_edit'], [$missing]));
            $this->get($this->url($v))->assertForbidden();
            $this->post($this->url($v), ['mode' => 'buyer'])->assertForbidden();
        }
        foreach (['Aux. oficina', 'Chefe oficina'] as $role) {
            $this->login(['vehicle_access', 'sale_access', 'vehicle_documents_area_access', 'vehicle_edit'], $role);
            $this->get($this->url($v))->assertForbidden();
            $this->post($this->url($v), ['mode' => 'buyer'])->assertForbidden();
            $this->getJson('/api/v1/backoffice/vehicles/'.$v->id.'/documents/invoice-recipient')->assertForbidden();
        }
    }

    public function test_only_identified_non_annulled_invoice_files_appear(): void
    {
        $this->login(); $v = $this->vehicle();
        foreach (['valid', 'annulled', 'unknown'] as $kind) {
            $props = $kind === 'unknown' ? [] : ['document_classification' => ['type' => 'sale_invoice']];
            if ($kind === 'annulled') $props['document_annulment'] = ['reason' => 'Error'];
            $v->media()->create(['collection_name' => 'documents', 'name' => $kind, 'file_name' => $kind.'.pdf', 'disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => $props, 'generated_conversions' => [], 'responsive_images' => []]);
        }
        $this->get($this->url($v))->assertOk()->assertSee('valid.pdf')->assertDontSee('annulled.pdf')->assertDontSee('unknown.pdf');
    }
}
