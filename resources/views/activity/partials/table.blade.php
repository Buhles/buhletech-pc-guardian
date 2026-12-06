@use('App\Enums\ActivityStatus')

@if ($activities->isEmpty())
    <p class="text-sm text-slate-400">Nothing has been recorded yet.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr>
                    <th class="py-2 pr-4">When</th>
                    <th class="py-2 pr-4">Activity</th>
                    <th class="py-2 pr-4">Status</th>
                    <th class="py-2">Result</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach ($activities as $activity)
                    <tr class="align-top">
                        <td class="whitespace-nowrap py-3 pr-4 text-slate-400">{{ $activity->created_at->format('j M Y, H:i:s') }}</td>
                        <td class="py-3 pr-4 font-medium">{{ $activity->description }}</td>
                        <td class="py-3 pr-4">
                            <x-status-badge :ok="match ($activity->status) { ActivityStatus::Success => true, ActivityStatus::Failed => false, default => null }">
                                {{ $activity->status->label() }}
                            </x-status-badge>
                        </td>
                        <td class="py-3 text-slate-400">{{ $activity->result }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
