<style>
@media (max-width: 805px) {
  .coming-soon-text{
    display: none;
  }
}
</style>

<div class="navbar-no-shadow">
    <div data-animation="default" data-collapse="none" data-duration="400" data-easing="ease" data-easing2="ease" role="banner" class="navbar-no-shadow-container w-nav">
      <div class="container-regular">
        <div class="navbar-wrapper">
          <a href="{{route('home')}}" aria-current="page" class="navbar-brand w-nav-brand w--current"><img src="{{asset('images/insitu360-white-logo.png')}}" loading="lazy" width="153" sizes="(max-width: 479px) 27vw, (max-width: 991px) 90px, 153px" alt="In Situ 360 White Logo"class="image-2"></a>
          <div style="position: relative;left: 4vw;">
          </div>
          <nav role="navigation" class="nav-menu-wrapper w-nav-menu">
            <a href="{{ route('download.app') }}" class="button-primary w-button" style="font-family: poppins;">Download App</a>
          </nav>
          <div class="menu-button-2 w-nav-button">
            <div class="w-icon-nav-menu"></div>
          </div>
        </div>
      </div>
    </div>
  </div>