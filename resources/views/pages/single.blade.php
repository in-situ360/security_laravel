@extends('layouts.app')
@section('meta')
    <meta name="description"
          content="{{$page->title}}">
    <meta name="keywords" content="">
    {{--<meta name="author" content="Raúl Caro Pastorino">--}}
@endsection

@section('title')
    @parent
    - {{$page->title}}
@endsection

@section('content')
<section class="section movement pp">
    <section class="section-3 pp">
        {!! $page->body!!}
    </section>
</section>

<section class="footer-subscribe">
    <div class="">
      <div class="footer-wrapper-three">
        <div class="footer-block-three">
            <a href="{{route('home')}}" class="link-block w-inline-block"><img src="{{asset('images/insitu_logo_pink.png')}}" loading="lazy"
              width="98" sizes="(max-width: 479px) 25px, 98px" alt="In Situ 360 Logo Pink">
            </a>
        </div>
        <div class="footer-social-block-three">
          <a href="https://www.facebook.com/beprep4it?locale=es_ES" class="footer-social-link-three w-inline-block"><img src="{{asset('images/insitu360_facebook.svg')}}" loading="lazy"
            width="23" alt="In Situ 360 Facebook"></a>
          <a href="https://www.instagram.com/in_situ360?igsh=MW51YWF4d3lzOHUydw%3D%3D" class="footer-social-link-three w-inline-block"><img src="{{asset('images/insitu360_instagram.svg')}}" loading="lazy"
              width="23" alt="In Situ 360 Instagram"></a>
          <a href="https://es.pinterest.com/In_Situ360/" class="footer-social-link-three w-inline-block"><img src="{{asset('images/insitu360_pinterest.svg')}}" loading="lazy"
              width="23" alt="In Situ 360 Pinterest"></a>
          <a href="https://www.linkedin.com/company/in-situ360/" class="footer-social-link-three w-inline-block"><img src="{{asset('images/insitu360_linkedin.svg')}}" loading="lazy"
              width="23" alt="In Situ 360 Linkedin"></a>
          <a href="https://www.tiktok.com/@in_situ360" class="footer-social-link-three w-inline-block"><img src="{{asset('images/insitu360_tiktok.svg')}}" loading="lazy"
            width="23" alt="In Situ 360 Tiktok"></a>
          <div class="div-block-17"></div>
          <div data-hover="false" data-delay="0" class="dropdown w-dropdown" >
            <div class="dropdown-toggle w-dropdown-toggle" style="color:#e5e1e6"><img src="{{asset('images/insitu_three_points.svg')}}" loading="lazy" width="10" alt="In Situ Three Points"
                class="image-3"></div>
            <nav class="dropdown-list w-dropdown-list" style="left:-266px">
              <div class="div-block-18">
                <div class="text-block-3">(c) Desarrollado por Xerintel - 2024</div>
              </div>
              <div class="div-block-19"></div>
              <a href="{{ route('pagina', 'politicas-de-privacidad') }}" class="w-dropdown-link">Privacy Policy</a>
              <a href="{{ route('pagina', 'cookies') }}" class="w-dropdown-link">Cookies</a>
              <a href="{{ route('pagina', 'aviso-legal') }}" class="w-dropdown-link">Legal Notice</a>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </section>


@endsection
@section('style')
    @include('layouts.contentbuilder_styles_front')
@endsection
@section('javascript')
<script src="https://d3e54v103j8qbb.cloudfront.net/js/jquery-3.5.1.min.dc5e7f18c8.js?site=67331033726a54a07207bb88" type="text/javascript" integrity="sha256-9/aliU8dGd2tb6OSsuzixeV4y/faTqgFtohetphbbj0=" crossorigin="anonymous"></script>
<script src="{{asset('js/webflow.js')}}" type="text/javascript"></script>
@endsection
