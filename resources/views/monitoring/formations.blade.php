@extends('layouts.monitoring')
@section('title', 'Data Formasi')
@section('breadcrumb', 'Data Formasi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">Informasi kebutuhan ASN</div><h1>Data Formasi CPNS</h1><p>Telusuri jabatan, instansi, jenis pengadaan, dan kuota formasi.</p></div><span class="badge badge-info">{{ number_format($formations->total(),0,',','.') }} Formasi</span></div>
<div class="panel">
    <form method="GET" action="{{ route('monitoring.formations') }}" class="filters">
        <input class="field field-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari jabatan, instansi, atau ID...">
        <select class="field" name="type"><option value="">Semua jenis</option>@foreach($types as $type)<option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>{{ $type }}</option>@endforeach</select>
        <select class="field" name="agency"><option value="">Semua instansi</option>@foreach($agencies as $id => $name)<option value="{{ $id }}" {{ request('agency') == $id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($name, 45) }}</option>@endforeach</select>
        <button class="btn" type="submit"><i class="bi bi-search"></i> Filter</button>
        <a class="btn btn-light" href="{{ route('monitoring.formations') }}">Reset</a>
    </form>
    @if($formations->count())
    <div class="table-wrap"><table><thead><tr><th>Jabatan / Formasi</th><th>Instansi</th><th>Jenis</th><th>Kuota</th><th>Status</th><th></th></tr></thead><tbody>
    @foreach($formations as $formation)
        <tr><td class="primary-cell">{{ $formation->position_name }}<span class="secondary-cell">ID: {{ $formation->external_id }}</span></td><td>{{ $formation->agency_name }}</td><td><span class="badge badge-info">{{ $formation->formation_type }}</span></td><td class="primary-cell">{{ number_format($formation->quota,0,',','.') }}</td><td>{{ $formation->status ?: '—' }}</td><td><a class="text-link" href="{{ route('monitoring.formations.show',$formation->id) }}">Detail <i class="bi bi-arrow-up-right"></i></a></td></tr>
    @endforeach
    </tbody></table></div>
    <div class="pagination">{{ $formations->links() }}</div>
    @else
    <div class="empty-state"><i class="bi bi-briefcase"></i><strong>Data formasi belum tersedia</strong>Data formasi akan muncul setelah proses import SSCASN berhasil dijalankan.</div>
    @endif
</div>
@endsection
