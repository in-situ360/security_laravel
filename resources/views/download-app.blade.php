<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In Situ 360</title>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@700&family=Poppins:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/download.css') }}">
</head>
<body>
    <header class="site-header">
        <a href="{{ route('home') }}" id="logo">
            <img src="{{ asset('images/Format=Horizontal, Type=Light, Color=White copy.png') }}" alt="In Situ 360 Logo" id="logo-img">
        </a>

        <a href="{{ asset('App Guide.pdf') }}" class="pill-button" target="_blank" rel="noopener noreferrer">
            DOWNLOAD DOSSIER
        </a>
    </header>

    <!-- Main Title -->
    <h1>Download In Situ 360</h1>

    <!-- Box Section -->
    <div class="box-container">
        <div class="box">
            <a href=" https://apps.apple.com/es/app/in-situ-360/id6738837883?l=en-GB" target="_blank" rel="noopener noreferrer">
                <img src="{{ asset('images/apple_appstore_logo_icon_168587.webp') }}" alt="Apple Logo" class="box-img">
            </a>
        </div>
        <div class="box">
            <a href="https://play.google.com/store/apps/details?id=com.xerintel.insitu3601&pcampaignid=web_share" target="_blank" rel="noopener noreferrer">
                <img src="{{ asset('images/Google_Play_2022_logo.svg.png') }}" alt="Android Logo" class="box-img2">
            </a>
        </div>
    </div>

    <footer class="site-footer">
        <div class="footer-content">
            <div class="footer-logo">
                <a href="{{ route('home') }}">
                    <img src="{{ asset('images/Format=Horizontal, Type=Light, Color=White copy.png') }}" alt="In Situ 360 Logo">
                </a>
            </div>
            <div class="footer-info">
                <div class="footer-links">
                    <a href="{{ route('pagina', 'politicas-de-privacidad') }}"  target="_blank" rel="noopener noreferrer">Privacy Policy</a>
                    <span>|</span>
                    <a href="{{ route('pagina', 'aviso-legal') }}" target="_blank" rel="noopener noreferrer">Legal Notice</a>
                </div>
                <p class="footer-copy">&copy; 2025 In Situ 360</p>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/download.js') }}"></script>
</body>
</html>
