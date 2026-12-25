<x-app-layout :web="$web">
    <div class="row g-3 g-xl-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <span class="app-avatar app-soft-primary mb-3" style="width: 5rem; height: 5rem; font-size: 1.5rem">{{ FunctionHelper::initials($user->name) }}</span>
                    <h2 class="h5 mb-1">{{ $user->name }}</h2>
                    <div class="text-muted mb-3">{{ '@' . $user->username }}</div>
                    <span class="badge app-soft-primary">{{ $user->roleNames() ?? '-' }}</span>
                    <hr>
                    <div class="text-start fs-7">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Login terakhir</span><span>{{ FunctionHelper::dateTimeFormatter($user->last_login_at) ?? '-' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Terdaftar</span><span>{{ FunctionHelper::dateFormatter($user->created_at) }}</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card mb-3 mb-xl-4">
                <div class="card-header">
                    <h3 class="card-title">Data Profil</h3>
                </div>
                <form id="form_profile" novalidate>
                    <div class="card-body">
                        <x-form-input name="name" label="Nama Lengkap" :value="$user->name" required />
                        <x-form-input name="username_display" id="username_display" label="Username" :value="$user->username" disabled help="Username hanya bisa diubah oleh administrator" />
                        <x-form-input type="email" name="email" label="Email" :value="$user->email" />
                    </div>
                    <div class="card-footer d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary"><i class="ph ph-floppy-disk"></i>Simpan Profil</button>
                    </div>
                </form>
            </div>

            @include('app.partials.change-password', ['action' => route('profile.update_password')])
        </div>
    </div>

    @push('script')
        <script>
            ajaxFormSubmit({
                formId: 'form_profile',
                method: 'PUT',
                url: '{{ route('profile.update') }}',
                onSuccess: function() {
                    location.reload();
                }
            });
        </script>
    @endpush
</x-app-layout>
