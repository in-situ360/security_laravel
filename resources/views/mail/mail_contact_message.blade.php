<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentación de Correos Automáticos - In Situ 360</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            position: relative;
        }
        .container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            position: relative;
            height: 600px;
        }
        .logo {
            position: absolute;
            top: 20px;
            left: 20px;
            text-align: left; /* Asegura que el texto esté alineado a la izquierda */
        }
        .logo img {
            width: 80px;
            height: 80px;
            display: block; /* Evita problemas de alineación con el texto */
            margin-left: 20px;
            margin-bottom: 10px;
        }
        .logo h1 {
            font-size: 24px;
            color: #d000a4;
            margin: 0;
        }
        .logo h2 {
            font-size: 16px;
            color: #555;
            margin: 0;
            font-weight: normal;
        }
        .contact-info {
            position: absolute;
            top: 20px;
            right: 20px;
            text-align: right;
        }
        .contact-info p {
            margin: 5px 0;
        }
        .content-section {
            display: flex;
            align-items: flex-start;
            position: absolute;
            top: 140px;
            left: 20px;
            right: 20px;
        }
        .content-label {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-right: 40px;
            width: 100px; /* Ajuste para la palabra "Correos" */
            flex-shrink: 0;
        }
        .content {
            font-size: 14px;
            line-height: 1.6;
            color: #333;
            padding-left: 20px;
            border-left: 2px solid #e0e0e0;
            flex-grow: 1;
        }
        .highlight {
            font-weight: bold;
            color: #d000a4;
        }
        .footer {
            position: absolute;
            bottom: 20px;
            left: 20px;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <!-- Logo de la empresa -->
            <img src="http://in-situ360.com/devxerintel//storage/correos/icon-insitu.png" alt="In Situ 360 Logo">
            <h1>IN SITU 360</h1>
            <h2>MOVE ON</h2>
        </div>

        <div class="contact-info">
            <p>In Situ 360</p>
            <p><a href="mailto:info@in-situ360.com">info@in-situ360.com</a></p>
        </div>

        <div class="content-section">
            <div class="content-label">Correo</div>
            <div class="content">
                <p>Motivo: <span class="highlight">{{$motiveValue}}</span></p>
                <p><span>{{$name}}</span> <span>{{$surname}} {{$surname2}} ha enviado el siguiente mensaje:</p>
                <p>{{$userMessage}}</p>
                <p><span class="highlight">Correo aportado:</span> {{$email}}</p>
            </div>
        </div>

        <div class="footer">
            <p>In Situ 360 | <a href="mailto:info@in-situ360.com">pinfo@in-situ360.com</a></p>
        </div>
    </div>
</body>
</html>
