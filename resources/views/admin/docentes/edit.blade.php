@extends('layouts.app')

@section('content')
<div class="container">
    <div class="col-md-6 mx-auto">
        <div class="card shadow-sm">
            <div class="card-header font-weight-bold">Editar Docente</div>
            <div class="card-body">
                <form method="POST" action="{{ route('docentes.update', $docente) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input class="form-control mb-2" name="name" placeholder="Nombres" value="{{ old('name', $docente->name) }}" required>
                    <input class="form-control mb-2" name="lastname" placeholder="Apellidos" value="{{ old('lastname', $docente->lastname) }}" required>
                    <input class="form-control mb-2" name="email" type="email" placeholder="Correo" value="{{ old('email', $docente->email) }}" required>
                    <input class="form-control mb-3" name="whatsapp" placeholder="WhatsApp" value="{{ old('whatsapp', $docente->whatsapp) }}" required>
                    @if($docente->photo)
                        <p><img src="{{ asset('storage/' . $docente->photo) }}" width="72" height="72" class="rounded-circle" style="object-fit:cover"></p>
                    @endif
                    <input type="file" class="form-control mb-2" name="photo" accept="image/*">
                    <textarea class="form-control mb-3" name="academic_level" placeholder="Descripción del nivel académico" rows="3">{{ old('academic_level', $docente->academic_level) }}</textarea>
                    <button class="btn btn-primary btn-block">Actualizar Docente</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection