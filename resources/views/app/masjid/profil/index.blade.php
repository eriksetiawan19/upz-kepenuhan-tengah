@php
    $details = [
        'Masjid' => $petugas->masjid->name,
        'Username' => '@' . $petugas->username,
        'No. HP' => $petugas->phone,
        'Login terakhir' => FunctionHelper::dateTimeFormatter($petugas->last_login_at),
    ];
@endphp
<x-app-layout :web="$web">
    <div class="row g-3 g-xl-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <span class="app-avatar app-soft-primary mb-3" style="width: 5rem; height: 5rem; font-size: 2rem">{{ FunctionHelper::initials($petugas->name) }}</span>
                    <h2 class="h5 mb-1">{{ $petugas->name }}</h2>
                    <span class="badge app-soft-primary">Petugas Masjid</span>
                    <hr>
                    <div class="text-start fs-7">
                        @foreach ($details as $label => $value)
                            <div class="d-flex justify-content-between gap-3 py-1">
                                <span class="text-muted text-nowrap">{{ $label }}</span>
                                <span class="text-end">{{ $value ?: '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            @include('app.partials.change-password', ['action' => route('masjid.profil.update_password')])
        </div>
    </div>
</x-app-layout>
