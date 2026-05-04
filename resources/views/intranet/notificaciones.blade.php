@extends('voyager::master')


@section('page_title', 'Notificaciones')

@section('page_header')
    <h1 class="page-title">
        {{-- usa el icono que quieras --}}
        <i class="fas fa-bell"></i>
        Notificaciones
    </h1>
@stop


@section('content')
    @if(session()->has('message'))
        <div class="alert alert-success">
            {{ session()->get('message') }}
        </div>
    @endif
    <div class="content-builder-container">
        <div class="container-fluid">
            <div class="panel">
                <div class="panel-heading">
                    <h3 class="panel-title"></h3>
                    <div class="panel-actions">

                        <a class="panel-action voyager-resize-full" data-toggle="panel-fullscreen"
                           aria-hidden="true"></a>
                    </div>
                </div>

                <div class="panel-body">
                    <form action="{{url('intranet/enviar-notificaciones')}}" method="post">
                        @csrf
                        <div class="form-group">
                            <label for="title">Título de la notificación</label>
                            <input type="text" class="form-control" id="name" name="mtitle" placeholder="Título"  style="background-image: url(&quot;data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAASCAYAAABSO15qAAAAAXNSR0IArs4c6QAAAPhJREFUOBHlU70KgzAQPlMhEvoQTg6OPoOjT+JWOnRqkUKHgqWP4OQbOPokTk6OTkVULNSLVc62oJmbIdzd95NcuGjX2/3YVI/Ts+t0WLE2ut5xsQ0O+90F6UxFjAI8qNcEGONia08e6MNONYwCS7EQAizLmtGUDEzTBNd1fxsYhjEBnHPQNG3KKTYV34F8ec/zwHEciOMYyrIE3/ehKAqIoggo9inGXKmFXwbyBkmSQJqmUNe15IRhCG3byphitm1/eUzDM4qR0TTNjEixGdAnSi3keS5vSk2UDKqqgizLqB4YzvassiKhGtZ/jDMtLOnHz7TE+yf8BaDZXA509yeBAAAAAElFTkSuQmCC&quot;); background-repeat: no-repeat; background-attachment: scroll; background-size: 16px 18px; background-position: 98% 50%;">
                        </div>

                        <div class="form-group">
                            <label for="desc">Descripción de la notificación</label>
                            <input type="text" class="form-control" id="email" name="mdesc" placeholder="Descripción" style="background-image: url(&quot;data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAASCAYAAABSO15qAAAAAXNSR0IArs4c6QAAAPhJREFUOBHlU70KgzAQPlMhEvoQTg6OPoOjT+JWOnRqkUKHgqWP4OQbOPokTk6OTkVULNSLVc62oJmbIdzd95NcuGjX2/3YVI/Ts+t0WLE2ut5xsQ0O+90F6UxFjAI8qNcEGONia08e6MNONYwCS7EQAizLmtGUDEzTBNd1fxsYhjEBnHPQNG3KKTYV34F8ec/zwHEciOMYyrIE3/ehKAqIoggo9inGXKmFXwbyBkmSQJqmUNe15IRhCG3byphitm1/eUzDM4qR0TTNjEixGdAnSi3keS5vSk2UDKqqgizLqB4YzvassiKhGtZ/jDMtLOnHz7TE+yf8BaDZXA509yeBAAAAAElFTkSuQmCC&quot;); background-repeat: no-repeat; background-attachment: scroll; background-size: 16px 18px; background-position: 98% 50%;">
                        </div>

                        <div class="form-group">
                            <label for="desc">Notificación personalizada: </label>
                            <input id="personalizada" name="personalizada" hidden class="toggle-class administradores-toggle" type="checkbox" data-onstyle="" data-offstyle="" data-toggle="toggle" data-on="Si" data-off="No">
                        </div>


                        @php
                            $users = \App\Models\User::all();
                        @endphp
                        <div class="form-group" id="users_notification">
                            <label for="desc">Usuario/s</label>
                            <select class="form-control select2 select2-hidden-accessible" multiple name="users[]" id="users" style="min-width: 200px; margin-bottom: 16px">
                                <option value="" disabled hidden>Si no seleccionas ninguno, se enviará a todos los usuarios</option>
                            @foreach($users as $us)
                                <option value="{{$us->id}}" >{{$us->nickname ? '@' . $us->nickname : $us->email}}</option>
                            @endforeach
                            </select>
                        </div>



                        <button type="submit" title="Suplantar" class="btn btn-sm btn-primary pull-left edit">
                            <i class="fas fa-paper-plane"></i>
                            <span class="hidden-xs hidden-sm">Enviar Notificaciones</span>
                        </button>
                    </form>
                </div>
            </div>
        </div><!-- .panel -->
    </div>
    <input type="hidden" id="body" name="body"/>
@endsection

<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>

<script>



    $('document').ready(function () {
        var userSelect = $('#users_notification');
        userSelect.hide();



        $('.toggle-class').change(function() {
            var status = $(this).prop('checked') == true ? 1 : 0;
            if (status == 1){
                userSelect.show();
            }else{
                userSelect.hide();
            }
        })


    });
</script>
