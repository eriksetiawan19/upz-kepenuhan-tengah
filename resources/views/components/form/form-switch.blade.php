{{--
    Switch on/off. value terkirim saat aktif, tidak terkirim saat mati (validasi pakai 'boolean').
        <x-form-switch name="is_active" label="Active" checked help="..." />
    Isi dari JS: $('#is_active').prop('checked', true)
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => '1',
    'checked' => false,
    'help' => null,
    'bare' => false,
    'groupClass' => null,
])
@php $id = $id ?? FunctionHelper::formId($name); @endphp
<x-form-group :id="$id" :help="$help" :bare="$bare" :class="$groupClass">
    <div class="form-check form-switch">
        <input type="checkbox" role="switch" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif value="{{ $value }}"
            @checked($checked) {{ $attributes->class(['form-check-input']) }}>
        <label class="form-check-label" for="{{ $id }}">{{ $label }}</label>
    </div>
</x-form-group>
