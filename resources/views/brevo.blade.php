@extends('layouts.app')
@section('html')
    <html data-wf-page="67346367d0734c72af484793" data-wf-site="67331033726a54a07207bb88">
@endsection
@section('last_head')
    {{-- Aquí estilos solo para esta página --}}
@endsection
@section('content')
    
<section class="section movement">
    <div class="div-block movement"></div>
    <div class="div-block-2"></div>
    <section class="section-3">
      <section class="section-4">
        <div>
          <h1 class="heading-4">Joining the Movement</h1>
          <div class="div-block-26">
            <div class="div-block-27">
              <div class="text-block-4">Exclusive opportunity for a limited time</div>
              <div class="div-block-25 _2">
                <div data-hover="false" data-delay="0" class="dropdown sin w-dropdown">
                  <div class="dropdown-toggle w-dropdown-toggle" style="color: #515157;"><img src="images/interrogation_3916708.svg"
                      loading="lazy" width="10" alt="" class="image-5 invert" style="position: relative;left: 15px;"></div>
                  <nav class="dropdown-list w-dropdown-list">
                    <div class="div-block-18 nuevo">
                      <div class="text-block-3">The app is completely Free. Join the waiting list before the launching day and enjoy 3 months of full access to all paid plans, unlocking premium features at no cost.</div>
                    </div>
                  </nav>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div>
          <div class="w-form">
            <form id="email-form" name="email-form" data-name="Email Form" method="post" action="{{route('send_form')}}"
              data-wf-page-id="67346367d0734c72af484793" data-wf-element-id="7014fe28-e57e-894d-7be4-0b84a813a488">
              @csrf
              <input type="hidden" name="source" value="web">
              <div class="div-block-20 _1">
                <input class="text-field w-input" maxlength="256" name="name"
                  data-name="Name" placeholder="Name*" type="text" id="name" required>
                  <input class="text-field w-input"
                  maxlength="256" name="surname" data-name="Name 5" placeholder="Surname*" type="text" id="name-5" required></div>
              <div class="div-block-20"><input class="text-field _3 w-input" maxlength="256" name="email"
                  data-name="Name 4" placeholder="Email*" type="email" id="name-4" required><select id="Country" name="country"
                  data-name="Country" class="select-field w-select">
                <option value="">Country*</option>
                <option value="Afghanistan">Afghanistan</option>
                <option value="Albania">Albania</option>
                <option value="Algeria">Algeria</option>
                <option value="Andorra">Andorra</option>
                <option value="Angola">Angola</option>
                <option value="Argentina">Argentina</option>
                <option value="Armenia">Armenia</option>
                <option value="Australia">Australia</option>
                <option value="Austria">Austria</option>
                <option value="Azerbaijan">Azerbaijan</option>
                <option value="Bahamas">Bahamas</option>
                <option value="Bahrain">Bahrain</option>
                <option value="Bangladesh">Bangladesh</option>
                <option value="Barbados">Barbados</option>
                <option value="Belarus">Belarus</option>
                <option value="Belgium">Belgium</option>
                <option value="Belize">Belize</option>
                <option value="Benin">Benin</option>
                <option value="Bhutan">Bhutan</option>
                <option value="Bolivia">Bolivia</option>
                <option value="Bosnia and Herzegovina">Bosnia and Herzegovina</option>
                <option value="Botswana">Botswana</option>
                <option value="Brazil">Brazil</option>
                <option value="Brunei">Brunei</option>
                <option value="Bulgaria">Bulgaria</option>
                <option value="Burkina Faso">Burkina Faso</option>
                <option value="Burundi">Burundi</option>
                <option value="Cabo Verde">Cabo Verde</option>
                <option value="Cambodia">Cambodia</option>
                <option value="Cameroon">Cameroon</option>
                <option value="Canada">Canada</option>
                <option value="Chad">Chad</option>
                <option value="Chile">Chile</option>
                <option value="China">China</option>
                <option value="Colombia">Colombia</option>
                <option value="Comoros">Comoros</option>
                <option value="Congo">Congo</option>
                <option value="Costa Rica">Costa Rica</option>
                <option value="Croatia">Croatia</option>
                <option value="Cuba">Cuba</option>
                <option value="Cyprus">Cyprus</option>
                <option value="Czech Republic">Czech Republic</option>
                <option value="Denmark">Denmark</option>
                <option value="Djibouti">Djibouti</option>
                <option value="Dominican Republic">Dominican Republic</option>
                <option value="Ecuador">Ecuador</option>
                <option value="Egypt">Egypt</option>
                <option value="El Salvador">El Salvador</option>
                <option value="Estonia">Estonia</option>
                <option value="Ethiopia">Ethiopia</option>
                <option value="Fiji">Fiji</option>
                <option value="Finland">Finland</option>
                <option value="France">France</option>
                <option value="Gabon">Gabon</option>
                <option value="Gambia">Gambia</option>
                <option value="Georgia">Georgia</option>
                <option value="Germany">Germany</option>
                <option value="Ghana">Ghana</option>
                <option value="Greece">Greece</option>
                <option value="Guatemala">Guatemala</option>
                <option value="Guinea">Guinea</option>
                <option value="Guyana">Guyana</option>
                <option value="Haiti">Haiti</option>
                <option value="Honduras">Honduras</option>
                <option value="Hungary">Hungary</option>
                <option value="Iceland">Iceland</option>
                <option value="India">India</option>
                <option value="Indonesia">Indonesia</option>
                <option value="Iran">Iran</option>
                <option value="Iraq">Iraq</option>
                <option value="Ireland">Ireland</option>
                <option value="Israel">Israel</option>
                <option value="Italy">Italy</option>
                <option value="Jamaica">Jamaica</option>
                <option value="Japan">Japan</option>
                <option value="Jordan">Jordan</option>
                <option value="Kazakhstan">Kazakhstan</option>
                <option value="Kenya">Kenya</option>
                <option value="Kiribati">Kiribati</option>
                <option value="Kuwait">Kuwait</option>
                <option value="Kyrgyzstan">Kyrgyzstan</option>
                <option value="Laos">Laos</option>
                <option value="Latvia">Latvia</option>
                <option value="Lebanon">Lebanon</option>
                <option value="Lesotho">Lesotho</option>
                <option value="Liberia">Liberia</option>
                <option value="Libya">Libya</option>
                <option value="Liechtenstein">Liechtenstein</option>
                <option value="Lithuania">Lithuania</option>
                <option value="Luxembourg">Luxembourg</option>
                <option value="Madagascar">Madagascar</option>
                <option value="Malawi">Malawi</option>
                <option value="Malaysia">Malaysia</option>
                <option value="Maldives">Maldives</option>
                <option value="Mali">Mali</option>
                <option value="Malta">Malta</option>
                <option value="Marshall Islands">Marshall Islands</option>
                <option value="Mauritania">Mauritania</option>
                <option value="Mauritius">Mauritius</option>
                <option value="Mexico">Mexico</option>
                <option value="Moldova">Moldova</option>
                <option value="Monaco">Monaco</option>
                <option value="Mongolia">Mongolia</option>
                <option value="Montenegro">Montenegro</option>
                <option value="Morocco">Morocco</option>
                <option value="Mozambique">Mozambique</option>
                <option value="Myanmar">Myanmar</option>
                <option value="Namibia">Namibia</option>
                <option value="Nauru">Nauru</option>
                <option value="Nepal">Nepal</option>
                <option value="Netherlands">Netherlands</option>
                <option value="New Zealand">New Zealand</option>
                <option value="Nicaragua">Nicaragua</option>
                <option value="Niger">Niger</option>
                <option value="Nigeria">Nigeria</option>
                <option value="North Korea">North Korea</option>
                <option value="Norway">Norway</option>
                <option value="Oman">Oman</option>
                <option value="Pakistan">Pakistan</option>
                <option value="Palau">Palau</option>
                <option value="Panama">Panama</option>
                <option value="Papua New Guinea">Papua New Guinea</option>
                <option value="Paraguay">Paraguay</option>
                <option value="Peru">Peru</option>
                <option value="Philippines">Philippines</option>
                <option value="Poland">Poland</option>
                <option value="Portugal">Portugal</option>
                <option value="Qatar">Qatar</option>
                <option value="Romania">Romania</option>
                <option value="Russia">Russia</option>
                <option value="Rwanda">Rwanda</option>
                <option value="Saint Kitts and Nevis">Saint Kitts and Nevis</option>
                <option value="Saint Lucia">Saint Lucia</option>
                <option value="Saint Vincent and the Grenadines">Saint Vincent and the Grenadines</option>
                <option value="Samoa">Samoa</option>
                <option value="San Marino">San Marino</option>
                <option value="Sao Tome and Principe">Sao Tome and Principe</option>
                <option value="Saudi Arabia">Saudi Arabia</option>
                <option value="Senegal">Senegal</option>
                <option value="Serbia">Serbia</option>
                <option value="Seychelles">Seychelles</option>
                <option value="Sierra Leone">Sierra Leone</option>
                <option value="Singapore">Singapore</option>
                <option value="Slovakia">Slovakia</option>
                <option value="Slovenia">Slovenia</option>
                <option value="Solomon Islands">Solomon Islands</option>
                <option value="Somalia">Somalia</option>
                <option value="South Africa">South Africa</option>
                <option value="South Korea">South Korea</option>
                <option value="Spain">Spain</option>
                <option value="Sri Lanka">Sri Lanka</option>
                <option value="Sudan">Sudan</option>
                <option value="Suriname">Suriname</option>
                <option value="Sweden">Sweden</option>
                <option value="Switzerland">Switzerland</option>
                <option value="Syria">Syria</option>
                <option value="Taiwan">Taiwan</option>
                <option value="Tajikistan">Tajikistan</option>
                <option value="Tanzania">Tanzania</option>
                <option value="Thailand">Thailand</option>
                <option value="Timor-Leste">Timor-Leste</option>
                <option value="Togo">Togo</option>
                <option value="Tonga">Tonga</option>
                <option value="Trinidad and Tobago">Trinidad and Tobago</option>
                <option value="Tunisia">Tunisia</option>
                <option value="Turkey">Turkey</option>
                <option value="Turkmenistan">Turkmenistan</option>
                <option value="Tuvalu">Tuvalu</option>
                <option value="Uganda">Uganda</option>
                <option value="Ukraine">Ukraine</option>
                <option value="United Arab Emirates">United Arab Emirates</option>
                <option value="United Kingdom">United Kingdom</option>
                <option value="United States">United States</option>
                <option value="Uruguay">Uruguay</option>
                <option value="Uzbekistan">Uzbekistan</option>
                <option value="Vanuatu">Vanuatu</option>
                <option value="Vatican City">Vatican City</option>
                <option value="Venezuela">Venezuela</option>
                <option value="Vietnam">Vietnam</option>
                <option value="Yemen">Yemen</option>
                <option value="Zambia">Zambia</option>
                <option value="Zimbabwe">Zimbabwe</option>
          </select></div>
              <div class="div-block-21"><label class="w-checkbox checkbox-field-2"><input type="checkbox" id="checkbox"
                    name="checkbox" data-name="Checkbox" class="w-checkbox-input" required><span
                    class="checkbox-label-2 w-form-label" for="checkbox">
                    <a href="{{ route('pagina', 'politicas-de-privacidad') }}" class="link-3">I have read and accept the Privacy Policy</a> and the <a href="{{ route('pagina', 'aviso-legal') }}" class="link-3">Legal Notice</a>
                  </span></label>
                  <button class="button-4 w-button">Submit</button>
              </div>
            </form>
            <div class="w-form-done">
              <div>Thank you! Your submission has been received!</div>
            </div>
            <div class="w-form-fail">
              <div>Oops! Something went wrong while submitting the form.</div>
            </div>
          </div>
        </div>
      </section>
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
          <a href="https://www.instagram.com/insitu.360/" class="footer-social-link-three w-inline-block"><img src="{{asset('images/insitu360_instagram.svg')}}" loading="lazy"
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
              <a href="{{ route('politicas-de-privacidad') }}" class="w-dropdown-link">Privacy Policy</a>
              <a href="{{ route('cookies') }}" class="w-dropdown-link">Cookies</a>
              <a href="{{ route('aviso-legal') }}" class="w-dropdown-link">Legal Notice</a>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </section>
    </section>
@endsection
@section('javascript')
    <script src="https://d3e54v103j8qbb.cloudfront.net/js/jquery-3.5.1.min.dc5e7f18c8.js?site=67331033726a54a07207bb88"
        type="text/javascript" integrity="sha256-9/aliU8dGd2tb6OSsuzixeV4y/faTqgFtohetphbbj0=" crossorigin="anonymous">
    </script>
    <script src="{{ asset('js/webflow.js') }}" type="text/javascript"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const closeButtons = document.querySelectorAll('.alert .close');

            closeButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    const alertDiv = button.closest('.alert');
                    if (alertDiv) {
                        alertDiv.style.display = 'none';
                    }
                });
            });
        });
    </script>
@endsection
