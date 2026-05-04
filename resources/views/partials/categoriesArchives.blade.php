<div style="width: 100%;padding-top:20px; overflow-x: auto;padding-left:10px;padding-right:10px; ">
    <h5>Categorías de usuario</h5>
    <table style="width: 100%; display: flex; flex-wrap: wrap;">
        @forelse ($catList as $key => $cat)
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
                <a href="{{ url('/intranet/user-type-categories/' . $cat->user_type_category_id . '/edit') }}" style="color: white; text-decoration: none;">
                    {{ $cat->value }}
                </a>
            </p>
        @empty
            <p>Sin Categorías asociadas</p>
        @endforelse
    </table>
</div>
