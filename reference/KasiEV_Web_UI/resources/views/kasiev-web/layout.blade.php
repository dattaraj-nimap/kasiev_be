<!doctype html>
<html lang="sw">
<head>
<base href="{{ asset('kasiev-web') }}/">
<meta name="kasiev-entry" content="@yield('entry')">
<meta name="kasiev-route-base" content="{{ url('kasiev/web') }}">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') · KasiEV</title><meta name="description" content="KasiEV EV financing, collections and fleet operations"><link rel="icon" href="brand.webp"><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="polish.css"><link rel="stylesheet" href="editorial.css"><script defer src="data.js"></script><script defer src="expanded-data.js"></script><script defer src="launch-data.js"></script><script defer src="app.js"></script><script defer src="upgrade.js"></script><script defer src="print.js"></script></head>
<body>
@yield('screen')
</body>
</html>
