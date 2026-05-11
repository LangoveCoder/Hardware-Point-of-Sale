@php
    $messages = collect(['success', 'info', 'warning', 'error'])
        ->filter(fn (string $type): bool => session()->has($type))
        ->map(fn (string $type): array => ['type' => $type, 'message' => session($type)]);

    if ($errors->any()) {
        $messages->push([
            'type' => 'error',
            'message' => $errors->first(),
        ]);
    }
@endphp

@if ($messages->isNotEmpty())
    <div class="mb-6 space-y-3">
        @foreach ($messages as $message)
            <x-alert :type="$message['type']" dismissible>
                {{ $message['message'] }}
            </x-alert>
        @endforeach
    </div>
@endif
