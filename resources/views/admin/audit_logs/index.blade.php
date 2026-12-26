@extends('layouts.app')

@section('title', 'Audit Logs')
@section('description', 'Review recorded account and business activity.')

@section('content')
    <div class="space-y-6 text-[#0F172A]">
        <section>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Security</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Audit Logs</h1>
            <p class="mt-2 text-sm text-slate-500">Read-only activity records.</p>
        </section>

        <form method="GET" action="{{ route('role.audit-logs.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
                <label class="text-xs font-semibold text-slate-600">
                    Action
                    <input name="action" value="{{ $filters['action'] ?? '' }}" maxlength="50" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" placeholder="property.created">
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Actor
                    <div class="relative mt-1" id="audit-actor-combobox">
                        <input type="hidden" name="actor" id="audit_actor_id" value="{{ $filters['actor'] ?? '' }}">
                        <input
                            type="text"
                            id="audit_actor_search"
                            autocomplete="off"
                            value="{{ $selectedActor ? $selectedActor->name.' ('.$selectedActor->email.')' : (! empty($filters['actor']) ? 'Unavailable actor #'.$filters['actor'] : '') }}"
                            placeholder="Search actor by name or email"
                            class="block w-full rounded-lg border-slate-300 text-sm"
                            aria-autocomplete="list"
                            aria-controls="audit_actor_results"
                        >
                        <button type="button" id="audit_actor_clear" class="{{ empty($filters['actor']) ? 'hidden ' : '' }}absolute inset-y-0 right-2 flex items-center text-slate-400 hover:text-slate-700" aria-label="Clear selected actor">&times;</button>
                        <div id="audit_actor_results" role="listbox" class="absolute z-30 mt-1 hidden max-h-56 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg"></div>
                    </div>
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Auditable type
                    <select name="auditable_type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        <option value="">All types</option>
                        @foreach ($auditableTypes as $auditableType)
                            <option value="{{ $auditableType }}" @selected(($filters['auditable_type'] ?? '') === $auditableType)>
                                {{ class_basename($auditableType) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Date from
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Date to
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                </label>
                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white">Apply</button>
                    <a href="{{ route('role.audit-logs.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700">Clear</a>
                </div>
            </div>
        </form>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[56rem] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th scope="col" class="px-4 py-3.5">Timestamp</th>
                            <th scope="col" class="px-4 py-3.5">Actor</th>
                            <th scope="col" class="px-4 py-3.5">Action</th>
                            <th scope="col" class="px-4 py-3.5">Auditable type</th>
                            <th scope="col" class="px-4 py-3.5">Auditable ID</th>
                            <th scope="col" class="px-4 py-3.5">IP address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($auditLogs as $auditLog)
                            <tr class="text-sm text-slate-700">
                                <td class="whitespace-nowrap px-4 py-3.5">{{ $auditLog->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-3.5">{{ $auditLog->user?->name ?? 'System' }}</td>
                                <td class="px-4 py-3.5 font-medium">{{ $auditLog->action }}</td>
                                <td class="px-4 py-3.5">{{ class_basename($auditLog->auditable_type) }}</td>
                                <td class="px-4 py-3.5">{{ $auditLog->auditable_id }}</td>
                                <td class="px-4 py-3.5">{{ $auditLog->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No audit logs match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    Showing <span class="font-semibold text-slate-900">{{ $auditLogs->firstItem() ?? 0 }}</span>
                    to <span class="font-semibold text-slate-900">{{ $auditLogs->lastItem() ?? 0 }}</span>
                    of <span class="font-semibold text-slate-900">{{ $auditLogs->total() }}</span> records
                </div>
                <div>{{ $auditLogs->links() }}</div>
            </div>
        </section>
    </div>

@endsection

@section('scripts')
        <script>
            (() => {
                const search = document.getElementById('audit_actor_search');
                const hidden = document.getElementById('audit_actor_id');
                const results = document.getElementById('audit_actor_results');
                const clear = document.getElementById('audit_actor_clear');
                const searchUrl = @json(route('role.audit-logs.actors'));
                let timer;
                let requestId = 0;

                const hideResults = () => {
                    results.classList.add('hidden');
                    results.replaceChildren();
                };

                const selectActor = (actor) => {
                    hidden.value = String(actor.id);
                    search.value = `${actor.name} (${actor.email})`;
                    clear.classList.remove('hidden');
                    hideResults();
                };

                const renderResults = (actors) => {
                    results.replaceChildren();
                    if (!actors.length) {
                        const empty = document.createElement('div');
                        empty.className = 'px-3 py-2 text-slate-500';
                        empty.textContent = 'No matching actors';
                        results.appendChild(empty);
                    }

                    actors.forEach((actor) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'block w-full px-3 py-2 text-left hover:bg-slate-100';
                        button.innerHTML = `<span class="block font-medium text-slate-800"></span><span class="block text-xs text-slate-500"></span>`;
                        button.querySelector('span:first-child').textContent = actor.name;
                        button.querySelector('span:last-child').textContent = actor.email;
                        button.addEventListener('mousedown', (event) => {
                            event.preventDefault();
                            selectActor(actor);
                        });
                        results.appendChild(button);
                    });

                    results.classList.remove('hidden');
                };

                const searchActors = async () => {
                    const query = search.value.trim();
                    const currentRequest = ++requestId;
                    if (query.length < 1) {
                        hideResults();
                        return;
                    }

                    try {
                        const response = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                            headers: { Accept: 'application/json' },
                        });
                        if (!response.ok || currentRequest !== requestId) return;
                        renderResults(await response.json());
                    } catch {
                        hideResults();
                    }
                };

                search.addEventListener('input', () => {
                    hidden.value = '';
                    clear.classList.toggle('hidden', search.value === '');
                    window.clearTimeout(timer);
                    timer = window.setTimeout(searchActors, 300);
                });
                search.addEventListener('blur', () => window.setTimeout(hideResults, 150));
                clear.addEventListener('click', () => {
                    hidden.value = '';
                    search.value = '';
                    clear.classList.add('hidden');
                    hideResults();
                });
            })();
        </script>
@endsection
