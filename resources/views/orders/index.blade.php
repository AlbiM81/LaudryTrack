<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Pesanan - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="orders-page">
    @include('orders._panel', ['embedded' => false])
</body>
</html>
