<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IN-SITU360 Factura</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            position: relative; /* Establece posición relativa para el cuerpo */
            height: 100vh; /* Asigna la altura completa del viewport */
            margin: 0; /* Elimina los márgenes predeterminados */
            padding: 0; /* Elimina el padding predeterminado */
            display: flex;
            justify-content: center; /* Centra el contenido horizontalmente */
            align-items: center; /* Centra el contenido verticalmente */
        }

        .container {
            position: relative; /* Establece posición relativa para el contenedor */
            width: 100%; /* Ancho completo del contenedor */
            height: 100%; /* Altura completa del contenedor */
        }

        .left-box,
        .right-box {
            position: absolute; /* Establece posición absoluta */
            top: 50%; /* Posiciona desde la mitad superior */
            transform: translateY(-50%); /* Centra verticalmente */
            width: 50px; /* Ancho del div */
            height: 50px; /* Altura del div */
        }

        .left-box {
            left: 20px; /* Posición a la izquierda */
           
        }

        .right-box {
            right: 20px; /* Posición a la derecha */
           
        }


        #divIzq{
            background-color:#F42EB2;
            width:60px;
            height:900px;
            position:absolute; 
            left:0; 
            top:0;

        }

        #divDer{
            width:643px;
            height:900px;
    
            position:absolute; 
            right:0; 
            top:0;

        }

        #div1{
            width:300px;
            height:582px;
      
            position:absolute; 
            left:0; 
            top:0;

        }

        #div2{
            width:345px;
            height:582px;
            
            position:absolute; 
            right:0; 
            top:0;
        }

        #imagenLogo{
            width:250px; 
            margin:0 auto;
        }

        #titulo{
            margin-left:20px;
            text-align:left;
            color:#F42EB2;
        }

        #nFactura{
            margin-top: 90px; 
            margin-left:20px;
            text-align:left

        }

        #fecha{
            margin-top: 5px;
            margin-left:20px; 
            text-align:left

        }

        #tCliente{

            color:white;
            font-size: 16px; 
            flex-direction:column;
            font-style: normal; 
            font-weight: normal; 
            width:100%; 
            text-decoration: none; 
            background-color:#F42EB2;
            margin:0 auto;
            margin-top:40px;
            padding-top:6px;
            padding-bottom:6px;
            padding-left: 19px;

        }

        #divDatosCliente{

            width:80%;
            margin-left:10px; 
            margin:0 auto; 
            height:225px;
            border:1px solid #F42EB2;
        }

        #pNombreCliente{
            font-size:18px;
            font-style: bold; 
            font-weight: bold; 
            margin-bottom:8px; 
            padding-left:6px;
            padding-top:2px;
        }

        .pTextoDatos{
            margin-bottom:2px; 
            padding-left:6px;
        }

        #pTextoDatosFinal{
            padding-left:6px;
        }


        #tEmpresa{
            color:white;
            font-size: 16px; 
            flex-direction:column;
            font-style: normal; 
            font-weight: normal; 
            width:100%; 
            text-decoration: none; 
            background-color:#F42EB2;
            margin:0 auto;
            margin-top:0px;
            padding-top:6px;
            padding-bottom:6px;
            padding-left: 19px;
        }

        #divDatosEmpresa{

            width:80%;
            margin-left:10px; 
            margin:0 auto; 
            height:225px;
            border:1px solid #F42EB2;
        }

        #pNombreEmpresa{

            font-size:18px;
            font-style: bold; 
            font-weight: bold; 
            margin-bottom:8px;
            padding-left:6px;
            padding-top:2px;
        }

        #div3{
            z-index:999; width:643px;
            height:318px;
           
            position:absolute; 
            left:0; 
            top:582px;
            

        }

        #tablaDatos{
            width:72.5%;
            border:1px solid #F42EB2; 
            border-collapse: collapse;
            margin:0 auto;

        }

        #trTitulos{

            height:50px;
            background-color:#F42EB2;
            color:white;
            font-family:Arial, sans-serif;
            font-size:15px;
        }

        #trDatos{
            height:50px;
            font-family:Arial, sans-serif;
            font-size:15px;

        }

        .thTitulos{
            width:115px;
            height:50px;
        }

        .tdDatosTabla{
            border:1px solid #F42EB2;
            text-align:center;
            width:115px;
            height:50px;

        }

        #div4{
            z-index:999; 
            width:321px;
            height:178px;
            
            position:absolute; 
            left:0; 
            top:722px;
            padding-top:20px;

        }

        #imagenIcono1, #imagenIcono2, #imagenIcono3{
            width:23px; 
            height:23px; 
            margin:0 auto;
            background-color:#F42EB2;
            border-radius:22px;
            padding:5px;
        }

        .pListado{
            margin-top:4px; 
            margin-bottom:4px;
            margin-left:6px;
        }

        #telUrban{
            position: relative;
        
            top: -11px;
            left:3px;
        }

        #correoUrban{
            position: relative;
            
            top: -11px;
            left:3px;
        }

        #webUrban{
            position: relative;
            top: -11px;
            left:3px;
        }


        #div5{
            z-index:999; 
            width:321px;
            height:178px;
          
            position:absolute; 
            right:0; 
            top:722px;
            

        }


        #tablaDatos2{
            width:72.5%;
            border:1px solid #F42EB2; 
            border-collapse: collapse;
            margin:0 auto;

        }

        #thTitulos2{
            width:115px;
            height:50px;
            background-color:#F42EB2;
            color:white;
            font-family:Arial, sans-serif;
            font-size:15px;
        }

        #trDatos2{
            height:50px;
            font-family:Arial, sans-serif;
            font-size:15px;

        }

        .tdDatosTabla2{
            border:1px solid #F42EB2;
            text-align:center;
            width:115px;
            height:50px;

        }

    </style>
</head>

<body>

    @php

        $thename = $data[0]['title'] ?? 'Factura';
        $idfactura = $data[0]['id'];
        $fecha2 = $data[2];
        
        // Verificar si hay datos de Stripe disponibles
        $hasStripeData = isset($data[3]) && is_array($data[3]);
        $isTrialSubscription = false;
        $originalPrice = 0;
        
        if ($hasStripeData) {
            // Usar información de Stripe
            $stripeData = $data[3];
            $originalPrice = $stripeData['amount']; // Precio original de la suscripción
            $currency = $stripeData['currency'];
            $description = $stripeData['description'];
            $paymentId = $stripeData['payment_id'];
            $thenserie = 'STR-' . substr($paymentId, -8); // Usar parte del ID de Stripe como serie
            
            // Verificar si es una suscripción de prueba
            $isTrialSubscription = isset($stripeData['status']) && $stripeData['status'] === 'trialing';
            
            // Si es suscripción de prueba, el precio efectivo es 0
            $theprice = $isTrialSubscription ? 0 : $originalPrice;
        } else {
            // Usar información tradicional (datos hardcodeados existentes)
            $thenserie = $data[0]['CIF'] ?? 'N/A';
            $theprice = $data[0]['precio'] ?? 0;
            $originalPrice = $theprice;
            $currency = 'EUR';
        }
        
        $iva = $theprice * 0.21;
        $thepriceWithIva = $theprice + $iva;

        // Información del cliente - Acceder a UserBillingData tanto como array como objeto
        $userBillingData = $data[1] ?? null;
        
        // Función helper para acceder a datos tanto de array como de objeto
        $getValue = function($source, $key, $default = null) {
            if (is_array($source)) {
                return $source[$key] ?? $default;
            } elseif (is_object($source)) {
                return $source->$key ?? $default;
            }
            return $default;
        };
        
        if ($hasStripeData && isset($stripeData['customer'])) {
            // Priorizar datos del cliente de Stripe si están disponibles
            $stripeCustomer = $stripeData['customer'];
            $cliente = $stripeCustomer['name'] ?? $getValue($userBillingData, 'name', 'Cliente no especificado');
            $correo = $stripeCustomer['email'] ?? $getValue($userBillingData, 'email', 'Email no especificado');
            $numeroTelefono = $stripeCustomer['phone'] ?? 'Sin teléfono asociado';
        } else {
            // Usar datos de UserBillingData
            $cliente = $getValue($userBillingData, 'name', 'Cliente no especificado');
            $correo = $getValue($userBillingData, 'email', 'Email no especificado');
            $numeroTelefono = 'Sin teléfono asociado';
        }

        // Número de identificación desde UserBillingData
        $nIdentificacion = $getValue($userBillingData, 'entity_identification', 'Identificación no disponible');

        // Dirección del cliente desde UserBillingData
        $direccioncliente = $getValue($userBillingData, 'address', 'Dirección no especificada');
        
        // Ciudad, provincia y código postal desde UserBillingData
        $ciudad = $getValue($userBillingData, 'city', '');
        $provincia = $getValue($userBillingData, 'province', '');
        $codigoPostal = $getValue($userBillingData, 'zip_code', '');
        
        // Construir dirección completa si hay datos adicionales
        if ($ciudad || $provincia || $codigoPostal) {
            $direccionCompleta = trim($direccioncliente);
            if ($ciudad) $direccionCompleta .= ', ' . $ciudad;
            if ($provincia) $direccionCompleta .= ', ' . $provincia;
            if ($codigoPostal) $direccionCompleta .= ' (' . $codigoPostal . ')';
            $direccioncliente = $direccionCompleta;
        }

    @endphp


    <div class="container">
        <div id="divIzq">
        </div>
        <div id="divDer">



            <div id="div1">

                <img id="imagenLogo" class="img-responsive" style="" src="https://in-situ360.com/storage/correos/lDyAJFhvvPm8gcymIT0c.png">

                <h1 id="titulo">FACTURA</h1>

                <p id="nFactura">Nº de factura: {{ $thenserie }}-{{ str_pad($idfactura, 6, '0', STR_PAD_LEFT) }}</p>
                <p id="fecha">Fecha: {{ $fecha2 }}</p>




            </div>
            <div id="div2">

                <h1 id="tCliente">CLIENTE</h1>
                <div id="divDatosCliente">
                    <p id="pNombreCliente">{{ $cliente }}</p>
                    <p class="pTextoDatos">{{ $nIdentificacion }}</p>
                    <p class="pTextoDatos">{{ $direccioncliente }}</p>
                    
                    <p class="pTextoDatos">{{ $numeroTelefono }}</p>
                    <p id="pTextoDatosFinal">{{ $correo }}</p>
                </div>


                <h1 id="tEmpresa">EMPRESA</h1>
              <div id="divDatosEmpresa">
                  <p id="pNombreEmpresa">INSITU360, S.L.</p>
                  <p class="pTextoDatos">CIF: B70687991</p>
                  <p class="pTextoDatos">CALLE PUJADES 158 BIS-3ª</p>
                  <p class="pTextoDatos">CP: 08005</p>
                  <p class="pTextoDatos">+34 666 44 54 81</p>
                <p id="pTextoDatosFinal">
                    TODAS LAS QUEJAS AL DE ARRIBA 
                    <img src="https://cdn-icons-png.flaticon.com/512/25/25694.png" alt="Dedo señalando arriba" style="width:24px;vertical-align:middle;margin-left:8px;">
                </p>
              </div>

            </div>

            <div id="div3">
                <table id="tablaDatos">
                <tr id="trTitulos">
                    <th class="thTitulos">CONCEPTO</th>
                    <th class="thTitulos">CANTIDAD</th>
                    <th class="thTitulos">PRECIO</th>
                    <th class="thTitulos">TOTAL</th>
                </tr>
                <tr id="trDatos">
                    <td class="tdDatosTabla">{{ $hasStripeData ? $stripeData['product']['name'] ?? $description : 'Suscripción' }}@if($isTrialSubscription) (PERIODO DE PRUEBA)@endif</td>
                    <td class="tdDatosTabla">1</td>
                    <td class="tdDatosTabla">
                        @if($isTrialSubscription)
                            <span style="text-decoration: line-through; color: #999;">{{ number_format($originalPrice, 2) }} {{ $currency }}</span><br>
                            <strong style="color: #28a745;">0.00 {{ $currency }}</strong>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                    <td class="tdDatosTabla">
                        @if($isTrialSubscription)
                            <strong style="color: #28a745;">0.00 {{ $currency }}</strong>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                </tr>
                @if($hasStripeData)
                <tr style="background-color: #f8f9fa;">
                    <td colspan="4" style="padding: 10px; font-size: 12px; color: #666;">
                        <strong>Información de la suscripción:</strong><br>
                        ID: {{ $stripeData['subscription_id'] }}<br>
                        Estado: {{ ucfirst($stripeData['status']) }}@if($isTrialSubscription) <strong style="color: #28a745;">- PERÍODO DE PRUEBA GRATUITO</strong>@endif<br>
                        @if($isTrialSubscription)
                        <strong style="color: #28a745;">Esta factura corresponde a un período de prueba gratuito.</strong><br>
                        Precio regular después del período de prueba: {{ number_format($originalPrice, 2) }} {{ strtoupper($currency) }}<br>
                        @endif
                        Período: {{ date('d/m/Y', strtotime($stripeData['current_period_start'])) }} - {{ date('d/m/Y', strtotime($stripeData['current_period_end'])) }}<br>
                        @if(isset($stripeData['product']['description']) && $stripeData['product']['description'])
                        Descripción: {{ $stripeData['product']['description'] }}<br>
                        @endif
                        @if(isset($stripeData['items']) && count($stripeData['items']) > 0)
                        Facturación: Cada {{ $stripeData['items'][0]['interval'] ?? 'mes' }}<br>
                        @endif
                        Procesado via Stripe
                    </td>
                </tr>
                @endif
                </table>

            </div>
            <div id="div4">
                <p class="pListado"><img id="imagenIcono1" class="img-responsive" style="" src="https://app.gcars.es/storage/multimedia/telefono.png"><span id="telUrban">+34 xxxxxx</span></p>
                <p class="pListado"><img id="imagenIcono2" class="img-responsive" style="" src="https://app.gcars.es/storage/multimedia/mail.png"><span id="correoUrban">info@in-situ360.com</span></p>
                <p class="pListado"><img id="imagenIcono3" class="img-responsive" style="" src="https://app.gcars.es/storage/multimedia/web.png"><span id="webUrban">https://in-situ360.com/</span></p>



            </div>
            <div id="div5">
            <table id="tablaDatos2">
                <tr id="trDatos2">
                    <th id="thTitulos2">SUBTOTAL</th>
                    <td class="tdDatosTabla2">
                        @if($isTrialSubscription)
                            <strong style="color: #28a745;">0.00 {{ strtoupper($currency) }}</strong>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . strtoupper($currency) : '€' }}
                        @endif
                    </td>
                </tr>
                <tr id="trDatos2">
                    <th id="thTitulos2">IVA 21%</th>
                    <td class="tdDatosTabla2">
                        @if($isTrialSubscription)
                            <strong style="color: #28a745;">0.00 {{ strtoupper($currency) }}</strong>
                        @else
                            {{ number_format($iva, 2) }}{{ $hasStripeData ? ' ' . strtoupper($currency) : '€' }}
                        @endif
                    </td>
                </tr>
                <tr id="trDatos2">
                    <th id="thTitulos2">TOTAL</th>
                    <td class="tdDatosTabla2">
                        @if($isTrialSubscription)
                            <strong style="color: #28a745; font-size: 16px;">0.00 {{ strtoupper($currency) }}</strong>
                        @else
                            {{ number_format($thepriceWithIva, 2) }}{{ $hasStripeData ? ' ' . strtoupper($currency) : '€' }}
                        @endif
                    </td>
                </tr>
                
                </table>

            </div>


            


        </div>


    </div>
</body>

</html>
