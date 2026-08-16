@extends('layouts.app')

@section('title', 'AI NOC Troubleshooting Engine - CyberITNet')
@section('title_header', 'AI Network Troubleshooting & Root Cause Analysis Engine')

@section('content')
<div class="space-y-6">

    {{-- Top Banner: Gemini Status --}}
    <div id="geminiBanner" class="hidden p-3 rounded-xl border text-xs font-semibold flex items-center gap-2"></div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ── LEFT PANEL: Input Form ── --}}
        <div class="space-y-4">
            <div class="bg-slate-900/90 p-5 rounded-2xl border border-slate-800 shadow-xl">
                <div class="flex items-center gap-3 border-b border-slate-800 pb-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-violet-600/30 to-cyan-600/30 text-violet-300 border border-violet-500/30 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-robot"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-white text-sm">AI NOC Engine</h3>
                        <p class="text-[10px] text-slate-400">Powered by Google Gemini</p>
                    </div>
                    <div class="ml-auto">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block animate-pulse"></span>
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Target Router MikroTik *</label>
                        <select id="ai_device_id" class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-violet-500">
                            @foreach($devices as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->ip }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Pertanyaan / Keluhan NOC</label>
                        <textarea id="ai_user_query" rows="4" class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-violet-500 resize-none"
                            placeholder="Contoh: Internet di Lab TKJ lambat sejak tadi pagi. Cek kenapa."></textarea>
                    </div>

                    <button type="button" id="btnDiagnose" onclick="runAiDiagnosis()"
                        class="w-full py-3 bg-gradient-to-r from-violet-600 to-cyan-600 hover:from-violet-500 hover:to-cyan-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-violet-600/30 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles" id="aiBtnIcon"></i>
                        Jalankan Diagnosa AI
                    </button>
                </div>
            </div>

            {{-- Quick Stats --}}
            <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-3">Riwayat Diagnosa Terbaru</h4>
                <div class="space-y-2 max-h-72 overflow-y-auto pr-1" id="recentLogList">
                    @forelse($recentLogs as $log)
                        <div class="flex items-center gap-2 text-[10px] p-2 rounded-lg bg-slate-950 border border-slate-800/60">
                            @php
                                $sc = match($log->severity) {
                                    'critical' => 'text-red-400',
                                    'high'     => 'text-amber-400',
                                    'medium'   => 'text-yellow-400',
                                    default    => 'text-emerald-400',
                                };
                            @endphp
                            <i class="fa-solid fa-circle-dot {{ $sc }}"></i>
                            <div class="flex-1 min-w-0">
                                <p class="text-white font-semibold truncate">{{ $log->device?->name ?? '—' }}</p>
                                <p class="text-slate-500 truncate">{{ Str::limit($log->problem, 45) }}</p>
                            </div>
                            <span class="text-slate-600 whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-slate-600 text-[10px] text-center py-4">Belum ada riwayat diagnosa.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ── RIGHT PANEL: AI Output ── --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Empty State --}}
            <div id="aiEmptyState" class="bg-slate-900/90 p-12 rounded-2xl border border-slate-800 shadow-xl flex flex-col items-center justify-center text-center space-y-3">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-violet-600/20 to-cyan-600/20 border border-violet-500/20 flex items-center justify-center text-3xl text-violet-400/60">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <h4 class="font-bold text-slate-300 text-sm">AI Network Assistant Siap</h4>
                <p class="text-xs text-slate-500 max-w-md">Pilih router dan klik <strong class="text-violet-400">Jalankan Diagnosa AI</strong> untuk menganalisis telemetry secara real-time menggunakan Google Gemini.</p>
                <div class="flex gap-6 pt-2">
                    <div class="text-center">
                        <div class="text-lg font-extrabold text-violet-400">10+</div>
                        <div class="text-[10px] text-slate-500">Parameter Dianalisis</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg font-extrabold text-cyan-400">Real-time</div>
                        <div class="text-[10px] text-slate-500">Telemetry Snapshot</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg font-extrabold text-emerald-400">Gemini</div>
                        <div class="text-[10px] text-slate-500">AI Engine Aktif</div>
                    </div>
                </div>
            </div>

            {{-- Loading State --}}
            <div id="aiLoadingState" class="hidden bg-slate-900/90 p-12 rounded-2xl border border-violet-500/30 shadow-xl flex-col items-center justify-center text-center space-y-4">
                <div class="w-16 h-16 rounded-2xl bg-violet-500/10 border border-violet-500/30 flex items-center justify-center text-3xl text-violet-400 animate-pulse">
                    <i class="fa-solid fa-microchip"></i>
                </div>
                <div>
                    <h4 class="font-bold text-white text-sm mb-1">Menganalisis Jaringan...</h4>
                    <p class="text-xs text-slate-400" id="loadingStep">Mengumpulkan telemetry dari router...</p>
                </div>
                <div class="w-48 h-1 bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-violet-500 to-cyan-500 rounded-full animate-pulse" style="width:60%"></div>
                </div>
            </div>

            {{-- Results Container --}}
            <div id="aiResultsContainer" class="hidden space-y-4">

                {{-- Header: Problem Summary --}}
                <div class="bg-slate-900/90 p-5 rounded-2xl border shadow-xl" id="resultHeader">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2">
                            <div id="severityIcon" class="w-8 h-8 rounded-lg flex items-center justify-center text-sm"></div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">AI Problem Summary</p>
                                <h3 class="font-extrabold text-white text-base" id="aiProblemTitle"></h3>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span id="aiSeverityBadge" class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase border"></span>
                            <span id="aiConfidenceBadge" class="px-2.5 py-0.5 rounded text-[10px] font-bold text-slate-300 bg-slate-800"></span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-300 italic border-l-2 border-violet-500 pl-3" id="aiSummaryNoc"></p>
                    <div class="flex items-center gap-4 mt-3 pt-3 border-t border-slate-800 text-[10px] text-slate-500">
                        <span><i class="fa-solid fa-clock mr-1"></i><span id="aiTimestamp"></span></span>
                        <span><i class="fa-solid fa-microchip mr-1"></i><span id="aiGeminiStatus"></span></span>
                    </div>
                </div>

                {{-- Telemetry Snapshot --}}
                <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-gauge text-cyan-400"></i> Telemetry Snapshot
                    </h4>
                    <div class="grid grid-cols-4 gap-2" id="telemetryGrid"></div>
                </div>

                {{-- Evidence & Baseline --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-magnifying-glass-chart text-cyan-400"></i> Evidence Telemetri
                        </h4>
                        <ul class="space-y-1.5 text-xs font-mono" id="aiEvidenceList"></ul>
                    </div>
                    <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-chart-bar text-blue-400"></i> Baseline Comparison
                        </h4>
                        <ul class="space-y-1.5 text-xs" id="aiBaselineList"></ul>
                    </div>
                </div>

                {{-- Root Cause Hypothesis --}}
                <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-circle-nodes text-amber-400"></i> Root Cause Hypothesis
                    </h4>
                    <div class="space-y-2" id="aiCausesList"></div>
                </div>

                {{-- Recommended Actions (Human Approval) --}}
                <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-shield-check text-emerald-400"></i> Recommended Actions
                        </h4>
                        <div id="approvalBadge" class="hidden text-[10px] font-bold px-2 py-0.5 rounded-lg border border-amber-500/40 bg-amber-500/10 text-amber-400">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Perlu Approval Administrator
                        </div>
                    </div>
                    <div class="space-y-2" id="aiActionsList"></div>

                    {{-- Approval Panel --}}
                    <div id="approvalPanel" class="hidden mt-4 pt-4 border-t border-slate-800">
                        <p class="text-xs text-amber-300 mb-3">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                            Command berikut akan dieksekusi ke router setelah Anda menyetujui.
                            Pastikan Anda memahami efeknya sebelum melanjutkan.
                        </p>
                        <div id="commandsToApprove" class="bg-slate-950 rounded-xl border border-amber-500/20 p-3 mb-3 space-y-1 font-mono text-[10px] text-amber-300"></div>
                        <div class="flex gap-2">
                            <button type="button" onclick="approveAndExecute()" id="btnApprove"
                                class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl transition flex items-center justify-center gap-2">
                                <i class="fa-solid fa-check"></i> Setuju & Eksekusi
                            </button>
                            <button type="button" onclick="rejectCommands()" id="btnReject"
                                class="flex-1 py-2 bg-red-900/60 hover:bg-red-900 text-red-300 font-bold text-xs rounded-xl border border-red-700/40 transition flex items-center justify-center gap-2">
                                <i class="fa-solid fa-ban"></i> Tolak Rekomendasi
                            </button>
                        </div>
                    </div>

                    {{-- Execution Result --}}
                    <div id="executionResult" class="hidden mt-4 pt-4 border-t border-slate-800">
                        <h5 class="text-[10px] font-bold text-slate-400 uppercase mb-2">Hasil Eksekusi</h5>
                        <div id="executionDetail" class="space-y-1 font-mono text-[10px]"></div>
                    </div>
                </div>

                {{-- Verification Steps --}}
                <div class="bg-slate-900/90 p-4 rounded-2xl border border-slate-800 shadow-xl">
                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-indigo-400"></i> Langkah Verifikasi
                    </h4>
                    <ol class="space-y-1.5 text-xs text-slate-300 list-decimal list-inside" id="aiVerificationList"></ol>
                </div>

            </div>{{-- #aiResultsContainer --}}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentAnalysisId  = null;
let commandsToExecute  = [];

// ─── Utility ───────────────────────────────────────────────────────────────
const severityColor = {
    critical : { border:'border-red-500/50',    badge:'bg-red-500/20 text-red-300 border-red-500/40',     icon:'bg-red-500/20 text-red-400' },
    high     : { border:'border-amber-500/50',  badge:'bg-amber-500/20 text-amber-300 border-amber-500/40', icon:'bg-amber-500/20 text-amber-400' },
    medium   : { border:'border-yellow-500/50', badge:'bg-yellow-500/20 text-yellow-300 border-yellow-500/40', icon:'bg-yellow-500/20 text-yellow-400' },
    low      : { border:'border-blue-500/30',   badge:'bg-blue-500/20 text-blue-300 border-blue-500/40',   icon:'bg-blue-500/20 text-blue-400' },
    info     : { border:'border-slate-700',     badge:'bg-emerald-500/20 text-emerald-300 border-emerald-500/40', icon:'bg-emerald-500/20 text-emerald-400' },
};

const probText = {
    critical:'fa-triangle-exclamation', high:'fa-circle-exclamation',
    medium:'fa-circle-minus', low:'fa-circle-info', info:'fa-circle-check',
};

function showBanner(msg, type) {
    const b = document.getElementById('geminiBanner');
    b.className = `p-3 rounded-xl border text-xs font-semibold flex items-center gap-2 ${type === 'ok'
        ? 'bg-emerald-900/30 border-emerald-500/30 text-emerald-300'
        : 'bg-red-900/30 border-red-500/30 text-red-300'}`;
    b.innerHTML = `<i class="fa-solid ${type === 'ok' ? 'fa-circle-check' : 'fa-triangle-exclamation'}"></i>${msg}`;
    b.classList.remove('hidden');
}

function setLoadingStep(msg) {
    document.getElementById('loadingStep').textContent = msg;
}

// ─── Main Diagnose ──────────────────────────────────────────────────────────
async function runAiDiagnosis() {
    const deviceId  = document.getElementById('ai_device_id').value;
    const userQuery = document.getElementById('ai_user_query').value.trim();

    if (!deviceId) { alert('Pilih router terlebih dahulu.'); return; }

    // UI: switch to loading
    document.getElementById('aiEmptyState').classList.add('hidden');
    document.getElementById('aiResultsContainer').classList.add('hidden');
    const loadingDiv = document.getElementById('aiLoadingState');
    loadingDiv.classList.remove('hidden');
    loadingDiv.classList.add('flex');
    document.getElementById('btnDiagnose').disabled = true;

    const steps = [
        'Mengumpulkan telemetry dari router...',
        'Menghitung baseline historis...',
        'Mendeteksi anomali otomatis...',
        'Membangun konteks untuk Gemini AI...',
        'Mengirim data ke Google Gemini...',
        'Menganalisis root cause...',
        'Menyusun rekomendasi troubleshooting...',
    ];
    let si = 0;
    const stepInterval = setInterval(() => {
        setLoadingStep(steps[si++ % steps.length]);
    }, 900);

    try {
        const res  = await fetch('{{ route("ai-assistant.diagnose") }}', {
            method : 'POST',
            headers: { 'X-CSRF-TOKEN':'{{ csrf_token() }}', 'Content-Type':'application/json', 'Accept':'application/json' },
            body   : JSON.stringify({ device_id: deviceId, user_query: userQuery }),
        });
        const data = await res.json();
        clearInterval(stepInterval);

        if (data.success) {
            renderAnalysis(data.analysis);
            if (data.analysis.gemini_active) {
                showBanner('Google Gemini AI aktif — analisis menggunakan data telemetry real-time.', 'ok');
            } else {
                showBanner('Gemini tidak tersedia (' + (data.analysis.gemini_error ?? 'unknown') + '). Menggunakan fallback rule-based.', 'err');
            }
        } else {
            alert('Gagal mendapatkan analisis AI: ' + (data.message || 'Respons server tidak valid.'));
        }
    } catch (e) {
        clearInterval(stepInterval);
        alert('Error: ' + e.message);
    } finally {
        loadingDiv.classList.add('hidden');
        loadingDiv.classList.remove('flex');
        document.getElementById('btnDiagnose').disabled = false;
    }
}

// ─── Render Analysis ────────────────────────────────────────────────────────
function renderAnalysis(a) {
    currentAnalysisId = a.analysis_id;
    commandsToExecute = [];

    const sev    = a.severity  || 'info';
    const colors = severityColor[sev] || severityColor.info;

    // Header
    document.getElementById('resultHeader').className =
        `bg-slate-900/90 p-5 rounded-2xl border shadow-xl ${colors.border}`;
    document.getElementById('aiProblemTitle').textContent = a.problem;
    document.getElementById('aiSummaryNoc').textContent  = a.summary_for_noc || '';
    document.getElementById('aiTimestamp').textContent   = a.snapshot_time ?? '';
    document.getElementById('aiGeminiStatus').textContent = a.gemini_active ? 'Google Gemini Active' : 'Rule-Based Fallback';

    // Severity badge
    const sb = document.getElementById('aiSeverityBadge');
    sb.className   = `px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase border ${colors.badge}`;
    sb.textContent = `${sev.toUpperCase()} RISK`;

    // Severity icon
    const icon = document.getElementById('severityIcon');
    icon.className   = `w-8 h-8 rounded-lg flex items-center justify-center text-sm ${colors.icon}`;
    icon.innerHTML   = `<i class="fa-solid ${probText[sev] || 'fa-circle'}"></i>`;

    // Confidence
    const conf = Math.round((a.confidence ?? 0.5) * 100);
    document.getElementById('aiConfidenceBadge').textContent = `Confidence: ${conf}%`;

    // Telemetry grid
    const ts = a.telemetry_summary || {};
    document.getElementById('telemetryGrid').innerHTML = `
        ${metricCard('CPU', ts.cpu, '%', ts.cpu > 85 ? 'red' : ts.cpu > 65 ? 'amber' : 'emerald')}
        ${metricCard('RAM', ts.ram, '%', ts.ram > 85 ? 'red' : ts.ram > 65 ? 'amber' : 'emerald')}
        ${metricCard('Latency', ts.latency_ms, 'ms', ts.latency_ms > 100 ? 'red' : ts.latency_ms > 30 ? 'amber' : 'emerald')}
        ${metricCard('Loss', ts.packet_loss, '%', ts.packet_loss > 5 ? 'red' : ts.packet_loss > 1 ? 'amber' : 'emerald')}
    `;

    // Evidence
    document.getElementById('aiEvidenceList').innerHTML =
        (a.evidence || []).map(e => `<li class="text-slate-300 flex gap-1.5"><i class="fa-solid fa-chevron-right text-cyan-500 mt-0.5 shrink-0"></i><span>${e}</span></li>`).join('') || '<li class="text-slate-600">Tidak ada evidence.</li>';

    // Baseline
    document.getElementById('aiBaselineList').innerHTML =
        (a.baseline_comparison || []).map(b => `<li class="flex gap-1.5 text-slate-300"><i class="fa-solid fa-arrow-right-arrow-left text-blue-400 mt-0.5 shrink-0"></i><span>${b}</span></li>`).join('') || '<li class="text-slate-600">Tidak ada data baseline.</li>';

    // Root Causes
    document.getElementById('aiCausesList').innerHTML =
        (a.root_cause_hypothesis || []).map(c => {
            const p = typeof c === 'string' ? c : (c.hypothesis || c);
            const prob = typeof c === 'object' ? c.probability : '';
            const reason = typeof c === 'object' ? c.reasoning : '';
            const pcolor = { high:'text-red-400 bg-red-500/10 border-red-500/20', medium:'text-amber-400 bg-amber-500/10 border-amber-500/20', low:'text-emerald-400 bg-emerald-500/10 border-emerald-500/20' }[prob] || 'text-slate-400 bg-slate-800 border-slate-700';
            return `<div class="p-3 rounded-xl border border-slate-800 bg-slate-950">
                <div class="flex items-center gap-2 mb-1">
                    <i class="fa-solid fa-circle-nodes text-amber-400 text-xs"></i>
                    <span class="text-xs font-semibold text-white">${p}</span>
                    ${prob ? `<span class="ml-auto text-[9px] font-bold px-1.5 py-0.5 rounded border ${pcolor}">${prob.toUpperCase()}</span>` : ''}
                </div>
                ${reason ? `<p class="text-[10px] text-slate-400 ml-5">${reason}</p>` : ''}
            </div>`;
        }).join('') || '<p class="text-slate-600 text-xs">Tidak ada hipotesis.</p>';

    // Actions
    const actionsHtml = (a.recommended_actions || []).map((act, idx) => {
        const action = typeof act === 'string' ? act : (act.action || act);
        const cmd    = typeof act === 'object' ? act.command    : null;
        const reqApp = typeof act === 'object' ? act.requires_approval : false;
        const risk   = typeof act === 'object' ? act.risk_level : 'low';
        const exp    = typeof act === 'object' ? act.expected_result : '';
        const riskColor = { high:'text-red-400', medium:'text-amber-400', low:'text-emerald-400' }[risk] || 'text-slate-400';

        if (cmd && reqApp) commandsToExecute.push(cmd);

        return `<div class="p-3 rounded-xl border border-slate-800 bg-slate-950 space-y-1">
            <div class="flex items-start gap-2">
                <span class="w-5 h-5 rounded-md bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-[10px] font-bold shrink-0">${idx+1}</span>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-white">${action}</p>
                    ${exp ? `<p class="text-[10px] text-slate-500 mt-0.5">${exp}</p>` : ''}
                    ${cmd ? `<code class="block mt-1.5 text-[10px] font-mono text-violet-300 bg-violet-950/40 px-2 py-1 rounded border border-violet-800/30">${cmd}</code>` : ''}
                </div>
                ${risk ? `<span class="text-[9px] font-bold ${riskColor} shrink-0">${risk.toUpperCase()}</span>` : ''}
            </div>
            ${reqApp ? '<div class="ml-7 text-[9px] text-amber-400"><i class="fa-solid fa-lock mr-1"></i>Requires Administrator Approval</div>' : ''}
        </div>`;
    }).join('') || '<p class="text-slate-600 text-xs">Tidak ada rekomendasi.</p>';

    document.getElementById('aiActionsList').innerHTML = actionsHtml;

    // Approval panel
    const needApproval = a.requires_human_approval && commandsToExecute.length > 0 && a.analysis_id;
    document.getElementById('approvalBadge').classList.toggle('hidden', !needApproval);
    document.getElementById('approvalPanel').classList.toggle('hidden', !needApproval);
    document.getElementById('executionResult').classList.add('hidden');

    if (needApproval) {
        document.getElementById('commandsToApprove').innerHTML =
            commandsToExecute.map(c => `<div class="flex gap-1.5 items-center"><i class="fa-solid fa-terminal text-violet-500"></i><span>${c}</span></div>`).join('');
    }

    // Verification
    document.getElementById('aiVerificationList').innerHTML =
        (a.verification_steps || []).map(v => `<li class="text-slate-300">${v}</li>`).join('') || '<li class="text-slate-600">Tidak ada langkah verifikasi.</li>';

    // Show results
    document.getElementById('aiResultsContainer').classList.remove('hidden');
    document.getElementById('aiEmptyState').classList.add('hidden');
    document.getElementById('aiResultsContainer').scrollIntoView({ behavior:'smooth', block:'start' });
}

function metricCard(label, val, unit, color) {
    const cmap = { red:'text-red-400 bg-red-500/10 border-red-500/20', amber:'text-amber-400 bg-amber-500/10 border-amber-500/20', emerald:'text-emerald-400 bg-emerald-500/10 border-emerald-500/20' };
    const cls = cmap[color] || cmap.emerald;
    return `<div class="rounded-xl border p-2 text-center ${cls}">
        <div class="text-lg font-extrabold">${val ?? '—'}${unit}</div>
        <div class="text-[9px] font-bold uppercase tracking-wider opacity-70">${label}</div>
    </div>`;
}

// ─── Approval / Reject ───────────────────────────────────────────────────────
async function approveAndExecute() {
    if (!currentAnalysisId || commandsToExecute.length === 0) return;

    document.getElementById('btnApprove').disabled = true;
    document.getElementById('btnApprove').innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengeksekusi...';

    try {
        const res  = await fetch('{{ route("ai-assistant.execute") }}', {
            method : 'POST',
            headers: { 'X-CSRF-TOKEN':'{{ csrf_token() }}', 'Content-Type':'application/json', 'Accept':'application/json' },
            body   : JSON.stringify({ analysis_id: currentAnalysisId, commands: commandsToExecute }),
        });
        const data = await res.json();

        document.getElementById('approvalPanel').classList.add('hidden');
        const exDiv = document.getElementById('executionResult');
        exDiv.classList.remove('hidden');

        const detail = (data.result?.executed || []).map(e => {
            const color = e.status === 'SUCCESS' ? 'text-emerald-400' : (e.status === 'BLOCKED' ? 'text-amber-400' : 'text-red-400');
            return `<div class="flex gap-2 ${color}">
                <i class="fa-solid ${e.status === 'SUCCESS' ? 'fa-check' : 'fa-times'} mt-0.5 shrink-0"></i>
                <span class="break-all">${e.command} → ${e.status}</span>
            </div>`;
        }).join('');

        document.getElementById('executionDetail').innerHTML = detail || '<p class="text-slate-500">Tidak ada detail.</p>';
        showBanner(data.result?.execution_status === 'success' ? 'Semua command berhasil dieksekusi.' : 'Sebagian command gagal dieksekusi.', data.result?.execution_status === 'success' ? 'ok' : 'err');
    } catch (e) {
        alert('Error eksekusi: ' + e.message);
        document.getElementById('btnApprove').disabled = false;
        document.getElementById('btnApprove').innerHTML = '<i class="fa-solid fa-check"></i> Setuju & Eksekusi';
    }
}

async function rejectCommands() {
    if (!currentAnalysisId) return;
    await fetch('{{ route("ai-assistant.reject") }}', {
        method : 'POST',
        headers: { 'X-CSRF-TOKEN':'{{ csrf_token() }}', 'Content-Type':'application/json', 'Accept':'application/json' },
        body   : JSON.stringify({ analysis_id: currentAnalysisId }),
    });
    document.getElementById('approvalPanel').classList.add('hidden');
    showBanner('Rekomendasi ditolak. Tidak ada perubahan pada konfigurasi router.', 'ok');
}
</script>
@endpush
