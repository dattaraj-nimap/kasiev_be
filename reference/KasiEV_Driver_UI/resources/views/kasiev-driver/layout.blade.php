<!doctype html>
<html lang="sw">
<head>
<base href="{{ asset('kasiev-driver') }}/">
<meta name="kasiev-entry" content="@yield('entry')">
<meta name="kasiev-route-base" content="{{ url('kasiev/driver') }}">

<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#172640"><meta name="description" content="Explore the KasiEV Driver and Agent apps for EV leases, collections and arrears."><title>@yield('title') · KasiEV</title>
<link rel="icon" href="brand.webp" type="image/webp"><link rel="stylesheet" href="style.css"><script src="receipt.js" defer></script><link rel="stylesheet" href="landing.css"><script src="landing.js" defer></script><script src="faq.js" defer></script><script src="daily.js" defer></script><script src="launch-mobile.js" defer></script><script src="app.js" defer></script><script src="welcome.js" defer></script>
<link rel="stylesheet" href="polish.css"><script src="splash.js" defer></script></head>
<body>
@yield('screen')
</body>
</html>
