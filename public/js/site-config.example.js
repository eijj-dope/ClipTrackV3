// ClipTrack site settings. Edit this file to change the logo, picture, and shop details.
// After saving, refresh the page with Ctrl+F5.
window.SITE = {
  shopName: 'ClipTop Barbers',

  // Your logo (shown at the top left instead of the text). Put the file in the public/images folder.
  // Example: put your file at public/images/logo.png and write 'images/logo.png'. Leave '' to show text.
  logo: '',

  // A picture shown on the landing page INSTEAD OF the booking preview (a photo of the shop, or your logo).
  // Example: 'images/hero.jpg'. Leave '' to keep the booking preview.
  heroImage: '',
  // 'cover' fills the area (best for photos). 'contain' shows the whole picture (best for logos).
  heroFit: 'cover',

  // A background picture for the public pages (landing, booking, staff login).
  // Put the file in public/images, for example 'images/bg.jpg'. Leave '' for the plain background.
  // true = keep the shop name text next to your logo. false = show only the logo (use this if your logo already contains the name).
  showNameWithLogo: true,

  backgroundImage: '',
  // A gradient laid over the picture so the text stays easy to read:
  //   'light' = fades into the page color (default)    'dark' = deep brown fade
  //   'brand' = brown to terracotta (the shop colors)           'none' = the picture only
  backgroundGradient: 'light',
  // How strong the gradient is: 0 = picture only, 1 = almost solid color. Try 0.6 to 0.9.
  backgroundStrength: 0.8,

  // MAP on the landing page. Easiest way: open Google Maps, search your shop, click Share, then
  // "Embed a map", copy the link inside src="..." and paste it here. No API key needed.
  mapEmbedUrl: '',
  // OR just type what to search for, for example 'ClipTop Barbers, Batangas City':
  mapQuery: '',
  // Optional: your own Google Maps link for the "Get directions" button.
  mapLink: '',

  headline: 'Sharp cuts. Booked in a minute.',
  intro: 'ClipTop Barbers is a neighborhood barbershop for classic cuts, fades, and beard trims. Choose your barber and time online, no account needed.',
  address: '123 Sample Street, Batangas City',
  phone: '0917 000 0000'
};
