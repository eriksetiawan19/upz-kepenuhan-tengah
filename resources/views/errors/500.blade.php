@include('errors.layout', [
    'code' => 500,
    'title' => __('app.Something went wrong'),
    'message' => __('message.error.server'),
    'icon' => 'ph-duotone ph-warning-octagon',
    'variant' => 'danger',
])
