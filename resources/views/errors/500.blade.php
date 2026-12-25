@include('errors.layout', [
    'code' => 500,
    'title' => 'Terjadi kesalahan',
    'message' => 'Ada masalah di server. Silakan coba beberapa saat lagi.',
    'icon' => 'ph-duotone ph-warning-octagon',
    'variant' => 'danger',
])
