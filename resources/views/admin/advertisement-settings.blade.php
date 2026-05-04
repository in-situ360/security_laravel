@extends('voyager::master')

@section('content')
<div class="container">
    <h2>Configuración de Precios</h2>
    <div class="form-group">
        <label for="time_price">Precio por Tiempo</label>
        <input type="number" min="0" step="0.01" class="form-control" id="time_price">
    </div>

    <div class="form-group mt-3">
        <label for="click_price">Precio por Clic</label>
        <input type="number" min="0" step="0.01" class="form-control" id="click_price">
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
        fetch('{{ url("/admin/advertisement-settings/data") }}')
            .then(res => res.json())
            .then(data => {
                if (data) {
                    document.getElementById('time_price').value = data.time_price ?? '';
                    document.getElementById('click_price').value = data.click_price ?? '';
                }
            });

        document.getElementById('apply_btn').addEventListener('click', function () {
            const timePrice = document.getElementById('time_price').value;
            const clickPrice = document.getElementById('click_price').value;

            fetch('{{ url("/admin/advertisement-settings/save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    time_price: timePrice,
                    click_price: clickPrice
                })
            })
            .then(res => {
                if (res.status === 422) return res.json().then(data => { throw data.errors; });
                return res.json();
            })
            .then(data => {
                toastr.success('Datos actualizados correctamente.');
            })
            .catch(errors => {
                let errorText = Object.values(errors).flat().join('<br>');
                toastr.error(errorText, 'Error de validación');
            });
        });
    });
</script>
@endsection
