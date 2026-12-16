@extends('layouts.monitoring')
@section('title', 'Data Instansi')
@section('breadcrumb', 'Data Instansi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">Master data</div><h1>Data Instansi</h1><p>Daftar instansi yang memiliki formasi dalam database monitoring.</p></div><span class="badge badge-info">{{ number_format($agencies->total(),0,',','.') }} Instansi</span></div>
<div class="panel">
    <form method="GET" action="{{ route('monitoring.agencies') }}" class="filters">
        <input class="field field-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode instansi...">
        <select class="field" name="category"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>{{ $category }}</option>@endforeach</select>
        <button class="btn" type="submit"><i class="bi bi-search"></i> Cari</button>
        <a class="btn btn-light" href="{{ route('monitoring.agencies') }}">Reset</a>
    </form>
    @if($agencies->count())
    <div class="table-wrap"><table><thead><tr><th>Nama Instansi</th><th>Kode Eksternal</th><th>Kategori</th><th>Jumlah Formasi</th><th>Total Kuota</th><th>Pelamar</th><th>Sudah Submit</th><th>Pelamar / Kuota</th><th>Submit / Kuota</th><th>Pelamar per Formasi</th><th>Data Pelamar</th><th>Sumber</th><th>Terakhir diperbarui</th></tr></thead><tbody>
    @foreach($agencies as $agency)
        <tr><td class="primary-cell">{{ $agency->name }}</td><td>{{ $agency->external_code ?: '—' }}</td><td>{{ $agency->category ?: 'Belum dikategorikan' }}</td><td>{{ number_format($agency->formations_count,0,',','.') }}</td><td class="primary-cell">{{ number_format($agency->quota_total,0,',','.') }}</td><td class="primary-cell">{{ $agency->applicants_count !== null ? number_format($agency->applicants_count,0,',','.') : '—' }}</td><td>{{ $agency->submitted_count !== null ? number_format($agency->submitted_count,0,',','.') : '—' }}</td><td class="primary-cell">{{ $agency->applicant_quota_percent !== null ? number_format($agency->applicant_quota_percent,2,',','.') . '%' : '—' }}</td><td>{{ $agency->submitted_quota_percent !== null ? number_format($agency->submitted_quota_percent,2,',','.') . '%' : '—' }}</td><td>{{ $agency->applicants_per_formation !== null ? number_format($agency->applicants_per_formation,2,',','.') : '—' }}</td><td>{{ $agency->applicant_captured_at ? \Carbon\Carbon::parse($agency->applicant_captured_at)->format('d/m/Y H:i') : 'Belum tersedia' }}</td><td>@if($agency->applicant_source_url)<a href="{{ $agency->applicant_source_url }}" target="_blank" rel="noopener noreferrer" class="text-link">{{ $agency->applicant_source_name ?: 'Publikasi BKN' }}</a>@else — @endif</td><td>{{ $agency->updated_at ? \Carbon\Carbon::parse($agency->updated_at)->format('d/m/Y H:i') : '—' }}</td></tr>
    @endforeach
    </tbody></table></div>
    <div class="pagination">{{ $agencies->links() }}</div>
    @else
    <div class="empty-state"><i class="bi bi-building"></i><strong>Data instansi tidak ditemukan</strong>Belum ada data yang cocok dengan pencarian Anda.</div>
    @endif
</div>
@endsection
