{{-- Satu halaman login: pengurus UPZ (username atau email) dan petugas masjid (username). --}}
<x-auth-layout :title="__($web['title'])" :home="route('login')">
    <div class="mb-4">
        <h1 class="app-auth-title">{{ __('app.Welcome back') }}</h1>
        <p class="text-muted mb-0">{{ __('app.For UPZ administrators and mosque staff.') }}</p>
    </div>

    @if (session('login_error'))
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
            <i class="ph-duotone ph-warning-circle fs-5"></i>
            <span>{{ session('login_error') }}</span>
        </div>
    @endif

    <form id="form_login" novalidate autocomplete="on">
        <x-form-input name="username" :label="__('app.Username or email')" icon="ph ph-user" :placeholder="__('app.e.g. john or john@company.com')" autocomplete="username" autofocus required />
        <x-form-input type="password" name="password" label="Password" :placeholder="__('app.Enter password')" autocomplete="current-password" required />

        <div class="d-flex align-items-center justify-content-between mb-4">
            <x-form-checkbox name="remember" :label="__('app.Remember me')" bare />
        </div>

        <button type="submit" class="btn btn-primary w-100" id="btn_login" data-loading-text="{{ __('app.Checking...') }}">
            <i class="ph ph-sign-in"></i>{{ __('app.Sign In') }}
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
