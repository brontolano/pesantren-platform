<link rel="canonical" href="{{ url('/') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url('/') }}">
<meta property="og:title" content="pesantren.online · Platform digital untuk pesantren dan lembaga Islam">
<meta property="og:description" content="Pendamping digital dengan ruang kerja modular dan isolasi data per lembaga yang bertumbuh sesuai kesiapan.">
<meta property="og:image" content="{{ asset('images/hero-workspace-social.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
@include('partials.public-structured-data', ['name' => 'pesantren.online · Platform digital untuk pesantren dan lembaga Islam', 'description' => 'Pendamping digital dengan ruang kerja modular dan isolasi data per lembaga yang bertumbuh sesuai kesiapan.', 'url' => url('/')])
