@extends('voyager::master')

@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('intranet.contentbuilderjs.styles')
@stop

@section('page_title', __('voyager::generic.'.(!is_null($dataTypeContent->getKey()) ? 'edit' : 'add')).' '.$dataType->display_name_singular)

@section('page_header')
    <h1 class="page-title title_responsive">
        <i class="{{ $dataType->icon }} "></i>
        {{ __('voyager::generic.'.(!is_null($dataTypeContent->getKey()) ? 'edit' : 'add')).' '.$dataType->display_name_singular }}
    </h1>
    @include('voyager::multilingual.language-selector')
@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12 cuerpo_edit_add">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form role="form"
                          class="form-edit-add"
                          action="@if(!is_null($dataTypeContent->getKey())){{ route('voyager.'.$dataType->slug.'.update', $dataTypeContent->getKey()) }}@else{{ route('voyager.'.$dataType->slug.'.store') }}@endif"
                          method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                    @if(!is_null($dataTypeContent->getKey()))
                        {{ method_field("PUT") }}
                    @endif

                    <!-- CSRF TOKEN -->
                        {{ csrf_field() }}

                        <div class="panel-body">

                            @if (count($errors) > 0)
                                <div class="alert alert-danger">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                        <!-- Adding / Editing -->
                            @php
                                $dataTypeRows = $dataType->{(!is_null($dataTypeContent->getKey()) ? 'editRows' : 'addRows' )};
                            @endphp

                            @foreach($dataTypeRows as $row)
                            <!-- GET THE DISPLAY OPTIONS -->
                                @php
                                    $display_options = isset($row->details->display) ? $row->details->display : NULL;
                                @endphp
                                @if (isset($row->details->legend) && isset($row->details->legend->text))
                                    <legend class="text-{{isset($row->details->legend->align) ? $row->details->legend->align : 'center'}}" style="background-color: {{isset($row->details->legend->bgcolor) ? $row->details->legend->bgcolor : '#f0f0f0'}};padding: 5px;">{{$row->details->legend->text}}</legend>
                                @endif
                                @if (isset($row->details->formfields_custom))
                                    @include('voyager::intranet.formfields.custom.' . $row->details->formfields_custom)
                                @else
                                    <div class="contenedor_input form-group @if($row->type == 'hidden') hidden @endif col-md-{{ isset($display_options->width) ? $display_options->width : 12 }}" @if(isset($display_options->id)){{ "id=$display_options->id" }}@endif>
                                        {{ $row->slugify }}
                                        <label class="" for="name">{{ $row->display_name }}</label>
                                        @include('voyager::multilingual.input-hidden-bread-edit-add')
                                        @if($row->type == 'relationship')
                                            @if ($row->display_name == 'Suscripción base')
                                    
                                            
                                                <select class="form-control" name="sub_id" id="sub_id" data-get-items-route="https://in-situ360.com/intranet/country-subs/relation" data-get-items-field="country-sub_belongsto_sub_relationship" data-method="add" data-select2-id="4" tabindex="-1" aria-hidden="true">
                                                </select>
                                            @else
                                                @include('vendor.voyager.formfields.relationship', ['options' => $row->details])
                                            @endif
                                        @else
                                            {!! app('voyager')->formField($row, $dataType, $dataTypeContent) !!}
                                        @endif

                                        @foreach (app('voyager')->afterFormFields($row, $dataType, $dataTypeContent) as $after)
                                            {!! $after->handle($row, $dataType, $dataTypeContent) !!}
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach

                        </div><!-- panel-body -->

                        <div class="panel-footer">
                            <button type="button" id="send" class="btn btn-primary">{{ __('voyager::generic.save') }}</button>
                        </div>
                    </form>

                    <iframe id="form_target" name="form_target" style="display:none"></iframe>
                    <form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post"
                          enctype="multipart/form-data" style="width:0;height:0;overflow:hidden">
                        <input name="image" id="upload_file" type="file"
                               onchange="$('#my_form').submit();this.value='';">
                        <input type="hidden" name="type_slug" id="type_slug" value="{{ $dataType->slug }}">
                        {{ csrf_field() }}
                    </form>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade modal-danger" id="confirm_delete_modal">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"
                            aria-hidden="true">&times;</button>
                    <h4 class="modal-title"><i class="voyager-warning"></i> {{ __('voyager::generic.are_you_sure') }}</h4>
                </div>

                <div class="modal-body">
                    <h4>{{ __('voyager::generic.are_you_sure_delete') }} '<span class="confirm_delete_name"></span>'</h4>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                    <button type="button" class="btn btn-danger" id="confirm_delete">{{ __('voyager::generic.delete_confirm') }}</button>
                </div>
            </div>
        </div>
    </div>
    <!-- End Delete File Modal -->
@stop

@section('javascript')
    <script>
        var params = {};
        var $file;
        $('#send').click((e)=>{
            e.preventDefault();
            e.stopPropagation();
            $('.form-edit-add').submit();
        })
        function deleteHandler(tag, isMulti) {
            return function() {
                $file = $(this).siblings(tag);

                params = {
                    slug:   '{{ $dataType->slug }}',
                    filename:  $file.data('file-name'),
                    id:     $file.data('id'),
                    field:  $file.parent().data('field-name'),
                    multi: isMulti,
                    _token: '{{ csrf_token() }}'
                }

                $('.confirm_delete_name').text(params.filename);
                $('#confirm_delete_modal').modal('show');
            };
        }

        $('document').ready(function () {
            $('.toggleswitch').bootstrapToggle();

            //Init datepicker for date fields if data-datepicker attribute defined
            //or if browser does not handle date inputs
            $('.form-group input[type=date]').each(function (idx, elt) {
                if (elt.type != 'date' || elt.hasAttribute('data-datepicker')) {
                    elt.type = 'text';
                    $(elt).datetimepicker($(elt).data('datepicker'));
                }
            });

            @if ($isModelTranslatable)
            $('.side-body').multilingual({"editing": true});
            @endif

            $('.side-body input[data-slug-origin]').each(function(i, el) {
                $(el).slugify();
            });

            $('.form-group').on('click', '.remove-multi-image', deleteHandler('img', true));
            $('.form-group').on('click', '.remove-single-image', deleteHandler('img', false));
            $('.form-group').on('click', '.remove-multi-file', deleteHandler('a', true));
            $('.form-group').on('click', '.remove-single-file', deleteHandler('a', false));

            $('#confirm_delete').on('click', function(){

                $.post('{{ route('voyager.'.$dataType->slug.'.media.remove') }}', params, function (response) {
                    if ( response
                        && response.data
                        && response.data.status
                        && response.data.status == 200 ) {

                        toastr.success(response.data.message);
                        $file.parent().fadeOut(300, function() { $(this).remove(); })
                    } else {
                        toastr.error("Error removing file.");
                    }
                });

                $('#confirm_delete_modal').modal('hide');
            });
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>

        

    <script>
        var sub_id=-1;

        let lasSubs = [];
        let selectSubs = document.getElementById("sub_id");
        var subSeleccionadaId=-1;

        var regSubId=-1;

        document.addEventListener('DOMContentLoaded', function() {
            console.log("asociando evento al select");
            // Verificar si se está editando un registro existente
            @if(!is_null($dataTypeContent->getKey()))
            regSubId = {{ $dataTypeContent->getKey() }}; // Obtener el ID del vehículo del modelo de contenido
                console.log('ID de la editada:', regSubId);
            @endif
            
            if(regSubId==-1){
                obtenerDatosSubs();   
            }
            else{
                obtenerSubsParaVentanaEditar()
            }
        });



        //AJAX

        function obtenerDatosSubs() {
            console.log('obtenerDatosSubs');
            var csrf_token = '{{ csrf_token() }}';
            $.ajax({
            type: 'POST',
            url: "{{ route('intranet.obtenerDatosSubs') }}",
            data: {
                //id: 2,//el id de userType
                _token: csrf_token,
            },
            success: function(data) {
                console.log(data);    
                lasSubs=data.lasSubs;
                console.log(lasSubs);
                //METO LAS subs ASOCIADAS AL SELECT   
                subSeleccionadaId=-1;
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
                        optionElement.value = key;
                        optionElement.text = lasSubs[key];
                        selectSubs.appendChild(optionElement);                    
                }
                selectSubs.addEventListener('change', function() {
                    console.log('>>>>>>>>>>>>>>>');
                    subSeleccionadaId = this.value;
                    console.log('SUB id seleccionada: ' + subSeleccionadaId);
                    
                });
            },
            error: data => {
            }
            });
        }




        //AJAX

        function obtenerSubsParaVentanaEditar() {
            console.log('obtenerSubsParaVentanaEditar');
            var csrf_token = '{{ csrf_token() }}';
            $.ajax({
            type: 'POST',
            url: "{{ route('intranet.obtenerSubsParaVentanaEditar') }}",
            data: {
                reg_sub_id: regSubId,//el id 
                _token: csrf_token,
            },
            success: function(data) {
                console.log(data);
                laSubActual = data.laSubActual;
                otrasSubs = data.otrasSubs;
                //METO LAS SUBS ASOCIADAS AL SELECT   
                subSeleccionadaId=-1;
                //borro los valores que habia previamente
                while (selectSubs.firstChild) {
                    selectSubs.removeChild(selectSubs.firstChild);
                } 
                for (var key in laSubActual) {                    
                        var optionElement = document.createElement("option");
                        optionElement.value = key;
                        optionElement.text = laSubActual[key];
                        selectSubs.appendChild(optionElement);
                }
                for (var key in otrasSubs) {   
                    var optionElement = document.createElement("option");
                    optionElement.value = key;
                    optionElement.text = otrasSubs[key];
                    selectSubs.appendChild(optionElement);
                }
                selectSubs.addEventListener('change', function() {
                    console.log('>>>>>>>>>>>>>>>');
                    subSeleccionadaId = this.value;
                    console.log('sub id seleccionada: ' + subSeleccionadaId);
                   
                });
            },
            error: data => {
            }
            });
        }









    </script>
    @include('intranet.contentbuilderjs.scripts')
@stop
