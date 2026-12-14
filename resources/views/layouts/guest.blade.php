<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @php

        $host = request()->getHost();

                // Split the host by dots
                $hostParts = explode('.', $host);

                // Check if there's a subdomain and get the first part
                // $subdomain = count($hostParts) > 2 ? $hostParts[0] : null;
                // dd($hostParts[0]);

        @endphp

        @if ($hostParts[0] === "aussiecomm")

        <link rel="icon" href="{{ asset('images/aussiecomm-log.jpg') }}" type="image/png">
        <title>{{ config('Aussiecom Portal', 'Aussiecom Portal') }}</title>
    @else
        <link rel="icon" href="{{ asset('images/Buroserv_Teal_Logo_Final_Icon_RGB.jpg') }}" type="image/png">
        <title>{{ config('Buroflow Portal', 'Buroflow Portal') }}</title>
    @endif
        <link rel="icon" href="{{ asset('images/Buroserv_Teal_Logo_Final_Icon_RGB.jpg') }}" type="image/png">
        <title>{{ config('Buroflow Portal', 'Buroflow Portal') }}</title>

        <!-- Fonts -->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap">

        <!-- Styles -->
        <link rel="stylesheet" href="{{ mix('css/app.css') }}">
		@livewireStyles
        <!-- Scripts -->
        <script src="{{ mix('js/app.js') }}" defer></script>
    </head>
    <body>
        <div class="font-sans text-gray-900 antialiased">
            {{ $slot }}
        </div>
        @livewireScripts
    </body>
</html>
