<?php

namespace App\Services;

use App\Models\CalendarTask;
use App\Models\User;
use App\Support\VehicleDocuments;
use App\Support\WorkshopPrivacy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class DashboardTaskReviewService
{
    public function review(?User $user): array
    {
        $today = Carbon::today('Europe/Lisbon');
        $until = $today->copy()->addDays(3);
        $empty = ['total' => 0, 'items' => collect(), 'until' => $until->format('d/m/Y')];
        if (!$user || !Schema::hasTable('calendar_tasks')) return $empty;

        $gate = Gate::forUser($user);
        $workshop = WorkshopPrivacy::restricted($user);
        $vehicleAccess = $gate->allows('vehicle_access');
        $types = [];
        if ($vehicleAccess) {
            $types = [CalendarTask::TYPE_IPO_DOCUMENTS_READY, CalendarTask::TYPE_NEW_LICENSE_WORKSHOP];
            if (!$workshop) $types[] = CalendarTask::TYPE_NEW_LICENSE_TOLLS;
            if (!$workshop && $gate->allows('vehicle_import_process_access')) $types[] = CalendarTask::TYPE_IMPORT_DEADLINE;
            if (!$workshop && $gate->allows('vehicle_documents_area_access')) $types[] = 'vehicle_document_followup';
        }
        // Filter before counting/loading: assigned tasks must not bypass process permissions.
        $query = CalendarTask::query()->visibleTo($user)->whereNull('completed_at')
            ->whereDate('due_date', '<=', $until->toDateString())
            ->where(fn ($q) => $q->whereNull('type')->orWhereIn('type', $types));
        if (!$vehicleAccess) $query->whereNull('vehicle_id');
        if ($workshop) $query->where(fn ($q) => $q->whereNull('recipient_group')->orWhere('recipient_group', CalendarTask::GROUP_WORKSHOP));

        $total = (clone $query)->count();
        $items = $query->orderBy('due_date')->orderBy('id')->limit(10)->get()->map(function ($task) use ($gate, $workshop, $today) {
            $date = Carbon::parse($task->getRawOriginal('due_date'), 'Europe/Lisbon')->startOfDay();
            return [
                'id' => $task->id,
                'title' => $task->title,
                'date' => $date->format('d/m/Y'),
                'timing' => $date->lt($today) ? 'Em atraso' : ($date->equalTo($today) ? 'Hoje' : 'Próximos dias'),
                'url' => $this->destination($task, $gate, $workshop),
            ];
        });
        return ['total' => $total, 'items' => $items, 'until' => $empty['until']];
    }

    private function destination(CalendarTask $task, $gate, bool $workshop): string
    {
        $fallback = route('admin.systemCalendar').'#task-'.$task->id;
        if (!$task->vehicle_id || !$gate->allows('vehicle_access')) return $fallback;
        if ($task->type === 'vehicle_document_followup' && !$workshop && $gate->allows('vehicle_documents_area_access')) {
            $path = parse_url((string) $task->target_url, PHP_URL_PATH);
            if (is_string($path) && preg_match('~^/admin/vehicles/'.(int) $task->vehicle_id.'/documents/([a-z_]+)/followup$~', $path, $matches)
                && array_key_exists($matches[1], VehicleDocuments::applicabilityDocuments())) {
                return route('admin.vehicles.documents.followup', [$task->vehicle_id, $matches[1]]);
            }
            return $fallback;
        }
        if (!$gate->allows('vehicle_edit')) return $fallback;
        if (in_array($task->type, [CalendarTask::TYPE_IPO_DOCUMENTS_READY, CalendarTask::TYPE_NEW_LICENSE_WORKSHOP, CalendarTask::TYPE_NEW_LICENSE_TOLLS], true)) {
            return route('admin.vehicles.edit', $task->vehicle_id);
        }
        if ($task->type === CalendarTask::TYPE_IMPORT_DEADLINE && !$workshop && $gate->allows('vehicle_import_process_access')) {
            return route('admin.vehicles.edit', $task->vehicle_id);
        }
        return $fallback;
    }
}
