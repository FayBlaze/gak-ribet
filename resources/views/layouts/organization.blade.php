@php
    $portalLabel = 'Portal Organisasi';
    $sidebarLinks = view('layouts.partials.links-organization')->render();
@endphp
@include('layouts.partials.dashboard-shell', compact('portalLabel', 'sidebarLinks'))