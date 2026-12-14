@extends('layouts.monitoring')
@section('title', 'Riwayat Sinkronisasi')
@section('breadcrumb', 'Sinkronisasi Data')
@section('content')
<div class="page-heading"><div><div class="eyebrow">Integrasi data SSCASN</div><h1>Riwayat Sinkronisasi</h1><p>Pantau proses pengambilan data, jumlah record, dan status setiap proses.</p></div><span class="badge badge-info">{{ number_format($syncRuns->total(),0,',','.') }} Proses</span></div>
<div class="panel">
    @if($syncRuns->count())
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Event ID</th><th>Status</th><th>Record diterima</th><th>Mulai</th><th>Selesai</th><th>Payload</th></tr></thead><tbody>
    @foreach($syncRuns as $run)
        <tr><td class="primary-cell">#{{ $run->id }}</td><td>{{ $run->event_id ?: '—' }}</td><td><span class="badge {{ $run->status === 'success' ? 'badge-success' : ($run->status === 'failed' ? 'badge-danger' : 'badge-warning') }}">{{ strtoupper($run->status) }}</span></td><td>{{ number_format($run->records_received,0,',','.') }}</td><td>{{ $run->started_at ? \Carbon\Carbon::parse($run->started_at)->format('d/m/Y H:i:s') : '—' }}</td><td>{{ $run->finished_at ? \Carbon\Carbon::parse($run->finished_at)->format('d/m/Y H:i:s') : '—' }}</td><td>{{ $run->payload_path ? 'Tersimpan' : '—' }}</td></tr>
        @if($run->error_message)<tr><td colspan="7" style="background:#fff9f9;color:#b94a52;white-space:normal;line-height:1.6"><strong>Pesan error:</strong> {{ \Illuminate\Support\Str::limit($run->error_message,350) }}</td></tr>@endif
    @endforeach
    </tbody></table></div>
    <div class="pagination">{{ $syncRuns->links() }}</div>
    @else
    <div class="empty-state"><i class="bi bi-arrow-repeat"></i><strong>Belum ada riwayat sinkronisasi</strong>Jalankan perintah <code>php artisan sscasn:sync</code> untuk mengambil data dari SSCASN.</div>
    @endif
</div>
@endsection
