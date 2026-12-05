<style>
    [x-cloak] {
        display: none !important;
    }

    /* Dental SVG tooth states */
    .tooth-highlighted {
        fill: #10b981 !important;
        stroke: #047857 !important;
        stroke-width: 3px !important;
        filter: drop-shadow(0 0 8px rgba(16, 185, 129, 0.55));
    }

    .dark .tooth-highlighted {
        fill: #34d399 !important;
        stroke: #10b981 !important;
    }

    .tooth-path {
        cursor: pointer;
        transition: fill .14s ease, stroke .14s ease, filter .14s ease;
        stroke-width: 1.5px;
        vector-effect: non-scaling-stroke;
    }

    .tooth-selected {
        fill: #ffffff !important;
        stroke: #4f46e5 !important;
        stroke-width: 2.5px !important;
        filter: drop-shadow(0 2px 6px rgba(79, 70, 229, 0.4));
    }

    .dark .tooth-selected {
        fill: #334155 !important;
        stroke: #818cf8 !important;
    }

    .tooth-in-plan {
        fill: #d1fae5;
        stroke: #10b981;
    }

    .dark .tooth-in-plan {
        fill: #064e3b;
        stroke: #34d399;
    }

    .tooth-unselected {
        fill: #ffffff !important;
        stroke: #cbd5e1;
    }

    .dark .tooth-unselected {
        fill: #334155 !important;
        stroke: #475569;
    }

    .tooth-unselected:hover {
        fill: #f8fafc !important;
        stroke: #6366f1;
    }

    .dark .tooth-unselected:hover {
        fill: #1e293b !important;
        stroke: #818cf8;
    }

    /* Workflow modal teeth */
    .tooth-selected-wf {
        fill: #6366f1 !important;
        stroke: #4f46e5 !important;
        stroke-width: 2px !important;
        opacity: 0.92;
    }

    .tooth-active-wf {
        fill: #10b981 !important;
        stroke: #059669 !important;
        stroke-width: 1.5px !important;
        opacity: 0.78;
    }

    .tooth-bound-wf {
        fill: #3b82f6 !important;
        stroke: #2563eb !important;
        stroke-width: 1.5px !important;
        opacity: 0.72;
    }

    /* Service picker cards */
    .svc-card {
        flex-shrink: 0;
        width: 164px;
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 12px;
        cursor: pointer;
        background: #f8fafc;
        transition: border-color .15s ease, box-shadow .15s ease, transform .12s ease, background-color .15s ease;
        position: relative;
        user-select: none;
        -webkit-user-select: none;
        -webkit-user-drag: none;
    }

    @media (min-width: 640px) {
        .svc-card {
            width: 184px;
            padding: 14px 14px 12px;
        }
    }

    .dark .svc-card {
        background: #1e293b;
        border-color: #334155;
    }

    .svc-card:hover {
        border-color: #a5b4fc;
        background: #fff;
        box-shadow: 0 4px 18px rgba(99, 102, 241, .12);
        transform: translateY(-2px);
    }

    .dark .svc-card:hover {
        background: #273548;
        border-color: #475569;
    }

    .svc-card.svc-active {
        border-color: #6366f1;
        box-shadow: 0 4px 20px rgba(99, 102, 241, .2);
        background: linear-gradient(145deg, #eef2ff, #f5f3ff);
    }

    .dark .svc-card.svc-active {
        background: linear-gradient(145deg, rgba(99, 102, 241, .2), rgba(139, 92, 246, .1));
        border-color: #818cf8;
    }

    .svc-badge {
        position: absolute;
        top: -8px;
        left: -8px;
        min-width: 22px;
        height: 22px;
        border-radius: 11px;
        background: #6366f1;
        color: #fff;
        font-size: 11px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 5px;
        border: 2px solid #fff;
    }

    .dark .svc-badge {
        border-color: #1e293b;
    }

    @keyframes slideUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .anim-slide-up { animation: slideUp .2s ease forwards; }
    .anim-fade-up { animation: fadeUp .16s ease forwards; }

    /* Mobile always shows item actions; desktop reveals on hover */
    .plan-row-actions {
        opacity: 1;
        transition: opacity .18s ease;
    }
    @media (min-width: 1024px) {
        .plan-row-actions {
            opacity: 0;
        }
        .plan-row:hover .plan-row-actions {
            opacity: 1;
        }
    }

    .sc-thin::-webkit-scrollbar { width: 4px; height: 4px; }
    .sc-thin::-webkit-scrollbar-track { background: transparent; }
    .sc-thin::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }
    .dark .sc-thin::-webkit-scrollbar-thumb { background: #475569; }

    .assign-panel {
        border: 1.5px solid #6366f1;
        border-radius: 16px;
        overflow: hidden;
        background: #fff;
    }

    .dark .assign-panel {
        background: #1e293b;
        border-color: #4f46e5;
    }

    .assign-panel-head {
        background: rgba(99, 102, 241, 0.06);
        border-bottom: 1px solid rgba(99, 102, 241, 0.14);
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .dark .assign-panel-head {
        background: rgba(99, 102, 241, 0.12);
        border-bottom-color: rgba(99, 102, 241, 0.25);
    }

    .step-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        padding: 8px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .dark .step-label {
        background: rgba(15, 23, 42, 0.35);
        border-bottom-color: #1e293b;
        color: #94a3b8;
    }

    .group-preview-bar {
        padding: 10px 16px;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
    }

    .dark .group-preview-bar {
        background: rgba(15, 23, 42, 0.35);
        border-top-color: #1e293b;
    }

    .group-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        color: #6366f1;
        background: rgba(99, 102, 241, 0.08);
        border: 1px solid rgba(99, 102, 241, 0.16);
    }

    .dark .group-chip {
        color: #818cf8;
        background: rgba(99, 102, 241, 0.14);
        border-color: rgba(99, 102, 241, 0.22);
    }

    .assign-footer {
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        flex-wrap: wrap;
    }

    .dark .assign-footer {
        background: rgba(15, 23, 42, 0.45);
        border-top-color: #1e293b;
    }

    .inst-badge {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        background: rgba(99, 102, 241, 0.1);
        color: #4f46e5;
        border: 1px solid rgba(99, 102, 241, 0.2);
    }

    .dark .inst-badge {
        background: rgba(99, 102, 241, 0.2);
        color: #818cf8;
    }

    /* Timeline (strictly flat static dots - no glow or animation) */
    .timeline-container {
        position: relative;
    }
    .timeline-line {
        position: absolute;
        right: 17px;
        top: 1rem;
        bottom: 1rem;
        width: 2px;
        background: linear-gradient(to bottom, #6366f1 0%, #c7d2fe 60%, #e2e8f0 100%);
    }
    .dark .timeline-line {
        background: linear-gradient(to bottom, #6366f1 0%, #312e81 60%, #334155 100%);
    }
    .timeline-node-card {
        transition: transform .2s ease;
    }
    @media (min-width: 640px) {
        .timeline-node-card:hover {
            transform: translateX(-3px);
        }
    }

    /* Receipt rows */
    .receipt-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.7rem 0.9rem;
        border-radius: 0.75rem;
    }
    .receipt-row:nth-child(odd) {
        background-color: rgba(248, 250, 252, 0.85);
    }
    .dark .receipt-row:nth-child(odd) {
        background-color: rgba(30, 41, 59, 0.45);
    }
    .payable-spotlight {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.08), rgba(20, 184, 166, 0.04));
        border: 1px solid rgba(16, 185, 129, 0.22);
    }
    .dark .payable-spotlight {
        background: linear-gradient(135deg, rgba(6, 78, 59, 0.25), rgba(13, 148, 136, 0.1));
        border: 1px solid rgba(16, 185, 129, 0.25);
    }
</style>
