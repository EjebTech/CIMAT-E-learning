@include('partials.session-alerts')
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul style="margin:0;padding-left:1.2rem;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
