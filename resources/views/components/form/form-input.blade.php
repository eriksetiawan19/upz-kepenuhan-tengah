{{--
    Input teks/email/password/number/file/dll.
        <x-form-input name="username" label="Username" required />
        <x-form-input type="password" name="password" label="Password" />          → otomatis ada tombol lihat password
        <x-form-input name="email" label="Email" icon="ph ph-envelope" />           → ikon di dalam input
        <x-form-input name="weight" label="Weight" append="kg" />                   → teks di kanan (prepend = kiri)
        <x-form-input name="search" size="sm" bare placeholder="Search..." />       → tanpa wadah (filter toolbar)
    wrapperClass → kelas tambahan untuk pembungkus ikon/input-group (mis. "w-auto")
    Atribut lain (placeholder, readonly, disabled, maxlength, autocomplete, data-*) diteruskan ke <input>.
    prepend/append juga bisa slot berisi HTML: <x-slot:append><i class="ph ph-at"></i></x-slot:append>
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'icon' => null,
    'iconEnd' => false,
    'prepend' => null,
    'append' => null,
    'size' => null,
    'bare' => false,
    'groupClass' => null,
    'wrapperClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $isPassword = $type === 'password';
    $inputGroup = $isPassword || $prepend || $append;
@endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :class="$groupClass">
    @if ($inputGroup)
        <div @class(['input-group', 'input-group-' . $size => $size, $wrapperClass ?? '' => $wrapperClass])>
    @elseif ($icon)
        <div @class(['app-input-icon', 'app-input-icon-end' => $iconEnd, $wrapperClass ?? '' => $wrapperClass])>
            <i class="{{ $icon }}"></i>
    @endif

    @if ($prepend)
        <span class="input-group-text">{{ $prepend }}</span>
    @endif
    <input type="{{ $type }}" @if ($id) id="{{ $id }}" @endif @if ($name) name="{{ $name }}" @endif
        @if (!$isPassword && $value !== null) value="{{ $value }}" @endif
        {{ $attributes->class(['form-control', 'form-control-' . $size => $size]) }} @required($required)>
    @if ($append)
        <span class="input-group-text">{{ $append }}</span>
    @endif
    @if ($isPassword)
        <button type="button" class="btn btn-light border" data-app-password-toggle="#{{ $id }}" aria-label="Tampilkan password"><i class="ph ph-eye"></i></button>
    @endif

    @if ($inputGroup || $icon)
        </div>
    @endif
</x-form-group>
