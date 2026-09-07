@extends('layouts.app')

@section('title', 'Topologi Jaringan Real-Time - NOC System')
@section('title_header', 'Visualisasi Topologi Jaringan NOC')

@push('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════
       TOPOLOGY CANVAS STYLES — v7 Luxury & Futuristic Theme
       ═══════════════════════════════════════════════════════════════ */

    .topology-wrapper {
        position: relative;
        width: 100%;
        height: calc(100vh - 180px);
        min-height: 650px;
        /* Rich luxury background with grid */
        background-color: #050b14;
        background-image: 
            radial-gradient(ellipse at 10% 10%, rgba(6, 182, 212, 0.15) 0%, transparent 50%),
            radial-gradient(ellipse at 90% 90%, rgba(139, 92, 246, 0.15) 0%, transparent 50%),
            linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
        background-position: center;
        border-radius: 20px;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 0 0 1px rgba(255,255,255,0.05);
    }

    #topologyCanvas {
        width: 100%;
        height: 100%;
        cursor: grab;
        display: block;
    }
    #topologyCanvas:active { cursor: grabbing; }

    /* Loading overlay */
    .topology-loading {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: rgba(5, 11, 20, 0.85);
        backdrop-filter: blur(10px);
        z-index: 50;
        transition: opacity 0.8s ease;
    }
    .topology-loading.fade-out {
        opacity: 0;
        pointer-events: none;
    }
    .topology-loading .spinner-ring {
        position: relative;
        width: 80px; height: 80px;
    }
    .topology-loading .spinner-ring::before,
    .topology-loading .spinner-ring::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 3px solid transparent;
    }
    .topology-loading .spinner-ring::before {
        border-top-color: #06b6d4;
        border-bottom-color: #8b5cf6;
        animation: spin 1.5s linear infinite;
    }
    .topology-loading .spinner-ring::after {
        border-left-color: #ec4899;
        border-right-color: #10b981;
        animation: spin 2s ease-in-out infinite reverse;
        inset: 8px;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Modern Glass Toolbar */
    .topology-toolbar {
        position: absolute;
        top: 20px;
        right: 20px;
        display: flex;
        gap: 12px;
        z-index: 30;
    }
    .toolbar-btn {
        width: 42px; height: 42px;
        border-radius: 12px;
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #cbd5e1;
        display: flex; align-items: center; justify-content: center;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    .toolbar-btn:hover {
        background: rgba(6, 182, 212, 0.2);
        color: #22d3ee;
        border-color: rgba(34, 211, 238, 0.5);
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(6, 182, 212, 0.2);
    }

    /* Luxury Status Bar */
    .topology-status {
        position: absolute;
        bottom: 20px;
        left: 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 12px 24px;
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(15,23,42,0.7), rgba(30,41,59,0.5));
        backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.08);
        font-size: 12px;
        font-weight: 600;
        color: #e2e8f0;
        z-index: 30;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
    }
    .status-dot {
        width: 10px; height: 10px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 8px;
    }
    .status-dot.live {
        background: #10b981;
        box-shadow: 0 0 12px #10b981, 0 0 24px rgba(16,185,129,0.4);
        animation: pulse-dot 2s ease infinite;
    }

    /* Premium Legend */
    .topology-legend {
        position: absolute;
        bottom: 20px;
        right: 20px;
        padding: 16px 20px;
        border-radius: 16px;
        background: rgba(15,23,42,0.75);
        backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.08);
        z-index: 30;
        font-size: 11px;
        color: #cbd5e1;
        max-width: 220px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
    }
    .legend-item {
        display: flex; align-items: center; gap: 10px;
        margin-bottom: 8px;
    }
    .legend-item:last-child { margin-bottom: 0; }
    .legend-color {
        width: 14px; height: 14px; border-radius: 4px; flex-shrink: 0;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.2);
    }

    /* Ultra Detail Panel */
    .detail-panel {
        position: absolute;
        top: 20px;
        left: 20px;
        width: 360px;
        max-height: calc(100% - 100px);
        overflow-y: auto;
        padding: 24px;
        border-radius: 20px;
        background: linear-gradient(145deg, rgba(15,23,42,0.9), rgba(15,23,42,0.7));
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        z-index: 40;
        color: #f8fafc;
        transform: translateX(-110%);
        transition: transform 0.5s cubic-bezier(0.19, 1, 0.22, 1);
        box-shadow: 20px 0 50px rgba(0,0,0,0.5);
    }
    .detail-panel.open {
        transform: translateX(0);
    }
    .detail-panel .close-btn {
        position: absolute;
        top: 16px; right: 16px;
        width: 32px; height: 32px;
        border-radius: 10px;
        background: rgba(255,255,255,0.05);
        color: #94a3b8;
        display: flex; align-items: center; justify-content: center;
        cursor: pointer;
        font-size: 14px;
        transition: all 0.2s;
    }
    .detail-panel .close-btn:hover {
        background: rgba(239,68,68,0.2);
        color: #fca5a5;
    }
    .detail-title {
        font-size: 20px; font-weight: 900; color: #fff;
        margin-bottom: 4px;
        background: linear-gradient(to right, #fff, #94a3b8);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .detail-subtitle {
        font-size: 12px; color: #22d3ee; font-weight: 700;
        margin-bottom: 24px;
        letter-spacing: 0.05em;
    }
    .detail-grid {
        display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
    }
    .detail-card {
        padding: 12px 16px;
        border-radius: 12px;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.05);
        box-shadow: inset 0 2px 4px rgba(255,255,255,0.02);
        position: relative;
        overflow: hidden;
    }
    .detail-card::before {
        content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%;
        background: var(--card-accent, #334155);
    }
    .detail-card .label {
        font-size: 10px; text-transform: uppercase; letter-spacing: 0.1em;
        color: #94a3b8; font-weight: 800; margin-bottom: 4px;
    }
    .detail-card .value {
        font-size: 18px; font-weight: 900; color: #fff;
    }
    .detail-section-title {
        font-size: 11px; text-transform: uppercase; letter-spacing: 0.15em;
        color: #64748b; font-weight: 900; margin: 24px 0 12px;
        padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .interface-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: 8px 12px; border-radius: 10px; margin-bottom: 6px;
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.03);
        transition: background 0.2s;
    }
    .interface-row:hover { background: rgba(255,255,255,0.05); }
    .interface-row .if-name {
        font-weight: 800; color: #e2e8f0; font-size: 12px;
    }
    .interface-row .if-status {
        font-size: 10px; font-weight: 900; padding: 3px 10px; border-radius: 8px;
    }
    .if-status.up { background: rgba(16,185,129,0.2); color: #6ee7b7; box-shadow: 0 0 10px rgba(16,185,129,0.1); }
    .if-status.down { background: rgba(239,68,68,0.2); color: #fca5a5; box-shadow: 0 0 10px rgba(239,68,68,0.1); }

    /* Custom Scrollbar for Panel */
    .detail-panel::-webkit-scrollbar { width: 6px; }
    .detail-panel::-webkit-scrollbar-track { background: transparent; }
    .detail-panel::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.3); border-radius: 10px; }
    .detail-panel::-webkit-scrollbar-thumb:hover { background: rgba(148,163,184,0.5); }
</style>
@endpush

@section('content')
{{-- Header Bar --}}
<div class="mb-6 flex items-center justify-between">
    <div>
        <h2 class="text-2xl font-black text-white tracking-tight flex items-center gap-3">
            Topologi Jaringan
            <span class="px-3 py-1 rounded-full bg-cyan-500/20 text-cyan-400 text-xs font-bold uppercase tracking-widest border border-cyan-500/30">
                Live
            </span>
        </h2>
        <p class="text-sm text-slate-400 mt-1 font-medium">Auto-discovery visual mapping for connected infrastructure</p>
    </div>
    <div class="flex items-center gap-4">
        <div class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 flex items-center gap-3 shadow-lg">
            <div class="flex flex-col items-end">
                <span class="text-[10px] font-extrabold uppercase text-slate-500">Core Routers</span>
                <span class="text-sm font-bold text-white">{{ $devices->count() }}</span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-cyan-500/10 flex items-center justify-center text-cyan-400 text-lg">
                <i class="fa-solid fa-server"></i>
            </div>
        </div>
        <div class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 flex items-center gap-3 shadow-lg">
            <div class="flex flex-col items-end">
                <span class="text-[10px] font-extrabold uppercase text-slate-500">Network Status</span>
                <span class="text-sm font-bold {{ $devices->where('status', 'OFFLINE')->count() > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                    {{ $devices->where('status', 'OFFLINE')->count() > 0 ? 'Degraded' : 'Healthy' }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-lg {{ $devices->where('status', 'OFFLINE')->count() > 0 ? 'bg-rose-500/10 text-rose-400' : 'bg-emerald-500/10 text-emerald-400' }} flex items-center justify-center text-lg">
                <i class="fa-solid fa-shield-check"></i>
            </div>
        </div>
    </div>
</div>

{{-- Topology Canvas Container --}}
<div class="topology-wrapper" id="topologyWrapper">
    <canvas id="topologyCanvas"></canvas>

    {{-- Loading Overlay --}}
    <div class="topology-loading" id="topologyLoading">
        <div class="spinner-ring"></div>
        <h3 class="mt-6 text-lg font-black tracking-wider text-white">INITIALIZING TOPOLOGY</h3>
        <p class="text-sm text-cyan-400 mt-2 font-medium">Establishing secure connections to core routers...</p>
    </div>

    {{-- Toolbar --}}
    <div class="topology-toolbar">
        <button class="toolbar-btn" onclick="topologyApp.zoomIn()" title="Zoom In"><i class="fa-solid fa-magnifying-glass-plus"></i></button>
        <button class="toolbar-btn" onclick="topologyApp.zoomOut()" title="Zoom Out"><i class="fa-solid fa-magnifying-glass-minus"></i></button>
        <button class="toolbar-btn" onclick="topologyApp.resetView()" title="Reset View"><i class="fa-solid fa-compress"></i></button>
        <button class="toolbar-btn" onclick="topologyApp.toggleFullscreen()" title="Fullscreen"><i class="fa-solid fa-expand"></i></button>
        <button class="toolbar-btn" onclick="topologyApp.refreshNow()" title="Force Sync"><i class="fa-solid fa-rotate"></i></button>
    </div>

    {{-- Status Bar --}}
    <div class="topology-status" id="topologyStatus">
        <span class="flex items-center"><span class="status-dot live"></span> <span id="statusText" class="text-white">SYNCING...</span></span>
        <div class="w-px h-4 bg-slate-700"></div>
        <span id="statusNodeCount" class="text-cyan-400 font-bold">0 Nodes</span>
        <div class="w-px h-4 bg-slate-700"></div>
        <span id="statusEdgeCount" class="text-purple-400 font-bold">0 Links</span>
        <div class="w-px h-4 bg-slate-700"></div>
        <span id="statusLastUpdate" class="text-slate-400 font-mono">-</span>
    </div>

    {{-- Premium Legend --}}
    <div class="topology-legend" id="topologyLegend">
        <div class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3 border-b border-slate-700 pb-2">Legend</div>
        <div class="legend-item"><div class="legend-color" style="background:linear-gradient(135deg, #0e7490, #22d3ee)"></div> Core Router</div>
        <div class="legend-item"><div class="legend-color" style="background:linear-gradient(135deg, #6d28d9, #a78bfa)"></div> Switch</div>
        <div class="legend-item"><div class="legend-color" style="background:linear-gradient(135deg, #b45309, #fbbf24)"></div> Wireless AP</div>
        <div class="legend-item"><div class="legend-color" style="background:linear-gradient(135deg, #047857, #34d399)"></div> Server</div>
        <div class="legend-item"><div class="legend-color" style="background:linear-gradient(135deg, #be185d, #f472b6)"></div> VLAN Zone</div>
        <div class="legend-item"><div class="legend-color" style="background:linear-gradient(135deg, #334155, #94a3b8)"></div> Endpoint/Client</div>
    </div>

    {{-- Detail Panel --}}
    <div class="detail-panel" id="detailPanel">
        <div class="close-btn" onclick="topologyApp.closeDetail()"><i class="fa-solid fa-xmark"></i></div>
        <div id="detailContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
/**
 * ═══════════════════════════════════════════════════════════════════
 *  FUTURISTIC TOPOLOGY ENGINE v7
 * ═══════════════════════════════════════════════════════════════════
 */
const topologyApp = (() => {
    let canvas, ctx;
    let nodes = [], edges = [], vlans = [];
    let rawData = null;
    let width = 0, height = 0, dpr = 1;
    let offsetX = 0, offsetY = 0, scale = 1;
    let dragging = false, dragNode = null, panStart = null;
    let hoveredNode = null, selectedNode = null;
    let animFrame = 0;
    let bgParticles = [];
    let pollTimer = null;

    // ── Modern Neon Colors ──
    const TYPE_COLORS = {
        cloud:        { glow: 'rgba(14,165,233,0.6)', grad: ['#0369a1','#38bdf8'] },
        modem:        { glow: 'rgba(6,182,212,0.6)',  grad: ['#0891b2','#22d3ee'] },
        router:       { glow: 'rgba(6,182,212,0.8)',  grad: ['#0e7490','#22d3ee'] },
        switch:       { glow: 'rgba(139,92,246,0.6)', grad: ['#6d28d9','#a78bfa'] },
        ap:           { glow: 'rgba(245,158,11,0.6)', grad: ['#b45309','#fbbf24'] },
        server:       { glow: 'rgba(16,185,129,0.6)', grad: ['#047857','#34d399'] },
        vlan:         { glow: 'rgba(236,72,153,0.5)', grad: ['#be185d','#f472b6'] },
        clients:      { glow: 'rgba(100,116,139,0.5)',grad: ['#334155','#94a3b8'] },
        wifi_clients: { glow: 'rgba(245,158,11,0.5)', grad: ['#92400e','#f59e0b'] },
        cctv:         { glow: 'rgba(239,68,68,0.5)',  grad: ['#b91c1c','#f87171'] },
        device:       { glow: 'rgba(100,116,139,0.5)',grad: ['#334155','#94a3b8'] },
    };

    const VLAN_ZONES = [
        { c: 'rgba(236,72,153,0.05)', b: 'rgba(236,72,153,0.3)', text: '#f472b6' },
        { c: 'rgba(139,92,246,0.05)', b: 'rgba(139,92,246,0.3)', text: '#a78bfa' },
        { c: 'rgba(6,182,212,0.05)',  b: 'rgba(6,182,212,0.3)',  text: '#22d3ee' },
        { c: 'rgba(16,185,129,0.05)', b: 'rgba(16,185,129,0.3)', text: '#34d399' },
        { c: 'rgba(245,158,11,0.05)', b: 'rgba(245,158,11,0.3)', text: '#fbbf24' }
    ];

    function init() {
        canvas = document.getElementById('topologyCanvas');
        ctx = canvas.getContext('2d');
        resize();
        initBgParticles();
        bindEvents();
        fetchData();
        animate();
        pollTimer = setInterval(fetchData, 10000);
    }

    function resize() {
        const wrapper = document.getElementById('topologyWrapper');
        dpr = window.devicePixelRatio || 1;
        width = wrapper.clientWidth;
        height = wrapper.clientHeight;
        canvas.width = width * dpr;
        canvas.height = height * dpr;
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function initBgParticles() {
        bgParticles = [];
        for (let i = 0; i < 40; i++) {
            bgParticles.push({
                x: Math.random() * width, y: Math.random() * height,
                s: Math.random() * 2 + 1,
                vx: (Math.random() - 0.5) * 0.2, vy: (Math.random() - 0.5) * 0.2,
                phase: Math.random() * Math.PI * 2
            });
        }
    }

    async function fetchData() {
        try {
            const res = await fetch('{{ route("topology.data") }}');
            const data = await res.json();
            if (data.success) {
                rawData = data;
                buildGraph(data);
                updateStatusBar(data);
                
                const loader = document.getElementById('topologyLoading');
                if (loader && !loader.classList.contains('fade-out')) {
                    loader.classList.add('fade-out');
                    setTimeout(() => loader.style.display = 'none', 800);
                }
            }
        } catch (err) {
            document.getElementById('statusText').textContent = 'ERROR';
            document.getElementById('statusText').style.color = '#ef4444';
        }
    }

    function buildGraph(data) {
        const existing = {};
        nodes.forEach(n => existing[n.id] = { x: n.x, y: n.y });

        const newNodes = [];
        const newEdges = [];

        const centerX = width / 2;
        const startY = 120;
        const tierGap = 160;

        const tiers = {};
        data.nodes.forEach(n => {
            const tier = n.tier ?? 3;
            if (!tiers[tier]) tiers[tier] = [];
            tiers[tier].push(n);
        });

        Object.keys(tiers).sort((a,b)=>a-b).forEach(tier => {
            const arr = tiers[tier];
            const tY = startY + tier * tierGap;
            const spacing = Math.min(240, (width - 150) / (arr.length + 1));
            const sX = centerX - (arr.length - 1) * spacing / 2;

            arr.forEach((n, i) => {
                const ex = existing[n.id];
                const targetX = sX + i * spacing;
                const targetY = tY;

                newNodes.push({
                    ...n,
                    x: ex ? ex.x : targetX, y: ex ? ex.y : targetY,
                    targetX, targetY,
                    r: n.type === 'cloud' ? 36 : (n.type === 'router' ? 32 : 26),
                    phase: Math.random() * Math.PI * 2,
                    alpha: ex ? 1 : 0
                });
            });
        });

        data.edges.forEach(e => {
            newEdges.push({ ...e, offset: Math.random() * 100 });
        });

        nodes = newNodes;
        edges = newEdges;
        vlans = data.vlans || [];
    }

    function updateStatusBar(data) {
        document.getElementById('statusText').textContent = 'CONNECTED';
        document.getElementById('statusText').style.color = '#10b981';
        document.getElementById('statusNodeCount').textContent = data.nodes.length + ' Nodes';
        document.getElementById('statusEdgeCount').textContent = data.edges.length + ' Links';
        document.getElementById('statusLastUpdate').textContent = new Date(data.timestamp).toLocaleTimeString('id-ID');
    }

    function findNode(id) { return nodes.find(n => n.id === id); }

    function animate() {
        animFrame++;
        ctx.clearRect(0, 0, width, height);
        
        ctx.save();
        ctx.translate(offsetX, offsetY);
        ctx.scale(scale, scale);

        drawBg();
        drawVlanZones();
        drawEdges();
        drawNodes();
        
        ctx.restore();

        nodes.forEach(n => {
            if (n !== dragNode) {
                n.x += (n.targetX - n.x) * 0.08;
                n.y += (n.targetY - n.y) * 0.08;
            }
            if (n.alpha < 1) n.alpha = Math.min(1, n.alpha + 0.02);
        });

        bgParticles.forEach(p => {
            p.x += p.vx; p.y += p.vy;
            if(p.x<0||p.x>width) p.vx*=-1;
            if(p.y<0||p.y>height) p.vy*=-1;
        });

        requestAnimationFrame(animate);
    }

    function drawBg() {
        ctx.globalCompositeOperation = 'screen';
        bgParticles.forEach(p => {
            const glow = Math.sin(animFrame * 0.02 + p.phase) * 0.5 + 0.5;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.s * 2, 0, Math.PI*2);
            ctx.fillStyle = `rgba(6,182,212,${glow * 0.3})`;
            ctx.fill();
        });
        ctx.globalCompositeOperation = 'source-over';
    }

    function drawVlanZones() {
        vlans.forEach((v, i) => {
            const n = findNode(v.id);
            if (!n) return;
            const zR = 75;
            const style = VLAN_ZONES[i % VLAN_ZONES.length];

            ctx.beginPath();
            ctx.roundRect(n.x - zR, n.y - zR*0.7, zR*2, zR*1.5, 20);
            ctx.fillStyle = style.c;
            ctx.fill();
            ctx.strokeStyle = style.b;
            ctx.lineWidth = 1;
            ctx.setLineDash([5, 5]);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.font = '900 10px Inter';
            ctx.fillStyle = style.text;
            ctx.textAlign = 'center';
            ctx.fillText(v.label.toUpperCase(), n.x, n.y - zR*0.7 + 6);
        });
    }

    function drawEdges() {
        edges.forEach(e => {
            const f = findNode(e.from), t = findNode(e.to);
            if (!f || !t) return;
            const a = Math.min(f.alpha, t.alpha);
            if (a < 0.1) return;

            const isUp = (e.status === 'UP' || !e.status);
            const hover = hoveredNode && (hoveredNode === f || hoveredNode === t);

            ctx.beginPath();
            ctx.moveTo(f.x, f.y);
            ctx.lineTo(t.x, t.y);

            if (e.type === 'vlan') {
                ctx.strokeStyle = `rgba(236,72,153,${0.3 * a})`;
                ctx.setLineDash([4, 6]);
                ctx.lineWidth = 2;
            } else if (e.type === 'neighbor' || e.type === 'dhcp') {
                ctx.strokeStyle = `rgba(148,163,184,${0.2 * a})`;
                ctx.setLineDash([2, 4]);
                ctx.lineWidth = 1;
            } else {
                ctx.strokeStyle = isUp ? `rgba(6,182,212,${(hover?0.6:0.2)*a})` : `rgba(239,68,68,${0.3*a})`;
                ctx.setLineDash([]);
                ctx.lineWidth = hover ? 3 : 1.5;
            }
            ctx.stroke();
            ctx.setLineDash([]);

            // Cyberpunk Laser Flow
            if (isUp && e.type !== 'dhcp' && e.type !== 'neighbor') {
                const dx = t.x - f.x, dy = t.y - f.y;
                const dist = Math.sqrt(dx*dx + dy*dy);
                if (dist > 20) {
                    const count = Math.max(1, Math.floor(dist/100));
                    ctx.globalCompositeOperation = 'screen';
                    for(let i=0; i<count; i++) {
                        const pct = ((animFrame * 0.005 + e.offset + i/count) % 1);
                        const px = f.x + dx * pct;
                        const py = f.y + dy * pct;
                        
                        const color = e.type === 'vlan' ? '236,72,153' : '6,182,212';
                        const trailX = f.x + dx * Math.max(0, pct - 0.05);
                        const trailY = f.y + dy * Math.max(0, pct - 0.05);

                        ctx.beginPath();
                        ctx.moveTo(trailX, trailY);
                        ctx.lineTo(px, py);
                        ctx.strokeStyle = `rgba(${color}, ${0.8 * a})`;
                        ctx.lineWidth = 3;
                        ctx.lineCap = 'round';
                        ctx.stroke();

                        ctx.beginPath();
                        ctx.arc(px, py, 4, 0, Math.PI*2);
                        ctx.fillStyle = '#fff';
                        ctx.fill();
                        ctx.shadowColor = `rgb(${color})`;
                        ctx.shadowBlur = 10;
                        ctx.fill();
                        ctx.shadowBlur = 0;
                    }
                    ctx.globalCompositeOperation = 'source-over';
                }
            }

            if (hover && e.label) {
                const mx = (f.x + t.x)/2, my = (f.y + t.y)/2;
                ctx.font = '700 9px Inter';
                const tw = ctx.measureText(e.label).width + 12;
                ctx.fillStyle = `rgba(15,23,42,0.9)`;
                ctx.beginPath(); ctx.roundRect(mx-tw/2, my-9, tw, 18, 6); ctx.fill();
                ctx.strokeStyle = `rgba(6,182,212,0.4)`; ctx.stroke();
                ctx.fillStyle = '#cbd5e1'; ctx.textAlign='center'; ctx.textBaseline='middle';
                ctx.fillText(e.label, mx, my);
            }
        });
    }

    function drawNodes() {
        nodes.forEach(n => {
            if (n.alpha < 0.05) return;
            const c = TYPE_COLORS[n.type] || TYPE_COLORS.device;
            const isUp = n.status === 'ONLINE' || n.status === 'UP';
            const hover = hoveredNode === n;
            const sel = selectedNode === n;
            const r = n.r * (hover ? 1.1 : 1);

            // Outer Aura
            if (isUp) {
                const pulse = Math.sin(animFrame * 0.04 + n.phase) * 0.5 + 0.5;
                ctx.globalCompositeOperation = 'screen';
                ctx.beginPath();
                ctx.arc(n.x, n.y, r + 15 + pulse*5, 0, Math.PI*2);
                ctx.fillStyle = c.glow.replace(/[\d.]+\)$/, (0.2 * pulse * n.alpha) + ')');
                ctx.fill();
                ctx.globalCompositeOperation = 'source-over';
            }

            if (sel) {
                ctx.beginPath(); ctx.arc(n.x, n.y, r+8, 0, Math.PI*2);
                ctx.strokeStyle = '#22d3ee'; ctx.lineWidth = 2; ctx.stroke();
            }

            // Body
            const grad = ctx.createLinearGradient(n.x - r, n.y - r, n.x + r, n.y + r);
            grad.addColorStop(0, '#1e293b');
            grad.addColorStop(1, '#0f172a');

            ctx.globalAlpha = n.alpha;
            ctx.beginPath();
            if (n.type === 'vlan') {
                for (let i = 0; i < 6; i++) {
                    const a = (Math.PI*2/6)*i - Math.PI/2;
                    const px = n.x + r*Math.cos(a), py = n.y + r*Math.sin(a);
                    i===0 ? ctx.moveTo(px,py) : ctx.lineTo(px,py);
                }
                ctx.closePath();
            } else if (n.type === 'switch') {
                ctx.roundRect(n.x-r, n.y-r*0.7, r*2, r*1.4, 8);
            } else {
                ctx.arc(n.x, n.y, r, 0, Math.PI*2);
            }

            ctx.fillStyle = grad; ctx.fill();
            
            // Colored Border ring
            ctx.strokeStyle = isUp ? c.grad[1] : '#ef4444';
            ctx.lineWidth = 2.5;
            ctx.stroke();

            // Icon
            ctx.font = `900 ${r*0.8}px "Font Awesome 6 Free"`;
            ctx.fillStyle = isUp ? '#fff' : '#fca5a5';
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const icons = { cloud:'\uf0c2', modem:'\uf6ff', router:'\uf6ff', switch:'\uf233', ap:'\uf1eb', server:'\uf233', vlan:'\uf5fd', clients:'\uf0c0', wifi_clients:'\uf1eb', cctv:'\uf030', device:'\uf6ff' };
            ctx.fillText(icons[n.type] || '\uf6ff', n.x, n.y);

            // Label Box
            const txt = n.label.length > 18 ? n.label.substring(0,16)+'..' : n.label;
            ctx.font = '800 10px Inter';
            const lw = ctx.measureText(txt).width + 16;
            const ly = n.y + r + 10;
            
            ctx.beginPath(); ctx.roundRect(n.x - lw/2, ly - 4, lw, 18, 6);
            ctx.fillStyle = 'rgba(15,23,42,0.85)'; ctx.fill();
            ctx.strokeStyle = `rgba(255,255,255,0.1)`; ctx.lineWidth=1; ctx.stroke();
            
            ctx.fillStyle = '#f8fafc'; ctx.textBaseline = 'top';
            ctx.fillText(txt, n.x, ly - 1);

            if (n.ip) {
                ctx.font = '600 9px monospace';
                ctx.fillStyle = '#22d3ee';
                ctx.fillText(n.ip, n.x, ly + 16);
            }

            // Status Badge
            const sx = n.x + r - 4, sy = n.y - r + 4;
            ctx.beginPath(); ctx.arc(sx, sy, 6, 0, Math.PI*2);
            ctx.fillStyle = isUp ? '#10b981' : '#ef4444'; ctx.fill();
            ctx.strokeStyle = '#0f172a'; ctx.lineWidth=2; ctx.stroke();

            ctx.globalAlpha = 1;
        });
    }

    function bindEvents() {
        window.addEventListener('resize', () => { resize(); initBgParticles(); });

        canvas.addEventListener('mousedown', e => {
            const p = getPos(e);
            const n = getNode(p.x, p.y);
            if (n) { dragNode = n; dragging = true; } 
            else panStart = { x: e.clientX - offsetX, y: e.clientY - offsetY };
        });

        canvas.addEventListener('mousemove', e => {
            const p = getPos(e);
            if (dragNode) {
                dragNode.x = p.x; dragNode.y = p.y;
                dragNode.targetX = p.x; dragNode.targetY = p.y;
            } else if (panStart) {
                offsetX = e.clientX - panStart.x;
                offsetY = e.clientY - panStart.y;
            } else {
                hoveredNode = getNode(p.x, p.y);
                canvas.style.cursor = hoveredNode ? 'pointer' : 'grab';
            }
        });

        canvas.addEventListener('mouseup', () => { dragNode = null; panStart = null; dragging = false; });
        
        canvas.addEventListener('click', e => {
            const p = getPos(e);
            const n = getNode(p.x, p.y);
            if (n) { selectedNode = n; showDetail(n); } else closeDetail();
        });

        canvas.addEventListener('wheel', e => {
            e.preventDefault();
            const delta = e.deltaY > 0 ? 0.9 : 1.1;
            const ns = Math.max(0.2, Math.min(4, scale * delta));
            const r = canvas.getBoundingClientRect();
            const mx = e.clientX - r.left, my = e.clientY - r.top;
            offsetX = mx - (mx - offsetX) * (ns / scale);
            offsetY = my - (my - offsetY) * (ns / scale);
            scale = ns;
        });
    }

    function getPos(e) {
        const r = canvas.getBoundingClientRect();
        return { x: (e.clientX - r.left - offsetX)/scale, y: (e.clientY - r.top - offsetY)/scale };
    }

    function getNode(x, y) {
        for (let i = nodes.length - 1; i >= 0; i--) {
            const n = nodes[i];
            const dx = x - n.x, dy = y - n.y;
            if (Math.sqrt(dx*dx + dy*dy) < n.r + 5) return n;
        }
        return null;
    }

    function showDetail(node) {
        const panel = document.getElementById('detailPanel');
        const content = document.getElementById('detailContent');
        const c = TYPE_COLORS[node.type] || TYPE_COLORS.device;
        
        document.documentElement.style.setProperty('--card-accent', c.grad[1]);

        let html = `
            <div class="detail-title">${esc(node.label)}</div>
            <div class="detail-subtitle">${node.type.toUpperCase()} // ${node.status || 'UNKNOWN'}</div>
        `;

        if (node.type === 'router') {
            html += `
                <div class="detail-grid">
                    <div class="detail-card">
                        <div class="label">CPU LOAD</div>
                        <div class="value" style="color:${node.cpu>80?'#f87171':'#22d3ee'}">${node.cpu ?? 0}%</div>
                    </div>
                    <div class="detail-card">
                        <div class="label">MEMORY</div>
                        <div class="value" style="color:${node.memory>85?'#f87171':'#22d3ee'}">${node.memory ?? 0}%</div>
                    </div>
                    <div class="detail-card">
                        <div class="label">UPTIME</div>
                        <div class="value" style="font-size:14px">${node.uptime ?? '-'}</div>
                    </div>
                    <div class="detail-card">
                        <div class="label">FIRMWARE</div>
                        <div class="value" style="font-size:14px">${node.version ?? '-'}</div>
                    </div>
                </div>
            `;

            if (rawData) {
                const dev = rawData.devices.find(d => 'device_' + d.device_id === node.id);
                if (dev && dev.interfaces.length) {
                    html += `<div class="detail-section-title">Network Interfaces (${dev.interfaces.length})</div>`;
                    dev.interfaces.forEach(i => {
                        html += `<div class="interface-row">
                            <div>
                                <div class="if-name">${esc(i.name)}</div>
                                ${i.comment ? `<div style="font-size:10px;color:#94a3b8;margin-top:2px">${esc(i.comment)}</div>` : ''}
                            </div>
                            <span class="if-status ${i.status==='UP'?'up':'down'}">${i.status}</span>
                        </div>`;
                    });
                }
            }
        } else {
            html += `<div class="detail-section-title">Properties</div><div class="detail-grid">`;
            if (node.ip) html += `<div class="detail-card"><div class="label">IP ADDRESS</div><div class="value" style="font-size:14px">${node.ip}</div></div>`;
            if (node.interface) html += `<div class="detail-card"><div class="label">UPLINK PORT</div><div class="value" style="font-size:14px">${esc(node.interface)}</div></div>`;
            if (node.active_count) html += `<div class="detail-card"><div class="label">DHCP CLIENTS</div><div class="value">${node.active_count}</div></div>`;
            html += `</div>`;
        }

        content.innerHTML = html;
        panel.classList.add('open');
    }

    function closeDetail() { selectedNode = null; document.getElementById('detailPanel').classList.remove('open'); }
    function zoomIn() { scale = Math.min(4, scale * 1.2); }
    function zoomOut() { scale = Math.max(0.2, scale * 0.8); }
    function resetView() { scale = 1; offsetX = 0; offsetY = 0; }
    function toggleFullscreen() {
        if (!document.fullscreenElement) document.getElementById('topologyWrapper').requestFullscreen();
        else document.exitFullscreen();
    }
    function refreshNow() { fetchData(); }
    function esc(s) { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

    document.addEventListener('DOMContentLoaded', init);
    return { zoomIn, zoomOut, resetView, toggleFullscreen, refreshNow, closeDetail };
})();
</script>
@endpush
