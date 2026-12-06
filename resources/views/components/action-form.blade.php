{{--
    A POST form with a single button. With "confirm", the user must accept a dialog first
    and the request carries confirmed=1, which the controller requires.
--}}
@props([
    'action',
    'label',
    'confirm' => null,
    'fields' => [],
    'method' => 'POST',
    'variant' => 'primary',
    'busy' => 'Working…',
])

<form method="POST" action="{{ $action }}" @if ($confirm) data-confirm="{{ $confirm }}" @endif {{ $attributes }}>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    @foreach ($fields as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    @if ($confirm)
        <input type="hidden" name="confirmed" value="0">
    @endif

    <button type="submit" data-busy-label="{{ $busy }}" @class([
        'rounded-lg px-4 py-2 text-sm font-semibold transition disabled:cursor-wait disabled:opacity-60',
        'bg-blue-600 hover:bg-blue-500' => $variant === 'primary',
        'bg-red-600 hover:bg-red-500' => $variant === 'danger',
        'border border-slate-700 text-slate-200 hover:bg-slate-800' => $variant === 'neutral',
    ])>{{ $label }}</button>
</form>
