<style>
        .admin-dashboard {
            background-color: var(--t-bg-050507,#050507);
            color: var(--t-tx-d4d4d8,#d4d4d8);
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
            min-height: calc(100vh - 73px);
            padding: 1.5rem 1rem 4rem 1.0rem;
            overflow-x: hidden;
        }
        @media (min-width: 1024px) {
            .admin-dashboard {
                padding: 4rem 3rem 8rem 3rem;
            }
        }
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
        }
        .admin-hero {
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--t-bd-202027,#202027);
            padding-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-direction: column;
            flex-wrap: wrap;
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .admin-hero {
                flex-direction: row;
                align-items: flex-end;
                margin-bottom: 3rem;
                padding-bottom: 2rem;
            }
        }
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--t-tx-e50914,#e50914);
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        .admin-badge-dot {
            width: 6px;
            height: 6px;
            background-color: #e50914;
            border-radius: 50%;
            box-shadow: 0 0 8px #e50914;
        }
        .admin-title {
            font-size: clamp(2rem, 3.5vw, 2.75rem);
            font-weight: 800;
            color: var(--t-tx-ffffff,#ffffff);
            letter-spacing: -0.03em;
            margin: 0;
        }
        .admin-subtitle {
            color: var(--t-tx-8b8b94,#8b8b94);
            font-size: 1rem;
            margin-top: 0.5rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 2rem;
        }
        @media (min-width: 640px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 1rem;
            }
        }
        @media (min-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                margin-bottom: 3rem;
            }
        }
        .stat-card {
            background-color: var(--t-bg-09090d,#09090d);
            border: 1px solid var(--t-bd-202027,#202027);
            border-radius: 12px;
            padding: 1.25rem;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            border-color: #e50914;
            transform: translateY(-2px);
        }
        .stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--t-tx-8b8b94,#8b8b94);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        .stat-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--t-tx-ffffff,#ffffff);
        }

        /* Quick Upload Actions */
        .section-header {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--t-tx-ffffff,#ffffff);
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .quick-upload-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 2.5rem;
        }
        @media (min-width: 640px) {
            .quick-upload-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 1rem;
            }
        }
        @media (min-width: 1024px) {
            .quick-upload-grid {
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
                margin-bottom: 4rem;
            }
        }
        .quick-btn {
            background-color: var(--t-bg-09090d,#09090d);
            border: 1px solid var(--t-bd-202027,#202027);
            border-radius: 10px;
            padding: 1.25rem 1rem;
            color: var(--t-tx-ffffff,#ffffff);
            font-weight: 600;
            font-size: 0.9rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        .quick-btn:hover {
            background-color: var(--t-bg-13131a,#13131a);
            border-color: #e50914;
            color: var(--t-tx-e50914,#e50914);
            box-shadow: 0 4px 20px rgba(229, 9, 20, 0.15);
        }
        .quick-btn svg {
            width: 24px;
            height: 24px;
            color: var(--t-tx-e50914,#e50914);
        }

        /* Modal Forms */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: var(--t-bg-rgba-5-5-7-0p85,rgba(5, 5, 7, 0.85));
            backdrop-filter: blur(8px);
            z-index: 100;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            overflow-y: auto;
            box-sizing: border-box;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-box {
            background-color: var(--t-bg-09090d,#09090d);
            border: 1px solid var(--t-bd-25252d,#25252d);
            border-radius: 14px;
            width: 100%;
            max-width: 650px;
            max-height: calc(100vh - 2rem);
            overflow-y: auto;
            padding: 1.25rem;
            box-sizing: border-box;
            box-shadow: 0 25px 50px -12px var(--t-sh-rgba-0-0-0-0p7,rgba(0, 0, 0, 0.7));
        }
        @media (min-width: 640px) {
            .modal-box {
                padding: 2rem;
                max-height: 90vh;
            }
            .modal-overlay {
                padding: 1.5rem;
            }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--t-bd-202027,#202027);
            padding-bottom: 1rem;
        }
        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--t-tx-ffffff,#ffffff);
            margin: 0;
        }
        .modal-close {
            background: none;
            border: none;
            color: var(--t-tx-8b8b94,#8b8b94);
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.2s;
        }
        .modal-close:hover {
            color: var(--t-tx-ffffff,#ffffff);
        }

        /* Asset Filter & List */
        .filter-bar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .filter-btn {
            background-color: var(--t-bg-09090d,#09090d);
            border: 1px solid var(--t-bd-202027,#202027);
            border-radius: 6px;
            padding: 0.5rem 1rem;
            color: var(--t-tx-8b8b94,#8b8b94);
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        .filter-btn:hover, .filter-btn.active {
            background-color: #e50914;
            border-color: #e50914;
            color: #ffffff;
        }

        .assets-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        @media (min-width: 640px) {
            .assets-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 1.5rem;
            }
        }
        .asset-card {
            background-color: var(--t-bg-09090d,#09090d);
            border: 1px solid var(--t-bd-202027,#202027);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .asset-card:hover {
            border-color: var(--t-bd-353542,#353542);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px var(--t-sh-rgba-0-0-0-0p5,rgba(0,0,0,0.5));
        }
        .asset-thumb {
            width: 100%;
            height: 160px;
            object-fit: cover;
            background-color: var(--t-bg-13131a,#13131a);
            border-bottom: 1px solid var(--t-bd-202027,#202027);
        }
        .asset-body {
            padding: 1.25rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .asset-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .asset-badge {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            background-color: var(--t-bg-1c1c24,#1c1c24);
            color: var(--t-tx-e50914,#e50914);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-weight: 700;
        }
        .asset-date {
            font-size: 0.75rem;
            color: var(--t-tx-8b8b94,#8b8b94);
        }
        .asset-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--t-tx-ffffff,#ffffff);
            margin: 0 0 1rem 0;
        }
        .asset-actions {
            display: flex;
            gap: 0.5rem;
            border-top: 1px solid var(--t-bd-202027,#202027);
            padding-top: 1rem;
            margin-top: auto;
        }
        .btn-action {
            flex: 1;
            background-color: var(--t-bg-13131a,#13131a);
            border: 1px solid var(--t-bd-25252d,#25252d);
            border-radius: 6px;
            padding: 0.5rem;
            color: var(--t-tx-d4d4d8,#d4d4d8);
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-action:hover {
            background-color: var(--t-bg-202027,#202027);
            color: var(--t-tx-ffffff,#ffffff);
            border-color: var(--t-bd-3f3f46,#3f3f46);
        }
        .btn-delete {
            background-color: rgba(229, 9, 20, 0.1);
            border-color: rgba(229, 9, 20, 0.3);
            color: var(--t-tx-ff5252,#ff5252);
        }
        .btn-delete:hover {
            background-color: #e50914;
            color: #ffffff;
            border-color: #e50914;
        }
    </style>