<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In Situ 360</title>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@700&family=Poppins:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/verified-users.css') }}">
</head>
<body>
    <header class="site-header">
        <a href="{{ route('home') }}" id="logo">
          <img src="{{ asset('images/Format=Horizontal, Type=Light, Color=White copy.png') }}" alt="In Situ 360 Logo" id="logo-img">
        </a>
      </header>      

    <!-- Main Title -->
    <h1>YOU ARE VERIFIED</h1>

    <!-- Main Content -->
    <div class="main-content">
        <p>Your email address has been verified. You can now start using In Situ 360.</p>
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
              <a href="{{ route('pagina', 'politicas-de-privacidad') }}" target="_blank" rel="noopener noreferrer">Privacy Policy</a>
              <span>|</span>
              <a href="{{ route('pagina', 'aviso-legal') }}" target="_blank" rel="noopener noreferrer">Legal Notice</a>
            </div>
            <p class="footer-copy">&copy; 2025 In Situ 360</p>
          </div>
        </div>
      </footer>
      
</body>
</html>

