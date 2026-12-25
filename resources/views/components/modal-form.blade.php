{{--
    Modal berisi <form> untuk CRUD AJAX. Judul diawali "Tambah"/"Edit" otomatis oleh initSimpleModalCrud.
    <x-modal-form modalId="modal_form" formId="form_data" title="Role" size="modal-lg"> ...field... </x-modal-form>
--}}
@props(['modalId' => 'modal_form', 'formId' => 'form_data', 'title' => '', 'size' => '', 'submitText' => null])
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}_title" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered {{ $size }}">
        <form class="modal-content" id="{{ $formId }}" novalidate autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $modalId }}_title">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('app.Close') }}"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('app.Cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="ph ph-floppy-disk"></i>{{ $submitText ?? __('app.Save') }}</button>
            </div>
        </form>
    </div>
</div>
