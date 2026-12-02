<div class="panel panel-default" id="dashboard-task-review">
    <div class="panel-heading"><strong>A tratar</strong> <a class="btn btn-xs btn-default pull-right" href="{{ route('admin.systemCalendar') }}">Abrir calendário</a></div>
    <div class="panel-body">
        <p>Tarefas existentes em atraso, para hoje ou até {{ $taskReview['until'] }}. Apenas tarefas acessíveis ao seu perfil.</p>
        <p><strong>{{ $taskReview['total'] }} tarefa(s) por tratar.</strong> @if($taskReview['total'] > 10) A mostrar as 10 primeiras por data. Consulte as restantes no calendário. @endif</p>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Tarefa</th><th>Prazo</th><th>Situação</th></tr></thead><tbody>
            @forelse($taskReview['items'] as $task)
                <tr><td><a href="{{ $task['url'] }}">{{ $task['title'] }}</a></td><td>{{ $task['date'] }}</td><td>{{ $task['timing'] }}</td></tr>
            @empty
                <tr><td colspan="3">Sem tarefas acessíveis por tratar neste período.</td></tr>
            @endforelse
        </tbody></table></div>
        <p class="help-block">Abra a tarefa para consultar o processo. Esta lista não conclui nem altera tarefas.</p>
    </div>
</div>
