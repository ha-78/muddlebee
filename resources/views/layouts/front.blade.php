<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-section="{{ $section->color() }}"
    data-color="{{ $section->color() }}"
    @if (\App\Enums\Season::current()) data-season="{{ \App\Enums\Season::current()->value }}" @endif
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-theme-script />
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        @hasSection('header')
            <x-site-header>
                @yield('header')
            </x-site-header>
        @else
            <x-site-header :href="url('/')" />
        @endif
        <main class="mx-auto max-w-5xl px-4 py-8">
            @yield('content')
        </main>

        <x-ui.busy-overlay />
    </body>
</html>
