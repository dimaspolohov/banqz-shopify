<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $shopDomain ?? Auth::user()->name }}</title>
    <link rel="shortcut icon" href="favicon.ico">
    <link rel="icon" type="image/x-icon" sizes="16x16 32x32" href="favicon.ico">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=League+Spartan:wght@100..900&display=swap" rel="stylesheet">
    <link href="/assets/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-MCw98/SFnGE8fJT3GXwEOngsV7Zt27NXFoaoApmYm81iuXoPkFOJwJ8ERdknLPMO" crossorigin="anonymous">

    <link id="pagestyle" href="/assets/css/app.css?v={{time()}}" rel="stylesheet"/>
</head>
<body class="antialiased">
<header class="pt-3 mt-1 ml-2">
    <div class="container-fluid d-grid gap-3 align-items-center">
        <div class="d-flex align-items-center col-lg-6 mb-2 mb-lg-0 link-body-emphasis text-decoration-none ml-2 mt-2">
            <img alt="logo" class="" src="/assets/img/quidkey.svg">
        </div>
    </div>
</header>

@yield('content')

<footer class="mastfoot text-center">
    <div class="inner">
        <p><a target="_blank" href="https://www.quidkey.com/legal-center/merchant-privacy-policy">Privacy Policy</a>
            <a target="_blank" href="https://www.quidkey.com/legal-center/merchant-terms-and-conditions">Terms and Conditions</a>
            ©2025 BNQZ Inc. All rights reserved.</p>
    </div>
</footer>

@stack('css')

<script src="/assets/js/jquery.min.js"></script>
<script src="/assets/js/popper.min.js" integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49" crossorigin="anonymous"></script>
<script src="/assets/js/bootstrap.min.js" integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy" crossorigin="anonymous"></script>
@stack('js')

</body>
</html>
