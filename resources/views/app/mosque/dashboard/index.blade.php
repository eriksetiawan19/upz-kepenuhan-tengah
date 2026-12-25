<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-3 p-4">
            <span class="app-avatar app-avatar-lg app-soft-primary"><i class="ph-duotone ph-mosque"></i></span>
            <div class="flex-grow-1">
                <h2 class="h5 mb-1">{{ __('app.Assalamualaikum, :name', ['name' => $staff->name]) }}</h2>
                <p class="fw-semibold mb-1">{{ $staff->mosque->name }}</p>
                <p class="text-muted mb-0">{{ __('app.Zakat receipt recap input will be available in the next update.') }}</p>
            </div>
        </div>
    </div>
</x-app-layout>
