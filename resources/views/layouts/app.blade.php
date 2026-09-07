<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CyberITNet System - Network & Infrastructure Management')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts Inter & Orbitron -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Orbitron:wght@600;800;900&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-tech { font-family: 'Orbitron', sans-serif; }

        /* Luxury v7 Background Pattern */
        .bg-luxury-v7 {
            background-color: #050b14;
            background-image: 
                radial-gradient(ellipse at 10% 10%, rgba(6, 182, 212, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 90%, rgba(139, 92, 246, 0.08) 0%, transparent 50%),
                linear-gradient(rgba(255, 255, 255, 0.01) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.01) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
            background-position: center;
            background-attachment: fixed;
        }

        .glass-header {
            background: linear-gradient(180deg, rgba(5,11,20,0.95), rgba(5,11,20,0.85));
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
        }

        .glass-sidebar {
            background: linear-gradient(90deg, rgba(5,11,20,0.98), rgba(15,23,42,0.95));
            border-right: 1px solid rgba(255,255,255,0.05);
            box-shadow: 10px 0 30px rgba(0,0,0,0.5);
            position: relative;
        }
        
        .glass-sidebar::after {
            content: '';
            position: absolute;
            top: 0; right: 0; bottom: 0; width: 1px;
            background: linear-gradient(to bottom, transparent, rgba(6,182,212,0.3), transparent);
        }

        /* Scrollbar custom */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.2); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(34,211,238,0.5); }
    </style>
    @stack('styles')
</head>
<body class="bg-luxury-v7 text-slate-100 antialiased font-sans selection:bg-cyan-500 selection:text-slate-950">
    <div class="min-h-screen flex flex-col md:flex-row">
        <!-- Sidebar Navigation -->
        <aside class="w-full md:w-64 glass-sidebar text-slate-300 flex-shrink-0 flex flex-col justify-between z-40">
            <div>
                <!-- Brand Logo & Header -->
                <div class="h-20 flex items-center px-6 border-b border-white/5 relative overflow-hidden">
                    <!-- Subtle glow behind logo -->
                    <div class="absolute inset-0 bg-gradient-to-r from-cyan-500/10 to-purple-500/10 pointer-events-none"></div>
                    
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-400 to-purple-500 flex items-center justify-center text-white font-bold text-lg shadow-[0_0_15px_rgba(6,182,212,0.4)] ring-1 ring-white/20 z-10">
                        <i class="fa-solid fa-shield-cat text-white"></i>
                    </div>
                    <div class="ml-3.5 z-10">
                        <h1 class="font-tech text-white tracking-[0.15em] text-sm font-black uppercase bg-gradient-to-r from-white to-cyan-300 bg-clip-text text-transparent">CYBERITNET</h1>
                        <p class="text-[9px] text-purple-400 font-extrabold tracking-widest uppercase mt-0.5">NOC SYSTEM v7</p>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="mt-6 px-4 space-y-1.5 max-h-[calc(100vh-160px)] overflow-y-auto">
                    <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-gauge-high w-7 text-center text-[13px]"></i>
                        <span>Dashboard NOC</span>
                    </a>

                    <a href="{{ route('devices.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('devices.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-server w-7 text-center text-[13px]"></i>
                        <span>Perangkat Router</span>
                    </a>

                    <a href="{{ route('interfaces.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('interfaces.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-network-wired w-7 text-center text-[13px]"></i>
                        <span>Antarmuka (Interfaces)</span>
                    </a>

                    <a href="{{ route('traffic.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('traffic.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-chart-line w-7 text-center text-[13px]"></i>
                        <span>Monitoring Traffic</span>
                    </a>

                    <a href="{{ route('internet.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('internet.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-globe w-7 text-center text-[13px]"></i>
                        <span>Internet SLA (Ping)</span>
                    </a>

                    <a href="{{ route('topology.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('topology.*') ? 'bg-gradient-to-r from-purple-500/20 to-transparent text-purple-300 border-l-2 border-purple-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-diagram-project w-7 text-center text-[13px] {{ request()->routeIs('topology.*') ? 'text-purple-400' : '' }}"></i>
                        <span>Topologi Animasi</span>
                        @if(!request()->routeIs('topology.*'))
                            <span class="ml-auto w-2 h-2 rounded-full bg-purple-500 animate-pulse shadow-[0_0_8px_#a855f7]"></span>
                        @endif
                    </a>

                    <div class="pt-5 pb-2">
                        <div class="px-3 text-[9px] font-black text-slate-500 uppercase tracking-[0.2em]">Alerts & Security</div>
                    </div>

                    <a href="{{ route('alerts.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('alerts.*') ? 'bg-gradient-to-r from-rose-500/20 to-transparent text-rose-300 border-l-2 border-rose-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-bell w-7 text-center text-[13px]"></i>
                        <span>Alert System</span>
                    </a>

                    <a href="{{ route('incidents.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('incidents.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-ticket w-7 text-center text-[13px]"></i>
                        <span>Incident Tickets</span>
                    </a>

                    <a href="{{ route('security.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('security.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-shield-virus w-7 text-center text-[13px]"></i>
                        <span>Keamanan & Ancaman</span>
                    </a>

                    <div class="pt-5 pb-2">
                        <div class="px-3 text-[9px] font-black text-slate-500 uppercase tracking-[0.2em]">Automation</div>
                    </div>

                    <a href="{{ route('configuration.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('configuration.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-sliders w-7 text-center text-[13px]"></i>
                        <span>Auto Config & Diff</span>
                    </a>

                    <a href="{{ route('backups.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('backups.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-box-archive w-7 text-center text-[13px]"></i>
                        <span>Backup & Restore</span>
                    </a>

                    <a href="{{ route('discovery.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('discovery.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-satellite-dish w-7 text-center text-[13px]"></i>
                        <span>Auto Discovery</span>
                    </a>

                    <a href="{{ route('ai-assistant.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('ai-assistant.*') ? 'bg-gradient-to-r from-indigo-500/20 to-transparent text-indigo-300 border-l-2 border-indigo-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent group' }}">
                        <i class="fa-solid fa-robot w-7 text-center text-[13px] {{ request()->routeIs('ai-assistant.*') ? 'text-indigo-400' : 'text-indigo-500 group-hover:text-indigo-400' }}"></i>
                        <span>AI Assistant</span>
                        <span class="ml-auto inline-flex items-center px-1.5 py-0.5 rounded text-[8px] font-black bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">AI</span>
                    </a>

                    <div class="pt-5 pb-2">
                        <div class="px-3 text-[9px] font-black text-slate-500 uppercase tracking-[0.2em]">System Control</div>
                    </div>

                    <a href="{{ route('reports.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('reports.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-file-invoice w-7 text-center text-[13px]"></i>
                        <span>Laporan (Reports)</span>
                    </a>

                    <a href="{{ route('users.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('users.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-users-gear w-7 text-center text-[13px]"></i>
                        <span>Users & RBAC</span>
                    </a>

                    <a href="{{ route('audit-logs.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('audit-logs.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-clock-rotate-left w-7 text-center text-[13px]"></i>
                        <span>Audit Logs</span>
                    </a>

                    <a href="{{ route('settings.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('settings.*') ? 'bg-gradient-to-r from-cyan-500/20 to-transparent text-cyan-300 border-l-2 border-cyan-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.1)]' : 'hover:bg-white/5 text-slate-400 hover:text-white border-l-2 border-transparent' }}">
                        <i class="fa-solid fa-gear w-7 text-center text-[13px]"></i>
                        <span>Settings</span>
                    </a>
                </nav>
            </div>

            <!-- User Footer -->
            <div class="p-4 border-t border-white/5 bg-white/[0.02]">
                <div class="flex items-center mb-3">
                    <img class="h-9 w-9 rounded-xl bg-slate-800 border border-slate-700 object-cover shadow-[0_0_10px_rgba(0,0,0,0.5)]" src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'NOC Admin') }}&background=0e7490&color=fff&rounded=true" alt="Avatar">
                    <div class="ml-3 truncate">
                        <p class="text-xs font-black text-white truncate tracking-wide">{{ Auth::user()->name ?? 'NOC Admin' }}</p>
                        <p class="text-[9px] text-cyan-400 font-bold truncate uppercase tracking-widest mt-0.5">{{ Auth::user()->role->name ?? 'SUPER ADMIN' }}</p>
                    </div>
                </div>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center px-3 py-2 text-[11px] font-black tracking-widest rounded-xl text-rose-400 hover:bg-rose-500/10 border border-rose-500/20 hover:border-rose-500/40 transition-all uppercase">
                        <i class="fa-solid fa-power-off mr-2"></i> Terminate Session
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col min-w-0 overflow-hidden relative">
            <!-- Top Navbar -->
            <header class="h-20 glass-header sticky top-0 z-30 flex items-center justify-between px-8">
                <div class="flex items-center space-x-4">
                    <h2 class="text-lg font-black text-transparent bg-clip-text bg-gradient-to-r from-white to-slate-400 tracking-wide uppercase">@yield('title_header', 'Dashboard NOC')</h2>
                </div>

                <div class="flex items-center space-x-6">
                    <!-- Global Search or actions could go here -->
                    <button class="w-10 h-10 rounded-full bg-white/5 hover:bg-white/10 border border-white/5 flex items-center justify-center text-slate-300 transition-colors">
                        <i class="fa-regular fa-bell"></i>
                    </button>
                    
                    <!-- Date & Time Banner -->
                    <div class="text-right flex flex-col justify-center border-l border-white/10 pl-6 h-10">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ now()->translatedFormat('d M Y') }}</p>
                        <p class="text-cyan-400 font-tech font-bold text-sm tracking-widest mt-0.5 drop-shadow-[0_0_8px_rgba(6,182,212,0.8)]" id="realtimeClock">{{ now()->format('H:i:s') }}</p>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Body -->
            <div class="flex-1 overflow-y-auto p-8 space-y-6 relative z-10">
                @if(session('success'))
                    <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 flex items-center text-xs shadow-lg backdrop-blur-md">
                        <i class="fa-solid fa-circle-check text-emerald-400 text-lg mr-3 shadow-[0_0_10px_#10b981]"></i>
                        <span class="font-bold tracking-wide">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex items-center text-xs shadow-lg backdrop-blur-md">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400 text-lg mr-3 shadow-[0_0_10px_#f43f5e]"></i>
                        <span class="font-bold tracking-wide">{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs shadow-lg backdrop-blur-md">
                        <div class="flex items-center font-black tracking-widest text-rose-400 mb-3 text-[11px] uppercase">
                            <i class="fa-solid fa-triangle-exclamation mr-2 text-sm shadow-[0_0_10px_#f43f5e]"></i> Validation Error
                        </div>
                        <ul class="list-disc list-inside space-y-1.5 text-rose-200/80 font-medium ml-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Yield Content -->
                @yield('content')
            </div>
        </main>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const clockEl = document.getElementById('realtimeClock');
            if (clockEl) clockEl.innerText = timeString;
        }
        setInterval(updateClock, 1000);
    </script>
    @stack('scripts')
</body>
</html>
