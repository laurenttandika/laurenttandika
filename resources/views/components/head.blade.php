@props(['title' => null])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#722F37">
<title>{{ $title ? $title.' — ' : '' }}{{ $appName }}</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 32'%3E%3Crect x='9.5' y='1' width='5' height='30' rx='1' fill='%23722F37'/%3E%3Crect x='2' y='8.5' width='20' height='5' rx='1' fill='%23722F37'/%3E%3C/svg%3E">
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
