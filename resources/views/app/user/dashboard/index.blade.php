@php $authUser = auth()->user(); @endphp
<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-3 p-4">
            <span class="app-avatar app-avatar-lg app-soft-primary">{{ FunctionHelper::initials($authUser->name) }}</span>
            <div class="flex-grow-1">
                <h2 class="h5 mb-1">Halo, {{ $authUser->name }}</h2>
                <p class="text-muted mb-0">
                    Anda masuk sebagai <span class="badge app-soft-primary">{{ $authUser->roleNames() ?? '-' }}</span>.
                    Ringkasan dashboard akan tersedia bersama modul zakat berikutnya.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
