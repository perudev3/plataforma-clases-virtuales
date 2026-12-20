@extends('layouts.app')

@section('content')
<style>
    .certificate-page{padding:34px 18px;background:#f4f6f8;min-height:calc(100vh - 64px)}
    .certificate-actions{max-width:920px;margin:0 auto 18px;display:flex;justify-content:flex-end;gap:10px}
    .certificate-sheet{max-width:920px;margin:0 auto;background:#fff;border:12px solid #0B2C4D;outline:2px solid #C9A24D;outline-offset:-22px;padding:64px 54px;text-align:center;box-shadow:0 12px 35px rgba(11,44,77,.12);position:relative}
    .certificate-kicker{color:#C9A24D;font-size:12px;letter-spacing:4px;font-weight:800;text-transform:uppercase}
    .certificate-title{font-family:Georgia,serif;color:#0B2C4D;font-size:42px;font-weight:700;margin:18px 0}
    .certificate-sub{color:#64748b;font-size:15px}
    .certificate-name{font-family:Georgia,serif;font-size:32px;color:#0B2C4D;border-bottom:1px solid #C9A24D;display:inline-block;padding:8px 28px;margin:20px 0}
    .certificate-course{font-size:22px;font-weight:800;color:#0B2C4D;margin:12px 0}
    .certificate-meta{color:#64748b;font-size:13px;margin-top:26px}
    .certificate-code{font-size:12px;color:#0B2C4D;font-weight:800;letter-spacing:1.2px;margin-top:14px}
    .certificate-footer{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-top:40px}
    .certificate-sign{border-top:1px solid #94a3b8;padding:8px 18px 0;color:#64748b;font-size:12px;min-width:190px}
    #certificateQr{background:#fff;padding:8px;display:inline-block}
    @media(max-width:650px){.certificate-sheet{padding:48px 22px;border-width:7px;outline-offset:-15px}.certificate-title{font-size:30px}.certificate-name{font-size:24px;padding:8px 10px}.certificate-course{font-size:18px}.certificate-footer{flex-direction:column;align-items:center}.certificate-sign{min-width:210px}}
    @media print{body *{visibility:hidden}.certificate-sheet,.certificate-sheet *{visibility:visible}.certificate-sheet{position:absolute;left:0;top:0;width:100%;max-width:none;box-shadow:none;margin:0;min-height:95vh;page-break-inside:avoid}.certificate-actions{display:none}.certificate-page{padding:0;background:#fff}}
</style>

<div class="certificate-page">
    <div class="certificate-actions">
        <a href="{{ route('certificates.verify', $certificate->code) }}" class="btn btn-outline-primary">Verificar autenticidad</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <article class="certificate-sheet">
        <div class="certificate-kicker">ESIPEC · Campus Virtual</div>
        <h1 class="certificate-title">Certificado de culminación</h1>
        <p class="certificate-sub">Se certifica que</p>
        <div class="certificate-name">{{ $certificate->user->name }} {{ $certificate->user->lastname }}</div>
        <p class="certificate-sub">ha completado satisfactoriamente el programa académico</p>
        <div class="certificate-course">{{ $certificate->course->title }}</div>
        @if($certificate->course->hours)
            <p class="certificate-sub">{{ $certificate->course->hours }} horas académicas</p>
        @endif
        <p class="certificate-meta">Emitido el {{ $certificate->issued_at->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</p>
        <div class="certificate-code">CÓDIGO: {{ $certificate->code }}</div>

        <div class="certificate-footer">
            <div class="certificate-sign">Dirección Académica · ESIPEC</div>
            @if($certificate->course->has_qr)
                <div>
                    <div id="certificateQr"></div>
                    <div class="certificate-meta">Escanea para verificar</div>
                </div>
            @endif
            <div class="certificate-sign">Registro digital verificable</div>
        </div>
    </article>
</div>

@if($certificate->course->has_qr)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    if (window.QRCode) {
        new QRCode(document.getElementById('certificateQr'), {
            text: @json(route('certificates.verify', $certificate->code)),
            width: 112,
            height: 112
        });
    }
</script>
@endif
@endsection