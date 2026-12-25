<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<title>{{ $title ? $title . ' | ' : '' }}{{ config('app.name') }}</title>

{{-- Terapkan tema & state sidebar sebelum render (mencegah kedip) --}}
<script>
    (function() {
        try {
            var d = document.documentElement;
            var m = localStorage.getItem("app-theme-mode") || "light";
            if (m === "system") m = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
            d.setAttribute("data-bs-theme", m);
            if (localStorage.getItem("app-sidebar-minimize") === "on") d.setAttribute("data-app-sidebar-minimize", "on");
        } catch (e) {}
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" />

<link rel="stylesheet" href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" />
@stack('css_plugin')
<link rel="stylesheet" href="{{ asset('assets/css/style.bundle.css') }}" />
<link rel="stylesheet" href="{{ FunctionHelper::appAsset('assets/app/theme.css') }}" />
<link rel="stylesheet" href="{{ FunctionHelper::appAsset('assets/app/app.css') }}" />
@stack('css')
