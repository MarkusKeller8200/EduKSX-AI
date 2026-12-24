<!DOCTYPE html>
<html lang="de-CH">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="EduKSX-AI: KI-Assistent der Schule mit offenen Modellen auf eigenem Server oder bei geprüften Schweizer Anbietern.">
        <meta name="robots" content="{{ \EduKSX\Core\Http\SearchIndex::meta(request()) }}">
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="apple-mobile-web-app-title" content="EduKSX-AI">
        <meta name="theme-color" content="#222222">
        {{-- Links zum Setzen des Passworts dürfen nicht als Referrer nach aussen gehen --}}
        <meta name="referrer" content="{{ request()->is('passwort/*') ? 'no-referrer' : 'same-origin' }}">
        @include('partials.color-scheme')
        <meta name="app-version" content="{{ \App\Support\AppVersion::version() }}" data-stage="{{ \App\Support\AppVersion::stage() }}" data-build="{{ \App\Support\AppVersion::build() ?? '' }}">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-background font-sans text-foreground antialiased">
        <div id="neue-version"></div>
        <x-inertia::app />
    </body>
</html>
