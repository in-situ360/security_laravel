@extends('voyager::master')

@section('content')
<div class="container">
    <h2>Configuración de Precio del Proyecto</h2>
    <div class="form-group">
        <label for="price">Precio</label>
        <input type="number" min="0" step="0.01" class="form-control" id="price">
    </div>

    <button class="btn btn-primary mt-4" id="apply_btn">Aplicar</button>
</div>
@endsection

@section('javascript')
<!-- Toastr CDN -->
<link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css"/>
<script src="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        fetch('{{ url("/admin/project-price-settings/data") }}')
            .then(res => res.json())
            .then(data => {
                if (data) {
                    document.getElementById('price').value = data.price ?? '';
                }
            });

        document.getElementById('apply_btn').addEventListener('click', function () {
            const price = document.getElementById('price').value;

            fetch('{{ url("/admin/project-price-settings/save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    price: price
                })
            })
            .then(res => {
                if (res.status === 422) return res.json().then(data => { throw data.errors; });
                return res.json();
            })
            .then(data => {
                toastr.success('Precio actualizado correctamente.');
            })
            .catch(errors => {
                let errorText = Object.values(errors).flat().join('<br>');
                toastr.error(errorText, 'Error de validación');
            });
        });
    });
</script>
@endsection
