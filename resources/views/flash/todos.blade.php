@if ($errors->any() || session()->has('flash_notification'))
    <div style="text-align: center ">
        @include('flash.errors')
        @include('flash.normal')
    </div>
@endif
