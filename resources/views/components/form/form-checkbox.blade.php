{{--
    Checkbox tunggal, atau grup checkbox bila diberi options.
    Tunggal (value terkirim saat dicentang, tidak terkirim saat kosong):
        <x-form-checkbox name="remember" label="Remember me" />
        <x-form-checkbox name="agree" label="I agree to the terms" value="yes" checked help="..." />
    Grup (terkirim sebagai array name[]; label = judul grup):
        <x-form-checkbox name="work_days" label="Work Days" :options="$days" :value="['monday', 'tuesday']" inline required />
    Atribut lain (disabled, data-*) diteruskan ke tiap <input>.
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => '1',
    'checked' => false,
    'options' => null,
    'inline' => false,
    'required' => false,
    'help' => null,
    'bare' => false,
    'groupClass' => null,
])
@php
    $id = $id ?? FunctionHelper::formId($name);
    $isGroup = $options !== null;
@endphp
@if ($isGroup)
    <x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :for="false" :class="$groupClass">
        @foreach (FunctionHelper::formOptions($options) as $key => $text)
            <div @class(['form-check', 'form-check-inline' => $inline])>
                <input type="checkbox" id="{{ $id }}_{{ $loop->index }}" @if ($name) name="{{ str_ends_with($name, '[]') ? $name : $name . '[]' }}" @endif value="{{ $key }}"
                    @checked(FunctionHelper::formSelected($value, $key)) {{ $attributes->class(['form-check-input']) }}>
                <label class="form-check-label" for="{{ $id }}_{{ $loop->index }}">{{ $text }}</label>
            </div>
        @endforeach
    </x-form-group>
@else
    <x-form-group :id="$id" :help="$help" :bare="$bare" :class="$groupClass">
        <div @class(['form-check', 'form-check-inline' => $inline])>
            <input type="checkbox" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif value="{{ $value }}"
                @checked($checked) {{ $attributes->class(['form-check-input']) }} @required($required)>
            <label @class(['form-check-label', 'required' => $required]) for="{{ $id }}">{{ $label }}</label>
        </div>
    </x-form-group>
@endif
