{{--
    Grup radio.
        <x-form-radio name="gender" label="Gender" :options="['M' => 'Male', 'F' => 'Female']" value="M" inline required />
    Isi dari JS: $('[name="gender"][value="F"]').prop('checked', true)
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'options' => [],
    'value' => null,
    'inline' => false,
    'required' => false,
    'help' => null,
    'bare' => false,
    'groupClass' => null,
])
@php $id = $id ?? FunctionHelper::formId($name); @endphp
<x-form-group :id="$id" :label="$label" :required="$required" :help="$help" :bare="$bare" :for="false" :class="$groupClass">
    @foreach (FunctionHelper::formOptions($options) as $key => $text)
        <div @class(['form-check', 'form-check-inline' => $inline])>
            <input type="radio" id="{{ $id }}_{{ $loop->index }}" @if ($name) name="{{ $name }}" @endif value="{{ $key }}"
                @checked(FunctionHelper::formSelected($value, $key)) {{ $attributes->class(['form-check-input']) }}>
            <label class="form-check-label" for="{{ $id }}_{{ $loop->index }}">{{ $text }}</label>
        </div>
    @endforeach
</x-form-group>
