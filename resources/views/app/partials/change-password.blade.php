{{-- Kartu ganti password akun yang sedang login (pengurus /u/profile & masjid /mosque/profile). Param: $action (URL PUT). --}}
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">{{ __('app.Change Password') }}</h3>
            <div class="card-subtitle">{{ __('app.Sessions on other devices will be signed out') }}</div>
        </div>
    </div>
    <form id="form_password" novalidate>
        <div class="card-body">
            <x-form-input type="password" name="current_password" :label="__('app.Current Password')" autocomplete="current-password" required />
            <div class="row">
                <div class="col-md-6">
                    <x-form-input type="password" name="password" :label="__('app.New Password')" :help="__('app.Minimum :count characters', ['count' => ConstantsHelper::PASSWORD_MIN])" autocomplete="new-password" required />
                </div>
                <div class="col-md-6">
                    <x-form-input type="password" name="password_confirmation" :label="__('app.Confirm New Password')" autocomplete="new-password" required />
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary"><i class="ph ph-lock-key"></i>{{ __('app.Change Password') }}</button>
        </div>
    </form>
</div>

@push('script')
    <script>
        ajaxFormSubmit({
            formId: 'form_password',
            method: 'PUT',
            url: '{{ $action }}',
            onSuccess: function() {
                resetFormById('#form_password');
            }
        });
    </script>
@endpush
