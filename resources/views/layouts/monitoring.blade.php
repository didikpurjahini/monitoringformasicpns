<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Monitoring Formasi CPNS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root{--navy:#142b4a;--navy2:#1d3b61;--blue:#2563eb;--blue-soft:#eaf1ff;--ink:#17243a;--muted:#718096;--line:#e8edf4;--bg:#f4f7fb;--white:#fff;--green:#15966b;--amber:#d88b18;--red:#d34c54}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:Inter,system-ui,sans-serif;font-size:14px}a{text-decoration:none;color:inherit}
        .app-shell{min-height:100vh}.sidebar{width:258px;background:linear-gradient(180deg,var(--navy),#10233d);color:#dce7f6;position:fixed;inset:0 auto 0 0;padding:25px 17px;display:flex;flex-direction:column;z-index:20}
        .brand{display:flex;align-items:center;gap:12px;padding:2px 9px 29px}.brand-mark{width:42px;height:42px;border-radius:13px;background:#fff;color:var(--navy);display:grid;place-items:center;font-size:21px}.brand strong{display:block;font-size:13px;letter-spacing:.2px;color:#fff}.brand small{display:block;color:#9fb3ce;font-size:10px;margin-top:4px;letter-spacing:1.1px;text-transform:uppercase}
        .nav-label{font-size:10px;color:#8198b5;font-weight:700;letter-spacing:1.2px;padding:14px 12px 9px;text-transform:uppercase}.nav-link{display:flex;align-items:center;gap:12px;padding:11px 13px;border-radius:9px;color:#c1d0e3;margin:2px 0;font-size:12px;font-weight:500;transition:.2s}.nav-link i{font-size:16px;width:19px;text-align:center}.nav-link:hover{background:#ffffff12;color:#fff}.nav-link.active{background:#2f5b91;color:#fff;box-shadow:inset 3px 0 #8bb7ff}.sidebar-bottom{margin-top:auto;border-top:1px solid #ffffff18;padding:18px 10px 0;color:#9eb2cb;font-size:11px;line-height:1.7}
        .main{margin-left:258px;min-height:100vh}.topbar{height:76px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 34px;position:sticky;top:0;z-index:10}.breadcrumb{color:var(--muted);font-size:12px}.breadcrumb strong{color:var(--ink);font-weight:600}.top-right{display:flex;align-items:center;gap:17px}.top-date{font-size:11px;color:var(--muted)}.avatar{height:35px;width:35px;border-radius:50%;display:grid;place-items:center;background:#e8effb;color:#315b92;font-weight:700}
        .content{padding:30px 34px 45px;max-width:1600px;margin:0 auto}.page-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:25px}.eyebrow{font-size:10px;letter-spacing:1.2px;text-transform:uppercase;color:var(--blue);font-weight:800;margin-bottom:8px}.page-heading h1{font-size:24px;line-height:1.25;margin:0;color:#15243b;letter-spacing:-.7px}.page-heading p{margin:8px 0 0;color:var(--muted);font-size:12px}.btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:8px;padding:10px 14px;font-size:12px;font-weight:600;background:var(--blue);color:#fff;cursor:pointer}.btn:hover{background:#1e4fc0}.btn-light{background:#fff;color:#40516a;border:1px solid var(--line)}.btn-light:hover{background:#f7f9fc}
        .stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:20px}.stat-card,.panel{background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 3px 12px #18365a05}.stat-card{padding:19px 20px;position:relative;overflow:hidden}.stat-top{display:flex;justify-content:space-between;align-items:center}.stat-label{font-size:11px;color:var(--muted);font-weight:600}.stat-icon{height:37px;width:37px;border-radius:10px;display:grid;place-items:center;font-size:17px}.ic-blue{background:#eaf1ff;color:#3468c8}.ic-green{background:#e7f7f0;color:#15966b}.ic-orange{background:#fff4e3;color:#d88b18}.ic-purple{background:#f2edff;color:#7655c7}.stat-value{font-size:26px;font-weight:800;letter-spacing:-.8px;margin:13px 0 5px;color:#172942}.stat-foot{font-size:10px;color:#8b98a9}.panel{padding:20px;margin-bottom:18px}.panel-header{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:17px}.panel-title{font-size:13px;font-weight:700;color:#1c2c43}.panel-subtitle{font-size:10px;color:var(--muted);margin-top:5px}.text-link{font-size:11px;color:var(--blue);font-weight:700}.dashboard-grid{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(290px,.8fr);gap:18px}.metric-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}.metric-box{background:#f7f9fc;border:1px solid #edf1f6;border-radius:9px;padding:15px}.metric-box span{font-size:10px;color:var(--muted)}.metric-box strong{display:block;font-size:20px;margin-top:7px}.metric-box small{font-size:10px;color:#8b98a9}
        .table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;white-space:nowrap}th{text-align:left;font-size:10px;letter-spacing:.5px;text-transform:uppercase;color:#8a97a8;background:#f8fafc;padding:12px 13px;font-weight:700;border-bottom:1px solid var(--line)}td{padding:13px;border-bottom:1px solid #edf1f6;font-size:11px;color:#43536a}tbody tr:last-child td{border-bottom:0}tbody tr:hover{background:#fbfcfe}.primary-cell{font-weight:700;color:#263850}.secondary-cell{display:block;font-size:10px;color:#94a0af;margin-top:4px}.badge{display:inline-flex;padding:5px 8px;border-radius:20px;font-size:9px;font-weight:700;background:#eef2f7;color:#65758b}.badge-success{background:#e6f7ef;color:#14845d}.badge-warning{background:#fff4df;color:#b77813}.badge-danger{background:#ffebed;color:#c43f49}.badge-info{background:#eaf1ff;color:#3264c1}
        .filters{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-bottom:17px}.field{height:37px;border:1px solid #dfe6ef;background:#fff;border-radius:8px;padding:0 11px;font:inherit;font-size:11px;color:#40516a;min-width:150px}.field-search{min-width:250px}.pagination{padding-top:17px}.pagination nav{display:flex;justify-content:space-between;align-items:center;font-size:11px;color:var(--muted)}.pagination nav div:last-child span,.pagination nav div:last-child a{display:inline-block;padding:7px 10px;border:1px solid var(--line);margin-left:3px;border-radius:6px}.pagination svg{width:14px;vertical-align:middle}.empty-state{text-align:center;padding:42px 20px;color:#8492a5}.empty-state i{font-size:27px;display:block;margin-bottom:10px;color:#a9b6c7}.empty-state strong{display:block;color:#53647a;font-size:12px;margin-bottom:5px}.detail-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:18px}.detail-item{padding:13px 0;border-bottom:1px solid var(--line)}.detail-item:last-child{border:0}.detail-item span{display:block;color:var(--muted);font-size:10px;margin-bottom:5px}.detail-item strong{font-size:12px;color:#273950}
        .mobile-toggle{display:none;border:0;background:transparent;font-size:21px;color:var(--navy)}.mobile-overlay{display:none}
        @media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-grid{grid-template-columns:1fr}}@media(max-width:760px){.sidebar{transform:translateX(-100%);transition:.25s}.sidebar.open{transform:translateX(0)}.mobile-overlay.show{display:block;position:fixed;inset:0;background:#07182c80;z-index:15}.main{margin-left:0}.topbar{height:64px;padding:0 17px}.mobile-toggle{display:block}.content{padding:22px 16px 35px}.page-heading h1{font-size:21px}.top-date{display:none}.stats-grid{gap:10px}.stat-card{padding:15px}.stat-value{font-size:22px}.detail-grid{grid-template-columns:1fr}.page-heading{align-items:center}.page-heading .btn{white-space:nowrap}}@media(max-width:420px){.stats-grid{grid-template-columns:1fr 1fr}.stat-label{font-size:10px}.stat-value{font-size:20px}.stat-icon{width:31px;height:31px}.metric-row{grid-template-columns:1fr 1fr}.field-search{min-width:100%}}
    </style>
    @stack('styles')
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('monitoring.dashboard') }}" class="brand">
            <span class="brand-mark"><i class="bi bi-bank"></i></span>
            <span><strong>MONITORING CPNS</strong><small>Government Data Center</small></span>
        </a>
        <div class="nav-label">Menu Utama</div>
        <a href="{{ route('monitoring.dashboard') }}" class="nav-link {{ request()->routeIs('monitoring.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="{{ route('monitoring.agencies') }}" class="nav-link {{ request()->routeIs('monitoring.agencies') ? 'active' : '' }}"><i class="bi bi-building"></i> Data Instansi</a>
        <a href="{{ route('monitoring.formations') }}" class="nav-link {{ request()->routeIs('monitoring.formations*') ? 'active' : '' }}"><i class="bi bi-briefcase"></i> Data Formasi</a>
        <div class="nav-label">Monitoring Sistem</div>
        <a href="{{ route('monitoring.sync-runs') }}" class="nav-link {{ request()->routeIs('monitoring.sync-runs') ? 'active' : '' }}"><i class="bi bi-arrow-repeat"></i> Sinkronisasi Data</a>
        <div class="sidebar-bottom"><i class="bi bi-shield-check"></i> Sistem Monitoring Formasi CPNS<br>Data terintegrasi dari SSCASN BKN</div>
    </aside>
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    <main class="main">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:13px"><button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Buka menu"><i class="bi bi-list"></i></button><div class="breadcrumb">Monitoring CPNS <span style="padding:0 7px;color:#b7c1ce">/</span> <strong>@yield('breadcrumb','Dashboard')</strong></div></div>
            <div class="top-right"><span class="top-date"><i class="bi bi-calendar3"></i> {{ now()->translatedFormat('l, d F Y') }}</span><span class="avatar">AD</span></div>
        </header>
        <section class="content">@yield('content')</section>
    </main>
</div>
<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('mobileOverlay').classList.toggle('show');}
</script>
@stack('scripts')
</body>
</html>
