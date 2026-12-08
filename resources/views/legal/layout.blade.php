<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — pesantren.online</title>
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|noto-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/public-home.css'])
</head>
<body class="site-public">

<a class="skip-link" href="#main">Lewati ke isi utama</a>

@include('partials.public-header')

<main id="main" class="public-document-shell" tabindex="-1">
    <article class="public-document">
        @yield('content')
    </article>
</main>

@include('partials.public-footer')

</body>
</html>
