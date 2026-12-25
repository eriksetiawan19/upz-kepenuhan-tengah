{{-- Satu halaman login: pengurus UPZ (username atau email) dan petugas masjid (username). --}}
<x-auth-layout :title="$web['title']" :home="route('login')">
    <div class="mb-4">
        <h1 class="app-auth-title">Selamat datang kembali</h1>
        <p class="text-muted mb-0">Untuk pengurus UPZ dan petugas masjid.</p>
    </div>

    @if (session('login_error'))
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
            <i class="ph-duotone ph-warning-circle fs-5"></i>
            <span>{{ session('login_error') }}</span>
        </div>
    @endif

    <form id="form_login" novalidate autocomplete="on">
        <x-form-input name="username" label="Username atau email" icon="ph ph-user" placeholder="mis. budi atau budi@kantor.com" autocomplete="username" autofocus required />
        <x-form-input type="password" name="password" label="Password" placeholder="Masukkan password" autocomplete="current-password" required />

        <div class="d-flex align-items-center justify-content-between mb-4">
            <x-form-checkbox name="remember" label="Ingat saya" bare />
        </div>

        <button type="submit" class="btn btn-primary w-100" id="btn_login" data-loading-text="Memeriksa...">
            <i class="ph ph-sign-in"></i>Masuk
        </button>
    </form>

    @push('script')
        <script>
            ajaxFormSubmit({
                formId: 'form_login',
                url: '{{ route('auth') }}',
                blockUI: false,
                showSuccessAlert: false,
                onSuccess: function(res) {
                    window.location.href = res.data.redirect;
                },
                onError: function() {
                    $('#password').val('').trigger('focus');
                },
            });
        </script>
    @endpush
</x-auth-layout>
