@include('errors.layout', [
    'code' => 404,
    'title' => __('app.Page not found'),
    'message' => __('message.error.not_found'),
    'icon' => 'ph-duotone ph-compass',
])
