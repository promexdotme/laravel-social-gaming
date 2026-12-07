<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Liteback')</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        * { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
        .font-mono-jet { font-family: 'JetBrains Mono', monospace !important; }
        .text-xs { font-size: 0.75rem !important; }

        /* Sleek Modern Dark Theme for Liteback Backend */
        body.dark-mode {
            background-color: #090d16 !important;
            color: #ffffff !important;
        }
        .dark-mode .content-wrapper {
            background-color: #0b0f19 !important;
            color: #ffffff !important;
        }
        .dark-mode .content-header h1 {
            color: #ffffff !important;
            font-weight: 800 !important;
        }
        .dark-mode .main-header {
            background-color: #111827 !important;
            border-bottom: 1px solid #1f2937 !important;
        }
        .dark-mode .main-sidebar {
            background-color: #0d121d !important;
            border-right: 1px solid #1f2937 !important;
        }
        .dark-mode .card {
            background-color: #111827 !important;
            border: 1px solid #1f2937 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 24px rgba(0,0,0,0.35) !important;
            border-radius: 14px !important;
        }
        .dark-mode .card-header {
            background-color: #141d30 !important;
            border-bottom: 1px solid #1f2937 !important;
            color: #ffffff !important;
        }
        .dark-mode .card-title, .dark-mode .card-header h1, .dark-mode .card-header h2, 
        .dark-mode .card-header h3, .dark-mode .card-header h4, .dark-mode .card-header h5 {
            color: #ffffff !important;
            font-weight: 700 !important;
        }
        .dark-mode .card-footer {
            background-color: #141d30 !important;
            border-top: 1px solid #1f2937 !important;
            color: #ffffff !important;
        }
        .dark-mode .bg-light, .dark-mode .bg-white {
            background-color: #162238 !important;
            color: #ffffff !important;
            border-color: #1f2937 !important;
        }
        .dark-mode .form-control, .dark-mode .custom-select {
            background-color: #131c2e !important;
            border: 1px solid #283955 !important;
            color: #ffffff !important;
        }
        .dark-mode .form-control:focus, .dark-mode .custom-select:focus {
            background-color: #18233a !important;
            border-color: #3b82f6 !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25) !important;
        }
        .dark-mode .form-control::placeholder {
            color: #64748b !important;
        }
        .dark-mode .input-group-text {
            background-color: #1c273e !important;
            border: 1px solid #283955 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .table {
            color: #ffffff !important;
            border-color: #1f2937 !important;
        }
        .dark-mode .table th {
            background-color: #141d30 !important;
            color: #ffffff !important;
            border-color: #1f2937 !important;
        }
        .dark-mode .table td {
            border-color: #1f2937 !important;
            color: #e2e8f0 !important;
            background-color: transparent !important;
        }
        .dark-mode .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(255, 255, 255, 0.02) !important;
        }
        .dark-mode .table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.05) !important;
        }
        .dark-mode .modal-content {
            background-color: #111827 !important;
            border: 1px solid #1f2937 !important;
            color: #ffffff !important;
        }
        .dark-mode .modal-header, .dark-mode .modal-footer {
            border-color: #1f2937 !important;
        }
        .dark-mode .close {
            color: #ffffff !important;
            text-shadow: none !important;
        }
        .dark-mode .text-muted {
            color: #94a3b8 !important;
        }
        .dark-mode .text-secondary {
            color: #cbd5e1 !important;
        }
        .dark-mode .text-dark {
            color: #ffffff !important;
        }
        .dark-mode h1, .dark-mode h2, .dark-mode h3, .dark-mode h4, .dark-mode h5, .dark-mode h6 {
            color: #ffffff !important;
        }
        .dark-mode label {
            color: #e2e8f0 !important;
        }
        .dark-mode .border {
            border-color: #1f2937 !important;
        }
        .dark-mode .border-bottom {
            border-bottom-color: #1f2937 !important;
        }
        .dark-mode .border-top {
            border-top-color: #1f2937 !important;
        }
        .dark-mode .page-item .page-link {
            background-color: #131c2e !important;
            border-color: #283955 !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .page-item.active .page-link {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini dark-mode">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand navbar-dark px-3" style="background-color: #111827; border-bottom: 1px solid #1f2937;">
        <ul class="navbar-nav align-items-center">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('liteback.users.index') }}" class="nav-link font-weight-bold">Liteback</a>
            </li>
            <li class="nav-item d-none d-md-inline-block">
                <a href="{{ route('frontend.game.list') }}" target="_blank" class="nav-link text-muted font-weight-bold" title="Open Frontend Casino in new tab">
                    <i class="fas fa-gamepad mr-1 text-primary"></i> Player Frontend &nearr;
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto align-items-center">
            <li class="nav-item">
                <a href="{{ route('liteback.profile.password') }}" class="nav-link font-weight-bold text-secondary" title="Account and login security">
                    <i class="fas fa-user-shield mr-1"></i> Account
                </a>
            </li>
        </ul>
    </nav>

    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="{{ route('liteback.users.index') }}" class="brand-link">
            <span class="brand-text font-weight-light">Liteback</span>
        </a>
        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                    <li class="nav-item">
                        <a href="{{ route('liteback.help') }}" class="nav-link {{ Route::is('liteback.help') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-question-circle text-info"></i>
                            <p>Help Guide</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.users.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Users</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.games.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-gamepad"></i>
                            <p>Games</p>
                        </a>
                        <ul class="nav nav-treeview ml-3">
                            <li class="nav-item">
                                <a href="{{ route('liteback.games.index') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Active</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.games.inactive') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Inactive</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.cedar.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-tree"></i>
                            <p>CEDAR</p>
                        </a>
                        <ul class="nav nav-treeview ml-3">
                            <li class="nav-item">
                                <a href="{{ route('liteback.cedar.index', ['status' => 'active']) }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Active</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.cedar.inactive') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Inactive</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item has-treeview">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-trophy"></i>
                            <p>
                                Sportsbook
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview ml-3">
                            <li class="nav-item">
                                <a href="{{ route('liteback.sports.dashboard') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Dashboard</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.sports.categories') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Categories / Leagues</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.sports.games') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Events & Odds</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.sports.settlements') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Settlements</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.sports.settings') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Settings</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item has-treeview">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-credit-card"></i>
                            <p>
                                Payments
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview ml-3">
                            <li class="nav-item">
                                <a href="{{ route('liteback.payments.manual.index') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Manual Deposits</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.withdrawals.index') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Cashouts / Withdrawals</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('liteback.payments.settings') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Gateways Settings</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.lotto.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-dice text-warning"></i>
                            <p>Lotto Jackpot Zone</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.predictions.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-magic text-purple"></i>
                            <p>Prediction Markets</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.crypto.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-chart-line text-info"></i>
                            <p>Crypto Trading</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.stocks.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-chart-line text-info"></i>
                            <p>Stock Trading</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.affiliates.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-users text-success"></i>
                            <p>Affiliate & Referrals</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.vip.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-gem text-warning"></i>
                            <p>VIP Club & Rakeback</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.settings.index') }}" class="nav-link">
                            <i class="nav-icon fas fa-cogs text-info"></i>
                            <p>System & API Keys</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('liteback.store.index') }}" class="nav-link {{ Route::is('liteback.store*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-store text-primary"></i>
                            <p>
                                Games folder
                                </p>
                        </a>
                    </li>
                    @if((int) auth()->user()->role_id === 6)
                    <li class="nav-item"><a href="{{ route('liteback.maintenance.index') }}" class="nav-link {{ Route::is('liteback.maintenance.*') ? 'active' : '' }}"><i class="nav-icon fas fa-tools text-info"></i><p>Backup &amp; Update</p></a></li>
                    @endif
                </ul>
            </nav>
        </div>
    </aside>

    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>@yield('page_title', 'Dashboard')</h1>
                    </div>
                </div>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(isset($errors) && $errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
@yield('scripts')
</body>
</html>
