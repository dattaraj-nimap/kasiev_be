<!doctype html>
<html lang="sw">
<head>
<base href="{{ asset('kasiev-agent') }}/">
<meta name="kasiev-entry" content="@yield('entry')">
<meta name="kasiev-route-base" content="{{ url('kasiev/agent') }}">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') · KasiEV</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="agent.css"><script src="faq.js" defer></script><script src="daily.js" defer></script><script src="receipt.js" defer></script><script src="launch-mobile.js" defer></script><script src="agent.js" defer></script><link rel="stylesheet" href="polish.css"><script src="splash.js" defer></script></head>
<body>
@yield('screen')
</body>
</html>
