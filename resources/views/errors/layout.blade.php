<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">

<head>
    @include('layouts.partials.head', ['title' => $code . ' ' . $title])
</head>

<body>
    <main class="d-flex align-items-center justify-content-center min-vh-100 p-4">
        <div class="text-center" style="max-width: 440px">
            <span class="app-avatar app-avatar-square app-soft-{{ $variant ?? 'primary' }} mb-4" style="width: 4.5rem; height: 4.5rem; font-size: 2rem">
                <i class="{{ $icon }}"></i>
            </span>
            <div class="text-muted fw-semibold mb-1">Error {{ $code }}</div>
            <h1 class="h3 mb-2">{{ $title }}</h1>
            <p class="text-muted mb-4">{{ $message }}</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="javascript:history.back()" class="btn btn-light"><i class="ph ph-arrow-left"></i>{{ __('app.Back') }}</a>
                <a href="{{ url(request()->is('mosque', 'mosque/*') ? '/mosque' : '/') }}" class="btn btn-primary"><i class="ph ph-house"></i>{{ __('app.Home') }}</a>
            </div>
        </div>
    </main>
</body>

</html>
