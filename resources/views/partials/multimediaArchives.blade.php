<div style="width: 100%;padding-top:20px; overflow-x: auto;padding-left:10px;padding-right:10px; ">
    <h5>Tags de usuario</h5>
    <table style="width: 100%; display: flex; flex-wrap: wrap;">
        @forelse ($multiMedia as $key => $media)
            <p style="
                margin-top: 10px; 
                margin-bottom: 10px; 
                margin-right: 5px;
                background-color: #F42EB2; 
                border-radius: 15px; 
                display: inline-block; 
                color: white; 
                padding-top: 5px;
                padding-bottom: 5px; 
                padding-left: 10px; 
                padding-right: 10px; 
                font-weight: 600;
                white-space: nowrap;
            ">
                <a href="{{ url('/intranet/user-labels/' . $media->id . '/edit') }}" style="color: white; text-decoration: none;">
                    {{ $media->value }}
                </a>
            </p>
        @empty
            <p>Sin Tags creados</p>
        @endforelse
    </table>
</div>
