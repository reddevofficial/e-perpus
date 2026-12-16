@props(['book' => null, 'eager' => false])

@php
    // The parent query counts available copies (`withCount`), so this never
    // triggers a query per card. The fallback keeps the component usable on its
    // own, e.g. from a page that did not pre-count.
    $available = $book?->available_copies ?? ($book ? $book->copies()->available()->count() : 0);
@endphp

{{-- A book card without the bookmark toggle, for the strips on the detail page. --}}
<x-siswa.book-card :book="$book" :eager="$eager" :bookmarkable="false" :attributes="$attributes"
                   :meta="$available > 0 ? $available.' '.__('siswa.common.available') : __('siswa.common.out_of_stock')" />
