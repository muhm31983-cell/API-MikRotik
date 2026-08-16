<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CyberITNet System - Network & Infrastructure Management')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass-header {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-950 text-slate-100 antialiased font-sans">
    <div class="min-h-screen flex flex-col md:flex-row">
        <!-- Sidebar Navigation -->
        <aside class="w-full md:w-64 bg-slate-900 text-slate-300 flex-shrink-0 flex flex-col justify-between border-r border-slate-800 shadow-2xl">
            <div>
                <!-- Brand Logo & Header -->
                <div class="h-16 flex items-center px-6 border-b border-slate-800 bg-slate-950/60">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-cyan-500 via-blue-600 to-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-cyan-500/30 ring-1 ring-cyan-400/30">
                        <i class="fa-solid fa-shield-halved text-cyan-300"></i>
                    </div>
                    <div class="ml-3">
                        <h1 class="font-extrabold text-white tracking-wider text-sm leading-tight uppercase">CYBERITNET</h1>
                        <p class="text-[10px] text-cyan-400 font-bold tracking-widest uppercase">NOC SYSTEM</p>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="mt-4 px-3 space-y-1 max-h-[calc(100vh-140px)] overflow-y-auto">
                    <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('dashboard') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-gauge-high w-6 text-center text-sm"></i>
                        <span>Dashboard NOC</span>
                    </a>

                    <a href="{{ route('devices.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('devices.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-router w-6 text-center text-sm"></i>
                        <span>Perangkat Router</span>
                    </a>

                    <a href="{{ route('interfaces.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('interfaces.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-ethernet w-6 text-center text-sm"></i>
                        <span>Antarmuka (Interfaces)</span>
                    </a>

                    <a href="{{ route('traffic.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('traffic.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-chart-line w-6 text-center text-sm"></i>
                        <span>Monitoring Traffic</span>
                    </a>

                    <a href="{{ route('internet.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('internet.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-globe w-6 text-center text-sm"></i>
                        <span>Internet SLA (Ping)</span>
                    </a>

                    <a href="{{ route('topology.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('topology.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-sitemap w-6 text-center text-sm"></i>
                        <span>Topologi Jaringan</span>
                    </a>

                    <div class="pt-3 pb-1">
                        <div class="px-3 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Alert & Incidents</div>
                    </div>

                    <a href="{{ route('alerts.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('alerts.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-bell w-6 text-center text-sm"></i>
                        <span>Alert System</span>
                    </a>

                    <a href="{{ route('incidents.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('incidents.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-ticket w-6 text-center text-sm"></i>
                        <span>Incident Tickets</span>
                    </a>

                    <a href="{{ route('security.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('security.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-shield-halved w-6 text-center text-sm"></i>
                        <span>Keamanan & Ancaman</span>
                    </a>

                    <div class="pt-3 pb-1">
                        <div class="px-3 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Management & AI</div>
                    </div>

                    <a href="{{ route('configuration.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('configuration.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-sliders w-6 text-center text-sm"></i>
                        <span>Auto Config & Diff</span>
                    </a>

                    <a href="{{ route('backups.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('backups.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-box-archive w-6 text-center text-sm"></i>
                        <span>Backup & Restore</span>
                    </a>

                    <a href="{{ route('discovery.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('discovery.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-radar w-6 text-center text-sm"></i>
                        <span>Auto Discovery</span>
                    </a>

                    <a href="{{ route('ai-assistant.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('ai-assistant.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-robot w-6 text-center text-sm text-cyan-400"></i>
                        <span>AI Assistant</span>
                        <span class="ml-auto inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-cyan-500/20 text-cyan-300">AI</span>
                    </a>

                    <div class="pt-3 pb-1">
                        <div class="px-3 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Sistem</div>
                    </div>

                    <a href="{{ route('reports.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('reports.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-file-invoice w-6 text-center text-sm"></i>
                        <span>Laporan (Reports)</span>
                    </a>

                    <a href="{{ route('users.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('users.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-users-gear w-6 text-center text-sm"></i>
                        <span>Users & RBAC</span>
                    </a>

                    <a href="{{ route('audit-logs.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('audit-logs.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-clock-rotate-left w-6 text-center text-sm"></i>
                        <span>Audit Logs</span>
                    </a>

                    <a href="{{ route('settings.index') }}" class="flex items-center px-3 py-2 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('settings.*') ? 'bg-cyan-600 text-white shadow-md shadow-cyan-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-gear w-6 text-center text-sm"></i>
                        <span>Settings</span>
                    </a>
                </nav>
            </div>

            <!-- User Footer -->
            <div class="p-3 border-t border-slate-800 bg-slate-950/40">
                <div class="flex items-center mb-2">
                    <img class="h-8 w-8 rounded-full bg-slate-700 border border-slate-600 object-cover" src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'NOC Admin') }}&background=0891b2&color=fff" alt="Avatar">
                    <div class="ml-2.5 truncate">
                        <p class="text-xs font-bold text-white truncate">{{ Auth::user()->name ?? 'NOC Admin' }}</p>
                        <p class="text-[10px] text-cyan-400 font-semibold truncate uppercase">{{ Auth::user()->role->name ?? 'SUPER ADMIN' }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center px-2 py-1.5 text-[11px] font-bold rounded-lg text-rose-400 hover:bg-rose-500/10 border border-rose-500/20 transition">
                        <i class="fa-solid fa-right-from-bracket mr-1.5"></i> Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-950">
            <!-- Top Navbar -->
            <header class="h-16 glass-header border-b border-slate-800 sticky top-0 z-30 flex items-center justify-between px-6">
                <div class="flex items-center space-x-3">
                    <h2 class="text-base font-extrabold text-white">@yield('title_header', 'Dashboard NOC')</h2>
                </div>

                <div class="flex items-center space-x-4">
                    <!-- Date & Time Banner -->
                    <div class="text-xs text-right">
                        <p class="font-semibold text-slate-300">{{ now()->translatedFormat('l, d F Y') }}</p>
                        <p class="text-cyan-400 font-mono" id="realtimeClock">{{ now()->format('H:i:s') }} WIB</p>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Body -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6">
                @if(session('success'))
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 flex items-center text-xs shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-400 text-base mr-3"></i>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex items-center text-xs shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400 text-base mr-3"></i>
                        <span class="font-medium">{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs shadow-sm">
                        <div class="flex items-center font-bold text-rose-400 mb-2">
                            <i class="fa-solid fa-triangle-exclamation mr-2 text-sm"></i> Terdapat kesalahan pada formulir:
                        </div>
                        <ul class="list-disc list-inside space-y-1 text-slate-300">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
            const clockEl = document.getElementById('realtimeClock');
            if (clockEl) clockEl.innerText = timeString;
        }
        setInterval(updateClock, 1000);
    </script>
    @stack('scripts')
</body>
</html>
