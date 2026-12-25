{{--
    Wadah field: label + isi + .invalid-feedback (diisi formValidation base-ajax) + teks bantuan.
    Dipakai semua komponen form; bisa juga langsung untuk isian custom:
        <x-form-group id="lokasi" label="Lokasi" required help="...">  ...isi...  </x-form-group>
    id    → wadah mendapat id "form_group_{id}" (lihat getFormGroupId() di base-ajax.js) & label for="{id}"
    for   → false bila label tidak menunjuk satu input (grup checkbox/radio)
    bare  → hanya isi, tanpa wadah/label/feedback (untuk filter toolbar tabel)
--}}
@props(['id' => null, 'label' => null, 'required' => false, 'help' => null, 'bare' => false, 'for' => null])
@php $labelFor = $for === false ? null : ($for ?? $id); @endphp
@if ($bare)
    {{ $slot }}
@else
    <div {{ $attributes->class(['mb-3', 'form-group']) }} @if ($id) id="form_group_{{ $id }}" @endif>
        @if ($label)
            <label @class(['form-label', 'required' => $required]) @if ($labelFor) for="{{ $labelFor }}" @endif>{{ $label }}</label>
        @endif
        {{ $slot }}
        <div class="invalid-feedback"></div>
        @if ($help)
            <div class="form-text">{{ $help }}</div>
        @endif
    </div>
@endif
