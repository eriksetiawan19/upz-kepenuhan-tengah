{{--
    Select biasa (native). Opsi: ['a' => 'A'] | ['A', 'B'] | [['id' => 1, 'text' => 'A']] | koleksi {id, text}; opsi tambahan lewat slot.
        <x-form-select name="gender" :label="__('app.Gender')" :options="['M' => __('app.Male'), 'F' => __('app.Female')]" required />
        <x-form-select id="filter_status" :options="ConstantsHelper::statusActiveOptions()" :placeholder="__('app.All statuses')" size="sm" bare class="w-auto" />
    placeholder → opsi kosong pertama (default "Select {label}" sesuai bahasa); :placeholder="false" untuk tanpa opsi kosong.
    value       → nilai terpilih; array bila multiple.
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'multiple' => false,
    'required' => false,
    'help' => null,
    'size' => null,
    'bare' => false,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $placeholder = $placeholder ?? ($label ? __('app.Select :label', ['label' => $label]) : null);
@endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    <select id="{{ $id }}" @if ($name) name="{{ $name }}" @endif @if ($multiple) multiple @endif
        @if ($bare && !$attributes->has('aria-label') && ($label || $placeholder)) aria-label="{{ $label ?: $placeholder }}" @endif
        {{ $attributes->class(['form-select', 'form-select-' . $size => $size]) }} @required($required)>
        @if ($placeholder !== false && $placeholder !== null && !$multiple)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach (FunctionHelper::formOptions($options) as $key => $text)
            <option value="{{ $key }}" @selected(FunctionHelper::formSelected($value, $key))>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-form-group>
