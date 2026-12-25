{{--
    Tanggal/waktu dengan flatpickr (auto-init template [data-app-flatpickr]).
    Nilai terkirim berformat Y-m-d / Y-m-d H:i / H:i / Y-m; yang tampil mengikuti bahasa aktif.
        <x-form-date name="birth_date" label="Birth Date" maxDate="today" required />
        <x-form-date name="check_in_time" label="Check-in Time" mode="time" />
        <x-form-date id="filter_date" mode="range" :placeholder="__('app.Date range')" size="sm" bare />
    mode: date (default) | datetime | time | range | multiple | month
    Isi dari JS: setDateValue('#birth_date', '1990-05-17')
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'mode' => 'date',
    'minDate' => null,
    'maxDate' => null,
    'icon' => null,
    'required' => false,
    'help' => null,
    'size' => null,
    'bare' => false,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $icon = $icon ?? ($mode === 'time' ? 'ph ph-clock' : 'ph ph-calendar-blank');
@endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    <div class="app-input-icon">
        <i class="{{ $icon }}"></i>
        <input type="text" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif value="{{ $value }}" autocomplete="off"
            data-app-flatpickr="{{ $mode }}" @if ($minDate) data-min-date="{{ $minDate }}" @endif @if ($maxDate) data-max-date="{{ $maxDate }}" @endif
            @if ($bare && !$attributes->has('aria-label') && ($label || $attributes->has('placeholder'))) aria-label="{{ $label ?: $attributes->get('placeholder') }}" @endif
            {{ $attributes->class(['form-control', 'form-control-' . $size => $size]) }} @required($required)>
    </div>
</x-form-group>
