@extends('layouts.monitoring')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">Pusat informasi seleksi ASN</div><h1>Dashboard Monitoring CPNS</h1><p>Ringkasan data instansi, formasi, kuota, dan statistik pelamar secara terpusat.</p></div>
    <a href="{{ route('monitoring.sync-runs') }}" class="btn"><i class="bi bi-arrow-repeat"></i> Riwayat Sinkronisasi</a>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-top"><span class="stat-label">Total Instansi</span><span class="stat-icon ic-blue"><i class="bi bi-building"></i></span></div><div class="stat-value">{{ number_format($totalAgencies, 0, ',', '.') }}</div><div class="stat-foot">Instansi terdaftar di database</div></div>
    <div class="stat-card"><div class="stat-top"><span class="stat-label">Total Formasi</span><span class="stat-icon ic-purple"><i class="bi bi-briefcase"></i></span></div><div class="stat-value">{{ number_format($totalFormations, 0, ',', '.') }}</div><div class="stat-foot">Formasi yang telah diimpor</div></div>
    <div class="stat-card"><div class="stat-top"><span class="stat-label">Total Kuota</span><span class="stat-icon ic-orange"><i class="bi bi-people"></i></span></div><div class="stat-value">{{ number_format($totalQuota, 0, ',', '.') }}</div><div class="stat-foot">Akumulasi kebutuhan formasi</div></div>
    <div class="stat-card"><div class="stat-top"><span class="stat-label">Total Pelamar</span><span class="stat-icon ic-green"><i class="bi bi-person-check"></i></span></div><div class="stat-value">{{ number_format($totalApplicants, 0, ',', '.') }}</div><div class="stat-foot">Berdasarkan snapshot pelamar terakhir</div></div>
</div>

<div class="dashboard-grid">
    <div>
        <div class="panel">
            <div class="panel-header"><div><div class="panel-title">Ringkasan Statistik Pelamar</div><div class="panel-subtitle">Data snapshot terakhir yang tersedia pada setiap instansi</div></div><span class="badge badge-info">Snapshot</span></div>
            <div class="metric-row">
                <div class="metric-box"><span>Total pelamar</span><strong>{{ number_format($totalApplicants, 0, ',', '.') }}</strong><small>Jumlah pendaftar tercatat</small></div>
                <div class="metric-box"><span>Sudah submit</span><strong>{{ number_format($totalSubmitted, 0, ',', '.') }}</strong><small>Pelamar yang telah mengirim pendaftaran</small></div>
            </div>
            <div style="margin-top:17px;padding:12px 14px;background:#f8fafc;border-radius:8px;color:#7e8da1;font-size:10px;display:flex;align-items:center;gap:8px"><i class="bi bi-clock-history" style="font-size:14px"></i> Snapshot terakhir: <strong style="color:#40516a">{{ $latestSnapshotAt ? \Carbon\Carbon::parse($latestSnapshotAt)->format('d/m/Y H:i') : 'Belum tersedia' }}</strong></div>
        </div>
        <div class="panel">
            <div class="panel-header"><div><div class="panel-title">Formasi Terbaru</div><div class="panel-subtitle">Daftar formasi yang terakhir diperbarui</div></div><a href="{{ route('monitoring.formations') }}" class="text-link">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
            @if($recentFormations->count())
            <div class="table-wrap"><table><thead><tr><th>Jabatan</th><th>Instansi</th><th>Jenis</th><th>Kuota</th></tr></thead><tbody>
            @foreach($recentFormations as $formation)
                <tr><td class="primary-cell">{{ $formation->position_name }}</td><td>{{ $formation->agency_name }}</td><td><span class="badge badge-info">{{ $formation->formation_type }}</span></td><td class="primary-cell">{{ number_format($formation->quota, 0, ',', '.') }}</td></tr>
            @endforeach
            </tbody></table></div>
            @else
            <div class="empty-state"><i class="bi bi-inbox"></i><strong>Belum ada data formasi</strong>Jalankan proses import data SSCASN untuk mulai mengisi dashboard.</div>
            @endif
        </div>
    </div>
    <div>
        <div class="panel">
            <div class="panel-header"><div><div class="panel-title">Status Sinkronisasi</div><div class="panel-subtitle">Proses pengambilan data dari SSCASN</div></div><i class="bi bi-arrow-repeat" style="font-size:18px;color:#6c8fbd"></i></div>
            @if($latestSync)
                <div style="display:flex;align-items:center;justify-content:space-between;margin:6px 0 16px"><span style="font-size:11px;color:#7b899c">Status terakhir</span><span class="badge {{ $latestSync->status === 'success' ? 'badge-success' : ($latestSync->status === 'failed' ? 'badge-danger' : 'badge-warning') }}">{{ strtoupper($latestSync->status) }}</span></div>
                <div class="detail-item"><span>Event ID</span><strong>{{ $latestSync->event_id ?: '—' }}</strong></div>
                <div class="detail-item"><span>Data diterima</span><strong>{{ number_format($latestSync->records_received, 0, ',', '.') }} record</strong></div>
                <div class="detail-item"><span>Mulai proses</span><strong>{{ $latestSync->started_at ? \Carbon\Carbon::parse($latestSync->started_at)->format('d M Y, H:i') : '—' }}</strong></div>
                <div class="detail-item"><span>Selesai proses</span><strong>{{ $latestSync->finished_at ? \Carbon\Carbon::parse($latestSync->finished_at)->format('d M Y, H:i') : 'Belum selesai' }}</strong></div>
                @if($latestSync->error_message)<div style="margin-top:13px;padding:11px;background:#fff1f1;border-radius:8px;color:#b54149;font-size:10px;line-height:1.6">{{ \Illuminate\Support\Str::limit($latestSync->error_message, 180) }}</div>@endif
            @else
                <div class="empty-state"><i class="bi bi-cloud-arrow-down"></i><strong>Belum ada proses sinkronisasi</strong>Riwayat proses akan tampil setelah perintah sinkronisasi dijalankan.</div>
            @endif
            <a href="{{ route('monitoring.sync-runs') }}" class="btn btn-light" style="width:100%;justify-content:center;margin-top:17px">Lihat riwayat proses</a>
        </div>
        <div class="panel">
            <div class="panel-header"><div><div class="panel-title">Aktivitas Sinkronisasi</div><div class="panel-subtitle">5 proses terakhir</div></div></div>
            @forelse($recentSyncRuns as $run)
                <div style="display:flex;align-items:flex-start;gap:11px;padding:10px 0;border-bottom:1px solid #edf1f6">
                    <span class="stat-icon {{ $run->status === 'success' ? 'ic-green' : ($run->status === 'failed' ? 'ic-orange' : 'ic-blue') }}" style="width:30px;height:30px;font-size:13px"><i class="bi {{ $run->status === 'success' ? 'bi-check2' : ($run->status === 'failed' ? 'bi-exclamation' : 'bi-arrow-repeat') }}"></i></span>
                    <div style="flex:1"><div style="font-size:11px;font-weight:700;color:#33465f">{{ $run->event_id ?: 'Event SSCASN' }}</div><div style="font-size:10px;color:#8996a7;margin-top:4px">{{ \Carbon\Carbon::parse($run->started_at)->format('d M Y, H:i') }}</div></div>
                    <span class="badge {{ $run->status === 'success' ? 'badge-success' : ($run->status === 'failed' ? 'badge-danger' : 'badge-warning') }}">{{ $run->status }}</span>
                </div>
            @empty
                <div class="empty-state" style="padding:22px 10px"><strong>Belum ada aktivitas</strong></div>
            @endforelse
        </div>
    </div>
</div>
@endsection
