<!DOCTYPE html>
<html lang="en" data-ui="v2" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GMS')</title>

    {{-- V9 shell.

         The stylesheet is a plain file, NOT a Vite entry. public/build/ and
         its manifest belong to the classic look and are never rewritten by
         this revamp, so classic cannot be changed by anything we ship here.
         public/css/v2.css is built from resources/css/v2.css and committed,
         because the server has no node.

         app.js still comes from the existing manifest (Alpine), unchanged. --}}
    @php
        $v2CssPath = public_path('css/v2.css');
        $v2CssVer  = is_file($v2CssPath) ? filemtime($v2CssPath) : '1';
    @endphp
    <link rel="stylesheet" href="{{ asset('css/v2.css') }}?v={{ $v2CssVer }}">
    @vite(['resources/js/app.js'])
    <style>[x-cloak]{display:none !important}</style>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- Set the saved dark/light choice before first paint, so the page
         never flashes the wrong theme. --}}
    <script>
        try{ var t=localStorage.getItem('gms-v2-theme'); if(t){document.documentElement.setAttribute('data-theme',t);} }catch(e){}
    </script>
</head>
<body>
@php
    $nav = 'v2-navitem';
    $isSuper = auth()->check() && auth()->user()->hasRole('Super Admin');
@endphp

<div class="v2-app" id="v2App">

    {{-- ============================= RAIL ============================= --}}
    <aside class="v2-rail">
        <a href="{{ route('home') }}" class="v2-brand">
            <span class="v2-mark">G</span>
            <span class="v2-brandtxt"><b>GMS</b><span>Control Room</span></span>
        </a>

        <nav class="v2-nav">
            <div class="v2-navgroup">Operations</div>

            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'on' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>
                <span class="v2-lbl">Home</span>
            </a>

            <a href="{{ route('chaseup.index') }}" class="{{ request()->routeIs('chaseup.*') ? 'on' : '' }}">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
                <span class="v2-lbl">ChaseUp</span>
            </a>

            <a href="{{ route('events.index') }}" class="{{ request()->routeIs('events.*') ? 'on' : '' }}">
                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
                <span class="v2-lbl">Events</span>
            </a>

            <a href="{{ route('security-guards.index') }}" class="{{ request()->routeIs('security-guards.*') ? 'on' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M12 3 5 6v6c0 4.2 2.9 7.8 7 9 4.1-1.2 7-4.8 7-9V6l-7-3Z"/></svg>
                <span class="v2-lbl">Guards</span>
            </a>

            @can('clients.view')
                <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M8.5 7V5.5A1.5 1.5 0 0 1 10 4h4a1.5 1.5 0 0 1 1.5 1.5V7"/></svg>
                    <span class="v2-lbl">Clients</span>
                </a>
            @endcan

            @role('Super Admin')
                <div class="v2-navgroup">Admin desk</div>
                <a href="{{ route('handoffs.index') }}" class="{{ request()->routeIs('handoffs.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M4 12h12"/><path d="M13 7.5 17.5 12 13 16.5"/><path d="M20 5v14"/></svg>
                    <span class="v2-lbl">Handoffs</span>
                </a>
                <a href="{{ route('reports.adminPerformance.index') }}" class="{{ request()->routeIs('reports.adminPerformance.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M9 11.5l2.2 2.2L15.5 9"/><rect x="4" y="4" width="16" height="16" rx="3"/></svg>
                    <span class="v2-lbl">Admin performance</span>
                </a>
            @endrole

            <div class="v2-navgroup">Money</div>

            @can('view-executive')
                <a href="{{ route('executive.index') }}" class="{{ request()->routeIs('executive.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M4 19V9M10 19V5M16 19v-6M22 19H2"/></svg>
                    <span class="v2-lbl">Executive</span>
                </a>
            @endcan

            @can('manage-invoices')
                <a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9.5 8h5M9.5 12h5"/></svg>
                    <span class="v2-lbl">Client invoices</span>
                </a>
                <a href="{{ route('guard-invoices.index') }}" class="{{ request()->routeIs('guard-invoices.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9.5 10h5"/></svg>
                    <span class="v2-lbl">Guard invoices</span>
                </a>
            @endcan

            @can('view-reports')
                <a href="{{ route('reports.home') }}" class="{{ request()->routeIs('reports.home') || request()->routeIs('reports.events.*') || request()->routeIs('reports.guards.*') || request()->routeIs('reports.guardPayments.*') || request()->routeIs('reports.guardStatement.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M5 20h14"/><rect x="6" y="11" width="3.5" height="6" rx="1"/><rect x="14.5" y="7" width="3.5" height="10" rx="1"/></svg>
                    <span class="v2-lbl">Reports</span>
                </a>
            @endcan
            @cannot('view-reports')
                <a href="{{ route('reports.monthGuardPayments.index') }}" class="{{ request()->routeIs('reports.monthGuardPayments.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><path d="M5 20h14"/><rect x="6" y="11" width="3.5" height="6" rx="1"/><rect x="14.5" y="7" width="3.5" height="10" rx="1"/></svg>
                    <span class="v2-lbl">Month wise payments</span>
                </a>
            @endcannot

            @can('users.manage')
                <div class="v2-navgroup">Settings</div>
                <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'on' : '' }}">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/></svg>
                    <span class="v2-lbl">Users</span>
                </a>
            @endcan
        </nav>

        <div class="v2-railfoot">
            <span class="v2-av">{{ \Illuminate\Support\Str::of(auth()->user()->name ?? 'U')->explode(' ')->take(2)->map(fn($w) => mb_substr($w, 0, 1))->implode('') }}</span>
            <span class="v2-who">
                <b>{{ auth()->user()->name ?? '' }}</b>
                <span>{{ auth()->check() ? auth()->user()->getRoleNames()->implode(', ') : '' }}</span>
            </span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" class="v2-icon" title="Log out" aria-label="Log out">
                    <svg viewBox="0 0 24 24"><path d="M15 17l5-5-5-5"/><path d="M20 12H9"/><path d="M12 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h6"/></svg>
                </button>
            </form>
        </div>
    </aside>

    {{-- ============================= MAIN ============================= --}}
    <div class="v2-main">
        <header class="v2-top">
            <button class="v2-icon" id="v2RailBtn" aria-label="Toggle menu">
                <svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>

            <div>
                <div class="v2-crumb">GMS</div>
                <h1>@yield('title', 'Home')</h1>
            </div>

            <div class="v2-spacer"></div>

            <form action="{{ route('ui-theme.switch') }}" method="POST">
                @csrf
                <input type="hidden" name="theme" value="classic">
                <button type="submit" class="v2-btn ghost" title="Go back to the old look">Classic look</button>
            </form>

            <div class="v2-legacy">@include('partials.notification-bell')</div>

            <button class="v2-icon" id="v2ThemeBtn" aria-label="Switch between dark and light">
                <svg viewBox="0 0 24 24" id="v2ThemeIcon"><path d="M20 13.5A8 8 0 1 1 10.5 4a6.5 6.5 0 0 0 9.5 9.5Z"/></svg>
            </button>
        </header>

        <main class="v2-content">
            @if(session()->has('success'))
                <div class="v2-flash ok">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="v2-flash err">{{ session('error') }}</div>
            @endif

            {{-- Screens not yet rebuilt render here with their original
                 markup; .v2-legacy maps their old classes onto the tokens. --}}
            <div class="v2-legacy">
                @yield('content')
            </div>
        </main>
    </div>
</div>

@include('partials.app-scripts')

<script>
(function(){
    var app = document.getElementById('v2App');

    document.getElementById('v2RailBtn').addEventListener('click', function(){
        if (window.innerWidth <= 1100) { app.classList.toggle('open'); }
        else { app.classList.toggle('min'); try{ localStorage.setItem('gms-v2-rail', app.classList.contains('min') ? 'min' : 'full'); }catch(e){} }
    });
    try{ if (localStorage.getItem('gms-v2-rail') === 'min' && window.innerWidth > 1100) app.classList.add('min'); }catch(e){}

    var SUN  = '<path d="M12 4V2M12 22v-2M4 12H2M22 12h-2M6 6 4.5 4.5M19.5 19.5 18 18M18 6l1.5-1.5M4.5 19.5 6 18"/><circle cx="12" cy="12" r="4"/>';
    var MOON = '<path d="M20 13.5A8 8 0 1 1 10.5 4a6.5 6.5 0 0 0 9.5 9.5Z"/>';
    function paint(){
        var light = document.documentElement.getAttribute('data-theme') === 'light';
        document.getElementById('v2ThemeIcon').innerHTML = light ? SUN : MOON;
    }
    document.getElementById('v2ThemeBtn').addEventListener('click', function(){
        var light = document.documentElement.getAttribute('data-theme') === 'light';
        document.documentElement.setAttribute('data-theme', light ? 'dark' : 'light');
        try{ localStorage.setItem('gms-v2-theme', light ? 'dark' : 'light'); }catch(e){}
        paint();
    });
    paint();
})();
</script>
</body>
</html>
