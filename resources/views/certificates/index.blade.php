@extends('layouts.app')

@section('content')
<style>
    .cert-list-wrap{padding:32px 20px;background:#f4f6f8;min-height:calc(100vh - 64px)}
    .cert-list-inner{max-width:1000px;margin:0 auto}
    .cert-list-title{color:#0B2C4D;font-size:26px;font-weight:800;margin-bottom:6px}
    .cert-list-sub{color:#64748b;margin-bottom:24px}
    .cert-item{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:16px;box-shadow:0 4px 15px rgba(11,44,77,.05)}
    .cert-item h3{font-size:17px;color:#0B2C4D;font-weight:800;margin:0 0 6px}
    .cert-item p{font-size:13px;color:#64748b;margin:0}
    @media(max-width:600px){.cert-item{align-items:flex-start;flex-direction:column}}
</style>
<div class="cert-list-wrap">
    <div class="cert-list-inner">
        <h1 class="cert-list-title">Mis certificados</h1>
        <p class="cert-list-sub">Tus certificados digitales emitidos y verificables.</p>

        @forelse($certificates as $certificate)
            <article class="cert-item">
                <div>
                    <h3>{{ $certificate->course->title }}</h3>
                    <p>Emitido: {{ $certificate->issued_at->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</p>
                    <p>Código: {{ $certificate->code }}</p>
                </div>
                <a href="{{ route('alumno.certificates.show', $certificate->id) }}" class="btn btn-primary">Ver certificado</a>
            </article>
        @empty
            <div class="alert alert-info">Aún no tienes certificados. Completa un curso que incluya certificación para obtener el tuyo.</div>
        @endforelse
    </div>
</div>
@endsection