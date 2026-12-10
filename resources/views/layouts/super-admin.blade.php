@php
    $portalLabel = 'Super Admin Portal';
    $sidebarLinks = view('layouts.partials.links-super-admin')->render();
@endphp
@include('layouts.partials.dashboard-shell', compact('portalLabel', 'sidebarLinks'))