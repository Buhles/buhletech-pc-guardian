<x-card title="Important Windows Services">
    <ul class="divide-y divide-slate-800 text-sm">
        @foreach ($services as $service)
            <li class="flex items-center justify-between gap-4 py-2">
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ $service['display_name'] }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $service['purpose'] }} · starts {{ Str::lower($service['start_type'] ?? 'never') }}</p>
                </div>
                <x-status-badge :ok="$service['healthy'] ? ($service['status'] === 'Running' ? true : null) : false">{{ $service['status'] }}</x-status-badge>
            </li>
        @endforeach
    </ul>
    <p class="mt-3 text-xs text-slate-500">"Stopped" is normal for services set to start manually: Windows starts them when needed.</p>
</x-card>
