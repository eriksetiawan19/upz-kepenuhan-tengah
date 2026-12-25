{{--
    Textarea. Isi awal lewat value atau slot.
        <x-form-textarea name="address" label="Address" rows="3" />
        <x-form-textarea name="notes" label="Notes" maxlength="200" counter />   → penghitung "0 / 200"
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 3,
    'required' => false,
    'help' => null,
    'counter' => false,
    'bare' => false,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $content = $value ?? trim((string) $slot);
    $maxlength = $attributes->get('maxlength');
@endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    <textarea id="{{ $id }}" @if ($name) name="{{ $name }}" @endif rows="{{ $rows }}"
        @if ($counter && $maxlength) data-app-maxlength="#{{ $id }}_counter" @endif
        {{ $attributes->class(['form-control']) }} @required($required)>{{ $content }}</textarea>
    @if ($counter && $maxlength)
        <div class="form-text text-end" id="{{ $id }}_counter">{{ mb_strlen($content) }} / {{ $maxlength }}</div>
    @endif
</x-form-group>
