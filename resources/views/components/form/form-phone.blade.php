{{--
    Nomor HP: dropdown kode negara (default +62) + kolom angka saja (karakter selain angka & 0 di depan dibuang).
    Yang terkirim hanya input hidden ber-name berisi nomor utuh E.164, mis. "+6281234567890"
    (validasi: 'regex:' . ConstantsHelper::PHONE_REGEX).
        <x-form-phone name="phone" label="Phone" required />
        <x-form-phone name="phone" label="Phone" value="+6281234567890" defaultDialCode="60" />
    id hidden = {id}, kode negara = {id}_country, kolom angka = {id}_number.
    Isi dari JS (modal edit): setPhoneValue('#phone', data.phone) — jangan .val() langsung.
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => '81234567890',
    'defaultDialCode' => ConstantsHelper::PHONE_DEFAULT_DIAL_CODE,
    'required' => false,
    'help' => null,
    'size' => null,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
@endphp
<x-form-group :id="$id" :for="$id . '_number'" :label="$label" :required="$required" :help="$help" :class="$groupClass">
    <div @class(['input-group', 'app-phone', 'input-group-' . $size => $size]) data-target="#{{ $id }}">
        {{-- Teks opsi memuat nama negara agar ikut tercari; yang tampil setelah dipilih cukup bendera + kode (data-short). --}}
        <select id="{{ $id }}_country" class="form-select app-phone-country" data-default="{{ $defaultDialCode }}" aria-label="{{ __('app.Country Code') }}">
            @foreach (FunctionHelper::phoneCountries() as $country)
                <option value="{{ $country['dial'] }}" data-short="{{ $country['flag'] }} +{{ $country['dial'] }}" @selected($country['dial'] === (string) $defaultDialCode)>{{ $country['flag'] }} {{ $country['name'] }} +{{ $country['dial'] }}</option>
            @endforeach
        </select>
        <input type="text" id="{{ $id }}_number" inputmode="numeric" autocomplete="tel-national" maxlength="15" placeholder="{{ $placeholder }}"
            {{ $attributes->class(['form-control', 'app-phone-number', 'form-control-' . $size => $size]) }} @required($required)>
    </div>
    <input type="hidden" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif value="{{ $value }}">
</x-form-group>
