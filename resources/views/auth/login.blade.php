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
        
        /* Luxury v7 Background Pattern */
        .bg-luxury-v7 {
            background-color: #050b14;
            background-image: 
                radial-gradient(ellipse at 10% 10%, rgba(6, 182, 212, 0.15) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 90%, rgba(139, 92, 246, 0.15) 0%, transparent 50%),
                linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
            background-position: center;
        }

        .glass-card {
            background: linear-gradient(145deg, rgba(15,23,42,0.9), rgba(15,23,42,0.7));
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 0 0 1px rgba(255,255,255,0.05);
        }

        .glass-card:hover {
            border-color: rgba(34, 211, 238, 0.3);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), inset 0 0 0 1px rgba(34, 211, 238, 0.2);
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

        /* Modern Input styles */
        .input-v7 {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
            box-shadow: inset 0 2px 4px rgba(255,255,255,0.02);
            transition: all 0.3s;
        }
        .input-v7:focus {
            background: rgba(255,255,255,0.05);
            border-color: rgba(34, 211, 238, 0.5);
            box-shadow: inset 0 2px 4px rgba(255,255,255,0.02), 0 0 0 2px rgba(34, 211, 238, 0.1);
        }
        .btn-luxury {
            background: linear-gradient(135deg, #0e7490, #22d3ee);
            box-shadow: 0 10px 20px -5px rgba(6, 182, 212, 0.4);
        }
        .btn-luxury:hover {
            background: linear-gradient(135deg, #0891b2, #06b6d4);
            box-shadow: 0 15px 25px -5px rgba(6, 182, 212, 0.5);
        }
    </style>
</head>
<body class="bg-luxury-v7 text-slate-100 min-h-screen flex items-center justify-center p-4 relative overflow-hidden selection:bg-cyan-500 selection:text-slate-950">

    <!-- Scanline effect across screen -->
    <div class="scanline pointer-events-none z-50"></div>

    <!-- Main Container -->
    <div class="w-full max-w-md relative z-10">

        <!-- Top System Status Bar -->
        <div class="flex items-center justify-between px-5 py-3 mb-4 rounded-xl glass-card text-[11px] text-slate-300 font-mono">
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_#10b981]"></span>
                <span class="text-emerald-400 font-bold tracking-widest">SYSTEM ONLINE</span>
            </div>
            <div class="flex items-center space-x-4">
                <span><i class="fa-solid fa-shield-halved text-cyan-400 mr-1.5"></i>SECURED</span>
                <span class="text-purple-400"><i class="fa-solid fa-bolt mr-1.5"></i>v7.0.0</span>
            </div>
        </div>

        <!-- Login Card -->
        <div class="glass-card rounded-3xl p-8 transition-all duration-300 relative overflow-hidden">
            
            <!-- Futuristic Card Top Decoration -->
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-cyan-400 via-purple-500 to-cyan-400 opacity-50"></div>

            <!-- Brand Header -->
            <div class="text-center mb-10">
                <div class="relative inline-flex mb-5">
                    <!-- Glowing aura -->
                    <div class="absolute inset-0 bg-gradient-to-tr from-cyan-400 to-purple-600 rounded-2xl blur-xl opacity-40 animate-pulse"></div>
                    <!-- Icon Box -->
                    <div class="relative w-20 h-20 rounded-2xl bg-slate-900 border border-cyan-400/30 flex items-center justify-center text-white text-4xl shadow-2xl">
                        <i class="fa-solid fa-shield-cat bg-gradient-to-br from-cyan-300 to-purple-400 bg-clip-text text-transparent"></i>
                    </div>
                </div>

                <h1 class="font-tech text-3xl font-black tracking-widest text-white uppercase bg-gradient-to-r from-white via-cyan-200 to-cyan-400 bg-clip-text text-transparent">
                    CYBERITNET
                </h1>
                <p class="text-[10px] text-purple-400 font-extrabold tracking-[0.2em] uppercase mt-2">
                    Infrastructure & Operations Control
                </p>
            </div>

            <!-- Validation Errors -->
            @if($errors->any())
                <div class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs shadow-lg backdrop-blur-md">
                    <div class="flex items-center font-black mb-2 text-rose-400 tracking-wider">
                        <i class="fa-solid fa-circle-exclamation mr-2 text-sm"></i> AUTHENTICATION FAILED
                    </div>
                    <ul class="list-disc list-inside space-y-1 pl-1 text-rose-200/80">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Login Form -->
            <form action="/login" method="POST" class="space-y-6">
                @csrf

                <!-- Username / Email Input -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 flex items-center justify-between">
                        <span>Email / Identity</span>
                        <i class="fa-solid fa-user-gear text-slate-500"></i>
                    </label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-slate-500 group-focus-within:text-cyan-400 transition-colors">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <input type="text" id="email" name="email" value="{{ old('email') }}" required autofocus
                            class="input-v7 w-full pl-12 pr-4 py-3.5 rounded-xl text-white text-sm focus:outline-none placeholder-slate-600 font-medium"
                            placeholder="admin@example.com">
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 flex items-center justify-between">
                        <span>Secret Password</span>
                        <i class="fa-solid fa-lock text-slate-500"></i>
                    </label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-slate-500 group-focus-within:text-purple-400 transition-colors">
                            <i class="fa-solid fa-key text-sm"></i>
                        </div>
                        <input type="password" id="password" name="password" required
                            class="input-v7 w-full pl-12 pr-12 py-3.5 rounded-xl text-white text-sm focus:outline-none placeholder-slate-600 font-medium"
                            placeholder="••••••••">
                        <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-500 hover:text-cyan-400 transition">
                            <i class="fa-solid fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me & Reset Link -->
                <div class="flex items-center justify-between text-[11px] pt-1">
                    <label class="flex items-center text-slate-400 cursor-pointer select-none group">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-400 focus:ring-offset-slate-900 transition">
                        <span class="ml-2 text-slate-400 group-hover:text-cyan-300 font-semibold transition tracking-wide">Keep session active</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    class="btn-luxury w-full py-4 px-4 text-white font-black tracking-widest text-sm rounded-xl transition-all transform active:scale-[0.98] flex items-center justify-center space-x-3 group mt-4 border border-cyan-400/30">
                    <span>INITIALIZE DASHBOARD</span>
                    <i class="fa-solid fa-arrow-right group-hover:translate-x-1.5 transition-transform"></i>
                </button>
            </form>

            <!-- Bottom Brand Info -->
            <div class="mt-8 pt-5 border-t border-slate-700/50 text-center flex items-center justify-between text-[10px] text-slate-500 font-bold uppercase tracking-wider">
                <span>&copy; {{ date('Y') }} CyberITNet</span>
                <span class="text-purple-400/80"><i class="fa-solid fa-shield text-[10px] mr-1"></i>NOC Enterprise</span>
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
