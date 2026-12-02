
<meta charset="utf-8" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Login')</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
<meta content="Coderthemes" name="author" />

<!-- App favicon -->
<link rel="shortcut icon" href="{{asset('adminpanel/assets/images/favicon.ico')}}">

<!-- Theme Config Js -->
<script src="{{asset('adminpanel/assets/js/config.js')}}"></script>

<!-- Vendor css -->
<link href="{{asset('adminpanel/assets/css/vendor.min.css')}}" rel="stylesheet" type="text/css" />

<!-- App css -->
<link href="{{asset('adminpanel/assets/css/app.min.css')}}" rel="stylesheet" type="text/css" id="app-style" />

<!-- Preload the existing Tabler icon font before any menu is painted. -->
<link rel="preload" href="{{ asset('adminpanel/assets/fonts/tabler-icons.woff2') }}?v3.4.0" as="font" type="font/woff2" crossorigin="anonymous">
<!-- Icons css -->
<link href="{{asset('adminpanel/assets/css/icons.min.css')}}" rel="stylesheet" type="text/css" />