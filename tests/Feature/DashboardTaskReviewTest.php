<?php

namespace Tests\Feature;

use App\Models\{CalendarTask, Permission, Role, User, Vehicle};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardTaskReviewTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function login(array $permissions = [], ?string $roleName = null): User
    {
        Carbon::setTestNow('2026-12-02 12:00:00');
        $role = Role::firstOrCreate(['title' => $roleName ?? uniqid('TaskReview ')]);
        foreach ($permissions as $permission) $role->permissions()->syncWithoutDetaching(Permission::firstOrCreate(['title' => $permission])->id);
        $user = User::factory()->create(); $user->roles()->attach($role); $this->actingAs($user);
        return $user;
    }

    private function task(User $user, array $fields = []): CalendarTask
    {
        return CalendarTask::create($fields + ['title' => uniqid('Task28 '), 'due_date' => '2026-12-02', 'assigned_to_id' => $user->id, 'created_by_id' => $user->id]);
    }

    public function test_dates_count_limit_order_and_reading_preserve_existing_tasks(): void
    {
        $user = $this->login();
        $past = $this->task($user, ['title' => 'Overdue28', 'due_date' => '2026-12-01']);
        for ($i = 0; $i < 10; $i++) $this->task($user);
        $edge = $this->task($user, ['title' => 'Edge28', 'due_date' => '2026-12-05']);
        $future = $this->task($user, ['title' => 'Future28', 'due_date' => '2026-12-06']);
        $done = $this->task($user, ['title' => 'Done28', 'completed_at' => now()]);
        $before = CalendarTask::where('created_by_id', $user->id)->orderBy('id')->get()->toArray();
        $response = $this->get(route('admin.home'))->assertOk()->assertSee('A tratar')->assertSee('12 tarefa(s)')->assertSee('A mostrar as 10 primeiras')->assertSee('Em atraso');
        $review = $response->viewData('taskReview');
        $this->assertSame(12, $review['total']); $this->assertCount(10, $review['items']);
        $this->assertSame($past->id, $review['items']->first()['id']);
        $this->assertFalse($review['items']->pluck('id')->contains($future->id));
        $this->assertFalse($review['items']->pluck('id')->contains($done->id));
        $this->get(route('admin.home'))->assertOk();
        $this->assertSame($before, CalendarTask::where('created_by_id', $user->id)->orderBy('id')->get()->toArray());
    }

    public function test_visibility_keeps_assigned_and_own_manual_tasks_not_other_users(): void
    {
        $user = $this->login(); $other = User::factory()->create();
        $own = $this->task($user, ['assigned_to_id' => null]);
        $assigned = $this->task($other, ['assigned_to_id' => $user->id]);
        $hidden = $this->task($other);
        $management = $this->task($other, ['recipient_group' => CalendarTask::GROUP_MANAGEMENT, 'assigned_to_id' => null]);
        $ids = $this->get(route('admin.home'))->assertOk()->viewData('taskReview')['items']->pluck('id');
        $this->assertTrue($ids->contains($own->id)); $this->assertTrue($ids->contains($assigned->id));
        $this->assertFalse($ids->contains($hidden->id)); $this->assertFalse($ids->contains($management->id));
    }

    public function test_missing_process_permissions_filter_tasks_before_counting(): void
    {
        $user = $this->login(); $vehicle = Vehicle::create(['license' => 'TASK28']);
        $this->task($user, ['vehicle_id' => $vehicle->id, 'type' => 'vehicle_document_followup']);
        $this->task($user, ['vehicle_id' => $vehicle->id, 'type' => CalendarTask::TYPE_IMPORT_DEADLINE]);
        $this->task($user, ['vehicle_id' => $vehicle->id]);
        $this->task($user, ['type' => 'future_finance_task']);
        $review = $this->get(route('admin.home'))->assertOk()->viewData('taskReview');
        $this->assertSame(0, $review['total']); $this->assertCount(0, $review['items']);
    }

    public function test_workshop_sees_operational_group_but_not_assigned_management_or_documents(): void
    {
        $user = $this->login(['vehicle_access', 'vehicle_edit', 'vehicle_documents_area_access', 'vehicle_import_process_access'], 'Aux. oficina');
        $other = User::factory()->create(); $v = Vehicle::create(['license' => 'SHOP28']);
        $visible = $this->task($other, ['vehicle_id' => $v->id, 'type' => CalendarTask::TYPE_NEW_LICENSE_WORKSHOP, 'recipient_group' => CalendarTask::GROUP_WORKSHOP, 'assigned_to_id' => null]);
        $management = $this->task($user, ['recipient_group' => CalendarTask::GROUP_MANAGEMENT, 'title' => 'SECRET-MGMT28']);
        $docs = $this->task($user, ['vehicle_id' => $v->id, 'type' => 'vehicle_document_followup', 'title' => 'SECRET-DOC28']);
        $import = $this->task($user, ['vehicle_id' => $v->id, 'type' => CalendarTask::TYPE_IMPORT_DEADLINE, 'title' => 'SECRET-IMPORT28']);
        $response = $this->get(route('admin.home'))->assertOk()->assertViewIs('admin.workshop-home');
        $items = $response->viewData('taskReview')['items']->keyBy('id');
        $this->assertTrue($items->has($visible->id));
        foreach ([$management, $docs, $import] as $hidden) $this->assertFalse($items->has($hidden->id));
        $this->assertSame(route('admin.vehicles.edit', $v), $items[$visible->id]['url']);
    }

    public function test_lisbon_day_and_three_day_window_at_summer_midnight(): void
    {
        $user = $this->login();
        Carbon::setTestNow(Carbon::parse('2026-07-14 23:30:00', 'UTC'));
        $yesterday = $this->task($user, ['due_date' => '2026-07-14']);
        $today = $this->task($user, ['due_date' => '2026-07-15']);
        $edge = $this->task($user, ['due_date' => '2026-07-18']);
        $future = $this->task($user, ['due_date' => '2026-07-19']);
        $review = $this->get(route('admin.home'))->assertOk()->viewData('taskReview');
        $items = $review['items']->keyBy('id');
        $this->assertSame(3, $review['total']);
        $this->assertSame('18/07/2026', $review['until']);
        $this->assertSame('Em atraso', $items[$yesterday->id]['timing']);
        $this->assertSame('Hoje', $items[$today->id]['timing']);
        $this->assertSame('Próximos dias', $items[$edge->id]['timing']);
        $this->assertFalse($items->has($future->id));
    }

    public function test_links_are_rebuilt_locally_and_unknown_targets_use_calendar(): void
    {
        $user = $this->login(['vehicle_access', 'vehicle_documents_area_access']); $v = Vehicle::create(['license' => 'LINK28']);
        $doc = $this->task($user, ['vehicle_id' => $v->id, 'type' => 'vehicle_document_followup', 'target_url' => 'https://autorcmanager.pt/admin/vehicles/'.$v->id.'/documents/vehicle_ownership_title/followup']);
        $manual = $this->task($user, ['target_url' => 'https://unrelated.example/private']);
        $items = $this->get(route('admin.home'))->assertOk()->viewData('taskReview')['items']->keyBy('id');
        $this->assertSame(route('admin.vehicles.documents.followup', [$v, 'vehicle_ownership_title']), $items[$doc->id]['url']);
        $this->assertSame(route('admin.systemCalendar').'#task-'.$manual->id, $items[$manual->id]['url']);
    }
}
