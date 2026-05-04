@extends('layouts.app')
@section('last_head')
    <style>
        .screenshots-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 20px;
            max-width: 80%;
            margin: 0 auto;
        }

        .screenshot-img {
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 8px;
            display: block;
        }

        @media (max-width: 413px) {
            .screenshots-grid {
                grid-template-columns: repeat(2, 1fr);
                width: 80%;
            }
            .section {
                min-height: 1600px;
            }
        }

        @media (min-width: 414px) and (max-width: 760px) {
            .screenshots-grid {
                grid-template-columns: repeat(2, 1fr);
                width: 80%;
            }
            .section {
                min-height: 1800px;
            }
        }
    </style>
@endsection

@section('content')

    <section class="section">
        <div class="div-block sinab">
            <h1 class="heading">The Production<br>and Event<br>Platform</h1>
        </div>
        <div class="div-block-2 sinsb">
            <p class="paragraph-2">SEARCH<br>CONNECT<br>CREW<br>EXPOSE<br>TOP RATED<br>WORKSPACE<br>EFFECTIVELY<br>NEW
                GENERATION<br>GLOBALLY</p>
        </div>
        <section class="section-2">
            <div class="div-block-3"><img src="images/insitu_white_logo.png" loading="lazy" width="173" alt="In Situ White Logo" class="image">
                <div class="div-block-4">
                    <div class="div-block-5">
                        <div class="text-block">Music</div>
                        <div class="div-block-6 rotate"></div>
                    </div>
                    <div class="div-block-5 invert">
                        <div class="text-block">Video &amp; Film</div>
                        <div class="div-block-6 video"></div>
                    </div>
                    <div class="div-block-5">
                        <div class="text-block">Photography</div>
                        <div class="div-block-6 foto"></div>
                    </div>
                    <div class="div-block-5 invert">
                        <div class="text-block">Theater</div>
                        <div class="div-block-6 teatro"></div>
                    </div>
                    <div class="div-block-5">
                        <div class="text-block">Television</div>
                        <div class="div-block-6 tv"></div>
                    </div>
                    <div class="div-block-5 invert">
                        <div class="text-block">Events</div>
                        <div class="div-block-6 event"></div>
                    </div>
                    <div class="div-block-7">
                        <h1 class="heading-2">In your IN SITU<br>Universe</h1>
                        <div class="text-block-2">We are growing everyday</div>
                    </div>
                </div>
            </div>
            <div class="div-block-8">
                <div class="div-block-7 si-se-ve">
                    <h1 class="heading-2 siseve">In your IN SITU Universe</h1>
                    <div class="text-block-2 siseve">We are growing everyday</div>
                </div>

                    <div class="screenshots-grid">
                        <img src="{{ asset('images/in-situ360_connect_with_crew.png') }}" alt="In Situ 360 Connect With Crew" class="screenshot-img">
                        <img src="{{ asset('images/insitu-360_search_crew.png') }}" alt="In Situ 360 Search Crew" class="screenshot-img">
                        <img src="{{ asset('images/insitu_360_no_comissions.png') }}" alt="In Situ 360 No Comissions" class="screenshot-img">
                        <img src="{{ asset('images/insitu_join_for_free.png') }}" alt="In Situ Join For Free" class="screenshot-img">
                        <img src="{{ asset('images/insitu360_workspace.png') }}" alt="In Situ 360 Workspace" class="screenshot-img">
                        <img src="{{ asset('images/insitu360_promote.png') }}" alt="In Situ 360 Promote" class="screenshot-img">
                    </div>


                <a href="{{ route('download.app') }}" class="button-3 grande w-button"
                    style="font-family: poppins; margin-top:40px">DOWNLOAD APP</a>
            </div>
        </section>
    </section>
    <section class="footer-subscribe">
        <div class="">
            <div class="footer-wrapper-three">
                <div class="footer-block-three">
                    <a href="{{ route('home') }}" class="link-block w-inline-block"><img
                            src="{{ asset('images/insitu_logo_pink.png') }}" loading="lazy" width="98"
                            sizes="(max-width: 479px) 25px, 98px" alt="In Situ 360 Logo Pink">
                    </a>
                </div>
                <div class="footer-social-block-three">
                    <a href="https://www.facebook.com/beprep4it?locale=es_ES"
                        class="footer-social-link-three w-inline-block"><img src="{{ asset('images/insitu360_facebook.svg') }}"
                            loading="lazy" width="23" alt="In Situ 360 Facebook"></a>
                    <a href="https://www.instagram.com/insitu.360/"
                        class="footer-social-link-three w-inline-block"><img src="{{ asset('images/insitu360_instagram.svg') }}"
                            loading="lazy" width="23" alt="In Situ 360 Instagram"></a>
                    <a href="https://es.pinterest.com/In_Situ360/" class="footer-social-link-three w-inline-block"><img
                            src="{{ asset('images/insitu360_pinterest.svg') }}" loading="lazy" width="23" alt="In Situ 360 Pinterest"></a>
                    <a href="https://www.linkedin.com/company/in-situ360/"
                        class="footer-social-link-three w-inline-block"><img src="{{ asset('images/insitu360_linkedin.svg') }}"
                            loading="lazy" width="23" alt="In Situ 360 Linkedin"></a>
                    <a href="https://www.tiktok.com/@in_situ360" class="footer-social-link-three w-inline-block"><img
                            src="{{ asset('images/insitu360_tiktok.svg') }}" loading="lazy" width="23" alt="In Situ 360 Tiktok"></a>
                    <div class="div-block-17"></div>
                    <div data-hover="false" data-delay="0" class="dropdown w-dropdown">
                        <div class="dropdown-toggle w-dropdown-toggle" style="color:#e5e1e6"><img
                                src="{{ asset('images/insitu_three_points.svg') }}" loading="lazy" width="10" alt="In Situ Three Points"
                                class="image-3"></div>
                        <nav class="dropdown-list w-dropdown-list" style="left:-266px">
                            <div class="div-block-18">
                                <div class="text-block-3">(c) Desarrollado por Xerintel - 2024</div>
                            </div>
                            <div class="div-block-19"></div>
                            <a href="{{ route('pagina', 'privacy-policy') }}" class="w-dropdown-link">Privacy
                                Policy</a>
                            <a href="{{ route('pagina', 'cookies') }}" class="w-dropdown-link">Cookies</a>
                            <a href="{{ route('pagina', 'aviso-legal') }}" class="w-dropdown-link">Legal Notice</a>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('javascript')
    <script src="https://d3e54v103j8qbb.cloudfront.net/js/jquery-3.5.1.min.dc5e7f18c8.js?site=67331033726a54a07207bb88"
        type="text/javascript" integrity="sha256-9/aliU8dGd2tb6OSsuzixeV4y/faTqgFtohetphbbj0=" crossorigin="anonymous">
    </script>
    <script src="{{ asset('js/webflow.js') }}" type="text/javascript"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const closeButtons = document.querySelectorAll('.alert .close');
            closeButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    const alertDiv = button.closest('.alert');
                    if (alertDiv) {
                        alertDiv.style.display = 'none';
                    }
                });
            });
        });
    </script>
@endsection
