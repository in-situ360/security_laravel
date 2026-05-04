@extends('voyager::master')

@section('page_title', __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')).' '.$dataType->getTranslatedAttribute('display_name_singular'))

@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="{{ $dataType->icon }}"></i>
        {{ __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')).' '.$dataType->getTranslatedAttribute('display_name_singular') }}
    </h1>
@stop

@section('content')
    <div class="page-content container-fluid">
        <form class="form-edit-add" role="form"
              action="@if(!is_null($dataTypeContent->getKey())){{ route('voyager.'.$dataType->slug.'.update', $dataTypeContent->getKey()) }}@else{{ route('voyager.'.$dataType->slug.'.store') }}@endif"
              method="POST" enctype="multipart/form-data" autocomplete="off">
            <!-- PUT Method if we are editing -->
            @if(isset($dataTypeContent->id))
                {{ method_field("PUT") }}
            @endif
            {{ csrf_field() }}

            <div class="row">
                <div class="col-md-8">
                    <div class="panel panel-bordered">
                    {{-- <div class="panel"> --}}
                        @if (count($errors) > 0)
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="panel-body">
                            <div class="form-group">
                                <label for="name">{{ __('voyager::generic.name') }}</label>
                                <input type="text" class="form-control" id="name" name="name" placeholder="{{ __('voyager::generic.name') }}"
                                       value="{{ old('name', $dataTypeContent->name ?? '') }}">
                            </div>

                            <div class="form-group" >
                                <label for="default_role">Tipo de usuario</label>
                                <select  id="user_type_id" name="user_type_id" aria-hidden="true">     
                                </select>
                            </div>

                            

                            <div class="form-group">
                                <label for="name">Suscripción asignada</label>
                                <select class="form-control select2 select2-hidden-accessible" id="sub_id" name="sub_id" aria-hidden="true">
                                    
                                </select>
                            </div>


                            <div id="surname1Div" class="form-group">
                                <label for="name">Primer Apellido</label>
                                @csrf
                                <input type="text" class="form-control" id="surname1" name="surname1" placeholder="Primer apellido" value="">
                            </div>
                            <div id="surname2Div" class="form-group">
                                <label for="name">Segundo Apellido</label>
                                <input type="text" class="form-control" id="surname2" name="surname2" placeholder="Segundo apellido" value="">
                            </div>

                            <div id="representativeNameDiv" class="form-group">
                                <label for="name">Denominación representante</label>
                                <input type="text" class="form-control" id="representativeName" name="representativeName" placeholder="Denominación representante" value="">
                            </div>

                           <!-- <div class="form-group">
                                <label for="name">Usuario Verificado</label>
                                <select class="form-control select2 select2-hidden-accessible" id="user_verified" name="user_verified" aria-hidden="true">
                                    <option value="0" selected="selected">No</option>
                                    <option value="1">Sí</option>
                                </select>
                            </div>-->

                            <div class="form-group">
                                <label for="name">Género</label>
                                <select class="form-control select2 select2-hidden-accessible" id="gender" name="gender" aria-hidden="true">
                                    <option value=1 selected="selected">Hombre</option>
                                    <option value=2>Mujer</option>
                                    <option value=3>Otro</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="name">Ocultar Usuario</label>
                                <select class="form-control select2 select2-hidden-accessible" id="hide_my_user" name="hide_my_user" aria-hidden="true">
                                    <option value="0" selected="selected">No</option>
                                    <option value="1">Sí</option>
                                </select>
                            </div>


                            

                            <div class="form-group">
                                <label for="name">Profesión</label>
                                <input type="text" class="form-control" id="proffesion" name="proffesion" placeholder="Profesión" value="">
                            </div>

                            <div class="form-group">
                                <label for="name">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" id="birthdate" name="birthdate" value="">
                            </div>

                            <div class="form-group">
                                <label for="name">Descripción</label>
                                <textarea type="text" class="form-control" id="description" name="description" placeholder="descripción" value=""></textarea>
                            </div>

                            <div class="form-group">
                                <label for="email">{{ __('voyager::generic.email') }}</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="{{ __('voyager::generic.email') }}"
                                       value="{{ old('email', $dataTypeContent->email ?? '') }}">
                            </div>

                            <div class="form-group">
                                <label for="password">{{ __('voyager::generic.password') }}</label>
                                @if(isset($dataTypeContent->password))
                                    <br>
                                    <small>{{ __('voyager::profile.password_hint') }}</small>
                                @endif
                                <input type="password" class="form-control" id="password" name="password" value="" autocomplete="new-password">
                            </div>

                            <div class="form-group">
                                <label for="name">Precio</label>
                                <input type="number" min="100" max="2000" class="form-control" id="price" name="price" placeholder="100" value="">
                            </div>
                            

                            @can('editRoles', $dataTypeContent)
                                <div class="form-group">
                                    <label for="default_role">{{ __('voyager::profile.role_default') }}</label>
                                    @php
                                        $dataTypeRows = $dataType->{(isset($dataTypeContent->id) ? 'editRows' : 'addRows' )};

                                        $row     = $dataTypeRows->where('field', 'user_belongsto_role_relationship')->first();
                                        $options = $row->details;
                                    @endphp
                                    @include('voyager::formfields.relationship')
                                </div>
                                <div class="form-group">
                                    <label for="additional_roles">{{ __('voyager::profile.roles_additional') }}</label>
                                    @php
                                        $row     = $dataTypeRows->where('field', 'user_belongstomany_role_relationship')->first();
                                        $options = $row->details;
                                    @endphp
                                    @include('voyager::formfields.relationship')
                                </div>
                            @endcan
                            @php
                            if (isset($dataTypeContent->locale)) {
                                $selected_locale = $dataTypeContent->locale;
                            } else {
                                $selected_locale = config('app.locale', 'en');
                            }

                            @endphp
                            <div class="form-group">
                                <label for="locale">{{ __('voyager::generic.locale') }}</label>
                                <select class="form-control select2" id="locale" name="locale">
                                    @foreach (Voyager::getLocales() as $locale)
                                    <option value="{{ $locale }}"
                                    {{ ($locale == $selected_locale ? 'selected' : '') }}>{{ $locale }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="panel panel panel-bordered panel-warning">
                        <div class="panel-body">
                            <div class="form-group">
                                @if(isset($dataTypeContent->avatar))
                                    <img src="{{ filter_var($dataTypeContent->avatar, FILTER_VALIDATE_URL) ? $dataTypeContent->avatar : Voyager::image( $dataTypeContent->avatar ) }}" style="width:200px; height:auto; clear:both; display:block; padding:2px; border:1px solid #ddd; margin-bottom:10px;" />
                                @endif
                                <input type="file" data-name="avatar" name="avatar">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary pull-right save">
                {{ __('voyager::generic.save') }}
            </button>
        </form>

        <iframe id="form_target" name="form_target" style="display:none"></iframe>
        <form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post" enctype="multipart/form-data" style="width:0px;height:0;overflow:hidden">
            {{ csrf_field() }}
            <input name="image" id="upload_file" type="file" onchange="$('#my_form').submit();this.value='';">
            <input type="hidden" name="type_slug" id="type_slug" value="{{ $dataType->slug }}">
        </form>
    </div>
@stop

@section('javascript')
    <script>
        $('document').ready(function () {
            $('.toggleswitch').bootstrapToggle();
        });
    </script>


    <script>

        var usuarioId=-1;
        usuarioPersonal=false;
        usuarioEmpresa=false;


        let losTiposDeUsuarios = [];
        let selectTiposDeUsuarios = document.getElementById("user_type_id");


        let lasSubs = [];
        let selectSubs = document.getElementById("sub_id");

        let campoApellido1 = document.getElementById("surname1Div");
        let campoApellido2 = document.getElementById("surname2Div");
        let campoNombreRepresentante = document.getElementById("representativeNameDiv");

        let inputApellido1 = document.getElementById("surname1");
        let inputApellido2 = document.getElementById("surname2");
        let inputNombreRepresentante = document.getElementById("representativeName");
        let inputprice = document.getElementById("price");

        let inputHide = document.getElementById("hide_my_user");


        let inputPoffesion= document.getElementById("proffesion");

        let inputDescription= document.getElementById("description");

        let inputFecha= document.getElementById("birthdate");
       

        //let inputVerified= document.getElementById("user_verified");

        let inputGender= document.getElementById("gender");
        

        var tipoDeUsuarioId=-1;
        var subId=-1;

        document.addEventListener('DOMContentLoaded', function() {
            console.log("Ventana cargada");
            

            // Verificar si se está editando un registro existente
            @if(!is_null($dataTypeContent->getKey()))
                usuarioId = {{ $dataTypeContent->getKey() }}; // Obtener el ID del usuario del modelo de contenido
                console.log('ID del usuario editado:', usuarioId);
            @endif
            
            if(usuarioId==-1){
                campoApellido1.style.display = 'none';
                campoApellido2.style.display = 'none';
                campoNombreRepresentante.style.display = 'none';
                obtenerDatosUsuarioParaCrear();
                
            }
            else{
                //obtenerMarcasModelosParaVentanaEditar();

                obtenerDatosUsuarioParaEditar();
            }
           // meterEventoMultimedia();


        });


        function obtenerDatosUsuarioParaCrear() {

            console.log('obtenerDatosUsuarioParaCrear');

            var csrf_token = '{{ csrf_token() }}';

            $.ajax({

            type: 'POST',
            url: "{{ route('intranet.obtenerDatosUsuarioParaCrear') }}",
            data: {
                //id: 2,//el id de userType
                _token: csrf_token,
            },
            success: function(data) {
                console.log(data);
                //id="user_type_id" name="user_type_id"

                /*
                let losTiposDeUsuarios = [];
                let selectTiposDeUsuarios = document.getElementById("user_type_id");
                var tipoDeUsuarioId=-1;
                */

                losTiposDeUsuarios=data.losTiposDeUsuarios;
                console.log(losTiposDeUsuarios);
                lasSubs=data.lasSubs;



                //METO LAS MARCAS ASOCIADAS AL SELECT   

                tipoDeUsuarioId=-1;
                //borro los valores que habia previamente
                while (selectTiposDeUsuarios.firstChild) {
                    selectTiposDeUsuarios.removeChild(selectTiposDeUsuarios.firstChild);
                } 


                
                optionElementSin = document.createElement("option");
                optionElementSin.value = "-1";
                optionElementSin.text = "Sin seleccionar";
                selectTiposDeUsuarios.appendChild(optionElementSin);

                for (var key in losTiposDeUsuarios) {
                    
                        var optionElement = document.createElement("option");
                        optionElement.value = losTiposDeUsuarios[key];
                        optionElement.text = key;
                        selectTiposDeUsuarios.appendChild(optionElement);
                    
                }

                console.log('selecct tipo de usuario');

                console.log(selectTiposDeUsuarios);
                
                selectTiposDeUsuarios.addEventListener('change', function() {
                    console.log('>>>>>>>>>>>>>>>');
                    tipoDeUsuarioId = this.value;
                    console.log('tipo usuario id seleccionado: ' + tipoDeUsuarioId);

                    if(tipoDeUsuarioId==1){
                        usuarioPersonal=true;
                        usuarioEmpresa=false;
                    }
                    else if(tipoDeUsuarioId==2){
                        usuarioPersonal=false;
                        usuarioEmpresa=true;
                    }
                    else{
                        usuarioPersonal=false;
                        usuarioEmpresa=false;

                    }

                    campoApellido1.style.display = usuarioPersonal ? 'block' : 'none';
                    campoApellido2.style.display = usuarioPersonal ? 'block' : 'none';
                    campoNombreRepresentante.style.display = usuarioEmpresa ? 'block' : 'none';
                    
                });

                console.log('ddddddd');
                
                subId=-1;

                //borro los valores que habia previamente
                while (selectSubs.firstChild) {
                    selectSubs.removeChild(selectSubs.firstChild);
                } 


                
                optionElementSin = document.createElement("option");
                optionElementSin.value = "-1";
                optionElementSin.text = "Sin seleccionar";
                selectSubs.appendChild(optionElementSin);

                for (var key in lasSubs) {
                    
                        var optionElement = document.createElement("option");
                        optionElement.value = lasSubs[key];
                        optionElement.text = key;
                        selectSubs.appendChild(optionElement);
                    
                }

                console.log('select subs');

                console.log(selectSubs);
                
                selectSubs.addEventListener('change', function() {
                    console.log('>>>>>>>>>>>>>>>');
                    subId = this.value;
                    console.log('suscripcion id seleccionada: ' + subId);

                    

                    
                    
                });



            },

            error: data => {

            }

            });


            }


            //------------------------------------------------------------------------------------


            function obtenerDatosUsuarioParaEditar() {

                console.log('obtenerDatosUsuarioParaEditar');

                var csrf_token = '{{ csrf_token() }}';

                $.ajax({

                type: 'POST',
                url: "{{ route('intranet.obtenerDatosUsuarioParaEditar') }}",
                data: {
                    id: usuarioId,//el id de usuario
                    _token: csrf_token,
                },
                success: function(data) {
                    console.log(data);
                    //id="user_type_id" name="user_type_id"

                    /*
                    let losTiposDeUsuarios = [];
                    let selectTiposDeUsuarios = document.getElementById("user_type_id");
                    var tipoDeUsuarioId=-1;
                    */

                    losTiposDeUsuarios=data.losTiposDeUsuarios;
                    //console.log(losTiposDeUsuarios);
                    lasSubs=data.lasSubs;


                    //METO LAS MARCAS ASOCIADAS AL SELECT   

                    tipoDeUsuarioId=data.actualuserType;
                    subId=data.actualSub;



                    console.log('tipo usuario id seleccionado: ' + tipoDeUsuarioId);
                    console.log('Sub id seleccionada: ' + subId);

                    if(tipoDeUsuarioId==1){
                        usuarioPersonal=true;
                        usuarioEmpresa=false;
                    }
                    else if(tipoDeUsuarioId==2){
                        usuarioPersonal=false;
                        usuarioEmpresa=true;
                    }
                    else{
                        usuarioPersonal=false;
                        usuarioEmpresa=false;

                    }

                    inputNombreRepresentante.value = data.therepresentativeName;
                    inputApellido1.value = data.thesurname1;
                    inputApellido2.value = data.thesurname2;


                    inputDescription.value = data.thedescription;

                    inputFecha.value = data.thedate;
        
                    
        

                    campoApellido1.style.display = usuarioPersonal ? 'block' : 'none';
                    campoApellido2.style.display = usuarioPersonal ? 'block' : 'none';
                    campoNombreRepresentante.style.display = usuarioEmpresa ? 'block' : 'none';



                    inputprice.value = data.theprice;

                    inputPoffesion.value = data.theproffesion;

                    document.getElementById("hide_my_user").value = data.hideuser;
                    $('#hide_my_user').trigger('change');
                    

                    //inputVerified.value = data.verification;
                    //$('#user_verified').trigger('change');

                    inputGender.value = data.gender;
                    $('#gender').trigger('change');
                    

                    //borro los valores que habia previamente
                    while (selectTiposDeUsuarios.firstChild) {
                        selectTiposDeUsuarios.removeChild(selectTiposDeUsuarios.firstChild);
                    } 





                    
                    /*optionElementSin = document.createElement("option");
                    optionElementSin.value = "-1";
                    optionElementSin.text = "Sin seleccionar";
                    selectTiposDeUsuarios.appendChild(optionElementSin);*/

                    for (var key in losTiposDeUsuarios) {
                        
                            var optionElement = document.createElement("option");
                            optionElement.value = losTiposDeUsuarios[key];
                            optionElement.text = key;
                            selectTiposDeUsuarios.appendChild(optionElement);
                        
                    }

                    console.log('selecct tipo de usuario');

                    console.log(selectTiposDeUsuarios);
                    
                    selectTiposDeUsuarios.addEventListener('change', function() {
                        console.log('>>>>>>>>>>>>>>>');
                        tipoDeUsuarioId = this.value;
                        console.log('tipo usuario id seleccionado: ' + tipoDeUsuarioId);

                        if(tipoDeUsuarioId==1){
                            usuarioPersonal=true;
                            usuarioEmpresa=false;

                            inputNombreRepresentante.value = null;
                           campoNombreRepresentante.style.display = usuarioEmpresa ? 'block' : 'none';
                            campoApellido1.style.display = usuarioPersonal ? 'block' : 'none';
                           campoApellido2.style.display = usuarioPersonal ? 'block' : 'none';
                           // inputApellido1.value = data.thesurname1;
                           // inputApellido2.value = data.thesurname2;
                        }
                        else if(tipoDeUsuarioId==2){
                            usuarioPersonal=false;
                            usuarioEmpresa=true;
                            campoNombreRepresentante.style.display = usuarioEmpresa ? 'block' : 'none';
                           // inputNombreRepresentante.value = data.therepresentativeName;
                            inputApellido1.value = null;
                            inputApellido2.value = null;
                            campoApellido1.style.display = usuarioPersonal ? 'block' : 'none';
                            campoApellido2.style.display = usuarioPersonal ? 'block' : 'none';
                        }
                        else{
                            usuarioPersonal=false;
                            usuarioEmpresa=false;
                           

                        }

                       /* campoApellido1.style.display = usuarioPersonal ? 'block' : 'none';
                        campoApellido2.style.display = usuarioPersonal ? 'block' : 'none';
                        campoNombreRepresentante.style.display = usuarioEmpresa ? 'block' : 'none';*/
                        
                    });

                    console.log('ddddddd');
                    

                     //borro los valores que habia previamente
                    while (selectSubs.firstChild) {
                        selectSubs.removeChild(selectSubs.firstChild);
                    } 


                    


                    
                    /*optionElementSin = document.createElement("option");
                    optionElementSin.value = "-1";
                    optionElementSin.text = "Sin seleccionar";
                    selectTiposDeUsuarios.appendChild(optionElementSin);*/

                    for (var key in lasSubs) {
                        
                            var optionElement = document.createElement("option");
                            optionElement.value = lasSubs[key];
                            optionElement.text = key;
                            selectSubs.appendChild(optionElement);
                        
                    }

                    console.log('selecct subs');

                    console.log(selectSubs);
                    
                    selectTiposDeUsuarios.addEventListener('change', function() {
                        console.log('>>>>>>>>>>>>>>>');
                        tipoDeUsuarioId = this.value;
                        console.log('sub id seleccionada: ' + subId);

                        
                    });
                    



                },

                error: data => {

                }

                });


                }

    </script>

@stop
