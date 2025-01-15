<!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

    </head>
    <body class="antialiased">
    @if(!empty($formErrors) || !empty($success))
        <div id="alert" class="p-6">
            @if (!empty($success))
                <div class="alert alert-success alert-dismissible fade show d-flex justify-content-between align-items-sm-center "
                     role="alert">
                    <p style="color: green" class="text-white mb-0">{{ $success }}</p>
                </div>
            @endif
            @if (!empty($formErrors))
                @foreach($formErrors as $error)
                    <div class="alert alert-danger" role="alert">
                        <p style="color: red" class="text-white mb-0">{{ $error['message'] }}</p>
                    </div>
                @endforeach
            @endif
            <a href="{{$fail_url}}">Return to shop</a>
        </div>
    @endif
    </body>
</html>