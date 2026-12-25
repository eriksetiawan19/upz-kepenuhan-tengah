@php $authUser = auth()->user(); @endphp
<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-3 p-4">
            <span class="app-avatar app-avatar-lg app-soft-primary">{{ FunctionHelper::initials($authUser->name) }}</span>
            <div class="flex-grow-1">
                <h2 class="h5 mb-1">{{ __('app.Hello, :name', ['name' => $authUser->name]) }}</h2>
                <p class="text-muted mb-0">
                    {!! __('app.You are signed in as :role.', ['role' => '<span class="badge app-soft-primary">' . e($authUser->roleNames() ?? '-') . '</span>']) !!}
                    {{ __('app.Dashboard widgets will be available with the upcoming zakat modules.') }}
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
