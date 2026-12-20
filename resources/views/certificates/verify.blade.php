@extends('layouts.landing')

@section('content')
<style>
    .verify-wrap{min-height:65vh;background:#f4f6f8;padding:65px 16px}
    .verify-card{max-width:680px;margin:0 auto;background:#fff;border-radius:16px;padding:36px;box-shadow:0 12px 35px rgba(11,44,77,.09);text-align:center}
    .verify-icon{width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;font-size:28px}
    .verify-valid{background:#dcfce7;color:#15803d}.verify-invalid{background:#fee2e2;color:#b91c1c}
    .verify-title{font-size:26px;font-weight:800;color:#0B2C4D;margin-bottom:10px}
    .verify-data{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:18px;text-align:left;margin-top:22px}
    .verify-data p{margin:7px 0;color:#475569}.verify-data strong{color:#0B2C4D}
</style>

<div class="verify-wrap">
    <div class="verify-card">
        @if($certificate)
            <div class="verify-icon verify-valid"><i class="fas fa-check"></i></div>
            <h1 class="verify-title">Certificado válido</h1>
            <p>El código consultado corresponde a un certificado registrado en ESIPEC.</p>
            <div class="verify-data">
                <p><strong>Estudiante:</strong> {{ $certificate->user->name }} {{ $certificate->user->lastname }}</p>
                <p><strong>Programa:</strong> {{ $certificate->course->title }}</p>
                <p><strong>Fecha de emisión:</strong> {{ $certificate->issued_at->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</p>
                <p><strong>Código:</strong> {{ $certificate->code }}</p>
            </div>
        @else
            <div class="verify-icon verify-invalid"><i class="fas fa-times"></i></div>
            <h1 class="verify-title">Certificado no encontrado</h1>
            <p>No existe un certificado registrado con el código <strong>{{ $code }}</strong>.</p>
        @endif

        <a href="{{ url('/') }}#verificar" class="btn btn-primary mt-4">Consultar otro certificado</a>
    </div>
</div>
@endsection