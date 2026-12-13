@include('shared.pagination', [
    'paginator' => $items,
    'wrapperClass' => 'user-search-pagination',
    'itemLabel' => $itemLabel ?? 'barang',
])
