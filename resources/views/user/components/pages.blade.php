@include('shared.pagination', [
    'paginator' => $paginator,
    'wrapperClass' => 'user-page-pagination',
    'itemLabel' => $itemLabel ?? 'hasil',
])
