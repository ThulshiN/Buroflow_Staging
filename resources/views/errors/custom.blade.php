<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Error {{ $status }}</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.2/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
    <div class="bg-white shadow-md rounded-xl p-10 max-w-md text-center">
        <h1 class="text-6xl font-bold text-red-600 mb-4">Error {{ $status }}</h1>
        <p class="text-lg text-gray-700 mb-6">{{ $message }}</p>
        <a href="{{ url()->previous() }}" class="inline-block px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
            Go Back
        </a>
    </div>
</body>
</html>
