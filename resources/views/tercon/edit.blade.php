@extends('voyager::master')

@section('page_title', 'Términos y condiciones')

@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://unpkg.com/easymde/dist/easymde.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <style>
         .loader {
            position: fixed;
            top: 50%;
            left: 50%;
            z-index: 99999; /* Asegura que esté encima de otros elementos */
            width: 50px;
            height: 50px;
            border: 5px solid rgba(0, 0, 0, 0.1); /* Borde exterior semi-transparente */
            border-top: 5px solid #3498db; /* Color del borde superior */
            border-radius: 50%; /* Forma circular */
            animation: spin 1s linear infinite;
            transform: translate(-50%, -50%);
            background-color: transparent; /* Asegura fondo transparente */
            box-shadow: none; /* Elimina sombras adicionales */
        }

        .loader:after {
            
            background-color: transparent;
        }

        /* Animación para hacer girar el ícono */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Estilo para la capa de overlay */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.7); /* Fondo semi-transparente */
            z-index: 99998; /* Debajo del loader */
            display: none; /* Oculto por defecto */
        }

        /* Desactiva la interacción dentro del overlay */
        .overlay * {
            pointer-events: none;
        }
    </style>
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="fas fa-file-alt"></i>
        Términos y condiciones
    </h1>
@stop

@section('content')
<div class="container">
    <!-- Loader y overlay -->
    <div id="loader" class="loader" style="display: none;"></div>
    <div id="overlay" class="overlay"></div>

    <form action="{{ route('tercon.update') }}" method="POST" id="policyForm">
        @csrf
        <div class="form-group">
            <label for="markdownEditor">Texto de los términos y condiciones:</label>
            <textarea name="value" id="markdownEditor">{{ old('value', $tercon->value) }}</textarea>
            @error('value')
                <div style="color: red;">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-top: 10px;">
            <button type="submit" id="submitBtn" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</div>
@endsection

@section('javascript')
    <script src="https://unpkg.com/easymde/dist/easymde.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const easyMDE = new EasyMDE({
                element: document.getElementById("markdownEditor"),
                spellChecker: false,
                placeholder: "Escribe aquí los términos y condiciones...",
                autosave: { enabled: false }
            });

            document.getElementById('submitBtn').addEventListener('click', function (e) {
                e.preventDefault();

                const content = easyMDE.value().trim();

                if (content === "") {
                    toastr.error("El texto de los términos y condiciones no puede estar vacío.");
                    return;
                }

                document.getElementById('loader').style.display = 'block';
                document.getElementById('overlay').style.display = 'block';
                document.getElementById('policyForm').submit();
            });

            @if(session('success'))
                toastr.success("{{ session('success') }}");
            @endif
        });
    </script>
@stop
