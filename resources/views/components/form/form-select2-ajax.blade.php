{{--
    Select2 server-side (route di routes/select2.php, response {id terenkripsi, text}).
    Diinisialisasi otomatis oleh base-ajax.js (initSelect2Ajax) memakai select2AjaxInit template.
        <x-form-select2-ajax name="role" label="Role" :url="route('select2.role')" required />
        <x-form-select2-ajax id="filter_role" :url="route('select2.role')" :placeholder="__('app.All roles')" size="sm" bare />
        <x-form-select2-ajax name="supervisor" label="Supervisor" :url="route('select2.user')" :filter="['active' => 1]" />
    value  → id terenkripsi terpilih (array bila multiple), teksnya diambil otomatis dari url.
    filter → parameter tambahan yang ikut dikirim ke url.
    Isi dari JS (mis. modal edit): initSelect2Ajax('#role', { selectedValue: data.role })
    addButton → id tombol "Add New Data" di bawah dropdown, pasangan komponen master x-data.* (resources/views/components/data):
        <x-form-select2-ajax name="employment_type" ... :addButton="FunctionHelper::masterAddButton('employment_type')" />
        <x-data.employment-type />   (taruh di luar <form>/modal lain)
      Data yang baru disimpan langsung terpilih di select ini.
--}}
@props([
    'url',
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'multiple' => false,
    'filter' => [],
    'required' => false,
    'help' => null,
    'size' => null,
    'bare' => false,
    'groupClass' => null,
    'addButton' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $placeholder = $placeholder ?? ($label ? __('app.Select :label', ['label' => $label]) : __('app.Select data'));
@endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    <select id="{{ $id }}" @if ($name) name="{{ $name }}" @endif @if ($multiple) multiple @endif
        data-app-select2-ajax="{{ $url }}" data-placeholder="{{ $placeholder }}"
        @if ($filter) data-filter='@json($filter)' @endif
        @if ($addButton) data-add-button="{{ $addButton }}" @endif
        @if ($value !== null && $value !== '' && $value !== []) data-selected="{{ is_array($value) ? json_encode($value) : $value }}" @endif
        @if ($bare && !$attributes->has('aria-label')) aria-label="{{ $label ?: $placeholder }}" @endif
        {{ $attributes->class(['form-select', 'form-select-' . $size => $size]) }} @required($required)>
    </select>
</x-form-group>
