{{--
    Angka berpemisah ribuan (helper template [data-input-numeric]). Yang tampil "1.500.000",
    yang terkirim angka mentah "1500000" lewat input hidden ber-name.
        <x-form-input-number name="money_amount" label="Zakat Fitrah (Uang)" prepend="Rp" required />
        <x-form-input-number name="rice_amount" label="Zakat Fitrah (Beras)" :decimals="2" append="kg" />
    id hidden = {id} (nilai mentah), id input tampilan = {id}_display.
    Isi dari JS: setInputNumeric('{id}_display', 1500000)
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'decimals' => 0,
    'required' => false,
    'help' => null,
    'prepend' => null,
    'append' => null,
    'size' => null,
    'bare' => false,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $displayId = $id . '_display';
    $decimals = (int) $decimals;
    $display = is_numeric($value) ? FunctionHelper::numberFormatter($value, $decimals) : null;
    $inputGroup = $prepend || $append;
@endphp
<x-form-group :id="$id" :for="$displayId" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    @if ($inputGroup)
        <div @class(['input-group', 'input-group-' . $size => $size])>
    @endif
    @if ($prepend)
        <span class="input-group-text">{{ $prepend }}</span>
    @endif
    <input type="text" inputmode="{{ $decimals > 0 ? 'decimal' : 'numeric' }}" autocomplete="off" id="{{ $displayId }}"
        data-input-numeric data-decimals="{{ $decimals }}" data-target="{{ $id }}" value="{{ $display }}"
        {{ $attributes->class(['form-control', 'form-control-' . $size => $size]) }} @required($required)>
    @if ($append)
        <span class="input-group-text">{{ $append }}</span>
    @endif
    @if ($inputGroup)
        </div>
    @endif
    <input type="hidden" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif value="{{ is_numeric($value) ? $value : '' }}">
</x-form-group>
