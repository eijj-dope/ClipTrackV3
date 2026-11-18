<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>ClipTrack | ClipTop Barbers</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<header class="top">
  <div class="pole" aria-hidden="true"></div>
  <div class="bar">
    <a class="brand" href="#" data-top="home"><span class="mark">ClipTrack</span><span class="shop">ClipTop Barbers</span></a>
    <nav id="topnav" aria-label="Main"></nav>
  </div>
</header>
<main id="main"></main>
<div class="foot"><span>&copy; ClipTop Barbers. All rights reserved.</span><button type="button" data-top="login" id="footLogin">Staff login</button></div>
<dialog id="modal"></dialog>
<dialog id="lightbox" aria-label="Photo viewer">
  <button type="button" class="lbx" data-lb="close" aria-label="Close photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  <button type="button" class="lbn prev" data-lb="prev" aria-label="Previous photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
  <figure><img alt=""><figcaption><span class="lbcap"></span><span class="lbcount"></span></figcaption></figure>
  <button type="button" class="lbn next" data-lb="next" aria-label="Next photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
</dialog>
<div id="toast" role="status" aria-live="polite"></div>

<script src="{{ asset('js/site-config.js') }}"></script>
<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
