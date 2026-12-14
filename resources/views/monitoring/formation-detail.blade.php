@extends('layouts.monitoring')
@section('title', 'Detail Formasi')
@section('breadcrumb', 'Detail Formasi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">Informasi formasi</div><h1>Detail Formasi</h1><p>{{ $formation->position_name }}</p></div><a href="{{ route('monitoring.formations') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a></div>
<div class="detail-grid">
    <div class="panel"><div class="panel-header"><div class="panel-title">Informasi Jabatan</div><span class="badge badge-info">{{ $formation->formation_type }}</span></div>
        <div class="detail-item"><span>Nama jabatan</span><strong>{{ $formation->position_name }}</strong></div>
        <div class="detail-item"><span>Instansi</span><strong>{{ $formation->agency_name }}</strong></div>
        <div class="detail-item"><span>Kategori instansi</span><strong>{{ $formation->agency_category ?: 'Belum dikategorikan' }}</strong></div>
        <div class="detail-item"><span>ID eksternal SSCASN</span><strong>{{ $formation->external_id }}</strong></div>
        <div class="detail-item"><span>Kuota</span><strong>{{ number_format($formation->quota,0,',','.') }}</strong></div>
        <div class="detail-item"><span>Status</span><strong>{{ $formation->status ?: 'Belum tersedia' }}</strong></div>
        <div class="detail-item"><span>Terakhir diperbarui</span><strong>{{ $formation->updated_at ? \Carbon\Carbon::parse($formation->updated_at)->format('d M Y H:i') : '—' }}</strong></div>
    </div>
    <div>
        <div class="panel"><div class="panel-header"><div class="panel-title">Persyaratan Pendidikan</div><span class="badge">{{ $educations->count() }} Data</span></div>
            @forelse($educations as $education)
                <div class="detail-item"><span>{{ $education->education_level ?: 'Jenjang tidak terpetakan' }}</span><strong>{{ $education->study_program }}</strong></div>
            @empty
                <div class="empty-state" style="padding:25px 10px"><strong>Data pendidikan belum tersedia</strong></div>
            @endforelse
        </div>
        <div class="panel"><div class="panel-header"><div class="panel-title">Lokasi Penempatan</div><span class="badge">{{ $locations->count() }} Data</span></div>
            @forelse($locations as $location)
                <div class="detail-item"><span>{{ $location->province ?: 'Lokasi dari sumber SSCASN' }}</span><strong>{{ $location->work_unit ?: trim(($location->regency ?: '').' '.($location->province ?: '')) }}</strong></div>
            @empty
                <div class="empty-state" style="padding:25px 10px"><strong>Data lokasi belum tersedia</strong></div>
            @endforelse
        </div>
    </div>
</div>
@endsection
