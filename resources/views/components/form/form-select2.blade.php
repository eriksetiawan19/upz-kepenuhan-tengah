{{--
    Select2 dengan opsi statis (auto-init template [data-app-select2]; di dalam modal dropdown otomatis menempel ke modal).
        <x-form-select2 name="religion" label="Religion" :options="$religions" required />
        <x-form-select2 name="work_days[]" label="Work Days" :options="$days" :value="['monday']" multiple />
        <x-form-select2 name="status" :options="$status" hideSearch />                → tanpa kolom cari
        <x-form-select2 name="ikon" :options="[]" mode="icon">                         → opsi ber-ikon/avatar
            <option value="a" data-icon="ph ph-star">A</option>
        </x-form-select2>
    Isi dari JS: $('#religion').val('islam').trigger('change')
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'multiple' => false,
    'allowClear' => true,
    'hideSearch' => false,
    'mode' => '',
    'required' => false,
    'help' => null,
    'size' => null,
    'bare' => false,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $placeholder = $placeholder ?? ($label ? __('app.Select :label', ['label' => $label]) : __('app.Select data'));
@endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    <select id="{{ $id }}" @if ($name) name="{{ $name }}" @endif @if ($multiple) multiple @endif
        data-app-select2="{{ $mode }}" data-placeholder="{{ $placeholder }}" data-allow-clear="{{ $allowClear ? 'true' : 'false' }}"
        @if ($hideSearch) data-hide-search="true" @endif
        @if ($bare && !$attributes->has('aria-label')) aria-label="{{ $label ?: $placeholder }}" @endif
        {{ $attributes->class(['form-select', 'form-select-' . $size => $size]) }} @required($required)>
        @unless ($multiple)
            <option></option>
        @endunless
        @foreach (FunctionHelper::formOptions($options) as $key => $text)
            <option value="{{ $key }}" @selected(FunctionHelper::formSelected($value, $key))>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-form-group>
