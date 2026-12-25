{{-- Kartu ganti password akun yang sedang login (pengurus /u/profile & masjid /m/profile). Param: $action (URL PUT). --}}
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Ganti Password</h3>
            <div class="card-subtitle">Session di perangkat lain akan diakhiri</div>
        </div>
    </div>
    <form id="form_password" novalidate>
        <div class="card-body">
            <x-form-input type="password" name="current_password" label="Password Lama" autocomplete="current-password" required />
            <div class="row">
                <div class="col-md-6">
                    <x-form-input type="password" name="password" label="Password Baru" :help="'Minimal ' . ConstantsHelper::PASSWORD_MIN . ' karakter'" autocomplete="new-password" required />
                </div>
                <div class="col-md-6">
                    <x-form-input type="password" name="password_confirmation" label="Konfirmasi Password Baru" autocomplete="new-password" required />
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary"><i class="ph ph-lock-key"></i>Ganti Password</button>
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
