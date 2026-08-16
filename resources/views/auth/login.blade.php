<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CyberITNet System</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        cyber: {
                            50: '#f0fdfa',
                            500: '#06b6d4',
                            600: '#0891b2',
                            900: '#164e63',
                            950: '#083344',
                        }
                    },
                    animation: {
                        'pulse-slow': 'pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                        'spin-slow': 'spin 12s linear infinite',
                        'glow': 'glow 2s ease-in-out infinite alternate',
                    },
                    keyframes: {
                        glow: {
                            '0%': { boxShadow: '0 0 15px rgba(6, 182, 212, 0.4)' },
                            '100%': { boxShadow: '0 0 35px rgba(59, 130, 246, 0.7)' },
                        }
                    }
                }
            }
        }
    </script>
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts Inter & Orbitron for Tech Feel -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Orbitron:wght@600;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-tech { font-family: 'Orbitron', sans-serif; }
        
        /* Grid background pattern */
        .bg-cyber-grid {
            background-size: 40px 40px;
            background-image: 
                linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        }

        .glass-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(56, 189, 248, 0.15);
        }

        .glass-card:hover {
            border-color: rgba(56, 189, 248, 0.35);
        }

        /* Scanline effect */
        .scanline {
            position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, rgba(6, 182, 212, 0.8), transparent);
            animation: scan 8s linear infinite;
        }

        @keyframes scan {
            0% { top: 0%; opacity: 0; }
            15% { opacity: 1; }
            85% { opacity: 1; }
            100% { top: 100%; opacity: 0; }
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 relative overflow-hidden bg-cyber-grid selection:bg-cyan-500 selection:text-slate-950">

    <!-- Scanline effect across screen -->
    <div class="scanline pointer-events-none z-50"></div>

    <!-- Glowing Background Ambient Orbs -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-cyan-600/20 rounded-full blur-[120px] pointer-events-none animate-pulse-slow"></div>
    <div class="absolute top-1/2 -right-32 w-[30rem] h-[30rem] bg-blue-600/15 rounded-full blur-[140px] pointer-events-none animate-pulse-slow"></div>
    <div class="absolute -bottom-32 left-1/3 w-96 h-96 bg-indigo-600/20 rounded-full blur-[120px] pointer-events-none animate-pulse-slow"></div>

    <!-- Main Container -->
    <div class="w-full max-w-md relative z-10">

        <!-- Top System Status Bar -->
        <div class="flex items-center justify-between px-4 py-2 mb-3 rounded-xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md text-[11px] text-slate-400 font-mono">
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                <span class="text-emerald-400 font-semibold">SYSTEM ONLINE</span>
            </div>
            <div class="flex items-center space-x-3">
                <span><i class="fa-solid fa-shield-halved text-cyan-400 mr-1"></i>SECURED</span>
                <span><i class="fa-solid fa-bolt text-amber-400 mr-1"></i>v2.4.0</span>
            </div>
        </div>

        <!-- Login Card -->
        <div class="glass-card rounded-3xl p-8 shadow-2xl transition-all duration-300 relative">
            
            <!-- Futuristic Card Top Decoration -->
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-40 h-1 bg-gradient-to-r from-transparent via-cyan-400 to-transparent rounded-full shadow-[0_0_15px_#06b6d4]"></div>

            <!-- Brand Header -->
            <div class="text-center mb-8">
                <div class="relative inline-flex mb-4">
                    <!-- Glowing aura -->
                    <div class="absolute inset-0 bg-gradient-to-tr from-cyan-500 to-blue-600 rounded-2xl blur-md opacity-70 animate-pulse"></div>
                    <!-- Icon Box -->
                    <div class="relative w-16 h-16 rounded-2xl bg-slate-900 border border-cyan-400/40 flex items-center justify-center text-cyan-400 text-3xl shadow-xl shadow-cyan-500/20">
                        <i class="fa-solid fa-shield-cat"></i>
                    </div>
                </div>

                <h1 class="font-tech text-2xl font-black tracking-widest text-white uppercase bg-gradient-to-r from-white via-cyan-200 to-blue-400 bg-clip-text text-transparent">
                    CYBERITNET
                </h1>
                <p class="text-xs text-cyan-400 font-semibold tracking-wider uppercase mt-1">
                    Infrastructure & Operations Control
                </p>
            </div>

            <!-- Validation Errors -->
            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-950/40 border border-rose-500/30 text-rose-300 text-xs shadow-lg backdrop-blur-md">
                    <div class="flex items-center font-bold mb-1 text-rose-400">
                        <i class="fa-solid fa-circle-exclamation mr-2 text-sm"></i> Authentication Failed
                    </div>
                    <ul class="list-disc list-inside space-y-1 pl-1 text-slate-300">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Login Form -->
            <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Username / Email Input -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-widest mb-2 flex items-center justify-between">
                        <span>Email / Identity</span>
                        <i class="fa-solid fa-user-gear text-slate-500"></i>
                    </label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-500 group-focus-within:text-cyan-400 transition-colors">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <input type="text" id="email" name="email" value="{{ old('email') }}" required autofocus
                            class="w-full pl-10 pr-4 py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-white text-sm focus:outline-none focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/20 placeholder-slate-600 transition"
                            placeholder="admin@example.com">
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-widest mb-2 flex items-center justify-between">
                        <span>Secret Password</span>
                        <i class="fa-solid fa-lock text-slate-500"></i>
                    </label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-500 group-focus-within:text-cyan-400 transition-colors">
                            <i class="fa-solid fa-key text-xs"></i>
                        </div>
                        <input type="password" id="password" name="password" required
                            class="w-full pl-10 pr-10 py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-white text-sm focus:outline-none focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/20 placeholder-slate-600 transition"
                            placeholder="••••••••">
                        <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-500 hover:text-slate-300 transition">
                            <i class="fa-solid fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me & Reset Link -->
                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center text-slate-400 cursor-pointer select-none group">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-slate-950 border-slate-700 text-cyan-500 focus:ring-cyan-400 focus:ring-offset-slate-900 transition">
                        <span class="ml-2 text-slate-300 group-hover:text-white transition">Keep session active</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    class="w-full py-3.5 px-4 bg-gradient-to-r from-cyan-500 via-blue-600 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-sm rounded-xl shadow-lg shadow-cyan-500/25 transition-all transform active:scale-[0.98] flex items-center justify-center space-x-2 group">
                    <span>INITIALIZE DASHBOARD</span>
                    <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </button>
            </form>

            <!-- Bottom Brand Info -->
            <div class="mt-8 pt-4 border-t border-slate-800/80 text-center flex items-center justify-between text-[11px] text-slate-500">
                <span>&copy; {{ date('Y') }} CyberITNet</span>
                <span class="text-cyan-400/80 font-mono"><i class="fa-solid fa-shield text-[10px] mr-1"></i>NOC Enterprise</span>
            </div>
        </div>
    </div>

    <!-- Interactive Script -->
    <script>
        function togglePasswordVisibility() {
            const passInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
