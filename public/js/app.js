(function(){
'use strict';

/* ClipTrack front end, connected to the Laravel API (see routes/web.php).
   Data lives in MySQL. This file only shows it and sends changes through the api helper (api.js). */

var $=function(s,el){return (el||document).querySelector(s);};
var esc=function(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});};

var pad=function(n){return String(n).padStart(2,'0');};
var iso=function(d){return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());};
var todayISO=function(){return iso(new Date());};
var parseD=function(s){var p=s.split('-').map(Number);return new Date(p[0],p[1]-1,p[2]);};
var addDays=function(s,n){var d=parseD(s);d.setDate(d.getDate()+n);return iso(d);};
var toMin=function(t){var p=t.split(':').map(Number);return p[0]*60+p[1];};
var fromMin=function(m){return pad(Math.floor(m/60))+':'+pad(m%60);};
var fmtTime=function(t){var p=t.split(':').map(Number);var h=p[0],ap=h>=12?'PM':'AM';h=h%12||12;return h+':'+pad(p[1])+' '+ap;};
var fmtDate=function(s){return parseD(s).toLocaleDateString('en-PH',{weekday:'short',month:'short',day:'numeric'});};
var peso=function(n){return '\u20B1'+Number(n).toLocaleString('en-PH');};
var nowMin=function(){var n=new Date();return n.getHours()*60+n.getMinutes();};
var DAYS=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

/* ---------- Site settings (edit public/js/site-config.js, not this file) ---------- */
// Default wording. The admin can change any of this on the Website page; changes are saved on the server
// and win over these defaults (and over public/js/site-config.js).
var TEXT_DEFAULTS={
  bookLabel:'Request appointment',seeServicesLabel:'See services and prices',finePrint:'Walk-ins welcome. Pay in cash at the shop.',
  galleryTitle:'Fresh from the chair',gallerySub:'Real clients, real cuts, straight from our shop.',
  servicesTitle:'Our services',servicesSub:'Fair prices, paid in cash at the shop after your cut.',
  feedbackTitle:'What our clients say',feedbackSub:'Honest feedback from real visits.',
  teamTitle:'Say hi to the team',teamSub:'We match you with whichever barber is free at your time.',
  stepsTitle:'Booking takes about a minute',stepsSub:'Three easy steps, and you never need an account.',
  step1Title:'Choose',step1Text:'A service and an open time that suits you.',
  step2Title:'Send',step2Text:'Your request with your name, mobile number, and email.',
  step3Title:'Show up',step3Text:'Once the shop confirms. You pay in cash.',
  visitTitle:'Come say hello',
  aboutTitle:'About us',
  aboutText:'We are a neighborhood barbershop built around clean cuts, fair prices and a relaxed time in the chair.\n\nOur barbers take turns, so whoever is free at your time takes care of you. Book online in about a minute and we will confirm your slot. Walk-ins are always welcome.',
  ctaTitle:'Ready for a fresh cut? We would love to see you.',ctaText:'Pick a time that works for you. It only takes a minute.',
  bookTitle:"Let's get you booked in",bookIntro:'No account needed. Tell us a little about you, choose a service, and pick a time that suits you.',
  formDetailsTitle:'Your details',formServiceTitle:'Service',formTimeTitle:'Pick a time',
  labelName:'Full name',labelPhone:'Mobile number',labelEmail:'Email address',labelService:'Service',labelBarber:'Barber',labelDate:'Date',labelTimes:'Available times',
  placeholderName:'Juan Dela Cruz',placeholderPhone:'09XX XXX XXXX',placeholderEmail:'you@example.com',
  bookButton:'Request appointment',bookNote:'Payment is made in cash at the shop. Your request stays pending until staff confirm it.',
  doneTitle:'Request received',doneText:'Thanks, {name}! We have your request, and the shop will confirm your slot soon.'
};
// These may be saved empty on purpose (the line is then hidden). Every other text falls back to its default when empty.
var ALLOW_EMPTY=['phone','address','mapQuery','intro','finePrint','gallerySub','servicesSub','teamSub','feedbackSub','stepsSub','bookIntro','bookNote','ctaText'];
var SITE_BASE=Object.assign({
  shopName:'ClipTop Barbers',
  headline:'Sharp cuts. Booked in a minute.',
  intro:'ClipTop Barbers is a neighborhood barbershop for classic cuts, fades, and beard trims. Choose your service and time online, no account needed.',
  logo:'',heroImage:'',heroFit:'cover',
  backgroundImage:'',backgroundGradient:'light',backgroundStrength:0.8,
  showNameWithLogo:true,
  mapEmbedUrl:'',mapQuery:'',mapLink:'',
  address:'',phone:''
},TEXT_DEFAULTS,window.SITE||{});
var SITE=Object.assign({},SITE_BASE);
function applySite(o){
  SITE=Object.assign({},SITE_BASE);
  Object.keys(o||{}).forEach(function(k){
    var v=o[k];if(typeof v!=='string')return;
    if(v.trim()===''&&ALLOW_EMPTY.indexOf(k)<0)return;
    SITE[k]=v;
  });
}
var img={logo:false,hero:false,bg:false};
function probe(src){
  return new Promise(function(resolve){
    if(!src){resolve(false);return;}
    var i=new Image();i.onload=function(){resolve(true);};i.onerror=function(){resolve(false);};i.src=src;
  });
}
function applyBrand(){
  document.title='ClipTrack | '+SITE.shopName;
  var ft=document.querySelector('.foot span');if(ft)ft.textContent='\u00A9 '+new Date().getFullYear()+' '+SITE.shopName+'. All rights reserved.';
  var b=document.querySelector('.brand');if(!b)return;
  var text='<span class="mark">ClipTrack</span><span class="shop">'+esc(SITE.shopName)+'</span>';
  if(img.logo){
    // The name stays next to the logo unless showNameWithLogo is set to false in site-config.js
    b.classList.add('has-logo');
    b.innerHTML='<img class="logo" src="'+esc(SITE.logo)+'" alt="'+(SITE.showNameWithLogo?'':esc(SITE.shopName))+'">'+(SITE.showNameWithLogo?text:'');
  }else{
    b.classList.remove('has-logo');
    b.innerHTML=text;
  }
}
// Background picture with a gradient over it (set in public/js/site-config.js).
function bgGradient(kind,strength){
  var s=Number(strength);if(isNaN(s))s=0.8;s=Math.max(0,Math.min(1,s));
  var pc=function(x){return Math.round(x*100);},f=function(x){return x.toFixed(2);};
  if(kind==='dark')return 'linear-gradient(180deg,rgba(38,23,14,'+f(s)+') 0%,rgba(38,23,14,'+f(s*0.55)+') 50%,rgba(38,23,14,'+f(s)+') 100%)';
  if(kind==='brand')return 'linear-gradient(135deg,rgba(58,32,20,'+f(s)+') 0%,rgba(200,80,31,'+f(s*0.8)+') 100%)';
  if(kind==='none')return 'linear-gradient(transparent,transparent)';
  // 'light' uses the page color, so it also works when the visitor's device is in dark mode
  return 'linear-gradient(180deg,color-mix(in srgb,var(--bg) '+pc(s)+'%,transparent) 0%,color-mix(in srgb,var(--bg) '+pc(s*0.7)+'%,transparent) 45%,color-mix(in srgb,var(--bg) '+pc(s)+'%,transparent) 100%)';
}
function applyBackground(){
  if(!img.bg)return;
  var l=document.getElementById('bgLayer');
  if(!l){l=document.createElement('div');l.id='bgLayer';l.setAttribute('aria-hidden','true');document.body.insertBefore(l,document.body.firstChild);}
  var root=document.documentElement.style;
  root.setProperty('--bg-image','url("'+String(SITE.backgroundImage).replace(/"/g,'%22')+'")');
  root.setProperty('--bg-gradient',bgGradient(SITE.backgroundGradient,SITE.backgroundStrength));
  document.body.classList.toggle('bg-dark',SITE.backgroundGradient==='dark'||SITE.backgroundGradient==='brand');
}
// The picture shows on the public pages only. The staff dashboard keeps a plain background so tables stay easy to read.
function syncBackground(){document.body.classList.toggle('bg-on',img.bg&&ui.mode!=='app');}
/* ---------- Map (set mapEmbedUrl or mapQuery in public/js/site-config.js) ---------- */
function mapSrc(){
  var u=String(SITE.mapEmbedUrl||'').trim();
  if(u&&/^https:\/\/(www\.google\.com\/maps|maps\.google\.com)/i.test(u))return u;
  var q=String(SITE.mapQuery||'').trim();
  return q?'https://www.google.com/maps?q='+encodeURIComponent(q)+'&output=embed':'';
}
function mapDirectionsUrl(){
  var l=String(SITE.mapLink||'').trim();
  if(/^https:\/\//i.test(l))return l;
  var q=String(SITE.mapQuery||'').trim();
  return q?'https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(q):'';
}
function mapBoxHtml(){
  var src=mapSrc();
  if(!src)return '';
  return '<div class="mapbox has-map"><iframe title="Map showing '+esc(SITE.shopName)+'" src="'+esc(src)+'" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>';
}
function directionsHtml(){
  var u=mapDirectionsUrl();
  return u?'<p style="margin-top:14px"><a class="btn" target="_blank" rel="noopener" href="'+esc(u)+'">Get directions</a></p>':'';
}

var ICONS={
  cal:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
  clock:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  check:'<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
  list:'<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
  grid:'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
  users:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M18 14.8c2 .7 3.2 2.4 3.5 5.2"/>',
  tag:'<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.5"/>',
  shield:'<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
  image:'<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="M4 18l5-5 4 4 3-3 4 4"/>',
  star:'<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
  chart:'<path d="M5 21V11M12 21V4M19 21v-8"/>',
  face:'<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/><path d="M9.5 8.2l1.7 1.7 3.3-3.3"/>',
  pen:'<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
  mail:'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3.5 7l8.5 6 8.5-6"/>'
};
var NAVICO={dashboard:'grid',appointments:'list',schedule:'cal',clients:'users',services:'tag',staff:'clock',messages:'mail',audit:'shield',gallery:'image',website:'pen',security:'face',analytics:'chart',feedback:'star'};
var svgIcon=function(k){return '<svg viewBox="0 0 24 24" aria-hidden="true">'+ICONS[k]+'</svg>';};
var sico=function(k,c){return '<i class="sico c-'+c+'">'+svgIcon(k)+'</i>';};
function greeting(){
  var h=new Date().getHours(),g=h<12?'Good morning':h<18?'Good afternoon':'Good evening';
  var n=String(session&&session.name||'').replace(/\s*\(.*\)/,'').split(' ')[0];
  return g+(n?', '+esc(n):'');
}
function svcIcon(name){
  var n=String(name).toLowerCase(),p;
  if(n.indexOf('color')>=0||n.indexOf('dye')>=0)p='<path d="M12 3c3.6 4 6 6.9 6 10a6 6 0 0 1-12 0c0-3.1 2.4-6 6-10z"/>';
  else if(n.indexOf('beard')>=0||n.indexOf('shave')>=0)p='<rect x="3" y="8" width="14" height="7" rx="2"/><path d="M17 11.5h4M7 8V5M11 8V5"/>';
  else p='<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12"/>';
  return '<svg viewBox="0 0 24 24">'+p+'</svg>';
}

function normPhone(v){
  var d=String(v||'').replace(/[^\d+]/g,'');
  if(d.indexOf('+63')===0)d='0'+d.slice(3);
  else if(d.indexOf('63')===0&&d.length===12)d='0'+d.slice(2);
  return d;
}
var validPhone=function(v){return /^09\d{9}$/.test(normPhone(v));};
var validEmail=function(v){return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v||'').trim());};

/* ---------- Data (loaded from the server) ---------- */
var db={services:[],staff:[],absences:[],closures:[],clients:[],appointments:[],audit:[],messages:{mode:{},items:[]},gallery:[],galleryAll:[],security:null,secAccounts:[],feedback:{average:0,count:0,items:[]},fbAdmin:{stats:{},items:[]}};
var session=null;
var ui={mode:'landing',view:'dashboard',done:null,preview:false};
var filt={q:'',date:'',status:'',staff:''};
// Long lists show 10 rows at a time with Previous / Next buttons underneath.
var PER_PAGE=10,pages={};
function paged(key,list,per){
  per=per||PER_PAGE;
  var count=Math.max(1,Math.ceil(list.length/per));
  var page=Math.min(Math.max(pages[key]||1,1),count);
  pages[key]=page;
  return {rows:list.slice((page-1)*per,page*per),page:page,count:count,total:list.length,per:per};
}
function pagerHtml(key,info){
  if(info.count<2)return '';
  var from=(info.page-1)*info.per+1,to=Math.min(info.total,info.page*info.per);
  return '<nav class="pager" aria-label="More pages"><button type="button" class="btn sm" data-act="pg-prev" data-key="'+key+'"'+(info.page<=1?' disabled':'')+'>Previous</button><span>Showing '+from+' to '+to+' of '+info.total+'</span><button type="button" class="btn sm" data-act="pg-next" data-key="'+key+'"'+(info.page>=info.count?' disabled':'')+'>Next</button></nav>';
}
function redrawList(key){
  if(key==='apt')renderAptTable();
  else if(key==='cli')renderClientTable();
  else if(key==='svc')viewServices();
  else if(key==='msg')viewMessages();
  else if(key==='aud')renderActivity();
  else if(key==='gal')viewGallery();
  else if(key==='sec')viewSecurity();
  else if(key==='fbm')viewFeedback();
  else if(key==='fb'){
    var oldR=$('#reviews');if(!oldR)return;
    var tr=document.createElement('div');tr.innerHTML=reviewsHtml();
    oldR.replaceWith(tr.firstElementChild);
    $('#reviews').scrollIntoView({behavior:'smooth',block:'start'});
    return;
  }
  else if(key==='pub'){
    var old=$('#gallery');if(!old)return;
    var t=document.createElement('div');t.innerHTML=galleryHtml();
    old.replaceWith(t.firstElementChild);
    $('#gallery').scrollIntoView({behavior:'smooth',block:'start'});
    return;
  }
  window.scrollTo({top:0,behavior:'smooth'});
}
var cq={q:''};
var sched={date:todayISO()};

// All ids are kept as text so they compare cleanly with form values.
var normService=function(s){return {id:String(s.id),name:s.name,price:Number(s.price),duration:Number(s.duration),active:s.active!==false};};
var normStaff=function(s){return {id:String(s.id),name:s.name,start:s.start,end:s.end,days:(s.days||[]).map(Number),services:(s.services||[]).map(String)};};
var normApt=function(a){return {id:Number(a.id),clientId:String(a.clientId),serviceId:String(a.serviceId),staffId:String(a.staffId),date:a.date,time:a.time,status:a.status,source:a.source,clientName:a.clientName||'',contact:a.contact||'',email:a.email||'',serviceName:a.serviceName||'',price:Number(a.price||0),duration:Number(a.duration||30),staffName:a.staffName||'',depositAmount:Number(a.depositAmount||0),depositPaid:!!a.depositPaid,depositRef:a.depositRef||'',refundDue:!!a.refundDue,refunded:!!a.refunded,refundRef:a.refundRef||''};};
var normClient=function(c){return {id:String(c.id),name:c.name,contact:c.contact||'',email:c.email||'',visits:Number(c.visits||0),lastVisit:c.lastVisit||'',fav:c.favorites||[]};};

var svc=function(id){return db.services.find(function(s){return s.id===String(id);})||{id:String(id),name:'(removed)',price:0,duration:30,active:false};};
var stf=function(id){return db.staff.find(function(s){return s.id===String(id);})||{name:'(unknown)',days:[],services:[]};};
var apt=function(id){return db.appointments.find(function(a){return a.id===Number(id);});};
var activeServices=function(){return db.services.filter(function(s){return s.active;});};

function loadPublic(){
  return Promise.all([api.get('/services'),api.get('/staff'),api.get('/site').catch(function(){return {};}),api.get('/gallery').catch(function(){return [];}),api.get('/feedback/public').catch(function(){return {average:0,count:0,items:[]};}),api.get('/closures').catch(function(){return [];})]).then(function(r){
    db.services=r[0].map(normService);
    db.staff=r[1].map(normStaff);
    applySite((r[2]&&r[2].settings)||{});
    db.gallery=Array.isArray(r[3])?r[3]:[];
    db.feedback=r[4]||{average:0,count:0,items:[]};
    db.closures=Array.isArray(r[5])?r[5]:[];
  });
}
function loadStaffData(){
  var jobs=[api.get('/appointments'),api.get('/clients')],isAdmin=session.role==='admin';
  if(isAdmin){jobs.push(api.get('/audit'));jobs.push(api.get('/notifications'));jobs.push(api.get('/gallery/admin'));jobs.push(api.get('/security/accounts'));jobs.push(api.get('/feedback/manage'));jobs.push(api.get('/staff/absences'));}
  jobs.push(api.get('/security').catch(function(){return null;}));
  return Promise.all(jobs).then(function(r){
    db.appointments=r[0].map(normApt);
    db.clients=r[1].map(normClient);
    db.audit=r[2]||[];
    db.messages=r[3]||{mode:{},items:[]};
    db.galleryAll=r[4]||[];
    db.secAccounts=r[5]||[];
    db.fbAdmin=r[6]||{stats:{},items:[]};
    db.absences=r[7]||[];
    db.security=r[isAdmin?8:2];
  });
}
function refresh(){
  return loadPublic().then(function(){applyBrand();return session?loadStaffData():null;}).then(function(){render();});
}

// Runs an action and shows a friendly message if the server says no.
function run(fn){
  return Promise.resolve().then(fn).catch(function(e){
    if(e&&e.status===401&&session){session=null;ui.mode='login';render();toast('Your session ended. Please log in again.');return;}
    toast((e&&e.message)||'Something went wrong.');
  });
}
function toast(msg){
  var t=$('#toast');t.textContent=msg;t.classList.add('on');
  clearTimeout(toast._t);toast._t=setTimeout(function(){t.classList.remove('on');},3000);
}

/* ---------- Open time slots (calculated by the server) ---------- */
function fetchSlots(p){
  if(!p.serviceId||!p.date)return Promise.resolve([]);
  var q='/slots?serviceId='+encodeURIComponent(p.serviceId)+'&date='+encodeURIComponent(p.date);
  if(p.allowPast)q+='&allowPast=1';
  if(p.ignoreId)q+='&ignoreId='+encodeURIComponent(p.ignoreId);
  return api.get(q);
}
// Is the whole shop closed on this date? (set by the admin on the Staff and hours page)
function closedOn(date){return (db.closures||[]).filter(function(c){return c.date===date;})[0]||null;}
function closedNoteHtml(){
  var list=(db.closures||[]).filter(function(c){return c.date<=addDays(todayISO(),90);}).slice(0,5);
  if(!list.length)return '';
  return '<p class="hint" style="margin-top:8px">We are closed on: '+list.map(function(c){return esc(fmtDate(c.date))+(c.reason?' ('+esc(c.reason)+')':'');}).join(', ')+'.</p>';
}
function renderSlots(el,params,selected,onPick){
  el._tok=(el._tok||0)+1;var tok=el._tok;el.onclick=null;
  if(!params.serviceId||!params.date){el.innerHTML='<p class="hint">Choose a service and date to see open times.</p>';return;}
  var cl=closedOn(params.date);
  if(cl){el.innerHTML='<p class="empty">The shop is closed on this date'+(cl.reason?' ('+esc(cl.reason)+')':'')+'. Please pick another day.</p>';return;}
  el.innerHTML='<p class="hint">Loading open times...</p>';
  fetchSlots(params).then(function(list){
    if(el._tok!==tok)return;
    var slots=list.map(function(s){return {time:s.time};});
    if(!slots.length){el.innerHTML='<p class="empty">No open times on this date. Try another day.</p>';return;}
    var paint=function(sel){el.innerHTML=slots.map(function(s){return '<button type="button" class="slot'+(s.time===sel?' on':'')+'" data-time="'+s.time+'">'+fmtTime(s.time)+'</button>';}).join('');};
    paint(selected);
    el.onclick=function(e){var b=e.target.closest('.slot');if(!b)return;onPick(b.dataset.time);paint(b.dataset.time);};
  }).catch(function(){
    if(el._tok!==tok)return;
    el.innerHTML='<p class="err">Could not load open times. Check your connection.</p>';
  });
}

function badge(s){return '<span class="badge b-'+s+'">'+s.charAt(0).toUpperCase()+s.slice(1)+'</span>';}
function byTime(a,b){return (a.date+a.time).localeCompare(b.date+b.time);}

function openModal(html){var m=$('#modal');m.innerHTML='<div class="mbody">'+html+'</div>';if(!m.open)m.showModal();}
function closeModal(){var m=$('#modal');if(m.open)m.close();}
function askConfirm(title,msg,yesLabel,onYes){
  openModal('<h2>'+esc(title)+'</h2><p>'+esc(msg)+'</p><div class="mfoot"><button class="btn" data-close>Keep it</button><button class="btn primary" id="yesBtn">'+esc(yesLabel)+'</button></div>');
  $('#yesBtn').onclick=function(){closeModal();onYes();};
}

function render(){
  syncBackground();
  renderTop();
  if(ui.mode==='landing')renderLanding();
  else if(ui.mode==='public')renderBooking();
  else if(ui.mode==='login')renderLogin();
  else if(ui.mode==='feedback')renderFeedback();
  else if(ui.mode==='forgot')renderForgot();
  else if(ui.mode==='reset')renderReset();
  else renderApp();
}
function renderTop(){
  var n=$('#topnav');
  var fl=$('#footLogin');if(fl)fl.style.display=session?'none':'';
  var items;
  if(session&&ui.mode!=='app'){
    items='<button class="btn ghost'+(ui.mode==='landing'?' cur':'')+'" data-top="home">Home</button><button class="btn ghost" data-top="about">About</button><button class="btn ghost'+(ui.mode==='public'?' cur':'')+'" data-top="book">'+esc(SITE.bookLabel)+'</button><button class="btn primary" data-top="back">Back to dashboard</button>';
  }else if(session){
    items='<span class="who">'+esc(session.name)+'<em>'+(session.role==='admin'?'Admin':'Staff')+'</em></span><button class="btn ghost" data-top="pw">Account</button><button class="btn ghost" data-top="logout">Log out</button>';
  }else{
    items='<button class="btn ghost'+(ui.mode==='landing'?' cur':'')+'" data-top="home">Home</button><button class="btn ghost" data-top="about">About</button><button class="btn ghost'+(ui.mode==='public'?' cur':'')+'" data-top="book">'+esc(SITE.bookLabel)+'</button>';
  }
  n.innerHTML=items;
  // Staff pages: a three-line button at the left of the header shows and hides the side menu
  var bar=document.querySelector('.top .bar'),sb=$('#sideBtn');
  if(!sb&&bar){
    sb=document.createElement('button');
    sb.id='sideBtn';sb.type='button';sb.className='menu-btn side-toggle';
    sb.setAttribute('aria-label','Menu');sb.setAttribute('aria-controls','sideNav');
    sb.innerHTML='<span></span><span></span><span></span>';
    bar.insertBefore(sb,bar.firstChild);
  }
  if(sb){sb.hidden=!(session&&ui.mode==='app');}
}
// Side menu (Dashboard, Appointments, ...): open on a computer, hidden behind the three-line button on a phone.
function isMobile(){return window.matchMedia('(max-width:900px)').matches;}
function sideIsOpen(){return isMobile()?!!ui.sideMob:ui.sideDesk!==false;}
function syncSide(){
  var sh=document.querySelector('.shell'),b=$('#sideBtn'),o=sideIsOpen();
  if(sh)sh.classList.toggle('side-open',o);
  if(b)b.setAttribute('aria-expanded',o?'true':'false');
}
function toggleSide(open){
  if(isMobile())ui.sideMob=open;
  else{ui.sideDesk=open;try{localStorage.setItem('ct_side',open?'1':'0');}catch(e){}}
  syncSide();
}
// After the landing page is drawn: jump to the section the person asked for (About)
function scrollToSection(){
  var id=ui.scrollTo;if(!id)return;
  ui.scrollTo='';
  setTimeout(function(){var el=document.getElementById(id);if(el)el.scrollIntoView({behavior:'smooth',block:'start'});},60);
}

/* ---------- Landing page ---------- */
function dayText(days){
  var order=[1,2,3,4,5,6,0],runs=[],cur=null;
  order.forEach(function(d){
    if(days.indexOf(d)>=0){if(cur)cur.end=d;else{cur={start:d,end:d};runs.push(cur);}}
    else cur=null;
  });
  return runs.map(function(r){return r.start===r.end?DAYS[r.start]:DAYS[r.start]+' to '+DAYS[r.end];}).join(', ')||'No days set';
}
function renderLanding(){
  api.get('/next-open').catch(function(){return null;}).then(function(nx){
    if(ui.mode!=='landing')return;
    drawLanding(nx);
  });
}
// The About section: the shop's story (the admin writes it on the Website page) and a few facts from the shop's own data.
function aboutHtml(svs){
  var t=String(SITE.aboutText||'').trim();
  if(!t)return '';
  var paras=t.split(/\n+/).map(function(x){return x.trim();}).filter(Boolean).map(function(x){return '<p>'+esc(x)+'</p>';}).join('');
  var facts=[];
  if(db.staff.length)facts.push([String(db.staff.length),db.staff.length===1?'Barber':'Barbers']);
  if(svs.length){
    facts.push([String(svs.length),svs.length===1?'Service':'Services']);
    facts.push([peso(Math.min.apply(null,svs.map(function(x){return x.price;}))),'Starting price']);
  }
  return '<section class="block about" id="about"><h2>'+esc(SITE.aboutTitle)+'</h2><div class="about-text">'+paras+'</div>'+
    (facts.length?'<div class="about-facts">'+facts.map(function(f){return '<div><b>'+esc(f[0])+'</b><span>'+f[1]+'</span></div>';}).join('')+'</div>':'')+'</section>';
}
// The photo gallery that sits under the headline (the admin manages it on the Gallery page).
function galleryHtml(){
  var g=db.gallery,n=g.length;
  if(!n){
    // No photos yet: show the old single picture from site-config.js if there is one, otherwise nothing.
    return img.hero?'<div class="stage picture"><img class="hero-img'+(SITE.heroFit==='contain'?' contain':'')+'" src="'+esc(SITE.heroImage)+'" alt="'+esc(SITE.shopName)+'"></div>':'';
  }
  var info=paged('pub',g),shown=info.rows.length,start=(info.page-1)*PER_PAGE;
  var tiles=info.rows.map(function(p,k){
    var i=start+k,cap=p.caption||'';
    return '<button type="button" class="tile'+(shown>2&&k%7===0?' big':'')+'" data-gal="'+i+'" aria-label="'+esc(cap?'View photo: '+cap:'View photo '+(i+1)+' of '+n)+'"><img src="'+esc(p.url)+'" alt="'+esc(cap||'Client photo from '+SITE.shopName)+'" loading="lazy" decoding="async">'+(cap?'<span class="cap">'+esc(cap)+'</span>':'')+'</button>';
  }).join('');
  return '<section class="block gallery" id="gallery"><h2>'+esc(SITE.galleryTitle)+'</h2>'+(SITE.gallerySub?'<p class="sub">'+esc(SITE.gallerySub)+'</p>':'')+'<div class="gal'+(shown===1?' n1':shown===2?' n2':'')+'">'+tiles+'</div>'+pagerHtml('pub',info)+'</section>';
}
function drawLanding(nx){
  var svs=activeServices(),open=[],minS=1440,maxE=0;
  db.staff.forEach(function(s){
    s.days.forEach(function(d){if(open.indexOf(d)<0)open.push(d);});
    minS=Math.min(minS,toMin(s.start));maxE=Math.max(maxE,toMin(s.end));
  });
  var hours=db.staff.length?dayText(open)+', '+fmtTime(fromMin(minS))+' to '+fmtTime(fromMin(maxE)):'Hours to be announced';
  var dlabel=function(d){return d===todayISO()?'Today':d===addDays(todayISO(),1)?'Tomorrow':fmtDate(d);};
  var pill=nx?'Next open slot: '+dlabel(nx.date)+', '+fmtTime(nx.time):'Online booking is open';
  var book=esc(SITE.bookLabel);
  var svcHtml=svs.length?'<div class="svc-grid">'+svs.map(function(s){return '<div class="svc-card"><div class="ico" aria-hidden="true">'+svcIcon(s.name)+'</div><div class="meta"><span class="n">'+esc(s.name)+'</span><span class="d">'+s.duration+' min</span></div><span class="p">'+peso(s.price)+'</span></div>';}).join('')+'</div>':'<p class="empty" style="padding:16px 0">Services will be listed here soon.</p>';
  var sub=function(t){return t?'<p class="sub">'+esc(t)+'</p>':'';};
  $('#main').innerHTML='<div class="wrap landing">'+
  '<section class="hero"><span class="pill"><i></i>'+pill+'</span><h1>'+esc(SITE.headline)+'</h1>'+(SITE.intro?'<p class="lead">'+esc(SITE.intro)+'</p>':'')+'<div class="hero-act"><button class="btn primary big" data-top="book">'+book+'</button><a class="btn big" href="#services">'+esc(SITE.seeServicesLabel)+'</a></div>'+(SITE.finePrint?'<p class="fine">'+esc(SITE.finePrint)+'</p>':'')+'</section>'+
  galleryHtml()+
  aboutHtml(svs)+
  '<section class="block" id="services"><h2>'+esc(SITE.servicesTitle)+'</h2>'+sub(SITE.servicesSub)+svcHtml+'</section>'+
  '<section class="block"><h2>'+esc(SITE.teamTitle)+'</h2>'+sub(SITE.teamSub)+'<div class="barbers">'+db.staff.map(function(s){return '<div class="barber"><div class="avatar" aria-hidden="true">'+esc(s.name.charAt(0))+'</div><h3>'+esc(s.name)+'</h3><p class="muted">'+dayText(s.days)+', '+fmtTime(s.start)+' to '+fmtTime(s.end)+'</p><p style="margin-top:10px">'+esc(s.services.map(function(id){return svc(id).name;}).join(', '))+'</p></div>';}).join('')+'</div></section>'+
  reviewsHtml()+
  '<section class="block"><h2>'+esc(SITE.stepsTitle)+'</h2>'+sub(SITE.stepsSub)+'<ol class="steps">'+[1,2,3].map(function(k){return '<li><strong>'+esc(SITE['step'+k+'Title'])+'</strong><br>'+esc(SITE['step'+k+'Text'])+'</li>';}).join('')+'</ol></section>'+
  '<section class="block"><h2>'+esc(SITE.visitTitle)+'</h2><div class="visit'+(mapSrc()?'':' no-map')+'"><div class="info"><dl><dt>Open</dt><dd>'+esc(hours)+'</dd>'+(SITE.address?'<dt>Address</dt><dd>'+esc(SITE.address)+'</dd>':'')+(SITE.phone?'<dt>Phone</dt><dd>'+esc(SITE.phone)+'</dd>':'')+'</dl>'+directionsHtml()+'</div>'+mapBoxHtml()+'</div></section>'+
  '<section class="cta"><h2>'+esc(SITE.ctaTitle)+'</h2>'+(SITE.ctaText?'<p>'+esc(SITE.ctaText)+'</p>':'')+'<button class="btn primary big" data-top="book">'+book+'</button></section>'+
  '</div>';
  scrollToSection();
}

/* ---------- Photo viewer (lightbox) ---------- */
var lb={i:0};
function lbShow(i){
  var g=db.gallery;if(!g.length)return;
  lb.i=(i+g.length)%g.length;
  var p=g[lb.i],d=$('#lightbox'),im=d.querySelector('img');
  im.classList.remove('swap');void im.offsetWidth;im.classList.add('swap');
  im.src=p.url;im.alt=p.caption||'Client photo from '+SITE.shopName;
  d.querySelector('.lbcap').textContent=p.caption||'';
  d.querySelector('.lbcount').textContent=(lb.i+1)+' of '+g.length;
  d.classList.toggle('single',g.length<2);
}
function openLightbox(i){var d=$('#lightbox');if(!d.open)d.showModal();lbShow(i);}

/* ---------- Input limits ---------- */
// An input with data-only="..." removes characters that are not allowed, as the person types or pastes.
//   digits = numbers only | name = letters, spaces, ' . - | email = no spaces
// maxlength on the input stops it from getting too long.
var CLEAN={
  digits:function(v){return v.replace(/\D/g,'');},
  name:function(v){return v.replace(/[^\p{L}\s'.\-]/gu,'').replace(/\s{2,}/g,' ');},
  email:function(v){return v.replace(/\s/g,'');}
};
document.addEventListener('input',function(e){
  var el=e.target,k=el&&el.dataset?el.dataset.only:'';
  if(!k||!CLEAN[k])return;
  var c=CLEAN[k](el.value);
  if(c!==el.value)el.value=c;
});
// Field attributes used in the forms below
var A_NAME=' maxlength="50" data-only="name"';
var A_PHONE=' inputmode="numeric" maxlength="11" data-only="digits"';
var A_EMAIL=' maxlength="100" data-only="email"';

// Shown after booking when a GCash downpayment is needed.
function payBox(p,id){
  return '<div class="back" style="margin-top:16px;background:#E9F3FB;border:1px solid #BCD8EE"><strong>Pay the '+peso(p.amount)+' downpayment by GCash to hold your slot</strong>'+
  '<p style="margin:6px 0 0">GCash number: <strong>'+esc(p.number)+'</strong>'+(p.name?'<br>Account name: <strong>'+esc(p.name)+'</strong>':'')+'</p>'+
  (p.qrUrl?'<p style="text-align:center;margin:12px 0 4px"><img src="'+esc(p.qrUrl)+'" alt="GCash QR code" style="width:200px;max-width:100%;height:auto;border-radius:8px;background:#fff" onerror="this.parentNode.style.display=\'none\'"></p>':'')+
  '<p class="muted" style="margin:8px 0 0">The shop confirms your booking after it receives the payment. Keep your GCash reference number. We also sent these details to your email (reference #'+id+').</p></div>';
}

/* ---------- Public booking ---------- */
var bk={serviceId:'',date:'',time:''};
function renderBooking(){
  if(ui.done){
    var r=ui.done,sv=svc(r.serviceId);
    $('#main').innerHTML='<section class="wrap"><div class="card done" style="max-width:620px"><h2>'+esc(SITE.doneTitle)+'</h2><p>'+esc(SITE.doneText).replace('{name}',esc(String(r.clientName).split(' ')[0]))+'</p><div class="ref">Reference #'+r.id+'</div>'+
    '<dl style="margin:0;display:grid;grid-template-columns:auto 1fr;gap:8px 16px"><dt class="muted">Service</dt><dd style="margin:0">'+esc(sv.name)+' ('+peso(sv.price)+')</dd><dt class="muted">Barber</dt><dd style="margin:0">'+esc(r.staffName)+'</dd>'+(r.email?'<dt class="muted">Email</dt><dd style="margin:0">'+esc(r.email)+'</dd>':'')+'<dt class="muted">When</dt><dd style="margin:0">'+fmtDate(r.date)+', '+fmtTime(r.time)+'</dd><dt class="muted">Status</dt><dd style="margin:0">'+badge('pending')+'</dd></dl>'+
    (r.payment?payBox(r.payment,r.id):'')+
    (r.returning?'<div class="back">Welcome back. We found your profile and linked this booking to your visit history ('+r.prevVisits+' previous visit'+(r.prevVisits===1?'':'s')+').</div>':'<div class="back">A new client profile was created for you.</div>')+
    '<div style="margin-top:18px;display:flex;gap:8px;flex-wrap:wrap"><button class="btn primary" id="again">Request another appointment</button><button class="btn" id="home">Back to home</button></div></div></section>';
    $('#again').onclick=function(){ui.done=null;renderBooking();};
    $('#home').onclick=function(){ui.done=null;ui.mode='landing';render();window.scrollTo(0,0);};
    return;
  }
  bk={serviceId:'',date:todayISO(),time:''};
  $('#main').innerHTML='<section class="wrap"><div class="intro"><h1>'+esc(SITE.bookTitle)+'</h1>'+(SITE.bookIntro?'<p>'+esc(SITE.bookIntro)+'</p>':'')+'</div>'+
  '<div class="book-grid"><form id="bookForm" class="card" novalidate>'+
  '<div class="fsec"><h3><span class="num">1</span>'+esc(SITE.formDetailsTitle)+'</h3><div class="row2"><label>'+esc(SITE.labelName)+'<input id="bName" autocomplete="name"'+A_NAME+' placeholder="'+esc(SITE.placeholderName)+'"></label><label>'+esc(SITE.labelPhone)+'<input id="bPhone" autocomplete="tel"'+A_PHONE+' placeholder="'+esc(SITE.placeholderPhone)+'"></label></div><label>'+esc(SITE.labelEmail)+'<input id="bEmail" type="email" inputmode="email" autocomplete="email"'+A_EMAIL+' placeholder="'+esc(SITE.placeholderEmail)+'"></label></div>'+
  '<div class="fsec"><h3><span class="num">2</span>'+esc(SITE.formServiceTitle)+'</h3><label>'+esc(SITE.labelService)+'<select id="bService"></select></label></div>'+
  '<div class="fsec"><h3><span class="num">3</span>'+esc(SITE.formTimeTitle)+'</h3><label>'+esc(SITE.labelDate)+'<input type="date" id="bDate"></label>'+closedNoteHtml()+'<fieldset><legend>'+esc(SITE.labelTimes)+'</legend><div id="bSlots" class="slots"></div></fieldset></div>'+
  '<p id="bErr" class="err" role="alert"></p>'+
  '<button class="btn primary big" type="submit">'+esc(SITE.bookButton)+'</button></form>'+
  '<aside class="card sum" id="bSum"></aside></div></section>';
  var sSel=$('#bService');
  sSel.innerHTML='<option value="">Choose a service</option>'+activeServices().map(function(s){return '<option value="'+s.id+'">'+esc(s.name)+' - '+peso(s.price)+'</option>';}).join('');
  var dEl=$('#bDate');dEl.min=todayISO();dEl.max=addDays(todayISO(),60);dEl.value=bk.date;
  var refreshSlots=function(){
    renderSlots($('#bSlots'),{serviceId:bk.serviceId,date:bk.date},bk.time,function(t){bk.time=t;refreshSum();});
  };
  var refreshSum=function(){
    var sv=bk.serviceId?svc(bk.serviceId):null;
    $('#bSum').innerHTML='<h3>Your booking</h3><dl><dt>Service</dt><dd>'+(sv?esc(sv.name):'Not chosen yet')+'</dd><dt>Duration</dt><dd>'+(sv?sv.duration+' min':'-')+'</dd><dt>Price</dt><dd>'+(sv?peso(sv.price):'-')+'</dd><dt>Barber</dt><dd>Assigned for you</dd><dt>When</dt><dd>'+(bk.date&&bk.time?fmtDate(bk.date)+', '+fmtTime(bk.time):'Pick a time')+'</dd></dl>'+(SITE.bookNote?'<p class="note">'+esc(SITE.bookNote)+'</p>':'')+'';
  };
  refreshSlots();refreshSum();
  // Open on the next day that has open times (for example on a Sunday when the shop is closed).
  api.get('/next-open').then(function(nx){
    if(!nx||bk.userDate||bk.date===nx.date||!$('#bDate'))return;
    bk.date=nx.date;dEl.value=nx.date;refreshSlots();refreshSum();
  }).catch(function(){});
  sSel.onchange=function(){bk.serviceId=sSel.value;bk.time='';refreshSlots();refreshSum();};
  dEl.onchange=function(){bk.userDate=true;bk.date=dEl.value;bk.time='';refreshSlots();refreshSum();};
  $('#bookForm').onsubmit=function(e){
    e.preventDefault();
    var err=$('#bErr'),btn=this.querySelector('button[type=submit]'),name=$('#bName').value.trim(),phone=$('#bPhone').value,email=$('#bEmail').value.trim();
    if(name.length<2){err.textContent='Enter your full name.';return;}
    if(!validPhone(phone)){err.textContent='Enter a valid mobile number, like 0917 123 4567.';return;}
    if(!validEmail(email)){err.textContent='Enter a valid email address, like you@example.com.';return;}
    if(!bk.serviceId){err.textContent='Choose a service.';return;}
    if(!bk.date||!bk.time){err.textContent='Pick a date and an available time.';return;}
    err.textContent='';btn.disabled=true;
    api.post('/appointments/public',{name:name,contact:phone,email:email,serviceId:bk.serviceId,date:bk.date,time:bk.time})
    .then(function(res){ui.done=res;renderBooking();})
    .catch(function(ex){err.textContent=ex.message;bk.time='';btn.disabled=false;refreshSlots();refreshSum();});
  };
}

/* ---------- Login ---------- */
// Makes the login card lean toward the mouse and moves the pole the other way, for a little depth. Off for reduced motion and touch screens.
function initTilt(){
  var stage=document.querySelector('.login-stage'),card=stage&&stage.querySelector('.tilt');
  if(!stage||!window.matchMedia||matchMedia('(prefers-reduced-motion: reduce)').matches||!matchMedia('(hover: hover)').matches)return;
  var raf=0;
  stage.addEventListener('pointermove',function(e){
    if(raf)return;
    raf=requestAnimationFrame(function(){
      raf=0;
      var r=stage.getBoundingClientRect(),c=card.getBoundingClientRect();
      stage.style.setProperty('--rx',Math.max(-.5,Math.min(.5,(e.clientY-r.top)/r.height-.5)).toFixed(3));
      stage.style.setProperty('--ry',Math.max(-.5,Math.min(.5,(e.clientX-r.left)/r.width-.5)).toFixed(3));
      stage.style.setProperty('--mx',Math.round((e.clientX-c.left)/c.width*100)+'%');
      stage.style.setProperty('--my',Math.round((e.clientY-c.top)/c.height*100)+'%');
    });
  });
  stage.addEventListener('pointerleave',function(){['--rx','--ry'].forEach(function(k){stage.style.setProperty(k,0);});});
}
// Floating barber tools around the login form (decoration only; they move at different depths with the mouse).
function loginFx(){
  var teeth='';for(var k=0;k<24;k++)teeth+='<rect x="'+(9+k*6)+'" y="20" width="3.6" height="'+(k%2?22:25)+'" rx="1.8" fill="url(#bpTeal)"/>';
  var blade='<path d="M60 60 L101 9 L107 14 L68 68 Z" fill="url(#bpSteel)"/><path d="M63 64 L41 90" stroke="url(#bpSteel)" stroke-width="7" stroke-linecap="round"/><circle cx="32" cy="98" r="15" fill="none" stroke="url(#bpRed)" stroke-width="7"/>';
  var sparks=[[8,18,9,3.4,0],[22,70,6,2.6,.8],[31,12,7,4,1.6],[44,86,8,3.1,.4],[58,8,5,2.8,2.1],[66,92,9,3.6,1.2],[78,14,7,3,.2],[88,60,6,2.9,1.9],[93,24,9,3.8,.9],[14,44,5,3.3,2.4],[72,50,5,3.5,1.4],[52,48,4,2.7,.6]]
    .map(function(a){return '<span class="bp-spark" style="left:'+a[0]+'%;top:'+a[1]+'%;--s:'+a[2]+'px;--t:'+a[3]+'s;--dl:'+a[4]+'s"></span>';}).join('');
  return '<div class="bp-fx" aria-hidden="true">'+
    '<svg width="0" height="0" style="position:absolute"><defs>'+
      '<linearGradient id="bpSteel" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F7F9FA"/><stop offset=".5" stop-color="#B4BEC6"/><stop offset="1" stop-color="#76828D"/></linearGradient>'+
      '<linearGradient id="bpBrass" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFF1C9"/><stop offset=".5" stop-color="#D9A64B"/><stop offset="1" stop-color="#8A5E1F"/></linearGradient>'+
      '<linearGradient id="bpTeal" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3AA39B"/><stop offset="1" stop-color="#0F4B47"/></linearGradient>'+
      '<linearGradient id="bpRed" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#E9744F"/><stop offset="1" stop-color="#8F2E12"/></linearGradient>'+
      '<linearGradient id="bpWood" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7A4A2B"/><stop offset="1" stop-color="#3B2214"/></linearGradient>'+
    '</defs></svg>'+
    '<span class="bp-glow warm"></span><span class="bp-glow cool"></span>'+sparks+
    '<div class="fx scis" style="--d:70;--r:-14deg;--bt:6.5s"><svg viewBox="0 0 120 120" width="150" height="150"><g class="sc a">'+blade+'</g><g transform="translate(120 0) scale(-1 1)"><g class="sc b">'+blade+'</g></g><circle cx="60" cy="60" r="5.5" fill="url(#bpBrass)"/></svg></div>'+
    '<div class="fx comb" style="--d:46;--r:12deg;--bt:7.5s;--bd:-2s"><svg viewBox="0 0 160 50" width="170" height="53"><rect x="3" y="3" width="154" height="19" rx="9.5" fill="url(#bpTeal)"/><rect x="10" y="7" width="140" height="3" rx="1.5" fill="#fff" opacity=".28"/>'+teeth+'</svg></div>'+
    '<div class="fx razor" style="--d:90;--r:-8deg;--bt:5.8s;--bd:-1s"><svg viewBox="0 0 170 60" width="190" height="67"><path d="M92 21 L152 19 Q171 22 164 41 Q160 43 92 37 Z" fill="url(#bpSteel)"/><path d="M92 21 L152 19 Q166 20 169 28" fill="none" stroke="#5E6B76" stroke-width="3" stroke-linecap="round"/><path d="M98 33.5 L158 38.5" stroke="#fff" stroke-width="1.4" opacity=".85"/><path d="M104 26 L146 24.5" stroke="#fff" stroke-width="1" opacity=".5"/><rect x="4" y="21" width="92" height="18" rx="9" fill="url(#bpWood)"/><rect x="12" y="25" width="70" height="3" rx="1.5" fill="#fff" opacity=".14"/><circle cx="92" cy="30" r="7" fill="url(#bpBrass)"/><circle cx="92" cy="30" r="2.4" fill="#5b3d14"/></svg></div>'+
  '</div>';
}
function renderLogin(){
  // 3D barber pole next to the form (pure CSS, see "Login 3D" in style.css) + a card that tilts toward the mouse.
  var faces='<i style="--i:0"></i><i style="--i:1"></i><i style="--i:2"></i><i style="--i:3"></i><i style="--i:4"></i><i style="--i:5"></i><i style="--i:6"></i><i style="--i:7"></i><i style="--i:8"></i><i style="--i:9"></i><i style="--i:10"></i><i style="--i:11"></i><i style="--i:12"></i><i style="--i:13"></i><i style="--i:14"></i><i style="--i:15"></i><i style="--i:16"></i><i style="--i:17"></i><i style="--i:18"></i><i style="--i:19"></i>';
  $('#main').innerHTML='<section class="wrap login-stage">'+loginFx()+'<div class="bp-wrap" aria-hidden="true"><div class="bp-scale"><div class="bp-scene"><span class="bp-ball"></span><span class="bp-cap top"></span><div class="bp-pole">'+faces+'</div><span class="bp-shade"></span><span class="bp-cap bottom"></span></div><span class="pole-floor"></span></div></div><div class="tilt"><div class="card login"><span class="login-chip">Staff and admin</span><h1>Welcome back</h1><p class="muted" style="margin:-6px 0 16px">Log in to manage today\'s bookings.</p><form id="loginForm" novalidate><label>Username<input id="lUser" maxlength="30" autocomplete="username"></label><label>Password<input id="lPass" type="password" maxlength="100" autocomplete="current-password"></label><p id="lErr" class="err" role="alert"></p><button class="btn primary" type="submit">Log in</button><p style="margin:14px 0 0;text-align:center"><button type="button" class="btn ghost sm" data-top="forgot">Forgot password?</button></p></form></div></div></section>';
  initTilt();
  try{if(sessionStorage.getItem('ct_idle')){sessionStorage.removeItem('ct_idle');$('#lErr').textContent='You were logged out after 30 minutes without activity. Please log in again.';}}catch(e){}
  $('#loginForm').onsubmit=function(e){
    e.preventDefault();
    var err=$('#lErr');err.textContent='';
    api.post('/auth/login',{username:$('#lUser').value.trim(),password:$('#lPass').value})
    .then(function(u){if(u&&u.needsFace){loginName=u.name;loginFaceStep(u.name);return null;}return afterLogin(u);})
    .catch(function(ex){session=null;err.textContent=ex.message||'Could not log in.';});
  };
}

/* ---------- Forgot / reset password ---------- */
function authCard(html){
  $('#main').innerHTML='<section class="wrap login-stage"><div class="tilt"><div class="card login">'+html+'</div></div></section>';
}
// Step 1: ask for the username or recovery email. The server always gives the same answer.
function renderForgot(){
  authCard('<span class="login-chip">Staff and admin</span><h1>Forgot password?</h1><p class="muted" style="margin:-6px 0 16px">Enter your username or recovery email. We will email you a link to choose a new password.</p><form id="fpForm" novalidate><label>Username or email<input id="fpId" maxlength="120" data-only="email" autocomplete="username"></label><p id="fpErr" class="err" role="alert"></p><button class="btn primary" type="submit">Send reset link</button></form><p style="margin:14px 0 0;text-align:center"><button type="button" class="btn ghost sm" data-top="login">Back to log in</button></p>');
  $('#fpForm').onsubmit=function(e){
    e.preventDefault();
    var err=$('#fpErr'),btn=this.querySelector('button[type=submit]'),v=$('#fpId').value.trim();
    if(!v){err.textContent='Enter your username or recovery email.';return;}
    err.textContent='';btn.disabled=true;
    api.post('/auth/forgot',{identifier:v})
    .then(function(r){
      authCard('<span class="login-chip">Check your email</span><h1>Link on its way</h1><p>'+esc(r.message||'If that account has a recovery email, a reset link is on its way.')+'</p><p class="muted">Nothing arrived? Check your spam folder, or ask the admin to confirm the recovery email on your account.</p><button class="btn primary" data-top="login">Back to log in</button>');
    })
    .catch(function(ex){err.textContent=ex.message||'Could not send the link. Try again.';btn.disabled=false;});
  };
}
// Step 2: the page opened from the email link.
function renderReset(){
  authCard('<p class="hint">Checking your link...</p>');
  api.get('/auth/reset/'+resetToken).then(function(r){
    if(ui.mode!=='reset')return;
    authCard('<span class="login-chip">Reset password</span><h1>Choose a new password</h1><p class="muted" style="margin:-6px 0 16px">Hi '+esc(r.name||'there')+', pick a password you have not used before.</p><form id="rpForm" novalidate><label>New password<input id="rpNew" type="password" maxlength="100" autocomplete="new-password"></label><p class="muted" style="margin:-4px 0 8px;font-size:.85rem">At least 8 characters, with a letter and a number.</p><label>Confirm new password<input id="rpCon" type="password" maxlength="100" autocomplete="new-password"></label><p id="rpErr" class="err" role="alert"></p><button class="btn primary" type="submit">Save new password</button></form>');
    $('#rpForm').onsubmit=function(e){
      e.preventDefault();
      var err=$('#rpErr'),btn=this.querySelector('button[type=submit]');
      var bad=pwProblem($('#rpNew').value);if(bad){err.textContent=bad;return;}
      if($('#rpNew').value!==$('#rpCon').value){err.textContent='The passwords do not match.';return;}
      err.textContent='';btn.disabled=true;
      api.post('/auth/reset',{token:resetToken,password:$('#rpNew').value})
      .then(function(){
        authCard('<span class="login-chip">Done</span><h1>Password updated</h1><p>You can now log in with your new password.</p><button class="btn primary" data-top="login">Go to log in</button>');
      })
      .catch(function(ex){err.textContent=ex.message||'Could not save the password.';btn.disabled=false;});
    };
  }).catch(function(ex){
    if(ui.mode!=='reset')return;
    authCard('<h1>This link did not work</h1><p>'+esc((ex&&ex.message)||'Please ask for a new reset link.')+'</p><button class="btn primary" data-top="forgot">Ask for a new link</button> <button class="btn" data-top="login">Back to log in</button>');
  });
}

/* ---------- App shell ---------- */
// New passwords: 8+ characters with at least one letter and one number (the server checks the same rule).
function pwProblem(v){return (v.length<8||!/[A-Za-z]/.test(v)||!/\d/.test(v))?'Use at least 8 characters, with at least one letter and one number.':'';}
// Warnings at the top of every staff page
function appNotices(){
  var c=$('#content');if(!c)return;
  var html='';
  if(session.defaultPassword)html+='<div class="alertbar" role="alert"><span><strong>Change your starter password.</strong> This account still uses the password it came with. Anyone who knows it can log in.</span><button class="btn sm primary" data-top="pw">Change it now</button></div>';
  if(!session.email)html+='<div class="alertbar soft" role="status"><span><strong>Add a recovery email.</strong> It is needed for "Forgot password?" and for security alerts.</span><button class="btn sm" data-top="pw">Add email</button></div>';
  var cl=closedOn(todayISO());
  if(cl)html+='<div class="alertbar soft" role="status"><span><strong>The shop is marked closed today</strong>'+(cl.reason?' ('+esc(cl.reason)+')':'')+'. Nobody can book today.</span></div>';
  if(html)c.insertAdjacentHTML('afterbegin',html);
}

function renderApp(){
  var items=[['dashboard','Dashboard'],['appointments','Appointments'],['schedule','Schedule'],['clients','Clients'],['analytics','Analytics']];
  if(session.role==='admin')items=items.concat([['services','Services and pricing'],['staff','Staff and hours'],['gallery','Gallery'],['website','Website'],['messages','Messages'],['feedback','Feedback'],['audit','Activity log']]);
  items.push(['security','Face and ID'+(db.security&&db.security.enabled&&!db.security.enrolled?'<i class="navdot" title="Not set up yet"></i>':'')]);
  if(!items.some(function(i){return i[0]===ui.view;}))ui.view='dashboard';
  $('#main').innerHTML='<div class="shell'+(sideIsOpen()?' side-open':'')+'"><div class="side-backdrop" data-side="close"></div><nav class="side" id="sideNav" aria-label="Sections"><div class="side-head"><strong>Menu</strong><button type="button" class="btn sm" data-side="close">Close</button></div>'+items.map(function(i){return '<button class="navb'+(ui.view===i[0]?' cur':'')+'" data-view="'+i[0]+'">'+svgIcon(NAVICO[i[0]])+'<span>'+i[1]+'</span></button>';}).join('')+'</nav><section class="content" id="content"></section></div>';
  ({dashboard:viewDashboard,appointments:viewAppointments,schedule:viewSchedule,clients:viewClients,services:viewServices,staff:viewStaff,gallery:viewGallery,website:viewWebsite,security:viewSecurity,analytics:viewAnalytics,feedback:viewFeedback,messages:viewMessages,audit:viewAudit})[ui.view]();
  appNotices();
  syncSide();
}

function untilLabel(a){
  if(a.date!==todayISO()||(a.status!=='pending'&&a.status!=='confirmed'))return '';
  var diff=toMin(a.time)-nowMin();
  if(diff>60)return '<span class="until">in '+Math.floor(diff/60)+' h '+(diff%60)+' min</span>';
  if(diff>0)return '<span class="until">in '+diff+' min</span>';
  if(diff>-30)return '<span class="until">Starting now</span>';
  return '<span class="until warn">Past start time</span>';
}
function viewDashboard(){
  var t=todayISO();
  var todays=db.appointments.filter(function(a){return a.date===t&&a.status!=='cancelled';}).sort(byTime);
  var pending=db.appointments.filter(function(a){return a.status==='pending';}).sort(byTime);
  var done=todays.filter(function(a){return a.status==='completed';}).length;
  var upcoming=todays.filter(function(a){return a.status==='confirmed';}).length;
  var refunds=db.appointments.filter(function(a){return a.refundDue;});
  // Confirmed bookings whose time has passed (today, or an earlier day) that nobody marked Completed or No-show yet.
  // A client with such a booking cannot book again online until it is marked.
  var overdue=db.appointments.filter(function(a){return a.status==='confirmed'&&(a.date<t||(a.date===t&&toMin(a.time)<nowMin()-30));}).sort(function(x,y){return (x.date+x.time)<(y.date+y.time)?-1:1;});
  var pendHtml=pending.length?pending.slice(0,6).map(function(a){return '<li><div class="l"><strong>'+esc(a.clientName)+'</strong><br><span class="muted">'+esc(a.serviceName)+' with '+esc(a.staffName)+', '+fmtDate(a.date)+' '+fmtTime(a.time)+'</span></div>'+(a.depositAmount>0&&!a.depositPaid?'<button class="btn sm primary" data-act="deposit" data-id="'+a.id+'">Downpayment received</button>':'<button class="btn sm primary" data-act="confirmed" data-id="'+a.id+'">Confirm</button>')+'</li>';}).join(''):'<li><span class="empty">All caught up! New online bookings will show up here.</span></li>';
  var odHtml=overdue.map(function(a){return '<li><div class="l"><strong>'+esc(a.clientName)+'</strong><br><span class="muted">Was due '+(a.date===t?'':fmtDate(a.date)+' ')+fmtTime(a.time)+' with '+esc(a.staffName)+'</span></div><span><button class="btn sm primary" data-act="completed" data-id="'+a.id+'">Complete</button><button class="btn sm" data-act="no-show" data-id="'+a.id+'">No-show</button></span></li>';}).join('');
  var todayHtml=todays.length?todays.map(function(a){return '<li><div class="l"><strong>'+fmtTime(a.time)+'</strong> '+esc(a.clientName)+'<br><span class="muted">'+esc(a.serviceName)+' with '+esc(a.staffName)+'</span></div><span style="text-align:right">'+badge(a.status)+'<br>'+untilLabel(a)+'</span></li>';}).join(''):'<li><span class="empty">A quiet day so far. Walk-ins are always welcome.</span></li>';
  var refHtml=refunds.map(function(a){return '<li><div class="l"><strong>'+esc(a.clientName)+'</strong><br><span class="refund-due">Refund due: '+peso(a.depositAmount)+'</span> <span class="muted">for cancelled #'+a.id+'</span></div><button class="btn sm primary" data-act="refund" data-id="'+a.id+'">Refund sent</button></li>';}).join('');
  if(refunds.length&&!pending.length)pendHtml='';
  var admin=session.role==='admin';
  var salesCard='<div class="card dashlink" data-view="analytics" role="link" tabindex="0" aria-label="Sales for the last 30 days. Open analytics."><div class="sechead"><h2>Sales, last 30 days</h2><span class="more">Open analytics &rarr;</span></div><div id="dSales"><p class="hint">Loading...</p></div></div>';
  var svcCard='<div class="card dashlink" data-view="analytics" role="link" tabindex="0" aria-label="Top services. Open analytics."><div class="sechead"><h2>Top services</h2><span class="more">Analytics &rarr;</span></div><div id="dSvc"><p class="hint">Loading...</p></div></div>';
  var daysCard='<div class="card dashlink" data-view="analytics" role="link" tabindex="0" aria-label="Busiest days. Open analytics."><div class="sechead"><h2>Busiest days</h2><span class="more">Analytics &rarr;</span></div><div id="dDays"><p class="hint">Loading...</p></div></div>';
  $('#content').innerHTML='<div class="head"><div><h1>'+greeting()+'</h1><p class="muted">Here is what is happening at the shop today.</p></div><button class="btn primary" data-act="walkin">Add walk-in</button></div>'+
  '<div class="stats"><div class="stat">'+sico('cal','blue')+'<b>'+todays.length+'</b><span>Bookings today</span></div><div class="stat">'+sico('clock','amber')+'<b>'+pending.length+'</b><span>Pending requests</span></div><div class="stat">'+sico('check','blue')+'<b>'+upcoming+'</b><span>Confirmed, still to come</span></div><div class="stat">'+sico('check','green')+'<b>'+done+'</b><span>Completed today</span></div></div>'+
  '<div class="dash2'+(admin?'':' one')+'">'+salesCard+(admin?dashFeedback():'')+'</div>'+
  '<div class="two"><div class="card"><h2>Needs your attention</h2><ul class="list">'+refHtml+odHtml+pendHtml+'</ul></div><div class="card"><h2>Today\'s bookings</h2><ul class="list">'+todayHtml+'</ul></div></div>'+
  '<div class="dash3'+(admin?'':' c2')+'">'+svcCard+daysCard+(admin?dashActivity():'')+'</div>';
  dashFill();
}

/* ---------- Dashboard overview cards (each one opens the page with the full details) ---------- */
var dash={seq:0,data:null};
function trunc(t,n){t=String(t||'');return t.length>n?t.slice(0,n-1)+'\u2026':t;}
function dashFeedback(){
  var d=db.fbAdmin||{stats:{},items:[]},s=d.stats||{};
  var recent=(d.items||[]).filter(function(i){return !i.removed&&i.comment;}).slice(0,2);
  var body=s.received?'<div class="dashnum"><b>'+Number(s.average).toFixed(1)+'</b>'+starsHtml(Math.round(s.average))+'</div><p class="muted" style="margin:2px 0 10px">Average from '+s.received+' feedback &middot; '+(s.responseRate||0)+'% of clients answered</p>'+
    (recent.length?recent.map(function(i){return '<blockquote class="dashq">\u201C'+esc(trunc(i.comment,90))+'\u201D <span class="muted">by '+esc(i.name)+'</span></blockquote>';}).join(''):'<p class="muted">No written comments yet.</p>'):
    '<p class="empty">No feedback yet. Clients get an email to rate their visit when you mark a booking Completed.</p>';
  return '<div class="card dashlink" data-view="feedback" role="link" tabindex="0" aria-label="Feedback summary. Open feedback."><div class="sechead"><h2>Feedback</h2><span class="more">See all &rarr;</span></div>'+body+'</div>';
}
function dashActivity(){
  var rows=(db.audit||[]).slice(0,5).map(function(l){return '<li><div class="l">'+esc(trunc(l.text,70))+'</div><span class="muted" style="white-space:nowrap">'+new Date(l.ts).toLocaleString('en-PH',{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'})+'</span></li>';}).join('');
  return '<div class="card dashlink" data-view="audit" role="link" tabindex="0" aria-label="Recent activity. Open the activity log."><div class="sechead"><h2>Recent activity</h2><span class="more">Activity log &rarr;</span></div><ul class="list">'+(rows||'<li><span class="empty">Nothing yet.</span></li>')+'</ul></div>';
}
function dashBars(series){
  var W=560,H=150,T=8,B=22,ih=H-T-B,n=series.length,every=Math.ceil(n/6);
  var max=Math.max.apply(null,series.map(function(s){return s.sales;}).concat([1]));
  var step=W/n,bw=Math.max(2,Math.min(30,step*.7)),out='<line x1="0" x2="'+W+'" y1="'+(T+ih)+'" y2="'+(T+ih)+'" class="an-grid"/>';
  series.forEach(function(s,k){
    var h=ih*s.sales/max,x=step*k+(step-bw)/2,y=T+ih-h;
    out+='<rect x="'+x.toFixed(1)+'" y="'+y.toFixed(1)+'" width="'+bw.toFixed(1)+'" height="'+Math.max(h,s.sales>0?2:0).toFixed(1)+'" rx="3" class="an-bar"><title>'+esc(s.label+': '+pesoD(s.sales))+'</title></rect>';
    if(k%every===0)out+='<text x="'+(step*k+step/2).toFixed(1)+'" y="'+(H-6)+'" text-anchor="middle" class="an-tick">'+esc(s.label)+'</text>';
  });
  return '<svg viewBox="0 0 '+W+' '+H+'" class="an-svg" role="img" aria-label="Bar chart of sales per day">'+out+'</svg>';
}
function dashSales(d){
  var k=d.kpi,c=d.change;
  return '<div class="dashnum"><b>'+pesoD(k.sales)+'</b>'+anDelta(c.sales,pesoD(d.previous.sales))+'</div><p class="muted" style="margin:2px 0 8px">'+k.visits+' completed visit'+(k.visits===1?'':'s')+' &middot; '+k.customers+' customer'+(k.customers===1?'':'s')+' &middot; '+pesoD(k.averageSale)+' average per visit</p>'+
    (k.visits?dashBars(d.series):'<p class="empty">No completed visits in the last 30 days yet. Sales appear here when a booking is marked Completed.</p>');
}
function dashSvc(d){
  var list=d.byService.slice(0,3);
  if(!list.length)return '<p class="empty">No sales in the last 30 days.</p>';
  var max=Math.max.apply(null,list.map(function(s){return s.sales;}).concat([1]));
  return list.map(function(s){return '<div class="hbar"><span class="hl">'+esc(s.name)+'</span><div class="ht"><div class="hf" style="width:'+Math.max(2,s.sales/max*100).toFixed(1)+'%"></div></div><span class="hv"><b>'+pesoD(s.sales)+'</b> <span class="muted">'+s.visits+' visit'+(s.visits===1?'':'s')+'</span></span></div>';}).join('');
}
function dashDays(d){
  var rows=d.byDay.slice().sort(function(a,b){return b.bookings-a.bookings;}).slice(0,3);
  if(!rows[0]||!rows[0].bookings)return '<p class="empty">No bookings in the last 30 days.</p>';
  var max=rows[0].bookings;
  return rows.map(function(r){return '<div class="hbar"><span class="hl">'+r.day+'</span><div class="ht"><div class="hf" style="width:'+Math.max(2,r.bookings/max*100).toFixed(1)+'%"></div></div><span class="hv"><b>'+r.bookings+' booking'+(r.bookings===1?'':'s')+'</b></span></div>';}).join('');
}
// Fills the sales, services and days cards: shows the last answer straight away, then updates it.
function dashFill(){
  var seq=++dash.seq,t=todayISO();
  var paint=function(d){
    if(ui.view!=='dashboard'||!$('#dSales'))return;
    $('#dSales').innerHTML=dashSales(d);$('#dSvc').innerHTML=dashSvc(d);$('#dDays').innerHTML=dashDays(d);
  };
  if(dash.data)paint(dash.data);
  api.get('/analytics?from='+addDays(t,-29)+'&to='+t).then(function(d){
    dash.data=d;if(seq===dash.seq)paint(d);
  }).catch(function(){
    if(seq!==dash.seq||dash.data||ui.view!=='dashboard'||!$('#dSales'))return;
    ['#dSales','#dSvc','#dDays'].forEach(function(id){$(id).innerHTML='<p class="muted">Could not load this right now.</p>';});
  });
}

function sortApts(list){
  var t=todayISO();
  var up=list.filter(function(a){return a.date>=t;}).sort(byTime);
  var past=list.filter(function(a){return a.date<t;}).sort(byTime).reverse();
  return up.concat(past);
}
function depLabel(a){
  if(!(a.depositAmount>0))return '';
  if(a.status==='cancelled'){
    if(!a.depositPaid)return '';
    return a.refunded?'<br><span class="muted">Downpayment refunded (ref '+esc(a.refundRef)+')</span>':'<br><span class="refund-due">Refund due: '+peso(a.depositAmount)+'</span>';
  }
  return a.depositPaid?'<br><span class="muted">Downpayment paid'+(a.depositRef?' (ref '+esc(a.depositRef)+')':'')+'</span>':'<br><span class="muted">Waiting for '+peso(a.depositAmount)+' downpayment</span>';
}
function aptActions(a){
  var b=function(act,label,cls){return '<button class="btn sm '+(cls||'')+'" data-act="'+act+'" data-id="'+a.id+'">'+label+'</button>';};
  if(a.status==='pending'){
    var need=a.depositAmount>0&&!a.depositPaid;
    return (need?b('deposit','Downpayment received','primary'):b('confirmed','Confirm','primary')+(a.depositAmount>0?b('undeposit','Not paid'):''))+b('resched','Reschedule')+b('cancelled','Cancel','danger');
  }
  if(a.status==='confirmed')return b('completed','Complete','primary')+b('no-show','No-show')+b('resched','Reschedule')+b('cancelled','Cancel','danger');
  if(a.status==='cancelled'&&a.refundDue)return b('refund','Refund sent','primary');
  return '<span class="muted">No actions</span>';
}
function viewAppointments(){
  $('#content').innerHTML='<div class="head"><h1>Appointments</h1><button class="btn primary" data-act="walkin">Add walk-in</button></div>'+
  '<div class="card filters"><label>Search client<input data-f="q" type="search" maxlength="60" placeholder="Name or number" value="'+esc(filt.q)+'"></label>'+
  '<label>Date<input data-f="date" type="date" value="'+filt.date+'"></label>'+
  '<label>Status<select data-f="status"><option value="">All statuses</option>'+['pending','confirmed','completed','cancelled','no-show'].map(function(s){return '<option value="'+s+'"'+(filt.status===s?' selected':'')+'>'+s.charAt(0).toUpperCase()+s.slice(1)+'</option>';}).join('')+'</select></label>'+
  '<label>Barber<select data-f="staff"><option value="">All barbers</option>'+db.staff.map(function(s){return '<option value="'+s.id+'"'+(filt.staff===s.id?' selected':'')+'>'+esc(s.name)+'</option>';}).join('')+'</select></label>'+
  '<button class="btn ghost" data-act="clearf" style="margin-bottom:14px">Clear filters</button></div>'+
  '<div class="card tablewrap"><table><thead><tr><th>When</th><th>Client</th><th>Service</th><th>Barber</th><th>Source</th><th>Status</th><th>Actions</th></tr></thead><tbody id="aptBody"></tbody></table></div><div id="aptPager"></div><p class="muted" id="aptCount" style="margin-top:8px"></p>';
  renderAptTable();
}
function renderAptTable(){
  var q=filt.q.trim().toLowerCase(),qd=normPhone(filt.q);
  var list=db.appointments.filter(function(a){
    if(q&&a.clientName.toLowerCase().indexOf(q)<0&&a.email.toLowerCase().indexOf(q)<0&&!(qd&&a.contact.indexOf(qd)>=0))return false;
    if(filt.date&&a.date!==filt.date)return false;
    if(filt.status&&a.status!==filt.status)return false;
    if(filt.staff&&a.staffId!==filt.staff)return false;
    return true;
  });
  list=sortApts(list);
  var info=paged('apt',list);$('#aptPager').innerHTML=pagerHtml('apt',info);
  $('#aptBody').innerHTML=list.length?info.rows.map(function(a){
    return '<tr><td><strong>'+fmtTime(a.time)+'</strong><br><span class="muted">'+fmtDate(a.date)+'</span></td><td>'+esc(a.clientName)+'<br><span class="muted">'+esc(a.contact||'No number')+(a.email?'<br>'+esc(a.email):'')+'</span></td><td>'+esc(a.serviceName)+'<br><span class="muted">'+peso(a.price)+', '+a.duration+' min</span></td><td>'+esc(a.staffName)+'</td><td>'+(a.source==='walk-in'?'Walk-in':'Online')+'</td><td>'+badge(a.status)+depLabel(a)+'</td><td class="acts">'+aptActions(a)+'</td></tr>';
  }).join(''):'<tr><td colspan="7"><span class="empty">No appointments match these filters.</span></td></tr>';
  $('#aptCount').textContent=list.length+' appointment'+(list.length===1?'':'s')+' shown';
}

function viewSchedule(){
  var dow=parseD(sched.date).getDay();
  var cols=db.staff.map(function(s){
    var works=s.days.indexOf(dow)>=0;
    var list=db.appointments.filter(function(a){return a.staffId===s.id&&a.date===sched.date&&a.status!=='cancelled';}).sort(byTime);
    var body=!works?'<p class="off">Day off</p>':list.length?list.map(function(a){var cls=a.status==='pending'?'pending':a.status==='completed'?'done':'';return '<div class="blk '+cls+'"><strong>'+fmtTime(a.time)+' to '+fmtTime(fromMin(toMin(a.time)+a.duration))+'</strong><br>'+esc(a.clientName)+'<br><span class="muted">'+esc(a.serviceName)+'</span> '+badge(a.status)+'</div>';}).join(''):'<p class="off">No bookings yet.</p>';
    return '<div class="card col"><h3>'+esc(s.name)+'</h3><span class="muted">'+(works?fmtTime(s.start)+' to '+fmtTime(s.end):'Not working')+'</span>'+body+'</div>';
  }).join('');
  $('#content').innerHTML='<div class="head"><h1>Schedule</h1><div class="pick"><button class="btn" data-act="dprev" aria-label="Previous day">Previous</button><input type="date" id="schedDate" value="'+sched.date+'"><button class="btn" data-act="dnext" aria-label="Next day">Next</button><button class="btn ghost" data-act="dtoday">Today</button></div></div><p class="muted" style="margin-bottom:12px">'+fmtDate(sched.date)+'</p><div class="cols">'+cols+'</div>';
  $('#schedDate').onchange=function(e){if(e.target.value){sched.date=e.target.value;viewSchedule();}};
}

function viewClients(){
  $('#content').innerHTML='<div class="head"><h1>Clients</h1></div><div class="card filters" style="grid-template-columns:1fr"><label>Search clients<input data-f="cq" type="search" maxlength="60" placeholder="Name or contact number" value="'+esc(cq.q)+'"></label></div><div class="card tablewrap"><table><thead><tr><th>Client</th><th>Contact</th><th>Visits</th><th>Last visit</th><th>Frequent services</th><th></th></tr></thead><tbody id="cBody"></tbody></table></div><div id="cPager"></div>';
  renderClientTable();
}
function renderClientTable(){
  var q=cq.q.trim().toLowerCase(),qd=normPhone(cq.q);
  var list=db.clients.filter(function(c){return !q||c.name.toLowerCase().indexOf(q)>=0||c.email.toLowerCase().indexOf(q)>=0||(qd&&c.contact.indexOf(qd)>=0);});
  list.sort(function(a,b){return (b.lastVisit||'').localeCompare(a.lastVisit||'');});
  var info=paged('cli',list);$('#cPager').innerHTML=pagerHtml('cli',info);
  $('#cBody').innerHTML=list.length?info.rows.map(function(c){return '<tr><td><strong>'+esc(c.name)+'</strong></td><td>'+esc(c.contact||'No number')+(c.email?'<br><span class="muted">'+esc(c.email)+'</span>':'')+'</td><td>'+c.visits+'</td><td>'+(c.lastVisit?fmtDate(c.lastVisit):'No visits yet')+'</td><td>'+(c.fav.length?esc(c.fav.join(', ')):'-')+'</td><td><button class="btn sm" data-act="history" data-id="'+c.id+'">View history</button></td></tr>';}).join(''):'<tr><td colspan="6"><span class="empty">No clients match your search.</span></td></tr>';
}
function openHistory(id){
  return api.get('/clients/'+id+'/history').then(function(r){
    var c=r.client,list=r.visits;
    var done=list.filter(function(a){return a.status==='completed';}).length;
    openModal('<h2>'+esc(c.name)+'</h2><p class="muted" style="margin-bottom:12px">'+esc(c.contact||'No number')+(c.email?' &nbsp; '+esc(c.email):'')+' &nbsp; '+done+' completed visit'+(done===1?'':'s')+'</p><ul class="list" style="max-height:50vh;overflow:auto">'+(list.length?list.map(function(a){return '<li><div class="l"><strong>'+fmtDate(a.date)+', '+fmtTime(a.time)+'</strong><br><span class="muted">'+esc(a.serviceName)+' with '+esc(a.staffName)+'</span></div>'+badge(a.status)+'</li>';}).join(''):'<li><span class="empty">No visits recorded.</span></li>')+'</ul><div class="mfoot"><button class="btn" data-close>Close</button></div>');
  });
}

function viewServices(){
  var list=activeServices(),info=paged('svc',list);
  $('#content').innerHTML='<div class="head"><h1>Services and pricing</h1><button class="btn primary" data-act="svc-add">Add service</button></div><div class="card tablewrap"><table><thead><tr><th>Service</th><th>Price</th><th>Duration</th><th></th></tr></thead><tbody>'+(list.length?info.rows.map(function(s){return '<tr><td><strong>'+esc(s.name)+'</strong></td><td>'+peso(s.price)+'</td><td>'+s.duration+' min</td><td><button class="btn sm" data-act="svc-edit" data-id="'+s.id+'">Edit</button><button class="btn sm danger" data-act="svc-del" data-id="'+s.id+'">Remove</button></td></tr>';}).join(''):'<tr><td colspan="4"><span class="empty">No services yet. Add one so clients can book it.</span></td></tr>')+'</tbody></table></div>'+pagerHtml('svc',info)+'<p class="muted" style="margin-top:8px">Services listed here appear on the booking form.</p>';
}
function serviceModal(id){
  var s=id?svc(id):{name:'',price:150,duration:30};
  var durs=[15,30,45,60,75,90,120];
  openModal('<h2>'+(id?'Edit service':'Add service')+'</h2><form id="svcForm" novalidate><label>Service name<input id="fName" maxlength="60" value="'+esc(s.name)+'"></label><div class="row2"><label>Price (PHP)<input id="fPrice" inputmode="numeric" maxlength="6" data-only="digits" value="'+s.price+'"></label><label>Duration<select id="fDur">'+durs.map(function(d){return '<option value="'+d+'"'+(d===s.duration?' selected':'')+'>'+d+' min</option>';}).join('')+'</select></label></div><p class="err" id="fErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Save service</button></div></form>');
  $('#svcForm').onsubmit=function(e){
    e.preventDefault();
    var name=$('#fName').value.trim(),price=Number($('#fPrice').value),dur=Number($('#fDur').value);
    if(!name){$('#fErr').textContent='Enter a service name.';return;}
    if(!(price>=0)||$('#fPrice').value===''){$('#fErr').textContent='Enter a valid price.';return;}
    var body={name:name,price:price,duration:dur};
    (id?api.put('/services/'+id,body):api.post('/services',body))
    .then(function(){closeModal();return refresh();})
    .then(function(){toast('Service saved');})
    .catch(function(ex){$('#fErr').textContent=ex.message;});
  };
}

function closureCard(){
  var list=(db.closures||[]).map(function(c){return '<li><div class="l"><strong>'+esc(fmtDate(c.date))+'</strong>'+(c.reason?'<br><span class="muted">'+esc(c.reason)+'</span>':'')+'</div><button class="btn sm" data-act="close-del" data-id="'+c.id+'">Open again</button></li>';}).join('');
  return '<div class="card" style="margin-bottom:16px"><div class="sechead"><h2>Shop closed dates</h2><button class="btn" data-act="close-add">Close the shop on a date</button></div><p class="muted" style="margin:0 0 6px">Holidays or emergencies. Nobody can book a closed date, online or as a walk-in.</p>'+(list?'<ul class="list">'+list+'</ul>':'<p class="muted">No closed dates coming up.</p>')+'</div>';
}
function shopClosureModal(){
  var t=todayISO();
  openModal('<h2>Close the shop</h2><p class="muted" style="margin-bottom:12px">Bookings already made on these dates are not cancelled. You will be told how many to move or cancel.</p><form id="clForm" novalidate><div class="row2"><label>First date<input type="date" id="clFrom" value="'+t+'" min="'+t+'"></label><label>Last date<input type="date" id="clTo" min="'+t+'"></label></div><p class="muted" style="margin:-4px 0 12px;font-size:.85rem">For a single day, like December 25, leave the last date empty.</p><label>Reason<input id="clWhy" maxlength="60" placeholder="Christmas Day"></label><p class="err" id="clErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Close the shop</button></div></form>');
  $('#clForm').onsubmit=function(e){
    e.preventDefault();
    var from=$('#clFrom').value,to=$('#clTo').value||from;
    if(!from){$('#clErr').textContent='Choose the date.';return;}
    if(to<from){$('#clErr').textContent='The last date must not be before the first date.';return;}
    api.post('/closures',{from:from,to:to,reason:$('#clWhy').value.trim()})
    .then(function(r){
      closeModal();
      return api.get('/closures').then(function(c){db.closures=c;return refresh();}).then(function(){toast('Shop closed. Nobody can book '+(r.days===1?'that date':'those dates')+'.'+(r.affected?' '+r.affected+' booking'+(r.affected===1?' is':'s are')+' already on '+(r.days===1?'that date':'those dates')+': please reschedule or cancel '+(r.affected===1?'it':'them')+'.':''));});
    })
    .catch(function(ex){$('#clErr').textContent=ex.message;});
  };
}
function viewStaff(){
  $('#content').innerHTML='<div class="head"><h1>Staff and hours</h1></div>'+closureCard()+'<p class="muted" style="margin:-4px 0 14px">New bookings are given to a random barber who is working that day, is not marked absent, and has nothing booked at that time.</p><div class="scards">'+db.staff.map(function(s){
    var ab=(db.absences||[]).filter(function(x){return String(x.staffId)===s.id;});
    var abHtml=ab.length?'<ul class="list" style="margin:8px 0">'+ab.map(function(x){return '<li><div class="l"><strong>'+fmtDate(x.date)+'</strong>'+(x.reason?'<br><span class="muted">'+esc(x.reason)+'</span>':'')+'</div><button class="btn sm" data-act="absent-del" data-id="'+x.id+'">Remove</button></li>';}).join('')+'</ul>':'<p class="muted" style="margin:4px 0 8px">No upcoming absences.</p>';
    return '<div class="card"><h2>'+esc(s.name)+'</h2><dl><dt>Hours</dt><dd>'+fmtTime(s.start)+' to '+fmtTime(s.end)+'</dd><dt>Works</dt><dd>'+(s.days.length?s.days.map(function(d){return DAYS[d];}).join(', '):'No days set')+'</dd><dt>Services</dt><dd>'+(s.services.length?esc(s.services.map(function(id){return svc(id).name;}).join(', ')):'None assigned')+'</dd></dl><button class="btn" data-act="staff-edit" data-id="'+s.id+'">Edit hours and services</button><h3 style="margin:16px 0 0;font-size:1rem">Absences</h3>'+abHtml+'<button class="btn" data-act="absent-add" data-id="'+s.id+'">Mark absent</button></div>';
  }).join('')+'</div>';
}
function absentModal(id){
  var s=stf(id),t=todayISO();
  openModal('<h2>Mark '+esc(s.name)+' absent</h2><p class="muted" style="margin-bottom:12px">While absent, '+esc(s.name)+' is not given new bookings on these dates. Their regular day off is set under Edit hours.</p><form id="abForm" novalidate><div class="row2"><label>From<input type="date" id="abFrom" value="'+t+'" min="'+t+'"></label><label>To (optional)<input type="date" id="abTo" min="'+t+'"></label></div><label>Reason (optional)<input id="abWhy" maxlength="120" placeholder="Sick, emergency, leave..."></label><p class="err" id="abErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Save absence</button></div></form>');
  $('#abForm').onsubmit=function(e){
    e.preventDefault();
    var from=$('#abFrom').value,to=$('#abTo').value||from;
    if(!from){$('#abErr').textContent='Choose the first date.';return;}
    if(to<from){$('#abErr').textContent='The last date must not be before the first date.';return;}
    api.post('/staff/'+id+'/absences',{from:from,to:to,reason:$('#abWhy').value.trim()})
    .then(function(r){closeModal();return refresh().then(function(){toast(s.name+' marked absent'+(r.affected?'. '+r.affected+' existing booking'+(r.affected===1?'':'s')+' still assigned to '+s.name+': please reschedule '+(r.affected===1?'it':'them')+'.':'.'));});})
    .catch(function(ex){$('#abErr').textContent=ex.message;});
  };
}
function staffModal(id){
  var s=stf(id),times=[];
  for(var m=360;m<=1320;m+=30)times.push(fromMin(m));
  var opt=function(v){return times.map(function(t){return '<option value="'+t+'"'+(t===v?' selected':'')+'>'+fmtTime(t)+'</option>';}).join('');};
  openModal('<h2>'+esc(s.name)+'</h2><form id="stForm" novalidate><div class="row2"><label>Starts<select id="sStart">'+opt(s.start)+'</select></label><label>Ends<select id="sEnd">'+opt(s.end)+'</select></label></div><fieldset><legend>Working days</legend><div class="checks">'+[1,2,3,4,5,6,0].map(function(d){return '<label><input type="checkbox" name="day" value="'+d+'"'+(s.days.indexOf(d)>=0?' checked':'')+'>'+DAYS[d]+'</label>';}).join('')+'</div></fieldset><fieldset><legend>Services this barber can perform</legend><div class="checks">'+activeServices().map(function(v){return '<label><input type="checkbox" name="svc" value="'+v.id+'"'+(s.services.indexOf(v.id)>=0?' checked':'')+'>'+esc(v.name)+'</label>';}).join('')+'</div></fieldset><p class="err" id="sErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Save changes</button></div></form>');
  $('#stForm').onsubmit=function(e){
    e.preventDefault();
    var a=$('#sStart').value,b=$('#sEnd').value;
    if(toMin(b)<=toMin(a)){$('#sErr').textContent='The end time must be after the start time.';return;}
    var days=[].slice.call(document.querySelectorAll('#stForm input[name=day]:checked')).map(function(x){return Number(x.value);});
    var services=[].slice.call(document.querySelectorAll('#stForm input[name=svc]:checked')).map(function(x){return Number(x.value);});
    api.put('/staff/'+id,{start:a,end:b,days:days,services:services})
    .then(function(){closeModal();return refresh();})
    .then(function(){toast('Staff schedule saved');})
    .catch(function(ex){$('#sErr').textContent=ex.message;});
  };
}

/* ---------- Gallery (admin) ---------- */
// Shrinks a picture in the browser before upload, so phone photos stay small and fast.
function readImage(file,max,quality){
  return new Promise(function(resolve,reject){
    if(!file||!/^image\//.test(file.type)){reject(new Error('That file is not a picture.'));return;}
    var url=URL.createObjectURL(file),im=new Image();
    im.onload=function(){
      var w=im.naturalWidth,h=im.naturalHeight,k=Math.min(1,max/Math.max(w,h));
      var c=document.createElement('canvas');c.width=Math.max(1,Math.round(w*k));c.height=Math.max(1,Math.round(h*k));
      var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(im,0,0,c.width,c.height);
      URL.revokeObjectURL(url);resolve(c.toDataURL('image/jpeg',quality||0.84));
    };
    im.onerror=function(){URL.revokeObjectURL(url);reject(new Error('Could not read that picture. Try a JPG or PNG.'));};
    im.src=url;
  });
}
function viewGallery(){
  var list=db.galleryAll,last=list.length-1,info=paged('gal',list);
  var cards=info.rows.map(function(p,k){
    var i=(info.page-1)*PER_PAGE+k;
    return '<div class="gcard'+(p.visible?'':' off')+'"><div class="gimg"><img src="'+esc(p.url)+'" alt="" loading="lazy">'+(p.visible?'':'<span class="badge b-cancelled">Hidden</span>')+(i===0&&p.visible?'<span class="badge b-confirmed">Featured</span>':'')+'</div><p class="gcap">'+(p.caption?esc(p.caption):'<span class="muted">No caption</span>')+'</p><div class="gbtns"><button class="btn sm" data-act="gal-left" data-id="'+p.id+'" aria-label="Move earlier"'+(i===0?' disabled':'')+'>&larr;</button><button class="btn sm" data-act="gal-right" data-id="'+p.id+'" aria-label="Move later"'+(i===last?' disabled':'')+'>&rarr;</button><button class="btn sm" data-act="gal-edit" data-id="'+p.id+'">Edit</button><button class="btn sm danger" data-act="gal-del" data-id="'+p.id+'">Delete</button></div></div>';
  }).join('');
  $('#content').innerHTML='<div class="head"><div><h1>Gallery</h1><p class="muted">Photos of your clients, shown on the home page. The first photo is shown biggest.</p></div><div><button class="btn" data-act="view-site">View website</button> <button class="btn primary" data-act="gal-add">Add photos</button></div></div>'+
  (list.length?'<div class="gadmin">'+cards+'</div>'+pagerHtml('gal',info)+'<p class="muted" style="margin-top:12px">New photos are added to the front. Use the arrows to change the order.</p>':'<div class="card"><p class="empty">No photos yet. Add your first one and it will show on the home page.</p></div>')+
  '<input type="file" id="galFile" accept="image/*" multiple hidden>';
  $('#galFile').onchange=function(e){var f=[].slice.call(e.target.files);e.target.value='';uploadPhotos(f);};
}
function uploadPhotos(fileList){
  var files=[].slice.call(fileList).reverse(); // so the first picture you pick ends up first
  if(!files.length)return;
  var ok=0,bad=0,why='',total=files.length;
  var next=function(i){
    if(i>=files.length){
      return refresh().then(function(){toast(ok+' photo'+(ok===1?'':'s')+' added'+(bad?'. '+bad+' failed: '+why:''));});
    }
    toast('Uploading photo '+(i+1)+' of '+total+'...');
    return readImage(files[i],1400).then(function(d){return api.post('/gallery',{image:d,caption:''});})
    .then(function(){ok++;}).catch(function(e){bad++;why=e.message;}).then(function(){return next(i+1);});
  };
  return run(function(){return next(0);});
}
function galleryModal(id){
  var p=db.galleryAll.find(function(x){return String(x.id)===String(id);});if(!p)return;
  openModal('<h2>Edit photo</h2><form id="gForm" novalidate><div class="gprev"><img id="gPrev" src="'+esc(p.url)+'" alt=""></div><label>Caption (optional)<input id="gCap" maxlength="140" value="'+esc(p.caption)+'" placeholder="For example: Skin fade for Marco"></label><label>Replace the picture (optional)<input id="gFile" type="file" accept="image/*"></label><div class="checks" style="margin-bottom:14px"><label><input type="checkbox" id="gVis"'+(p.visible?' checked':'')+'>Show on the website</label></div><p class="err" id="gErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Save photo</button></div></form>');
  $('#gFile').onchange=function(e){var f=e.target.files[0];if(f)$('#gPrev').src=URL.createObjectURL(f);};
  $('#gForm').onsubmit=function(e){
    e.preventDefault();
    var f=$('#gFile').files[0],btn=this.querySelector('button[type=submit]');btn.disabled=true;
    (f?readImage(f,1400):Promise.resolve(null)).then(function(d){
      var body={caption:$('#gCap').value.trim(),visible:$('#gVis').checked};
      if(d)body.image=d;
      return api.put('/gallery/'+id,body);
    }).then(function(){closeModal();return refresh();}).then(function(){toast('Photo saved');})
    .catch(function(ex){$('#gErr').textContent=ex.message;btn.disabled=false;});
  };
}
function moveGallery(id,dir){
  var ids=db.galleryAll.map(function(x){return x.id;}),i=ids.indexOf(Number(id)),j=i+dir;
  if(i<0||j<0||j>=ids.length)return Promise.resolve();
  var t=ids[i];ids[i]=ids[j];ids[j]=t;
  return api.post('/gallery/reorder',{ids:ids}).then(function(){return refresh();});
}

/* ---------- Website text (admin) ---------- */
// [key, label, max length, 'a' for a long text box, hint]. The limits match app/Models/SiteSetting.php.
var WEB_ONLY={gcashNumber:'digits',downpayment:'digits',gcashName:'name'};
var WEB=[
 {t:'Shop details',d:'Your shop name shows at the top of every page, in the browser tab, and in booking emails.',f:[['shopName','Shop name',80],['phone','Phone number',40],['address','Address',160],['mapQuery','Map location',200,'','An address or coordinates. Leave empty to hide the map.']]},
 {t:'Downpayment (GCash)',d:'Online bookings must send this downpayment before staff can confirm them. It is emailed to the client and shown after booking. Leave the GCash number empty, or the amount at 0, to switch it off. Put your GCash QR picture in the file public/images/gcash-qr.png.',f:[['gcashNumber','GCash number',11,'','11 digits, starting with 09'],['gcashName','GCash account name',60],['downpayment','Downpayment amount (PHP)',6,'','Whole pesos, for example 100']]},
 {t:'Top of the home page',f:[['headline','Headline',120],['intro','Intro text',500,'a'],['bookLabel','Main button',40],['seeServicesLabel','Second button',40],['finePrint','Small line under the buttons',160]]},
 {t:'About us',d:'The story in the About section of the home page. Press Enter twice to start a new paragraph.',f:[['aboutTitle','About heading',80],['aboutText','About text',900,'a']]},
 {t:'Home page sections',d:'Leave a short description empty to hide it.',f:[['galleryTitle','Gallery title',80],['gallerySub','Gallery description',200],['servicesTitle','Services title',80],['servicesSub','Services description',200],['teamTitle','Team title',80],['teamSub','Team description',200],['feedbackTitle','Feedback title',80],['feedbackSub','Feedback description',200],['visitTitle','Visit title',80]]},
 {t:'Booking steps',f:[['stepsTitle','Steps title',80],['stepsSub','Steps description',200],['step1Title','Step 1 title',40],['step1Text','Step 1 text',160],['step2Title','Step 2 title',40],['step2Text','Step 2 text',160],['step3Title','Step 3 title',40],['step3Text','Step 3 text',160]]},
 {t:'Bottom banner',f:[['ctaTitle','Banner title',120],['ctaText','Banner text',200]]},
 {t:'Booking form',d:'The words clients see on the booking page.',f:[['bookTitle','Page title',80],['bookIntro','Intro text',300,'a'],['formDetailsTitle','Section 1 title',60],['formServiceTitle','Section 2 title',60],['formTimeTitle','Section 3 title',60],['labelName','Name field',40],['placeholderName','Name example',60],['labelPhone','Mobile field',40],['placeholderPhone','Mobile example',60],['labelEmail','Email field',40],['placeholderEmail','Email example',60],['labelService','Service field',40],['labelDate','Date field',40],['labelTimes','Times heading',40],['bookButton','Send button',40],['bookNote','Note beside the summary',300,'a']]},
 {t:'After booking',f:[['doneTitle','Thank-you title',60],['doneText','Thank-you message',300,'a','Write {name} where the client\'s first name should appear.']]}
];
function viewWebsite(){
  var groups=WEB.map(function(g){
    var fields=g.f.map(function(f){
      var long=f[3]==='a',val=SITE[f[0]]==null?'':String(SITE[f[0]]),def=TEXT_DEFAULTS[f[0]]||'';
      var input=long?'<textarea id="w_'+f[0]+'" rows="3" maxlength="'+f[2]+'">'+esc(val)+'</textarea>':'<input id="w_'+f[0]+'" maxlength="'+f[2]+'"'+(WEB_ONLY[f[0]]?' data-only="'+WEB_ONLY[f[0]]+'"'+(WEB_ONLY[f[0]]==='digits'?' inputmode="numeric"':''):'')+' value="'+esc(val)+'"'+(def?' placeholder="'+esc(def)+'"':'')+'>';
      return '<label'+(long?' class="full"':'')+'>'+esc(f[1])+input+(f[4]?'<span class="hint">'+esc(f[4])+'</span>':'')+'</label>';
    }).join('');
    return '<div class="card wgroup"><h2>'+esc(g.t)+'</h2>'+(g.d?'<p class="muted" style="margin:4px 0 14px">'+esc(g.d)+'</p>':'')+'<div class="wgrid">'+fields+'</div></div>';
  }).join('');
  $('#content').innerHTML='<div class="head"><div><h1>Website</h1><p class="muted">Change the words on the home page and the booking form. Changes show right after you save.</p></div><button class="btn" data-act="view-site">View website</button></div>'+groups+
  '<div class="savebar"><p id="wErr" class="err" role="alert"></p><button class="btn" data-act="web-reset">Reset to defaults</button><button class="btn primary" data-act="web-save">Save changes</button></div>';
}
function saveWebsite(){
  var settings={};
  WEB.forEach(function(g){g.f.forEach(function(f){var el=$('#w_'+f[0]);if(el)settings[f[0]]=el.value.trim();});});
  var missing=['shopName','headline','bookLabel','bookButton'].filter(function(k){return !settings[k];});
  if(missing.length){$('#wErr').textContent='Fill in the shop name, headline, main button and send button.';return Promise.resolve();}
  if(settings.gcashNumber&&!/^09\d{9}$/.test(settings.gcashNumber)){$('#wErr').textContent='The GCash number must be 11 digits and start with 09.';return Promise.resolve();}
  $('#wErr').textContent='';
  return api.put('/site',{settings:settings}).then(function(){return refresh();}).then(function(){toast('Website updated');});
}

/* ---------- Messages (admin): texts and emails sent to clients ---------- */
var EVENT_LABEL={refunded:'Refund sent',received:'Request received',confirmed:'Confirmed',cancelled:'Cancelled',rescheduled:'Rescheduled',reminder:'Reminder',feedback:'Feedback request'};
function msgStatus(st){
  var cls=st==='sent'?'b-confirmed':st==='logged'?'b-pending':st==='failed'?'b-no-show':'b-cancelled';
  var label=st==='sent'?'Sent':st==='logged'?'Logged':st==='failed'?'Failed':'Skipped';
  return '<span class="badge '+cls+'">'+label+'</span>';
}
function viewMessages(){
  var items=((db.messages&&db.messages.items)||[]).filter(function(l){return l.event!=='test';});
  var info=paged('msg',items);
  var rows=info.rows.map(function(l){
    var text=String(l.message||'');
    return '<tr><td>'+new Date(l.ts).toLocaleString('en-PH',{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'})+'</td><td>'+(l.channel==='sms'?'SMS':'Email')+'</td><td>'+esc(l.to)+'</td><td>'+esc(EVENT_LABEL[l.event]||l.event)+'</td><td>'+msgStatus(l.status)+'</td><td>'+esc(text.length>110?text.slice(0,110)+'...':text)+(l.error?'<br><span class="muted" style="color:var(--red)">'+esc(l.error)+'</span>':'')+'</td></tr>';
  }).join('');
  $('#content').innerHTML='<div class="head"><div><h1>Messages</h1><p class="muted">Emails sent to clients about their bookings.</p></div></div>'+
  '<div class="card tablewrap"><table><thead><tr><th>When</th><th>Type</th><th>To</th><th>Event</th><th>Status</th><th>Message</th></tr></thead><tbody>'+(rows||'<tr><td colspan="6"><span class="empty">No messages yet. They will show up here after a client books.</span></td></tr>')+'</tbody></table></div>'+pagerHtml('msg',info);
}

// Activity log (the old "Audit log"): who did what, with filters.
var ACT_TYPES=[['appointments','Appointments and payments'],['account','Logins and accounts'],['staff','Staff and schedule'],['services','Services and prices'],['website','Website'],['gallery','Gallery'],['feedback','Feedback'],['messages','Messages'],['other','Other']];
var ACT_PERIODS=[['all','All time'],['today','Today'],['7d','Last 7 days'],['30d','Last 30 days'],['month','This month'],['custom','Custom dates']];
var alog={preset:'all',from:'',to:'',actor:'',type:'',q:'',seq:0,items:[],total:0,actors:[]};
function actRange(){
  var t=todayISO(),d=parseD(t);
  if(alog.preset==='today')return [t,t];
  if(alog.preset==='7d')return [addDays(t,-6),t];
  if(alog.preset==='30d')return [addDays(t,-29),t];
  if(alog.preset==='month')return [iso(new Date(d.getFullYear(),d.getMonth(),1)),t];
  if(alog.preset==='custom')return [alog.from,alog.to];
  return ['',''];
}
function actorOptions(){
  var list=alog.actors.length?alog.actors:Array.from(new Set((db.audit||[]).map(function(l){return l.user;})));
  return '<option value="">Everyone</option>'+list.map(function(n){return '<option value="'+esc(n)+'"'+(alog.actor===n?' selected':'')+'>'+esc(n)+'</option>';}).join('');
}
function viewAudit(){
  var custom=alog.preset==='custom';
  $('#content').innerHTML='<div class="head"><div><h1>Activity log</h1><p class="muted">Who did what in the system. Use the filters to find something.</p></div></div>'+
  '<div class="card anbar"><div class="anrange">'+
    '<label>When<select id="actPeriod">'+ACT_PERIODS.map(function(p){return '<option value="'+p[0]+'"'+(alog.preset===p[0]?' selected':'')+'>'+p[1]+'</option>';}).join('')+'</select></label>'+
    (custom?'<label>From<input type="date" id="actFrom" value="'+alog.from+'"></label><label>To<input type="date" id="actTo" value="'+alog.to+'"></label>':'')+
    '<label>Person<select id="actWho">'+actorOptions()+'</select></label>'+
    '<label>Type<select id="actType"><option value="">All types</option>'+ACT_TYPES.map(function(t){return '<option value="'+t[0]+'"'+(alog.type===t[0]?' selected':'')+'>'+t[1]+'</option>';}).join('')+'</select></label>'+
    '<label>Search<input id="actQ" type="search" maxlength="60" placeholder="Words in the activity" value="'+esc(alog.q)+'"></label>'+
    '<button type="button" class="btn" data-act="act-clear">Clear filters</button>'+
  '</div></div><div id="actBody"><p class="hint">Loading...</p></div>';
  var reload=function(){pages.aud=1;loadActivity();};
  $('#actPeriod').onchange=function(){alog.preset=this.value;pages.aud=1;viewAudit();};
  if(custom){var ch=function(){alog.from=$('#actFrom').value;alog.to=$('#actTo').value;reload();};$('#actFrom').onchange=ch;$('#actTo').onchange=ch;}
  $('#actWho').onchange=function(){alog.actor=this.value;reload();};
  $('#actType').onchange=function(){alog.type=this.value;reload();};
  var timer;
  $('#actQ').oninput=function(){var v=this.value.trim();clearTimeout(timer);timer=setTimeout(function(){alog.q=v;reload();},300);};
  loadActivity();
}
function loadActivity(){
  var seq=++alog.seq,r=actRange(),qs=[];
  if(r[0])qs.push('from='+r[0]);if(r[1])qs.push('to='+r[1]);
  if(alog.actor)qs.push('actor='+encodeURIComponent(alog.actor));
  if(alog.type)qs.push('type='+alog.type);
  if(alog.q)qs.push('q='+encodeURIComponent(alog.q));
  api.get('/audit/search'+(qs.length?'?'+qs.join('&'):'')).then(function(d){
    if(seq!==alog.seq||ui.view!=='audit')return;
    alog.items=d.items||[];alog.total=d.total||0;alog.actors=d.actors||[];
    var who=$('#actWho');if(who)who.innerHTML=actorOptions();
    renderActivity();
  }).catch(function(ex){
    if(seq!==alog.seq||ui.view!=='audit'||!$('#actBody'))return;
    $('#actBody').innerHTML='<div class="card"><p class="err" role="alert">'+esc(ex.message||'Could not load the activity log.')+'</p></div>';
  });
}
function renderActivity(){
  var box=$('#actBody');if(!box)return;
  var label={};ACT_TYPES.forEach(function(t){label[t[0]]=t[1];});
  var info=paged('aud',alog.items);
  var rows=info.rows.map(function(l){
    var when=new Date(l.ts);
    return '<li><div class="l">'+esc(l.text)+'<br><span class="muted">'+esc(l.user)+' &middot; '+esc(label[l.type]||'Other')+'</span></div><span class="muted" style="white-space:nowrap;text-align:right">'+when.toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'})+'<br>'+when.toLocaleTimeString('en-PH',{hour:'numeric',minute:'2-digit'})+'</span></li>';
  }).join('');
  var more=alog.total>alog.items.length?' Showing the latest '+alog.items.length+'. Use the filters to narrow it down.':'';
  box.innerHTML='<p class="muted anctx">'+alog.total+' activit'+(alog.total===1?'y':'ies')+' found.'+more+'</p>'+
    '<div class="card">'+(rows?'<ul class="list">'+rows+'</ul>':'<p class="empty">Nothing matches these filters.</p>')+'</div>'+pagerHtml('aud',info);
}

/* ---------- Actions ---------- */
function setStatus(id,status){
  return api.patch('/appointments/'+id+'/status',{status:status}).then(function(r){
    return refresh().then(function(){
      var extra=r&&r.feedback==='sent'?' A feedback request was emailed to the client.':r&&r.feedback==='no-contact'?' No email on file, so no feedback request was sent.':'';
      toast('Appointment #'+id+' marked as '+status+'.'+extra);
    });
  });
}
// Staff checks the GCash payment, then records its reference number. Only then can the booking be confirmed.
function depositModal(id){
  var a=apt(id);if(!a)return;
  openModal('<h2>Downpayment for Appointment #'+a.id+'</h2><p class="muted" style="margin-bottom:12px">'+esc(a.clientName)+' needs to pay <strong>'+peso(a.depositAmount)+'</strong> by GCash. Check that the payment arrived in your GCash, then enter the reference number from it.</p><form id="dpForm" novalidate><label>GCash reference number<input id="dpRef" inputmode="numeric" maxlength="20" data-only="digits" autocomplete="off" placeholder="Digits only"></label><p class="err" id="dpErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Payment received</button></div></form>');
  $('#dpForm').onsubmit=function(e){
    e.preventDefault();
    var ref=$('#dpRef').value.trim();
    if(!/^\d{6,20}$/.test(ref)){$('#dpErr').textContent='Enter the reference number (6 to 20 digits).';return;}
    api.patch('/appointments/'+id+'/deposit',{ref:ref})
    .then(function(){closeModal();return refresh().then(function(){toast('Downpayment recorded. You can now confirm Appointment #'+id+'.');});})
    .catch(function(ex){$('#dpErr').textContent=ex.message;});
  };
}

// The shop cancelled a booking that was already paid: send the downpayment back by GCash, then record the refund's reference number.
function refundModal(id){
  var a=apt(id);if(!a)return;
  openModal('<h2>Refund for Appointment #'+a.id+'</h2><p class="muted" style="margin-bottom:12px">Send <strong>'+peso(a.depositAmount)+'</strong> back to '+esc(a.clientName)+' by GCash, to the GCash account that paid'+(a.contact?' (their mobile number is '+esc(a.contact)+')':'')+'. Then enter the reference number of your refund. The client is emailed that the refund was sent.</p><form id="rfForm" novalidate><label>GCash reference number of the refund<input id="rfRef" inputmode="numeric" maxlength="20" data-only="digits" autocomplete="off" placeholder="Digits only"></label><p class="err" id="rfErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Refund sent</button></div></form>');
  $('#rfForm').onsubmit=function(e){
    e.preventDefault();
    var ref=$('#rfRef').value.trim();
    if(!/^\d{6,20}$/.test(ref)){$('#rfErr').textContent='Enter the reference number (6 to 20 digits).';return;}
    api.patch('/appointments/'+id+'/refund',{ref:ref})
    .then(function(){closeModal();return refresh().then(function(){toast('Refund recorded. '+a.clientName+' was emailed.');});})
    .catch(function(ex){$('#rfErr').textContent=ex.message;});
  };
}

function walkinModal(){
  var w={serviceId:'',date:todayISO(),time:''};
  openModal('<h2>Add walk-in</h2><form id="wForm" novalidate><div class="row2"><label>Client name<input id="wName"'+A_NAME+'></label><label>Mobile number<input id="wPhone"'+A_PHONE+' placeholder="09XX XXX XXXX"></label></div><label>Email<input id="wEmail" type="email" inputmode="email"'+A_EMAIL+' placeholder="name@example.com"></label><label>Service<select id="wService"><option value="">Choose a service</option>'+activeServices().map(function(s){return '<option value="'+s.id+'">'+esc(s.name)+' - '+peso(s.price)+'</option>';}).join('')+'</select></label><label>Date<input type="date" id="wDate" value="'+w.date+'" min="'+todayISO()+'"></label><fieldset><legend>Open times</legend><div class="slots" id="wSlots"></div></fieldset><p class="err" id="wErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Add walk-in</button></div></form>');
  var refSlots=function(){renderSlots($('#wSlots'),{serviceId:w.serviceId,date:w.date,allowPast:true},w.time,function(t){w.time=t;});};
  refSlots();
  $('#wService').onchange=function(e){w.serviceId=e.target.value;w.time='';refSlots();};
  $('#wDate').onchange=function(e){w.date=e.target.value;w.time='';refSlots();};
  $('#wForm').onsubmit=function(e){
    e.preventDefault();
    var err=$('#wErr'),name=$('#wName').value.trim(),phone=$('#wPhone').value.trim(),email=$('#wEmail').value.trim();
    if(name.length<2){err.textContent='Enter the client name.';return;}
    if(phone&&!validPhone(phone)){err.textContent='Enter a valid mobile number or leave it blank.';return;}
    if(email&&!validEmail(email)){err.textContent='Enter a valid email address or leave it blank.';return;}
    if(!w.serviceId){err.textContent='Choose a service.';return;}
    if(!w.time){err.textContent='Pick an open time.';return;}
    err.textContent='';
    api.post('/appointments/walk-in',{name:name,contact:phone,email:email,serviceId:w.serviceId,date:w.date,time:w.time})
    .then(function(res){closeModal();return refresh().then(function(){toast('Walk-in added to '+res.staffName+"'s schedule");});})
    .catch(function(ex){err.textContent=ex.message;w.time='';refSlots();});
  };
}
function reschedModal(id){
  var a=apt(id);if(!a)return;
  var r={date:a.date,time:''};
  openModal('<h2>Reschedule Appointment #'+a.id+'</h2><p class="muted" style="margin-bottom:12px">'+esc(a.clientName)+', '+esc(a.serviceName)+' with '+esc(a.staffName)+'</p><form id="rForm" novalidate><label>New date<input type="date" id="rDate" value="'+a.date+'" min="'+todayISO()+'"></label><fieldset><legend>Open times</legend><div class="slots" id="rSlots"></div></fieldset><p class="err" id="rErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button class="btn primary" type="submit">Save new time</button></div></form>');
  var ref=function(){renderSlots($('#rSlots'),{serviceId:a.serviceId,date:r.date,ignoreId:a.id},r.time,function(t){r.time=t;});};
  ref();
  $('#rDate').onchange=function(e){r.date=e.target.value;r.time='';ref();};
  $('#rForm').onsubmit=function(e){
    e.preventDefault();
    if(!r.time){$('#rErr').textContent='Pick an open time.';return;}
    api.patch('/appointments/'+a.id+'/reschedule',{date:r.date,time:r.time})
    .then(function(){closeModal();return refresh();})
    .then(function(){toast('Appointment #'+a.id+' rescheduled');})
    .catch(function(ex){$('#rErr').textContent=ex.message;r.time='';ref();});
  };
}
function pwModal(){
  openModal('<h2>Account</h2>'+
    '<form id="emForm" novalidate><h3 style="margin:0 0 4px;font-size:1rem">Recovery email</h3><p class="muted" style="margin:0 0 8px">Used by "Forgot password?" to send you a reset link.</p><label>Email<input id="eMail" type="email" inputmode="email" maxlength="100" data-only="email" autocomplete="email" value="'+esc(session.email||'')+'" placeholder="you@example.com"></label><label>Current password<input id="eCur" type="password" maxlength="100" autocomplete="current-password"></label><p class="err" id="eErr" role="alert"></p><div class="mfoot"><button class="btn" type="submit">Save email</button></div></form>'+
    '<hr style="border:0;border-top:1px solid var(--line,#ebddcd);margin:14px 0">'+
    '<form id="pwForm" novalidate><h3 style="margin:0 0 8px;font-size:1rem">Change password</h3><label>Current password<input id="pCur" type="password" maxlength="100" autocomplete="current-password"></label><label>New password<input id="pNew" type="password" maxlength="100" autocomplete="new-password"></label><p class="muted" style="margin:-4px 0 8px;font-size:.85rem">At least 8 characters, with a letter and a number.</p><label>Confirm new password<input id="pCon" type="password" maxlength="100" autocomplete="new-password"></label><p class="err" id="pErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Close</button><button class="btn primary" type="submit">Update password</button></div></form>');
  $('#emForm').onsubmit=function(e){
    e.preventDefault();
    var m=$('#eMail').value.trim();
    if(!validEmail(m)){$('#eErr').textContent='Enter a valid email address.';return;}
    api.post('/auth/email',{email:m,current:$('#eCur').value})
    .then(function(r){session.email=r.email;$('#eCur').value='';$('#eErr').textContent='';render();toast('Recovery email saved');})
    .catch(function(ex){$('#eErr').textContent=ex.message;});
  };
  $('#pwForm').onsubmit=function(e){
    e.preventDefault();
    var bad=pwProblem($('#pNew').value);if(bad){$('#pErr').textContent=bad;return;}
    if($('#pNew').value!==$('#pCon').value){$('#pErr').textContent='The new passwords do not match.';return;}
    api.post('/auth/password',{current:$('#pCur').value,password:$('#pNew').value})
    .then(function(){session.defaultPassword=false;closeModal();render();toast('Password updated');})
    .catch(function(ex){$('#pErr').textContent=ex.message;});
  };
}

/* ---------- Events ---------- */
document.addEventListener('click',function(e){
  var lbEl=$('#lightbox');
  if(lbEl.open){
    var lbBtn=e.target.closest('[data-lb]');
    if(lbBtn){var a=lbBtn.dataset.lb;if(a==='close')lbEl.close();else lbShow(lb.i+(a==='next'?1:-1));return;}
    if(e.target===lbEl||e.target.tagName==='FIGURE')lbEl.close();
    return;
  }
  var gl=e.target.closest('[data-gal]');
  if(gl){openLightbox(Number(gl.dataset.gal));return;}
  var el=e.target.closest('[data-top],[data-view],[data-act],[data-close]');
  if(!el){if(e.target===$('#modal'))closeModal();return;}
  if(el.hasAttribute('data-close')){closeModal();return;}
  if(el.dataset.top){
    var t=el.dataset.top;
    if(t==='back'){ui.preview=false;ui.mode='app';ui.done=null;render();window.scrollTo(0,0);}
    else if(t==='book'||t==='home'){e.preventDefault();if(fbToken||resetToken){fbToken='';resetToken='';history.replaceState(null,'','/');}if(session&&!ui.preview)return;ui.mode=(t==='home'?'landing':'public');ui.done=null;render();window.scrollTo(0,0);}
    else if(t==='about'){
      e.preventDefault();
      if(fbToken||resetToken){fbToken='';resetToken='';history.replaceState(null,'','/');}
      ui.scrollTo='about';
      if(ui.mode==='landing'){scrollToSection();}
      else{ui.mode='landing';ui.done=null;render();}
    }
    else if(t==='login'){if(resetToken){resetToken='';history.replaceState(null,'','/');}ui.mode='login';render();window.scrollTo(0,0);}
    else if(t==='forgot'){ui.mode='forgot';render();window.scrollTo(0,0);}
    else if(t==='logout'){run(function(){return api.post('/auth/logout').then(function(){location.reload();});});}
    else if(t==='pw')pwModal();
    return;
  }
  if(el.dataset.view){ui.view=el.dataset.view;pages={};if(isMobile())ui.sideMob=false;render();window.scrollTo(0,0);return;}
  var act=el.dataset.act,id=el.dataset.id;
  if(act==='confirmed'||act==='completed'||act==='no-show'){run(function(){return setStatus(id,act);});}
  else if(act==='cancelled'){var a=apt(id);askConfirm('Cancel appointment #'+id+'?',a.clientName+' will be removed from '+a.staffName+"'s schedule and the time slot opens up again."+(a.depositPaid?' '+a.clientName+' already paid the '+peso(a.depositAmount)+' downpayment: they get an email that it will be refunded, and it shows as Refund due here until you send it back by GCash.':''),'Cancel appointment',function(){run(function(){return setStatus(id,'cancelled');});});}
  else if(act==='deposit')depositModal(id);
  else if(act==='refund')refundModal(id);
  else if(act==='undeposit'){askConfirm('Mark the downpayment as not received?','Appointment #'+id+' goes back to waiting for payment and cannot be confirmed until it is paid again.','Mark as not paid',function(){run(function(){return api.patch('/appointments/'+id+'/deposit',{paid:false}).then(function(){return refresh();}).then(function(){toast('Downpayment marked as not received');});});});}
  else if(act==='resched')reschedModal(id);
  else if(act==='walkin')walkinModal();
  else if(act==='clearf'){filt={q:'',date:'',status:'',staff:''};pages.apt=1;viewAppointments();}
  else if(act==='history'){run(function(){return openHistory(id);});}
  else if(act==='svc-add')serviceModal();
  else if(act==='svc-edit')serviceModal(id);
  else if(act==='svc-del'){askConfirm('Remove '+svc(id).name+'?','It will no longer appear on the booking form. Past appointments keep their record.','Remove service',function(){run(function(){return api.del('/services/'+id).then(function(){return refresh();}).then(function(){toast('Service removed');});});});}
  else if(act==='staff-edit')staffModal(id);
  else if(act==='absent-add')absentModal(id);
  else if(act==='close-add')shopClosureModal();
  else if(act==='close-del'){run(function(){return api.del('/closures/'+id).then(function(){return api.get('/closures');}).then(function(c){db.closures=c;return refresh();}).then(function(){toast('The shop is open again on that date');});});}
  else if(act==='absent-del'){run(function(){return api.del('/staff/absences/'+id).then(function(){return refresh();}).then(function(){toast('Absence removed');});});}
  else if(act==='pg-prev'||act==='pg-next'){var key=el.dataset.key;pages[key]=(pages[key]||1)+(act==='pg-next'?1:-1);redrawList(key);}
  else if(act==='fb-filter'){fbf.filter=el.dataset.v;pages.fbm=1;viewFeedback();}
  else if(act==='fb-show'){run(function(){return api.post('/feedback/manage/'+id+'/restore').then(function(){return refresh();}).then(function(){toast('Feedback is back on the website');});});}
  else if(act==='fb-hide'){askConfirm('Remove this feedback from the website?','It disappears from the home page and stops counting in the average rating. The client\'s words are not changed and you can show it again later.','Remove',function(){run(function(){return api.post('/feedback/manage/'+id+'/hide').then(function(){return refresh();}).then(function(){toast('Feedback removed from the website');});});});}
  else if(act==='fb-del'){askConfirm('Delete this feedback for good?','It is gone completely and this cannot be undone.','Delete',function(){run(function(){return api.del('/feedback/manage/'+id).then(function(){return refresh();}).then(function(){toast('Feedback deleted');});});});}
  else if(act==='act-clear'){alog.preset='all';alog.from='';alog.to='';alog.actor='';alog.type='';alog.q='';pages.aud=1;viewAudit();}
  else if(act==='sec-enroll')enrollWizard();
  else if(act==='sec-remove')removeBioModal();
  else if(act==='sec-reset'){askConfirm('Reset face and ID?','This person will log in with just their password and can register again.','Reset',function(){run(function(){return api.del('/security/'+id).then(function(){return refresh();}).then(function(){toast('Face and ID reset');});});});}
  else if(act==='view-site'){ui.preview=true;ui.mode='landing';ui.done=null;render();window.scrollTo(0,0);}
  else if(act==='gal-add'){$('#galFile').click();}
  else if(act==='gal-edit')galleryModal(id);
  else if(act==='gal-left'||act==='gal-right'){run(function(){return moveGallery(id,act==='gal-left'?-1:1);});}
  else if(act==='gal-del'){askConfirm('Delete this photo?','It will be removed from the website for good. To keep it but hide it, use Edit instead.','Delete photo',function(){run(function(){return api.del('/gallery/'+id).then(function(){return refresh();}).then(function(){toast('Photo deleted');});});});}
  else if(act==='web-save'){run(saveWebsite);}
  else if(act==='web-reset'){askConfirm('Reset all website text?','Headlines, labels and messages go back to the original wording. Your photos are not affected.','Reset text',function(){run(function(){return api.del('/site').then(function(){return refresh();}).then(function(){toast('Website text reset');});});});}
  else if(act==='dprev'){sched.date=addDays(sched.date,-1);viewSchedule();}
  else if(act==='dnext'){sched.date=addDays(sched.date,1);viewSchedule();}
  else if(act==='dtoday'){sched.date=todayISO();viewSchedule();}
});
document.addEventListener('input',function(e){
  var f=e.target.dataset&&e.target.dataset.f;if(!f)return;
  if(f==='cq'){cq.q=e.target.value;pages.cli=1;renderClientTable();}
  else{filt[f]=e.target.value;pages.apt=1;renderAptTable();}
});
$('#modal').addEventListener('close',function(){$('#modal').innerHTML='';stopCameras();});
document.addEventListener('keydown',function(e){
  if(!$('#lightbox').open)return;
  if(e.key==='ArrowRight')lbShow(lb.i+1);else if(e.key==='ArrowLeft')lbShow(lb.i-1);
});

// Dropdown menus (Show, Download): close them when something else is clicked.
document.addEventListener('click',function(e){
  document.querySelectorAll('details.dd[open]').forEach(function(d){
    if(!d.contains(e.target)||e.target.closest('.ddmenu a'))d.removeAttribute('open');
  });
});
// Ticking a part of the Analytics page
document.addEventListener('change',function(e){
  var k=e.target.dataset&&e.target.dataset.sec;
  if(k)anToggle(k,e.target.checked);
});
// Dashboard cards open their page with Enter or Space too
document.addEventListener('keydown',function(e){
  if((e.key==='Enter'||e.key===' ')&&e.target.classList&&e.target.classList.contains('dashlink')){e.preventDefault();e.target.click();}
});

// Security: log out after 30 minutes without any activity (a phone left open, a shared computer).
var lastActive=Date.now(),IDLE_MS=30*60*1000;
['click','keydown','touchstart','mousemove','scroll'].forEach(function(ev){document.addEventListener(ev,function(){lastActive=Date.now();},{passive:true});});
setInterval(function(){
  if(!session||Date.now()-lastActive<IDLE_MS)return;
  try{sessionStorage.setItem('ct_idle','1');}catch(e){}
  api.post('/auth/logout').catch(function(){}).then(function(){location.reload();});
},30000);

// Phones show every table row as a small card. This gives each cell its column heading as a label (CSS: table.rt).
function labelTables(){
  document.querySelectorAll('.tablewrap table').forEach(function(t){
    if(t.closest('#anBody'))return;   // the small analytics tables already fit
    var heads=[].map.call(t.querySelectorAll('thead th'),function(h){return h.textContent.trim();});
    t.classList.add('rt');
    t.querySelectorAll('tbody tr').forEach(function(tr){
      [].forEach.call(tr.children,function(td,i){if(heads[i]&&!td.hasAttribute('data-l'))td.setAttribute('data-l',heads[i]);});
    });
  });
}
new MutationObserver(labelTables).observe(document.getElementById('main'),{childList:true,subtree:true});

// Three-line button (header): show or hide the side menu. On a phone the menu slides in over the page:
// tap the dark area, the Close button or Esc to hide it again.
document.addEventListener('click',function(e){
  var t=e.target.closest?e.target:null;
  if(!t)return;
  if(t.closest('#sideBtn')){toggleSide(!sideIsOpen());return;}
  if(t.closest('[data-side="close"]')){toggleSide(false);}
});
document.addEventListener('keydown',function(e){
  if(e.key==='Escape'&&isMobile()&&ui.sideMob){toggleSide(false);}
});
window.addEventListener('resize',function(){if(session&&ui.mode==='app')syncSide();});

try{if(localStorage.getItem('ct_side')==='0')ui.sideDesk=false;}catch(e){}
/* ---------- Start ---------- */
function init(){
  var rb=document.querySelector('[data-top="reset"]');if(rb)rb.remove();
  $('#main').innerHTML='<div class="wrap"><p class="hint">Loading...</p></div>';
  loadPublic().then(function(){
    return Promise.all([probe(SITE.logo),probe(SITE.heroImage),probe(SITE.backgroundImage)]);
  }).then(function(r){
    img.logo=r[0];img.hero=r[1];img.bg=r[2];applyBrand();applyBackground();
    // If the staff member is still logged in (page refresh), go straight back to the dashboard.
    return api.get('/auth/me').then(function(u){session=u;return loadStaffData();}).then(function(){ui.mode='app';ui.view='dashboard';}).catch(function(){session=null;});
  }).then(function(){if(!session){try{if(sessionStorage.getItem('ct_idle'))ui.mode='login';}catch(e){}}if(fbToken)ui.mode='feedback';if(resetToken)ui.mode='reset';render();})
  .catch(function(){
    $('#main').innerHTML='<div class="wrap"><div class="card" style="max-width:560px"><h2>We cannot load this page right now</h2><p style="margin-top:8px">Please check your internet connection and refresh the page. If it keeps happening, try again in a few minutes.</p></div></div>';
  });
}
/* ---------- Feedback (client page, landing reviews, admin moderation) ---------- */
// The email sent when a visit is completed links to /feedback/<token>. That opens this same page in "feedback" mode.
var fbToken=(location.pathname.match(/^\/feedback\/([A-Za-z0-9]{40})\/?$/)||[])[1]||'';
// The "forgot password" email links to /reset-password/<token>. That opens this same page in "reset" mode.
var resetToken=(location.pathname.match(/^\/reset-password\/([A-Za-z0-9]{40})\/?$/)||[])[1]||'';
var STAR_WORDS=['','Poor','Fair','Good','Very good','Excellent'];
function starsHtml(n){
  n=Math.max(0,Math.min(5,Math.round(n)));
  return '<span class="stars" role="img" aria-label="'+n+' out of 5 stars">'+'\u2605'.repeat(n)+'<i>'+'\u2605'.repeat(5-n)+'</i></span>';
}
// Landing page: what clients said (only feedback the client agreed to show and the admin has not removed).
function reviewsHtml(){
  var f=db.feedback||{items:[]},items=f.items||[];
  if(!items.length)return '';
  var info=paged('fb',items,6);
  var cards=info.rows.map(function(r){
    return '<figure class="rcard"><div class="rtop">'+starsHtml(r.rating)+'</div><blockquote>'+esc(r.comment)+'</blockquote><figcaption><strong>'+esc(r.name)+'</strong>'+(r.service?' &middot; '+esc(r.service):'')+'<span class="muted"> &middot; '+esc(r.date)+'</span></figcaption></figure>';
  }).join('');
  return '<section class="block reviews" id="reviews"><h2>'+esc(SITE.feedbackTitle)+'</h2>'+(SITE.feedbackSub?'<p class="sub">'+esc(SITE.feedbackSub)+'</p>':'')+
    '<div class="rsum"><b>'+Number(f.average).toFixed(1)+'</b>'+starsHtml(f.average)+'<span>'+f.count+' rating'+(f.count===1?'':'s')+'</span></div><div class="rgrid">'+cards+'</div>'+pagerHtml('fb',info)+'</section>';
}
// The page a client sees after clicking the link in the email.
function renderFeedback(){
  $('#main').innerHTML='<section class="wrap fbwrap"><div class="card fbcard"><p class="hint">Loading...</p></div></section>';
  api.get('/feedback/'+fbToken).then(function(i){if(ui.mode==='feedback')drawFeedback(i);})
  .catch(function(ex){fbCard('<h1>This link did not work</h1><p>'+esc((ex&&ex.message)||'Please try the link in your email again.')+'</p><button class="btn primary" data-top="home">Go to the home page</button>');});
}
function fbCard(html){var c=document.querySelector('.fbcard');if(c)c.innerHTML=html;}
function drawFeedback(i){
  var home='<button class="btn primary" data-top="home">Back to '+esc(i.shop)+'</button>';
  if(i.done){fbCard('<span class="login-chip">Feedback</span><h1>Thank you!</h1><p>You already sent your feedback for this visit. We really appreciate it.</p>'+home);return;}
  var stars='';for(var s=5;s>=1;s--)stars+='<input type="radio" name="fbRate" id="fbR'+s+'" value="'+s+'" class="fb-sr"><label for="fbR'+s+'" title="'+STAR_WORDS[s]+'"><span class="fb-sr">'+s+' star'+(s===1?'':'s')+', '+STAR_WORDS[s]+'</span>\u2605</label>';
  fbCard('<span class="login-chip">Your feedback</span><h1>How was your visit, '+esc(i.firstName)+'?</h1><p class="muted">'+esc(i.service)+(i.barber?' with '+esc(i.barber):'')+' on '+esc(i.date)+'</p>'+
    '<form id="fbForm" novalidate><fieldset class="rate"><legend class="fb-sr">Your rating</legend><div class="rate-in">'+stars+'</div></fieldset><p class="rate-word" id="rateWord" aria-live="polite">Tap a star</p>'+
    '<label>Tell us more (optional)<textarea id="fbText" rows="4" maxlength="500" placeholder="What did you like? What could we do better?"></textarea><span class="hint"><span id="fbCount">0</span> / 500</span></label>'+
    '<label>Name shown with your feedback<input id="fbName" maxlength="40" value="'+esc(i.defaultName)+'" autocomplete="off"></label>'+
    '<div class="checks" style="margin-bottom:14px"><label><input type="checkbox" id="fbShare" checked>The shop may show my feedback on its website</label></div>'+
    '<p class="err" id="fbErr" role="alert"></p><button class="btn primary big" type="submit">Send feedback</button></form>');
  var form=$('#fbForm'),word=$('#rateWord');
  form.querySelectorAll('input[name=fbRate]').forEach(function(r){r.onchange=function(){word.textContent=STAR_WORDS[r.value]+' ('+r.value+' of 5)';$('#fbErr').textContent='';};});
  $('#fbText').oninput=function(){$('#fbCount').textContent=this.value.length;};
  form.onsubmit=function(e){
    e.preventDefault();
    var picked=form.querySelector('input[name=fbRate]:checked'),err=$('#fbErr'),btn=form.querySelector('button[type=submit]');
    if(!picked){err.textContent='Please tap a star to rate your visit.';return;}
    err.textContent='';btn.disabled=true;
    api.post('/feedback/'+fbToken,{rating:Number(picked.value),comment:$('#fbText').value,name:$('#fbName').value,share:$('#fbShare').checked})
    .then(function(){fbCard('<span class="login-chip">Feedback sent</span><h1>Thank you!</h1><p>We really appreciate you taking the time. See you next time!</p>'+home);})
    .catch(function(ex){
      err.textContent=(ex&&ex.message)||'Something went wrong. Please try again.';
      if(ex&&ex.status===409){drawFeedback({done:true,shop:i.shop});return;}
      btn.disabled=false;
    });
  };
}
// Admin: read everything, remove inappropriate feedback from the website, delete it. There is no way to edit what a client wrote.
var fbf={filter:'all'};
function viewFeedback(){
  var d=db.fbAdmin||{stats:{},items:[]},s=d.stats||{},items=d.items||[];
  var test={all:function(){return true;},shown:function(i){return !i.removed&&!i.private&&i.comment;},removed:function(i){return i.removed;},private:function(i){return i.private;}};
  var chips=[['all','All'],['shown','On the website'],['removed','Removed'],['private','Private']].map(function(c){
    var n=items.filter(test[c[0]]).length;
    return '<button type="button" class="anchip'+(fbf.filter===c[0]?' on':'')+'" data-act="fb-filter" data-v="'+c[0]+'">'+c[1]+' ('+n+')</button>';
  }).join('');
  var list=items.filter(test[fbf.filter]),info=paged('fbm',list);
  var rows=info.rows.map(function(f){
    var badges=(f.removed?'<span class="badge b-cancelled">Removed from website</span> ':'')+(f.private?'<span class="badge b-pending">Private, not for the website</span> ':'')+(!f.removed&&!f.private&&f.comment?'<span class="badge b-confirmed">On the website</span> ':'');
    var btns=(f.removed?'<button class="btn sm" data-act="fb-show" data-id="'+f.id+'">Show on website again</button>':(!f.private?'<button class="btn sm" data-act="fb-hide" data-id="'+f.id+'">Remove from website</button>':''))+'<button class="btn sm danger" data-act="fb-del" data-id="'+f.id+'">Delete forever</button>';
    return '<article class="fbitem'+(f.removed?' off':'')+'"><div class="fbhead">'+starsHtml(f.rating)+'<strong>'+esc(f.name)+'</strong><span class="muted">client: '+esc(f.client)+'</span></div>'+
      (f.comment?'<p class="fbtext">'+esc(f.comment)+'</p>':'<p class="fbtext muted"><em>No written comment, rating only.</em></p>')+
      '<p class="muted fbmeta">'+esc(f.service)+(f.barber?' with '+esc(f.barber):'')+' &middot; visit '+esc(f.visit?fmtDate(f.visit):'')+' &middot; sent '+esc(new Date(f.sent).toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}))+'</p>'+
      '<div class="fbbtns">'+badges+'<span class="fbspacer"></span>'+btns+'</div></article>';
  }).join('');
  var kp=function(l,v,sub){return '<div class="ankpi"><span class="anlabel">'+l+'</span><b>'+v+'</b>'+(sub||'')+'</div>';};
  $('#content').innerHTML='<div class="head"><div><h1>Feedback</h1><p class="muted">What clients said after their visit. You can take inappropriate feedback off the website or delete it, but you cannot change what a client wrote.</p></div></div>'+
    '<div class="ankpis fb4">'+kp('Average rating',s.received?Number(s.average).toFixed(1)+' <span class="fbstar">\u2605</span>':'No ratings yet','<span class="delta">on the website and in the average</span>')+kp('Feedback received',s.received||0,'<span class="delta">'+(s.requests||0)+' request'+(s.requests===1?'':'s')+' emailed</span>')+kp('Response rate',(s.responseRate||0)+'%','<span class="delta">of clients who got the email</span>')+kp('Removed',s.removed||0,'<span class="delta">taken off the website</span>')+'</div>'+
    '<div class="card anbar"><div class="anchips" role="group" aria-label="Show">'+chips+'</div></div>'+
    (list.length?'<div class="fblist">'+rows+'</div>'+pagerHtml('fbm',info):'<div class="card"><p class="empty">'+(items.length?'Nothing in this list.':'No feedback yet. When a booking is marked <strong>Completed</strong>, the client gets an email with a link to leave feedback.')+'</p></div>')+
    '<p class="muted" style="margin-top:12px">Feedback is shown on the home page only if the client agreed to it and it has a written comment. Removed feedback also stops counting in the average.</p>';
}

/* ---------- Analytics (admin and staff) ---------- */
// Sales = completed visits. Customers = different people with a completed visit.
// Admin sees the whole shop (and can pick one barber). Staff only see their own numbers (the server enforces this).
var an={preset:'30d',from:'',to:'',staff:'',seq:0,data:null,show:{}};
// The parts of the page the person can choose to see (and download). Keys match the server (AnalyticsController::SECTIONS).
var AN_SECTIONS=[['kpi','Summary numbers'],['sales','Sales over time'],['services','Sales by service'],['status','Bookings by status'],['mix','New and returning, cancellations'],['days','Busiest days'],['times','Busiest times'],['barbers','Barbers'],['customers','Top customers']];
var PERIODS=[['today','Today'],['7d','Last 7 days'],['30d','Last 30 days'],['month','This month'],['lastmonth','Last month'],['90d','Last 90 days'],['year','This year'],['custom','Custom dates']];
function anSections(){return AN_SECTIONS.filter(function(x){return x[0]!=='barbers'||session.role==='admin';});}
function anOn(k){return an.show[k]!==false;}
function anSelected(){return anSections().filter(function(x){return anOn(x[0]);}).map(function(x){return x[0];});}
function anShowLabel(){var all=anSections(),sel=anSelected();if(sel.length===all.length)return 'Everything';if(sel.length===1)return all.filter(function(x){return x[0]===sel[0];})[0][1];return sel.length+' of '+all.length+' sections';}
function anRange(p){
  var t=todayISO(),d=parseD(t);
  if(p==='today')return [t,t];
  if(p==='7d')return [addDays(t,-6),t];
  if(p==='30d')return [addDays(t,-29),t];
  if(p==='90d')return [addDays(t,-89),t];
  if(p==='month')return [iso(new Date(d.getFullYear(),d.getMonth(),1)),t];
  if(p==='lastmonth')return [iso(new Date(d.getFullYear(),d.getMonth()-1,1)),iso(new Date(d.getFullYear(),d.getMonth(),0))];
  if(p==='year')return [iso(new Date(d.getFullYear(),0,1)),t];
  return [an.from||addDays(t,-29),an.to||t];
}
var pesoD=function(n){return '\u20B1'+Number(n).toLocaleString('en-PH',{minimumFractionDigits:0,maximumFractionDigits:2});};
var pesoK=function(n){return n>=1000?'\u20B1'+(Math.round(n/100)/10)+'k':'\u20B1'+Math.round(n);};
function niceMax(v){if(v<=0)return 100;var p=Math.pow(10,Math.floor(Math.log(v)/Math.LN10)),m=v/p;return (m<=1?1:m<=2?2:m<=5?5:10)*p;}
function anDelta(v,prev){
  var tip=prev?' title="Previous period: '+esc(prev)+'"':'';
  if(v===null)return '<span class="delta up"'+tip+'>New</span>';
  if(v>0)return '<span class="delta up"'+tip+'>\u25B2 '+v+'% vs previous</span>';
  if(v<0)return '<span class="delta down"'+tip+'>\u25BC '+Math.abs(v)+'% vs previous</span>';
  return '<span class="delta"'+tip+'>No change vs previous</span>';
}
function viewAnalytics(){
  var admin=session.role==='admin',custom=an.preset==='custom';
  var r=custom?[an.from,an.to]:anRange(an.preset);an.from=r[0];an.to=r[1];
  var sel=anSelected().length,allOn=sel===anSections().length;
  $('#content').innerHTML='<div class="head"><div><h1>Analytics</h1><p class="muted">'+(admin?'Sales and customers for the whole shop.':'Sales and customers for the shop.')+'</p></div>'+
  '<details class="dd" id="anDl"><summary class="btn primary">Download</summary><div class="ddmenu right"><a id="anDlSel" href="#">Only what I chose to show (CSV)</a><a id="anDlAll" href="#">Every sale, one row each (CSV)</a></div></details></div>'+
  '<div class="card anbar"><div class="anrange">'+
    '<label>Period<select id="anPeriod">'+PERIODS.map(function(p){return '<option value="'+p[0]+'"'+(an.preset===p[0]?' selected':'')+'>'+p[1]+'</option>';}).join('')+'</select></label>'+
    (custom?'<label>From<input type="date" id="anFrom" value="'+an.from+'"></label><label>To<input type="date" id="anTo" value="'+an.to+'"></label>':'')+
    (admin?'<label>Barber<select id="anStaff"><option value="">All barbers</option>'+db.staff.map(function(s){return '<option value="'+s.id+'"'+(String(an.staff)===String(s.id)?' selected':'')+'>'+esc(s.name)+'</option>';}).join('')+'</select></label>':'')+
    '<div class="fld"><span class="flabel">Show</span><details class="dd" id="anShow"><summary class="dd-sum" id="anShowLbl">'+esc(anShowLabel())+'</summary><div class="ddmenu">'+
      '<label class="ddopt"><input type="checkbox" data-sec="*"'+(allOn?' checked':'')+'><b>Everything</b></label>'+
      anSections().map(function(x){return '<label class="ddopt"><input type="checkbox" data-sec="'+x[0]+'"'+(anOn(x[0])?' checked':'')+'>'+esc(x[1])+'</label>';}).join('')+
    '</div></details></div>'+
  '</div></div>'+
  '<div id="anBody"><p class="hint">Loading...</p></div>';
  $('#anPeriod').onchange=function(){an.preset=this.value;viewAnalytics();};
  if(custom){
    var change=function(){an.from=$('#anFrom').value;an.to=$('#anTo').value;if(an.from&&an.to)loadAnalytics();};
    $('#anFrom').onchange=change;$('#anTo').onchange=change;
  }
  if(admin)$('#anStaff').onchange=function(){an.staff=this.value;loadAnalytics();};
  loadAnalytics();
}
// Tick or untick a part of the page. Nothing is fetched again, the numbers are already here.
function anToggle(k,checked){
  var all=anSections().map(function(x){return x[0];});
  if(k==='*'){all.forEach(function(x){an.show[x]=true;});}
  else{an.show[k]=checked;if(!anSelected().length)an.show[k]=true;}   // at least one part must stay on
  document.querySelectorAll('[data-sec]').forEach(function(cb){cb.checked=cb.dataset.sec==='*'?anSelected().length===all.length:anOn(cb.dataset.sec);});
  var lbl=$('#anShowLbl');if(lbl)lbl.textContent=anShowLabel();
  anLinks();
  if(an.data&&$('#anBody'))$('#anBody').innerHTML=anHtml(an.data);
}
// The two download links follow the filters: the first only has the parts that are ticked.
function anLinks(){
  var q='from='+an.from+'&to='+an.to+(session.role==='admin'&&an.staff?'&staff='+an.staff:'');
  var sel=$('#anDlSel'),all=$('#anDlAll');
  if(sel)sel.href='/api/analytics/export?'+q+'&sections='+anSelected().join(',');
  if(all)all.href='/api/analytics/export?'+q;
}
function loadAnalytics(){
  var body=$('#anBody'),seq=++an.seq;
  var q='from='+an.from+'&to='+an.to+(session.role==='admin'&&an.staff?'&staff='+an.staff:'');
  anLinks();
  body.classList.add('loading');
  api.get('/analytics?'+q).then(function(d){
    if(seq!==an.seq||ui.view!=='analytics')return;
    an.data=d;body.classList.remove('loading');body.innerHTML=anHtml(d);
  }).catch(function(ex){
    if(seq!==an.seq)return;
    body.classList.remove('loading');body.innerHTML='<div class="card"><p class="err" role="alert">'+esc(ex.message||'Could not load the analytics.')+'</p></div>';
  });
}
function anBars(series,group){
  var W=760,H=260,L=54,R=10,T=14,B=34,iw=W-L-R,ih=H-T-B,n=series.length;
  var max=niceMax(Math.max.apply(null,series.map(function(s){return s.sales;}).concat([0])));
  var step=iw/n,bw=Math.max(2,Math.min(46,step*.68)),every=Math.ceil(n/8),out='';
  for(var i=0;i<=4;i++){var y=T+ih-ih*i/4;out+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y+'" y2="'+y+'" class="an-grid"/><text x="'+(L-8)+'" y="'+(y+4)+'" text-anchor="end" class="an-tick">'+pesoK(max*i/4)+'</text>';}
  series.forEach(function(s,k){
    var h=ih*s.sales/max,x=L+step*k+(step-bw)/2,y=T+ih-h;
    out+='<rect x="'+x.toFixed(1)+'" y="'+y.toFixed(1)+'" width="'+bw.toFixed(1)+'" height="'+Math.max(h,s.sales>0?2:0).toFixed(1)+'" rx="3" class="an-bar"><title>'+esc(s.label+': '+pesoD(s.sales)+', '+s.visits+' visit'+(s.visits===1?'':'s'))+'</title></rect>';
    if(k%every===0)out+='<text x="'+(L+step*k+step/2).toFixed(1)+'" y="'+(H-10)+'" text-anchor="middle" class="an-tick">'+esc(s.label)+'</text>';
  });
  return '<svg viewBox="0 0 '+W+' '+H+'" class="an-svg" role="img" aria-label="Bar chart of sales per '+group+'. Hover a bar to see the amount.">'+out+'</svg>';
}
function anDonut(st){
  var parts=[['completed','Completed','var(--green)'],['confirmed','Confirmed','var(--blue)'],['pending','Pending','var(--amber)'],['cancelled','Cancelled','var(--red)'],['no-show','No-show','var(--muted)']];
  var total=parts.reduce(function(t,p){return t+st[p[0]];},0),C=2*Math.PI*42,off=0,rings='';
  if(!total)return '<p class="empty">No bookings in this period.</p>';
  parts.forEach(function(p){
    var v=st[p[0]];if(!v)return;var len=C*v/total;
    rings+='<circle cx="60" cy="60" r="42" fill="none" stroke-width="18" style="stroke:'+p[2]+'" stroke-dasharray="'+len.toFixed(2)+' '+(C-len).toFixed(2)+'" stroke-dashoffset="'+(-off).toFixed(2)+'" transform="rotate(-90 60 60)"><title>'+p[1]+': '+v+'</title></circle>';
    off+=len;
  });
  return '<div class="andonut"><svg viewBox="0 0 120 120" role="img" aria-label="Bookings by status">'+rings+'<text x="60" y="58" text-anchor="middle" class="an-big">'+total+'</text><text x="60" y="74" text-anchor="middle" class="an-tick">bookings</text></svg><ul class="anlegend">'+
    parts.map(function(p){return '<li><i style="background:'+p[2]+'"></i>'+p[1]+'<b>'+st[p[0]]+'</b></li>';}).join('')+'</ul></div>';
}
function anHeat(heat){
  var days=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],long=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
  var min=24,max=-1,best=0,bd=0,bh=0,dayTot=[0,0,0,0,0,0,0];
  heat.forEach(function(row,d){row.forEach(function(v,h){if(v>0){min=Math.min(min,h);max=Math.max(max,h);dayTot[d]+=v;if(v>best){best=v;bd=d;bh=h;}}});});
  if(max<0)return '<p class="empty">No bookings in this period.</p>';
  min=Math.max(0,Math.min(min,max-5));max=Math.min(23,Math.max(max,min+5));
  var hl=function(h){var ap=h>=12?'p':'a';return (h%12||12)+ap;};
  var cols='';for(var h=min;h<=max;h++)cols+='<span class="hh">'+hl(h)+'</span>';
  var rows=days.map(function(dn,d){
    var cells='';for(var h=min;h<=max;h++){var v=heat[d][h];var o=v?.15+.85*v/best:0;cells+='<span class="hc'+(o>.55?' hi':'')+'" style="--o:'+o.toFixed(2)+'" title="'+long[d]+' '+hl(h)+': '+v+' booking'+(v===1?'':'s')+'">'+(v||'')+'</span>';}
    return '<span class="hd">'+dn+'</span>'+cells;
  }).join('');
  var busiestDay=dayTot.indexOf(Math.max.apply(null,dayTot));
  return '<div class="anheat" style="--cols:'+(max-min+1)+'"><span></span>'+cols+rows+'</div><p class="muted" style="margin-top:10px">Busiest day: <strong>'+long[busiestDay]+'</strong>. Busiest hour: <strong>'+long[bd]+' around '+fmtTime((bh<10?'0':'')+bh+':00')+'</strong>.</p>';
}
function anHtml(d){
  var k=d.kpi,c=d.change,pv=d.previous,groupName={day:'day',week:'week',month:'month'}[d.range.group];
  var prevTxt=function(v){return pesoD(v);};
  var notLinked=d.scope.staffId===-1;
  var kp=function(label,val,sub){return '<div class="ankpi"><span class="anlabel">'+label+'</span><b>'+val+'</b>'+(sub||'')+'</div>';};
  var empty=k.visits===0?'<div class="card"><p class="empty">'+(notLinked?'Your login is not linked to a barber profile yet, so there are no numbers to show.':'No completed visits in this period yet. Sales appear here when a booking is marked <strong>Completed</strong>.')+'</p></div>':'';
  var totalCust=k.newCustomers+k.returningCustomers,newPct=totalCust?Math.round(k.newCustomers/totalCust*100):0;
  var totalSrc=d.source.online+d.source.walkIn,onPct=totalSrc?Math.round(d.source.online/totalSrc*100):0;
  var maxSvc=Math.max.apply(null,d.byService.map(function(s){return s.sales;}).concat([1]));
  var svc=d.byService.length?d.byService.map(function(s){return '<div class="hbar"><span class="hl">'+esc(s.name)+'</span><div class="ht"><div class="hf" style="width:'+Math.max(2,s.sales/maxSvc*100).toFixed(1)+'%"></div></div><span class="hv"><b>'+pesoD(s.sales)+'</b> <span class="muted">'+s.visits+' visit'+(s.visits===1?'':'s')+'</span></span></div>';}).join(''):'<p class="empty">No sales in this period.</p>';
  var barbers=(d.scope.admin&&d.byBarber.length)?'<div class="card"><h2>Barbers</h2><div class="tablewrap"><table><thead><tr><th>Barber</th><th class="ar">Visits</th><th class="ar">Customers</th><th class="ar">Average sale</th><th class="ar">Sales</th></tr></thead><tbody>'+d.byBarber.map(function(b){return '<tr><td><strong>'+esc(b.name)+'</strong></td><td class="ar">'+b.visits+'</td><td class="ar">'+b.customers+'</td><td class="ar">'+pesoD(b.average)+'</td><td class="ar"><strong>'+pesoD(b.sales)+'</strong></td></tr>';}).join('')+'</tbody></table></div></div>':'';
  var top=d.topCustomers.length?'<div class="card"><h2>Top customers</h2><div class="tablewrap"><table><thead><tr><th>Customer</th><th class="ar">Visits</th><th class="ar">Spent</th></tr></thead><tbody>'+d.topCustomers.map(function(t){return '<tr><td><strong>'+esc(t.name)+'</strong></td><td class="ar">'+t.visits+'</td><td class="ar"><strong>'+pesoD(t.spent)+'</strong></td></tr>';}).join('')+'</tbody></table></div></div>':'';
  var best=d.bestDay?'Best day: <strong>'+esc(d.bestDay.label)+'</strong>, '+pesoD(d.bestDay.sales)+' from '+d.bestDay.visits+' visit'+(d.bestDay.visits===1?'':'s')+'.':'';
  var S={};
  S.kpi='<div class="ankpis">'+
    kp('Total sales',pesoD(k.sales),anDelta(c.sales,prevTxt(pv.sales)))+
    kp('Completed visits',k.visits,anDelta(c.visits,String(pv.visits)))+
    kp('Customers served',k.customers,anDelta(c.customers,String(pv.customers)))+
    kp('Average sale per visit',pesoD(k.averageSale))+
    kp('Average spend per customer',pesoD(k.spendPerCustomer),'<span class="delta">'+k.visitsPerCustomer+' visits each on average</span>')+
    kp('Customers per day',k.customersPerDay,'<span class="delta">average over '+d.range.days+' day'+(d.range.days===1?'':'s')+'</span>')+
  '</div>';
  S.mix='<div class="anmini">'+
    '<div class="card"><h2>New and returning</h2><div class="stack" role="img" aria-label="'+k.newCustomers+' new, '+k.returningCustomers+' returning customers"><i style="width:'+newPct+'%;background:var(--blue)"></i><i style="flex:1;background:var(--sand)"></i></div><p><strong>'+k.newCustomers+'</strong> new &middot; <strong>'+k.returningCustomers+'</strong> returning</p></div>'+
    '<div class="card"><h2>Cancellations and no-shows</h2><p class="anbig '+(k.lostRate>=20?'bad':'')+'">'+k.lostRate+'%</p><p class="muted">'+d.status.cancelled+' cancelled, '+d.status['no-show']+' no-show</p></div>'+
    '<div class="card"><h2>How they booked</h2><div class="stack" role="img" aria-label="'+d.source.online+' online, '+d.source.walkIn+' walk-in"><i style="width:'+onPct+'%;background:var(--green)"></i><i style="flex:1;background:var(--amber)"></i></div><p><strong>'+d.source.online+'</strong> online &middot; <strong>'+d.source.walkIn+'</strong> walk-in</p></div>'+
  '</div>';
  S.sales='<div class="card"><div class="sechead"><h2>Sales per '+groupName+'</h2><span class="muted">'+best+'</span></div>'+anBars(d.series,groupName)+'</div>';
  S.services='<div class="card"><h2>Sales by service</h2>'+svc+'</div>';
  S.status='<div class="card"><h2>Bookings by status</h2>'+anDonut(d.status)+'</div>';
  S.days=anDays(d.byDay||[]);
  S.times='<div class="card"><h2>Busiest times</h2><p class="muted" style="margin:2px 0 12px">Number of bookings (not cancelled or no-show) for each day and hour.</p>'+anHeat(d.heat)+'</div>';
  S.barbers=barbers;S.customers=top;
  var on=function(key){return anOn(key)&&S[key]?S[key]:'';};
  var pair=function(x,y){var l=[x,y].filter(Boolean);return l.length===2?'<div class="two">'+l.join('')+'</div>':l.join('');};
  return '<p class="muted anctx">'+esc(fmtDate(d.range.from))+(d.range.from===d.range.to?'':' to '+esc(fmtDate(d.range.to)))+' &middot; '+d.range.days+' day'+(d.range.days===1?'':'s')+' &middot; '+esc(d.scope.name)+'</p>'+empty+
    on('kpi')+on('mix')+on('sales')+pair(on('services'),on('status'))+on('days')+on('times')+pair(on('barbers'),on('customers'))+
    '<p class="muted" style="margin-top:12px">How it is counted: <strong>sales</strong> are the price of each visit marked Completed (the price is saved at that moment, so later price changes do not change past sales). <strong>Customers</strong> are different people with at least one completed visit.</p>';
}
// Most visited days: one bar per day of the week.
function anDays(rows){
  var max=Math.max.apply(null,rows.map(function(r){return r.bookings;}).concat([0]));
  if(!max)return '<div class="card"><h2>Busiest days</h2><p class="empty">No bookings in this period.</p></div>';
  var top=rows.reduce(function(a,b){return b.bookings>a.bookings?b:a;});
  return '<div class="card"><div class="sechead"><h2>Busiest days</h2><span class="muted">Most visited: <strong>'+top.day+'</strong>, '+top.bookings+' booking'+(top.bookings===1?'':'s')+'</span></div><p class="muted" style="margin:2px 0 6px">Bookings for each day of the week (not cancelled or no-show), and the sales of completed visits.</p>'+
    rows.map(function(r){return '<div class="hbar"><span class="hl">'+r.day+'</span><div class="ht"><div class="hf" style="width:'+(r.bookings?Math.max(2,r.bookings/max*100):0).toFixed(1)+'%"></div></div><span class="hv"><b>'+r.bookings+' booking'+(r.bookings===1?'':'s')+'</b> <span class="muted">'+pesoD(r.sales)+'</span></span></div>';}).join('')+'</div>';
}

/* ---------- Face and ID (camera + ID Analyzer) ---------- */
// The browser only takes the pictures (a selfie and a photo of the ID). The SERVER sends them to ID Analyzer, which checks
// that the ID is a real document and that the selfie is a live person who is the one on the ID. See docs/FACE_ID_LOGIN.md.
var camStreams=[],loginName='';
// Opens the camera in <video>. facing = 'user' (front, the selfie camera) or 'environment' (back camera, best for an ID).
// A laptop has one camera: 'environment' is only a wish ("ideal"), so it simply uses the webcam.
function openCamera(video,facing,hd){
  if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia)return Promise.reject(new Error('This browser cannot use the camera. Websites can only use it over https (or on localhost).'));
  facing=facing||'user';
  var old=video.srcObject;if(old){old.getTracks().forEach(function(t){t.stop();});camStreams=camStreams.filter(function(x){return x!==old;});}
  return navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:facing},width:{ideal:hd?1920:1280},height:{ideal:hd?1080:720}},audio:false}).then(function(stream){
    camStreams.push(stream);video.srcObject=stream;video.muted=true;video.setAttribute('playsinline','');
    video.dataset.facing=facing;
    return video.play().then(function(){
      // Mirror only a selfie from the FRONT camera (like a mirror, easier to line up). An ID is never mirrored: its text must read normally.
      var box=video.closest('.cam');
      if(box){
        var usesFront=(function(){var t=stream.getVideoTracks()[0],st=t&&t.getSettings?t.getSettings():{};return st.facingMode?st.facingMode==='user':facing==='user';})();
        box.classList.toggle('mirror',box.dataset.mirror==='1'&&usesFront);
        showFlip(box);
      }
    });
  }).catch(function(e){
    var n=e&&e.name;
    throw new Error(n==='NotAllowedError'?'The camera is blocked. Allow the camera for this site, then try again.':n==='NotFoundError'?'No camera was found on this device.':'Could not start the camera.');
  });
}
function stopCameras(){
  camStreams.forEach(function(s){s.getTracks().forEach(function(t){t.stop();});});camStreams=[];
  document.querySelectorAll('.cam video').forEach(function(v){v.srcObject=null;});
  document.querySelectorAll('.cam-flip').forEach(function(b){b.hidden=true;});
}
// The flip button shows only when the device has more than one camera (a phone), or is a touch phone/tablet. A laptop with one webcam never sees it.
function showFlip(box){
  var btn=box.querySelector('.cam-flip');if(!btn)return;
  var touch=window.matchMedia&&matchMedia('(pointer:coarse)').matches;
  if(!navigator.mediaDevices||!navigator.mediaDevices.enumerateDevices){btn.hidden=!touch;return;}
  navigator.mediaDevices.enumerateDevices().then(function(list){
    var n=list.filter(function(d){return d.kind==='videoinput';}).length;
    btn.hidden=!(n>1||touch);
  }).catch(function(){btn.hidden=!touch;});
}
// opts.oval: face guide (selfie only; the ID camera has none). opts.mirror: mirror the preview of the front camera (selfie only).
function camHtml(opts){
  opts=opts||{};
  return '<div class="cam'+(opts.oval?'':' cam-id')+'" data-mirror="'+(opts.mirror?'1':'0')+'"><video playsinline muted></video>'+
    (opts.oval?'<div class="cam-oval"></div>':'')+
    '<button type="button" class="cam-flip" hidden aria-label="Switch between the front and back camera" title="Switch camera"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><path d="M9 13.5a3.2 3.2 0 0 1 5.6-2.1M15 13.5a3.2 3.2 0 0 1-5.6 2.1"/><path d="M14.8 9.9v1.8h-1.8M9.2 17.1v-1.8h1.8"/></svg></button>'+
    '<div class="cam-msg" role="status">Press the button to open the camera.</div></div>';
}
function sayer(root){var el=root.querySelector('.cam-msg'),box=root.querySelector('.cam');return function(t,good){if(el)el.textContent=t;if(box)box.classList.toggle('ok',!!good);};}
// Makes the flip button of one camera box work: stops the current camera and opens the other one.
function wireFlip(box,hd,say){
  var btn=box.querySelector('.cam-flip'),video=box.querySelector('video');
  btn.onclick=function(){
    var next=video.dataset.facing==='environment'?'user':'environment';
    btn.disabled=true;
    openCamera(video,next,hd).catch(function(ex){
      // The other camera is missing or blocked: go back to the first one.
      return openCamera(video,video.dataset.facing==='environment'?'environment':'user',hd).then(function(){if(say)say('There is no other camera on this device.');});
    }).catch(function(){}).then(function(){btn.disabled=false;});
  };
}
// One frame of the camera as a JPG picture, NOT mirrored (the preview may be mirrored, the picture never is).
function snap(video,max,q){
  var w=video.videoWidth,h=video.videoHeight,k=Math.min(1,max/Math.max(w,h));
  var c=document.createElement('canvas');c.width=Math.max(1,Math.round(w*k));c.height=Math.max(1,Math.round(h*k));
  c.getContext('2d').drawImage(video,0,0,c.width,c.height);
  return c.toDataURL('image/jpeg',q);
}
// Selfie: press the button to open the front camera, press again to take the picture. onDone gets the picture.
// btn is the button that opens the camera; its label changes to "Take selfie".
function wireSelfie(root,btn,errEl,onDone){
  var box=root.querySelector('.cam'),video=box.querySelector('video'),say=sayer(root),open=false;
  wireFlip(box,false,say);
  btn.onclick=function(){
    errEl.textContent='';
    if(!open){
      var oldShot=box.querySelector('.cam-shot');if(oldShot)oldShot.remove();
      box.classList.remove('taken');
      btn.disabled=true;say('Opening the camera...');
      openCamera(video,'user',false).then(function(){
        open=true;btn.disabled=false;btn.textContent='Take selfie';
        say('Face inside the oval, in good light, looking straight at the camera. Then press Take selfie.');
      }).catch(function(ex){stopCameras();btn.disabled=false;btn.textContent='Try again';errEl.textContent=(ex&&ex.message)||'Something went wrong.';say('Press the button to try again.');});
      return;
    }
    if(!video.videoWidth){say('The camera is not ready yet. One moment...');return;}
    var shot=snap(video,800,.9);
    stopCameras();open=false;btn.textContent='Retake selfie';
    // Show the picture that was taken (mirrored like the preview was), so a bad one can be retaken.
    var im=document.createElement('img');im.className='cam-shot';im.alt='Your selfie';im.src=shot;
    box.insertBefore(im,box.querySelector('.cam-msg'));box.classList.add('taken');
    onDone(shot);
  };
}

// ID picture: upload a photo or take one with the camera (no face oval here, and flippable on a phone). onResult gets {image} or null.
function idPickerHtml(){
  return '<div class="idpick"><div class="idprev" id="idPrev"><span class="muted">No ID photo yet</span></div><div class="idbtns"><label class="btn">Upload photo<input type="file" id="idFile" accept="image/*" hidden></label><button type="button" class="btn" id="idCamBtn">Use camera</button></div><div id="idCam" hidden>'+camHtml({oval:false,mirror:false})+'<button type="button" class="btn primary" id="idShot">Take photo</button></div><p class="muted" id="idMsg" role="status"></p></div>';
}
function wireIdPicker(root,onResult){
  var prev=root.querySelector('#idPrev'),msg=root.querySelector('#idMsg'),cam=root.querySelector('#idCam'),box=cam.querySelector('.cam'),video=box.querySelector('video');
  wireFlip(box,true,function(t){msg.textContent=t;});
  function use(dataUrl){
    onResult(null);msg.textContent='Reading the picture...';
    var im=new Image();
    im.onload=function(){
      prev.innerHTML='';im.alt='Your ID photo';prev.appendChild(im);
      // Too small to read: say so now, before a check is spent on it.
      if(Math.max(im.naturalWidth,im.naturalHeight)<700){msg.textContent='This picture is too small to read. Take it again closer, or upload a bigger photo.';return;}
      msg.textContent='ID photo ready. Make sure all four corners are visible and the text is sharp.';
      // A small copy is what gets stored (the full-size picture is only used for the check): keeps the database row small.
      var k=Math.min(1,700/Math.max(im.naturalWidth,im.naturalHeight)),c=document.createElement('canvas');
      c.width=Math.max(1,Math.round(im.naturalWidth*k));c.height=Math.max(1,Math.round(im.naturalHeight*k));
      c.getContext('2d').drawImage(im,0,0,c.width,c.height);
      onResult({image:dataUrl,thumb:c.toDataURL('image/jpeg',.7)});
    };
    im.onerror=function(){msg.textContent='Could not read that picture.';};
    im.src=dataUrl;
  }
  root.querySelector('#idFile').onchange=function(e){
    var f=e.target.files[0];e.target.value='';if(!f)return;
    cam.hidden=true;stopCameras();
    readImage(f,1600,.9).then(use).catch(function(ex){msg.textContent=ex.message;});
  };
  root.querySelector('#idCamBtn').onclick=function(){
    cam.hidden=false;sayer(cam)('Hold the ID flat and fill the frame. The photo and text must be sharp.');
    // Back camera first (phones); a laptop only has its webcam, which is used as it is (not mirrored).
    openCamera(video,'environment',true).catch(function(ex){msg.textContent=ex.message;});
  };
  root.querySelector('#idShot').onclick=function(){
    if(!video.videoWidth){msg.textContent='The camera is not ready yet.';return;}
    var shot=snap(video,1600,.9);
    stopCameras();cam.hidden=true;use(shot);
  };
}

/* ----- Login steps 2 and 3 ----- */
function afterLogin(u){
  session=u;
  return loadStaffData().then(function(){
    ui.mode='app';ui.view='dashboard';render();
    if(db.security&&db.security.enabled&&!db.security.enrolled)setTimeout(function(){toast('Tip: register your face and ID on the Face and ID page to secure your account.');},700);
  });
}
function loginRestart(ex){
  if(ex&&ex.data&&ex.data.restart){toast(ex.message);renderLogin();return true;}
  return false;
}
function loginFaceStep(name){
  var card=$('.login'),shot=null;
  $('.login-stage').classList.add('scanning');   // freeze the decorative animation so the camera gets the full speed of the device
  card.innerHTML='<span class="login-chip">Step 2 of 3</span><h1>Selfie check</h1><p class="muted">Hi '+esc(name)+'! Take a live selfie so we can confirm it is really you.</p>'+camHtml({oval:true,mirror:true})+'<p id="lErr" class="err" role="alert"></p><div class="stepbtns"><button class="btn" id="fCancel" type="button">Cancel</button><button class="btn" id="fNext" type="button" hidden>Continue</button><button class="btn primary" id="fStart" type="button">Start camera</button></div>';
  var err=$('#lErr'),next=$('#fNext');
  $('#fCancel').onclick=function(){stopCameras();api.post('/auth/cancel').catch(function(){});renderLogin();};
  wireSelfie(card,$('#fStart'),err,function(img){
    shot=img;
    sayer(card)('Selfie taken. Continue, or retake it.',true);
    next.hidden=false;next.className='btn primary';$('#fStart').className='btn';
  });
  next.onclick=function(){if(shot)loginIdStep(shot);};
}
function loginIdStep(selfie){
  var card=$('.login'),found=null;
  card.innerHTML='<span class="login-chip">Step 3 of 3</span><h1>ID check</h1><p class="muted">Show the same ID you registered. Use the real card: a photo of a screen or a copy will be refused.</p>'+idPickerHtml()+'<label>Last 4 letters or digits of the ID number<input id="iLast4" maxlength="4" autocomplete="off" placeholder="For example 9012"></label><p id="lErr" class="err" role="alert"></p><div class="stepbtns"><button class="btn" id="iBack" type="button">Retake selfie</button><button class="btn" id="iCancel" type="button">Cancel</button><button class="btn primary" id="iGo" type="button" disabled>Verify and log in</button></div>';
  var go=$('#iGo'),err=$('#lErr');
  var sync=function(){go.disabled=!(found&&$('#iLast4').value.trim().length===4);};
  wireIdPicker(card,function(r){found=r;sync();});
  $('#iLast4').oninput=sync;
  $('#iBack').onclick=function(){stopCameras();loginFaceStep(loginName);};
  $('#iCancel').onclick=function(){stopCameras();api.post('/auth/cancel').catch(function(){});renderLogin();};
  go.onclick=function(){
    go.disabled=true;err.textContent='';stopCameras();
    var msg=card.querySelector('#idMsg');if(msg)msg.textContent='Checking your ID and selfie. This can take a few seconds...';
    api.post('/auth/verify',{selfie:selfie,idImage:found.image,idLast4:$('#iLast4').value.trim()})
    .then(afterLogin)
    .catch(function(ex){if(loginRestart(ex))return;err.textContent=(ex&&ex.message)||'Something went wrong.';if(msg)msg.textContent='';sync();});
  };
}

/* ----- Face and ID page ----- */
function viewSecurity(){
  var s=db.security||{enrolled:false},admin=session.role==='admin';
  var main;
  if(s.enrolled){
    main='<div class="card"><div class="sechead"><h2>Your face and ID</h2><span class="badge b-confirmed">Registered</span></div>'+
    '<div class="secgrid"><dl class="secdl"><dt>Registered on</dt><dd>'+esc(s.enrolledAt?new Date(s.enrolledAt).toLocaleString():'')+'</dd><dt>ID</dt><dd>'+esc(s.idType)+', ending in '+esc(s.idLast4)+'</dd><dt>Checked by</dt><dd>ID Analyzer (ID and selfie). No selfie is kept here.</dd></dl>'+
    '<div class="idthumb"><img src="/api/security/id-image?v='+esc(s.enrolledAt||'')+'" alt="Your registered ID"><p class="muted">Only you can see this photo. It is stored encrypted.</p></div></div>'+
    '<div class="secbtns"><button class="btn primary" data-act="sec-enroll">Register again</button><button class="btn danger" data-act="sec-remove">Remove my face and ID</button></div></div>';
  }else{
    main='<div class="card"><div class="sechead"><h2>Secure your account</h2><span class="badge b-pending">Not registered</span></div>'+
    '<p>Register your face and your ID. From then on, logging in needs three things: your <strong>password</strong>, a live <strong>selfie</strong>, and your <strong>real ID</strong>, which must match the one you register now. Fake IDs, photos of screens and printed photos are refused.</p>'+
    '<ul class="plain"><li>Takes about a minute and needs a camera.</li><li>Your selfie and ID photo are checked by ID Analyzer, an outside service. Only your ID photo and number are kept here, encrypted. No selfies.</li><li>You can remove it any time.</li></ul>'+
    '<div class="secbtns"><button class="btn primary" data-act="sec-enroll">Register my face and ID</button></div></div>';
  }
  var note=s.enabled===false?'<div class="card"><p class="muted">Face and ID checking at login is switched off in the system settings (BIOMETRIC_LOGIN=false), so registration has no effect yet.</p></div>':'';
  var accounts='';
  if(admin){
    var info=paged('sec',db.secAccounts||[]);
    accounts='<div class="card"><h2>Accounts</h2><p class="muted" style="margin:4px 0 12px">If someone cannot pass the check (broken camera, new ID), reset them. They log in with their password and register again.</p><div class="tablewrap"><table><thead><tr><th>Name</th><th>Role</th><th>Face and ID</th><th></th></tr></thead><tbody>'+
    info.rows.map(function(a){return '<tr><td><strong>'+esc(a.name)+'</strong><br><span class="muted">'+esc(a.username)+'</span></td><td>'+esc(a.role)+'</td><td>'+(a.enrolled?'<span class="badge b-confirmed">Registered</span>':'<span class="badge b-pending">Not registered</span>')+'</td><td>'+(a.enrolled?'<button class="btn sm danger" data-act="sec-reset" data-id="'+a.id+'">Reset</button>':'')+'</td></tr>';}).join('')+
    '</tbody></table></div>'+pagerHtml('sec',info)+'</div>';
  }
  $('#content').innerHTML='<div class="head"><div><h1>Face and ID</h1><p class="muted">Extra protection for your login.</p></div></div>'+note+main+accounts+
  '<p class="muted" style="margin-top:12px">The camera only works on https:// websites (or on localhost).</p>';
}
function enrollWizard(){
  var en={selfie:null,id:null},types=(db.security&&db.security.idTypes)||{};
  function s1(){
    openModal('<h2>Register your face and ID</h2><p class="muted">Step 1 of 4: Your consent</p><ul class="plain"><li>You will take a <strong>selfie</strong> and a <strong>photo of your government ID</strong>.</li><li>Both pictures are sent securely to <strong>ID Analyzer</strong>, an outside identity-verification service, which checks that the ID is real and that the selfie is you.</li><li>This system keeps only your <strong>ID photo</strong> and number (encrypted). The selfie is not kept by this system.</li><li>They are used only to check who you are when you log in. You can remove them any time on this page.</li></ul><div class="checks" style="margin:12px 0"><label><input type="checkbox" id="enC">I understand and agree</label></div><p class="err" id="enErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn primary" id="enNext">Continue</button></div>');
    $('#enNext').onclick=function(){if(!$('#enC').checked){$('#enErr').textContent='Please tick the box to continue.';return;}s2();};
  }
  function s2(){
    openModal('<h2>Take a selfie</h2><p class="muted">Step 2 of 4: Look straight at the camera, face inside the oval, in good light. No hat or sunglasses.</p>'+camHtml({oval:true,mirror:true})+'<p class="err" id="enErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" id="enBack">Back</button><button type="button" class="btn primary" id="enNext" hidden>Continue</button><button type="button" class="btn primary" id="enStart">Start camera</button></div>');
    var root=$('#modal'),next=$('#enNext'),start=$('#enStart');
    $('#enBack').onclick=function(){stopCameras();s1();};
    wireSelfie(root,start,$('#enErr'),function(img){
      en.selfie=img;sayer(root)('Selfie taken. Continue, or retake it.',true);
      next.hidden=false;start.className='btn';
    });
    next.onclick=function(){stopCameras();if(en.selfie)s3();};
  }
  function s3(){
    openModal('<h2>Add your ID</h2><p class="muted">Step 3 of 4: Use your own government ID (the real card, not a copy or a screen). The photo on it must be your face.</p><label>Type of ID<select id="enType"><option value="">Choose...</option>'+Object.keys(types).map(function(k){return '<option value="'+esc(k)+'">'+esc(types[k])+'</option>';}).join('')+'</select></label><label>ID number<input id="enNum" maxlength="30" autocomplete="off"></label>'+idPickerHtml()+'<p class="err" id="enErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" id="enBack">Back</button><button type="button" class="btn primary" id="enNext" disabled>Continue</button></div>');
    var root=$('#modal'),next=$('#enNext');
    var sync=function(){
      var ok=en.id&&$('#enType').value&&/^[A-Za-z0-9\- ]{4,30}$/.test($('#enNum').value.trim());
      next.disabled=!ok;
    };
    wireIdPicker(root,function(r){en.id=r;$('#enErr').textContent='';sync();});
    $('#enType').onchange=sync;$('#enNum').oninput=sync;
    $('#enBack').onclick=function(){stopCameras();s2();};
    next.onclick=function(){en.idType=$('#enType').value;en.idNumber=$('#enNum').value.trim();stopCameras();s4();};
  }
  function s4(){
    openModal('<h2>Confirm with your password</h2><p class="muted">Step 4 of 4: This stops anyone else from changing your face and ID. Checking the ID can take a few seconds.</p><label>Your password<input type="password" id="enPw" autocomplete="current-password"></label><p class="err" id="enErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" id="enBack">Back</button><button type="button" class="btn primary" id="enSave">Save</button></div>');
    $('#enBack').onclick=s3;
    $('#enSave').onclick=function(){
      var b=this;b.disabled=true;b.textContent='Checking...';$('#enErr').textContent='';
      api.post('/security/enroll',{password:$('#enPw').value,consent:true,selfie:en.selfie,idImage:en.id.image,idThumb:en.id.thumb,idType:en.idType,idNumber:en.idNumber})
      .then(function(){closeModal();return refresh();}).then(function(){toast('Face and ID registered. You will be asked for them next time you log in.');})
      .catch(function(ex){$('#enErr').textContent=(ex&&ex.message)||'Something went wrong.';b.disabled=false;b.textContent='Save';});
    };
  }
  s1();
}
function removeBioModal(){
  openModal('<h2>Remove my face and ID</h2><p class="muted">Your login goes back to password only.</p><label>Your password<input type="password" id="rmPw" autocomplete="current-password"></label><p class="err" id="rmErr" role="alert"></p><div class="mfoot"><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn danger" id="rmGo">Remove</button></div>');
  $('#rmGo').onclick=function(){
    var b=this;b.disabled=true;
    api.post('/security/remove',{password:$('#rmPw').value}).then(function(){closeModal();return refresh();}).then(function(){toast('Face and ID removed');})
    .catch(function(ex){$('#rmErr').textContent=(ex&&ex.message)||'Something went wrong.';b.disabled=false;});
  };
}

/* ---------- Motion ---------- */
// Elements fade and slide in as they scroll into view. Skipped for people who ask their device to reduce motion.
(function(){
  if((window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)||!('IntersectionObserver' in window))return;
  var SEL='.landing .block>h2,.landing .block>.sub,.tile,.svc-card,.barber,.steps li,.visit>*,.cta,.wrap>.intro,.book-grid>*,#content>*:not(#anBody),.gcard,.stat,.rcard,.fbitem';   // #anBody (analytics) is one huge block that fills in later, so it is not revealed as a whole
  var io=new IntersectionObserver(function(list){
    list.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}});
  },{threshold:0,rootMargin:'0px 0px -5% 0px'});   // threshold 0: a very tall block (like the analytics page on a phone) must still appear as soon as its top shows
  var lastView=null;
  function scan(){
    var inApp=!!document.getElementById('content');
    // On the dashboard only animate when the person switches section, not when data refreshes after an action.
    var replay=!inApp||lastView!==ui.view;
    lastView=inApp?ui.view:null;
    var groups=new Map();
    document.querySelectorAll(SEL).forEach(function(el){
      if(el.dataset.mo)return;
      el.dataset.mo='1';
      if(!replay)return;
      var k=el.parentNode,n=groups.get(k)||0;groups.set(k,n+1);
      el.style.setProperty('--d',Math.min(n,9)*60+'ms');
      el.classList.add('rv');
      el.addEventListener('animationend',function(ev){if(ev.target===el){el.classList.remove('rv','in');el.style.removeProperty('--d');}});
      io.observe(el);
    });
  }
  var queued=false;
  new MutationObserver(function(){
    if(queued)return;queued=true;
    requestAnimationFrame(function(){queued=false;scan();});
  }).observe(document.getElementById('main'),{childList:true,subtree:true});
})();

init();
})();
