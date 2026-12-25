@include('errors.layout', [
    'code' => 403,
    'title' => __('app.Access denied'),
    'message' => $exception->getMessage() ?: __('message.error.forbidden'),
    'icon' => 'ph-duotone ph-lock-key',
    'variant' => 'warning',
])
