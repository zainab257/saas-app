<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SaaS App') }}</title>
    @vite(['frontend/src/main.js', 'frontend/src/assets/css/app.css'])
</head>
<body class="antialiased">
    <div id="app"></div>
</body>
</html>
