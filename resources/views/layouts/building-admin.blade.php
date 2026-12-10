@php
    $portalLabel = 'Building Admin Portal';
    $sidebarLinks = view('layouts.partials.links-building-admin')->render();
@endphp
@include('layouts.partials.dashboard-shell', compact('portalLabel', 'sidebarLinks'))