@include('errors.layout', [
    'code' => '403',
    'title' => 'Access denied',
    'message' => auth()->check() && !auth()->user()->is_super_admin
        ? 'You do not have permission to view this page. System Log and other restricted tools are available to superadmin accounts only.'
        : 'You do not have permission to view this page.'
])
