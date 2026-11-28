<style>
    @page { size: A4 landscape; margin: 10mm; }

    @media print {
        body, main.main-content {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background: white !important;
            color: #222 !important;
            overflow: visible !important;
        }

        .navbar-top, #appSidebar, .mobile-sidebar-backdrop, .modal-backdrop, .no-print {
            display: none !important;
        }

        .print-sheet {
            color-scheme: light;
            --q-ink: #222;
            --q-muted: #515151;
            --q-surface: #fff;
            --q-muted-surface: #f4f2ee;
            --q-border: #ccc;
            --q-coffee-ink: #3e2723;
            --bs-body-color: #222;
            --bs-emphasis-color: #222;
            --bs-secondary-color: #515151;
            --bs-border-color: #ccc;
            --bs-table-color: #222;
            --bs-table-bg: #fff;
            background: white !important;
            color: #222 !important;
            box-shadow: none !important;
            border: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .print-sheet .table-responsive { display: contents !important; }
        .print-sheet table { width: 100% !important; min-width: 0 !important; }
        .print-sheet thead { display: table-header-group; }
        .print-sheet tr { break-inside: avoid; }

        .print-filters {
            border: 1px solid var(--q-border);
            border-radius: 4px;
            padding: 5pt 8pt;
        }
        .print-filter-values {
            display: flex;
            flex-wrap: wrap;
            gap: 2pt 12pt;
            font-size: 9pt;
        }
        .print-filter-values > div {
            max-width: 100%;
            overflow-wrap: anywhere;
            break-inside: avoid;
        }
        .print-filter-values dt, .print-filter-values dd { display: inline; }
        .print-filter-values dd { margin-inline-start: 0.3em; }
    }
</style>
<script>
    window.addEventListener('beforeprint', () => {
        const clock = new Intl.DateTimeFormat(document.documentElement.lang, {
            timeZone: @json(\App\Support\OperationalTime::zone()),
            dateStyle: 'short',
            timeStyle: 'short',
            hourCycle: 'h23'
        }).format(new Date());
        document.querySelectorAll('[data-report-clock]').forEach(time => time.textContent = clock);
    });
</script>
