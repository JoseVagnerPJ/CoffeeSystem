@extends('layouts.app')

@section('title', __('Painel'))

@section('content')
<div class="container-fluid py-4" style="background-color: var(--q-surface, #f4f1ee); min-height: 100vh;">
    <div class="mb-4">
        <h2 class="h3 fw-bold mb-0" style="color: var(--q-coffee-ink, #3d2b1f);">{{ __('Bem vindo,') }} {{ $user->name }}! 👋</h2>
    </div>

    {{-- MAPA DE ESTOQUE --}}
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 20px;">
        <h6 class="fw-bold mb-4 text-dark text-uppercase" style="font-size: 0.8rem;">{{ __('Mapa de Estoque por Perfil (Total KG)') }}</h6>
        @if($estoquePorPerfil->isEmpty())
            <div class="py-5 text-center text-muted">{{ __('Não existem dados a exibir') }}</div>
        @else
            <div style="height: 200px;"><canvas id="chartEstoqueTotal"></canvas></div>
            <div class="d-flex flex-wrap justify-content-center mt-4 gap-3">
                @foreach($estoquePorPerfil as $item)
                    <div class="d-flex align-items-center">
                        <div style="width: 12px; height: 12px; border-radius: 3px; background-color: {{ $item->sensoryProfile?->color_hex ?? '#6c757d' }}; margin-right: 6px;"></div>
                        <span class="text-uppercase" style="font-size: 0.7rem; color: var(--q-ink, #000); font-weight: 800;">{{ $item->sensoryProfile?->name ?? __('Sem Perfil') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- FILTRO SENSORIAL --}}
    <h6 class="fw-bold text-uppercase mb-3" style="color: #c0a16b; font-size: 0.7rem; letter-spacing: 1px;">{{ __('Filtragem por Perfil') }}</h6>
    <div class="sensory-scroll-container mb-4">
        <div class="sensory-single-row">
            @foreach($estoquePorPerfil as $item)
            @continue(!$item->sensoryProfile)
            <div class="card profile-card border-0 shadow-sm" id="profile-{{ $item->sensory_profile_id }}" onclick="toggleProfileFilter({{ $item->sensory_profile_id }})" style="background-color: {{ $item->sensoryProfile->color_hex }}; min-width: 240px;">
                <div class="glass-film p-2 d-flex flex-column justify-content-center h-100">
                    <span class="fw-bold text-black text-uppercase" style="font-size: 1rem;">{{ $item->sensoryProfile->name }}</span>
                    <div class="d-flex justify-content-between align-items-end mt-1">
                        <h4 class="fw-bold mb-0 text-black">{{ \App\Support\LocalizedNumber::format($item->total_kg, 1) }}<small class="small">kg</small></h4>
                        <span class="fw-bold text-black small">{{ $item->total_sacas }} {{ __('SACAS') }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- PAINEL DE FILTROS GLOBAL --}}
<div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 20px; background: var(--q-surface, #fff);">
    <div class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="fw-bold text-muted mb-1 small">{{ __('DATA INICIAL') }}</label>
            <input type="date" id="filter_start_date" class="form-control border-0 bg-light" oninput="setCustomRange()">
        </div>
        <div class="col-md-3">
            <label class="fw-bold text-muted mb-1 small">{{ __('DATA FINAL') }}</label>
            <input type="date" id="filter_end_date" class="form-control border-0 bg-light" oninput="setCustomRange()">
        </div>
        <div class="col-md-3">
            <label class="fw-bold text-muted mb-1 small">{{ __('ATALHO RÁPIDO') }}</label>
            <select class="form-select border-0 bg-light fw-bold" id="quick_filter" onchange="applyQuickFilter(this.value)">
                <option value="last_week">{{ __('Última Semana') }}</option>
                <option value="curr_month">{{ __('Mês Atual') }}</option>
                <option value="last_month">{{ __('Último Mês') }}</option>
                <option value="this_year">{{ __('Este Ano') }}</option>
                <option value="last_year">{{ __('Último Ano') }}</option>
                <option value="all">{{ __('Todos (Geral)') }}</option>
                <option value="custom" id="opt-custom" disabled>{{ __('Customizado...') }}</option>
            </select>
        </div>
        <div class="col-md-3">
            <button onclick="refreshAllData()" class="btn btn-dark w-100 fw-bold" style="height: 45px;">
                <i class="bi bi-filter-circle-fill me-2"></i> {{ __('APLICAR FILTROS') }}
            </button>
        </div>
    </div>
</div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 20px;">
                <h6 class="fw-bold mb-4" style="color: var(--q-coffee-ink, #3d2b1f);">{{ __('PRODUTIVIDADE LABORATÓRIO') }}</h6>
                <div style="height: 300px;"><canvas id="chartLab"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 20px;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h6 class="fw-bold mb-0 text-dark" id="tituloMovimentacao">{{ __('MOVIMENTAÇÕES') }}</h6>
                    <div class="btn-group shadow-sm">
                        <button id="btn-tipo-entrada" onclick="toggleMovimentacao('entrada')" class="btn btn-sm btn-success text-white">{{ __('📈 Entradas') }}</button>
                        <button id="btn-tipo-saida" onclick="toggleMovimentacao('saida')" class="btn btn-sm btn-outline-danger">{{ __('📉 Saídas') }}</button>
                    </div>
                </div>
                <div style="height: 300px;"><canvas id="chartUltimos"></canvas></div>
            </div>
        </div>
    </div>
</div>

<style>
    .sensory-scroll-container { overflow-x: auto; padding-bottom: 10px; }
    .sensory-single-row { display: flex; gap: 12px; height: 90px; }
    .profile-card { cursor: pointer; border-radius: 12px; overflow: hidden; transition: transform 0.2s; flex-shrink: 0; }
    .glass-film { background: rgba(255, 255, 255, 0.2); width: 100%; height: 100%; }
    .active-filter { box-shadow: 0 0 0 4px #3d2b1f !important; transform: scale(1.03); z-index: 5; }
    .inactive-filter { opacity: 0.4; filter: grayscale(0.7); }
    .text-black { color: var(--q-ink, #000) !important; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let activeProfileId = null, currentTipo = 'entrada', chartLab, chartUltimos, chartEstoque;
    let selectedRangeType = 'last_week';

    function applyQuickFilter(value) {
        selectedRangeType = value;
        const startInput = document.getElementById('filter_start_date');
        const endInput = document.getElementById('filter_end_date');
        const now = new Date();
        let start = new Date(), end = new Date();

        switch(value) {
            case 'last_week': start.setDate(now.getDate() - 6); break;
            case 'curr_month': start = new Date(now.getFullYear(), now.getMonth(), 1); break;
            case 'last_month': start = new Date(now.getFullYear(), now.getMonth() - 1, 1); end = new Date(now.getFullYear(), now.getMonth(), 0); break;
            case 'this_year': start = new Date(now.getFullYear(), 0, 1); break;
            case 'last_year': start = new Date(now.getFullYear() - 1, 0, 1); end = new Date(now.getFullYear() - 1, 11, 31); break;
            case 'all': start = new Date(2025, 0, 1); break;
        }
        startInput.value = calendarDate(start);
        endInput.value = calendarDate(end);
    }

    function calendarDate(date) {
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${date.getFullYear()}-${month}-${day}`;
    }

    function setCustomRange() {
        selectedRangeType = 'custom';
        document.getElementById('quick_filter').value = 'custom';
    }

    function processChartData(apiData, type) {
        // Se for "Todos", plota cada ponto sem criar lacunas
        if (selectedRangeType === 'all') {
            return {
                labels: apiData.map(d => d.tempo || d.data),
                mesas: apiData.map(d => d.total_mesas || 0),
                xicaras: apiData.map(d => d.total_xicaras || 0),
                mov: apiData.map(d => d.peso || 0)
            };
        }

        const startVal = document.getElementById('filter_start_date').value;
        const endVal = document.getElementById('filter_end_date').value;
        if(!startVal || !endVal) return { labels: [], mesas: [], xicaras: [], mov: [] };

        const start = new Date(startVal + 'T00:00:00');
        const end = new Date(endVal + 'T23:59:59');
        
        let labels = [], valuesMesas = [], valuesXicaras = [], valuesMov = [];
        let current = new Date(start);
        const weekday = new Intl.DateTimeFormat(document.documentElement.lang, { weekday: 'short' });
        const displayDate = new Intl.DateTimeFormat(document.documentElement.lang, { day: '2-digit', month: '2-digit' });

        // Diferença em dias para decidir o formato do label
        const diffDays = Math.ceil((end - start) / (1000 * 60 * 60 * 24));

        while (current <= end) {
            const dataChave = calendarDate(current);
            
            // Se o intervalo for curto, mostra o dia da semana. Se for longo, só o número do dia.
            if (diffDays <= 7) {
                labels.push([weekday.format(current), displayDate.format(current)]);
            } else {
                labels.push(displayDate.format(current));
            }

            const match = apiData.find(d => (d.tempo || d.data) === dataChave);
            
            if (type === 'lab') {
                valuesMesas.push(match ? match.total_mesas : 0);
                valuesXicaras.push(match ? match.total_xicaras : 0);
            } else {
                valuesMov.push(match ? match.peso : 0);
            }
            current.setDate(current.getDate() + 1);
        }
        return { labels, mesas: valuesMesas, xicaras: valuesXicaras, mov: valuesMov };
    }

    async function refreshAllData() {
        const start = document.getElementById('filter_start_date').value;
        const end = document.getElementById('filter_end_date').value;
        const perfil = activeProfileId;

        if(!start || !end) return;

        // Feedback visual simples
        const btn = document.querySelector('button[onclick="refreshAllData()"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>';
        btn.append(@json(__('CARREGANDO...')));

        try {
            // Busca Lab
            const resLab = await fetch(`/dashboard/laboratorio-data?start_date=${start}&end_date=${end}&range_type=${selectedRangeType}`);
            const dataLab = await resLab.json();
            const procLab = processChartData(dataLab.raw_data, 'lab');
            chartLab.data.labels = procLab.labels;
            chartLab.data.datasets[0].data = procLab.mesas;
            chartLab.data.datasets[1].data = procLab.xicaras;
            chartLab.update();

            // Busca Movimentação
            const resMov = await fetch(`/dashboard/movimentacao-data?tipo=${currentTipo}&perfil_id=${perfil || ''}&start_date=${start}&end_date=${end}&range_type=${selectedRangeType}`);
            const dataMov = await resMov.json();
            const procMov = processChartData(dataMov.dados, 'mov');
            document.getElementById('tituloMovimentacao').innerText = dataMov.titulo;
            chartUltimos.data.labels = procMov.labels;
            chartUltimos.data.datasets[0].data = procMov.mov;
            chartUltimos.data.datasets[0].label = dataMov.label;
            chartUltimos.update();

        } catch(e) {
            console.error("Erro no refresh:", e);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    function toggleMovimentacao(tipo) {
        currentTipo = tipo;
        document.getElementById('btn-tipo-entrada').className = tipo === 'entrada' ? 'btn btn-sm btn-success text-white' : 'btn btn-sm btn-outline-success';
        document.getElementById('btn-tipo-saida').className = tipo === 'saida' ? 'btn btn-sm btn-danger text-white' : 'btn btn-sm btn-outline-danger';
        refreshAllData();
    }

    function toggleProfileFilter(id) {
        activeProfileId = (activeProfileId === id) ? null : id;
        document.querySelectorAll('.profile-card').forEach(c => {
            c.classList.toggle('active-filter', activeProfileId === parseInt(c.id.split('-')[1]));
            c.classList.toggle('inactive-filter', activeProfileId !== null && activeProfileId !== parseInt(c.id.split('-')[1]));
        });
        refreshAllData();
    }

    function initCharts() {
        const palette = getComputedStyle(document.documentElement);
        const dark = document.documentElement.dataset.bsTheme === 'dark';
        const accent = palette.getPropertyValue('--q-coffee-accent').trim() || '#c0a16b';
        Chart.defaults.color = palette.getPropertyValue('--bs-body-color').trim();
        Chart.defaults.borderColor = palette.getPropertyValue('--bs-border-color').trim();
        Chart.defaults.locale = document.documentElement.lang;
        chartLab = new Chart(document.getElementById('chartLab'), {
            type: 'line',
            data: { labels: [], datasets: [
                { label: @json(__('Mesas')), data: [], borderColor: dark ? '#d79b76' : '#3d2b1f', backgroundColor: dark ? 'rgba(215, 155, 118, 0.1)' : 'rgba(61, 43, 31, 0.05)', fill: true, tension: 0.3 },
                { label: @json(__('Xícaras')), data: [], borderColor: accent, backgroundColor: 'rgba(192, 161, 107, 0.05)', fill: true, tension: 0.3 }
            ]},
            options: { responsive: true, maintainAspectRatio: false }
        });
        chartUltimos = new Chart(document.getElementById('chartUltimos'), {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'kg', data: [], borderColor: accent, backgroundColor: 'rgba(192, 161, 107, 0.1)', fill: true, tension: 0.3, borderWidth: 3 }]},
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }}
        });
        const stockCanvas = document.getElementById('chartEstoqueTotal');
        if (!stockCanvas) return;

        chartEstoque = new Chart(stockCanvas, {
            type: 'bar',
            data: {
                labels: {{ \Illuminate\Support\Js::from($estoquePorPerfil->map(fn ($item) => $item->sensoryProfile?->name ?? __('Sem Perfil'))) }},
                datasets: [{
                    data: {{ \Illuminate\Support\Js::from($estoquePorPerfil->pluck('total_kg')) }},
                    backgroundColor: {{ \Illuminate\Support\Js::from($estoquePorPerfil->map(fn ($item) => $item->sensoryProfile?->color_hex ?? '#6c757d')) }},
                    borderRadius: 5
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { display: false } }}
        });
    }
    function enableHorizontalScroll() {
        const container = document.querySelector('.sensory-scroll-container');
        if (container) {
            container.addEventListener('wheel', (evt) => {
                if (evt.deltaY !== 0) {
                    evt.preventDefault();
                    container.scrollLeft += evt.deltaY;
                }
            }, { passive: false });
        }
    }

    window.onload = () => {
        initCharts();
        
        enableHorizontalScroll();
        
        applyQuickFilter('last_week');
        
        refreshAllData();
    };
</script>
@endsection
