<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IN-SITU360 Factura</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: white;
            color: #333;
            font-size: 12px;
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
        }

        /* Header con logo y datos empresa */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            border-bottom: 2px solid #E91E63;
            padding-bottom: 20px;
        }

        .logo-section {
            flex: 1;
        }

        .logo {
            width: 120px;
            height: auto;
        }

        .company-info {
            flex: 1;
            text-align: right;
            font-size: 11px;
            line-height: 1.4;
        }

        .company-name {
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 5px;
        }

        /* Información de factura */
        .invoice-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .invoice-details {
            text-align: right;
        }

        .invoice-number {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .invoice-date {
            font-size: 12px;
            color: #666;
        }

        /* Datos del cliente */
        .client-section {
            margin-bottom: 40px;
        }

        .client-info {
            border: 1px solid #ddd;
            padding: 20px;
            background-color: #f9f9f9;
        }

        .client-name {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .client-details {
            font-size: 12px;
            line-height: 1.6;
        }

        /* Tabla de conceptos */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .items-table th {
            background-color: #E91E63;
            color: white;
            padding: 10px 8px;
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            border: 1px solid #E91E63;
        }

        .items-table td {
            padding: 10px 8px;
            text-align: center;
            border: 1px solid #ddd;
            font-size: 11px;
        }

        .items-table .concept-cell {
            text-align: left;
            font-weight: bold;
        }

        .items-table .description-cell {
            text-align: left;
            font-size: 10px;
            color: #666;
            padding: 5px 8px;
        }

        /* Trial subscription styling */
        .trial-price {
            text-decoration: line-through;
            color: #999;
            font-size: 10px;
        }

        .trial-final {
            color: #28a745;
            font-weight: bold;
        }

        .trial-concept {
            color: #E91E63;
            font-weight: bold;
        }

        /* Totales */
        .totals-section {
            float: right;
            width: 350px;
            margin-top: 20px;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-table th {
            background-color: #E91E63;
            color: white;
            padding: 8px;
            text-align: center;
            font-size: 11px;
            border: 1px solid #E91E63;
        }

        .totals-table td {
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
            font-size: 11px;
        }

        .total-final {
            font-weight: bold;
            font-size: 13px;
            background-color: #f0f0f0;
        }

        /* Footer */
        .footer {
            clear: both;
            margin-top: 60px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            text-align: center;
            color: #666;
        }

        .payment-info {
            background-color: #f8f9fa;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            font-size: 10px;
            line-height: 1.5;
            border-left: 4px solid #E91E63;
        }

        .payment-info strong {
            color: #E91E63;
        }

        .description-text {
            margin-top: 20px;
            font-size: 10px;
            color: #666;
            font-style: italic;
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
            $currency = strtoupper($stripeData['currency']);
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

    <div class="invoice-container">
        <!-- Header -->
        <div class="header">
            <div class="logo-section">
                <img src="https://in-situ360.com/storage/correos/lDyAJFhvvPm8gcymIT0c.png" alt="IN SITU 360" class="logo">
            </div>
            <div class="company-info">
                <div class="company-name">INSITU360, S.L.</div>
                <div>B70687991</div>
                <div>Calle Pujades 158 Bis-3º</div>
                <div>Barcelona (08005), Barcelona, Spain</div>
            </div>
        </div>

        <!-- Invoice Info -->
        <div class="invoice-info">
            <div></div>
            <div class="invoice-details">
                <div class="invoice-number">INVOICE Nº {{ $thenserie }}-{{ str_pad($idfactura, 6, '0', STR_PAD_LEFT) }}</div>
                <div class="invoice-date">Date: {{ $fecha2 }}</div>
            </div>
        </div>

        <!-- Client Info -->
        <div class="client-section">
            <div class="client-info">
                <div class="client-name">{{ $cliente }}</div>
                <div class="client-details">
                    <div>{{ $nIdentificacion }}</div>
                    <div>{{ $direccioncliente }}</div>
                    <div>{{ $correo }}</div>
                </div>
            </div>
        </div>

        <!-- Description text if needed -->
        @if($hasStripeData && isset($stripeData['product']['description']) && $stripeData['product']['description'])
        <div class="description-text">
            {{ $stripeData['product']['description'] }}
        </div>
        @endif

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 15%;">CONCEPT</th>
                    <th style="width: 35%;">DESCRIPTION</th>
                    <th style="width: 12%;">PRICE</th>
                    <th style="width: 8%;">UNITS</th>
                    <th style="width: 15%;">SUBTOTAL</th>
                    <th style="width: 15%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="concept-cell">
                        @if($isTrialSubscription)
                            <span class="trial-concept">{{ $hasStripeData ? $stripeData['product']['name'] ?? $description : 'Suscripción' }}</span>
                        @else
                            {{ $hasStripeData ? $stripeData['product']['name'] ?? $description : 'Suscripción' }}
                        @endif
                    </td>
                    <td class="description-cell">
                        @if($isTrialSubscription)
                            <strong style="color: #28a745;">PERÍODO DE PRUEBA GRATUITO</strong><br>
                            Esta factura corresponde a un período de prueba gratuito.<br>
                            Precio regular después del período de prueba: {{ number_format($originalPrice, 2) }} {{ $currency }}
                            @if($hasStripeData)
                                <br><br><strong>Información de suscripción:</strong><br>
                                ID: {{ $stripeData['subscription_id'] }}<br>
                                Estado: {{ ucfirst($stripeData['status']) }}<br>
                                Período: {{ date('d/m/Y', strtotime($stripeData['current_period_start'])) }} - {{ date('d/m/Y', strtotime($stripeData['current_period_end'])) }}<br>
                                @if(isset($stripeData['items']) && count($stripeData['items']) > 0)
                                Facturación: Cada {{ $stripeData['items'][0]['interval'] ?? 'mes' }}<br>
                                @endif
                                Procesado via Stripe
                            @endif
                        @else
                            @if($hasStripeData)
                                <strong>Información de suscripción:</strong><br>
                                ID: {{ $stripeData['subscription_id'] }}<br>
                                Estado: {{ ucfirst($stripeData['status']) }}<br>
                                Período: {{ date('d/m/Y', strtotime($stripeData['current_period_start'])) }} - {{ date('d/m/Y', strtotime($stripeData['current_period_end'])) }}<br>
                                @if(isset($stripeData['items']) && count($stripeData['items']) > 0)
                                Facturación: Cada {{ $stripeData['items'][0]['interval'] ?? 'mes' }}<br>
                                @endif
                                Procesado via Stripe
                            @else
                                Suscripción mensual al servicio
                            @endif
                        @endif
                    </td>
                    <td>
                        @if($isTrialSubscription)
                            <div class="trial-price">{{ number_format($originalPrice, 2) }}€</div>
                            <div class="trial-final">0.00€</div>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                    <td>1</td>
                    <td>
                        @if($isTrialSubscription)
                            <span class="trial-final">0.00€</span>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                    <td>
                        @if($isTrialSubscription)
                            <span class="trial-final">0.00€</span>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-section">
            <table class="totals-table">
                <tr>
                    <th>SUBTOTAL</th>
                    <th>TAX</th>
                    <th>TAX AMOUNT</th>
                    <th>TOTAL</th>
                </tr>
                <tr>
                    <td>
                        @if($isTrialSubscription)
                            <span class="trial-final">0.00€</span>
                        @else
                            {{ number_format($theprice, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                    <td>21%</td>
                    <td>
                        @if($isTrialSubscription)
                            <span class="trial-final">0.00€</span>
                        @else
                            {{ number_format($iva, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                    <td class="total-final">
                        @if($isTrialSubscription)
                            <span class="trial-final">0.00€</span>
                        @else
                            {{ number_format($thepriceWithIva, 2) }}{{ $hasStripeData ? ' ' . $currency : '€' }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div style="margin-bottom: 10px;">
                <strong>Pago por transferencia bancaria al siguiente número de cuenta:</strong>
            </div>
            <div>
                <strong>INSITU360, S.L. - Registro Mercantil de Barcelona, folio 8-31237 Tomo 48236 Folio 1, CIF B70687991</strong>
            </div>
        </div>
    </div>

</body>

</html>
