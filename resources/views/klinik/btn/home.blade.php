@php
    $img = fn ($f) => \App\Support\Tenant::gambar($f);
    $wa = fn ($no, $pesan) => 'https://wa.me/'.$no.'?text='.rawurlencode($pesan);
    $waKlinik = $wa($klinik['wa_klinik'], 'Halo '.$klinik['nama'].', saya ingin bertanya tentang layanan klinik.');
    $icons = [
        'stethoscope' => '<path d="M6 3v6a6 6 0 0 0 12 0V3"/><path d="M12 15v2a4 4 0 0 0 8 0v-1"/><circle cx="20" cy="14" r="2"/>',
        'tooth' => '<path d="M7 3c-2.5 0-4 2-4 4.5 0 3 1.5 4 2 7 .5 3 1 6.5 2.5 6.5S9.5 17 12 17s3 4 4.5 4 2-3.5 2.5-6.5c.5-3 2-4 2-7C21 5 19.5 3 17 3c-2 0-3 1-5 1S9 3 7 3z"/>',
        'flask' => '<path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.5L14 9V3"/><path d="M7 15h10"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'heart' => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 1 0-7.1 7.1L12 21.5l8.8-8.8a5 5 0 0 0 0-7.1z"/>',
        'bed' => '<path d="M3 7v12M3 15h18v4M21 15v-3a3 3 0 0 0-3-3h-7v6"/><circle cx="7" cy="11" r="2"/>',
        'pulse' => '<path d="M3 12h4l2-5 4 10 2-5h6"/>',
        'baby' => '<circle cx="12" cy="8" r="4"/><path d="M10 8h.01M14 8h.01M10.5 10c.8.6 2.2.6 3 0"/><path d="M6 21c0-3.3 2.7-6 6-6s6 2.7 6 6"/>',
        'pill' => '<path d="M10.5 20.5a5 5 0 0 1-7-7l7-7a5 5 0 0 1 7 7z"/><path d="M8.5 8.5l7 7"/>',
        'ambulance' => '<path d="M3 17V7h11v10M14 10h4l3 3v4h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M8.5 9v4M6.5 11h4"/>',
        'sparkle' => '<path d="M12 3l1.8 5.4L19 10l-5.2 1.6L12 17l-1.8-5.4L5 10l5.2-1.6z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo />
    <link rel="icon" type="image/png" href="{{ $img('favicon-btn.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --green:#0b5d33; --green-2:#12884a; --green-soft:#e3f3e9;
            --rose:#d32f2f; --rose-soft:#fdeaea; --gold:#e0a800;
            --cream:#fbf8f4; --ink:#1f2a27; --muted:#66706d; --line:#e9e2d8;
            --serif:'Cormorant Garamond',Georgia,serif; --sans:'Plus Jakarta Sans',system-ui,sans-serif;
            --radius:18px; --shadow:0 18px 50px -20px rgba(15,77,58,.25);
        }
        *{box-sizing:border-box;margin:0;padding:0}
        html{scroll-behavior:smooth}
        body{font-family:var(--sans);color:var(--ink);background:var(--cream);line-height:1.65;font-size:16px;-webkit-font-smoothing:antialiased}
        img{display:block;max-width:100%}
        a{color:inherit;text-decoration:none}
        .wrap{max-width:1180px;margin:0 auto;padding:0 24px}
        .eyebrow{font-size:12px;letter-spacing:.22em;text-transform:uppercase;color:var(--gold);font-weight:600}
        h1,h2,h3{font-family:var(--serif);font-weight:600;line-height:1.1;color:var(--green)}
        h2{font-size:clamp(34px,4.2vw,52px)}
        .lead{color:var(--muted);font-size:17px;max-width:620px}
        .btn{white-space:nowrap;display:inline-flex;align-items:center;gap:8px;padding:14px 26px;border-radius:999px;font-weight:600;font-size:15px;transition:.2s;border:1.5px solid transparent;cursor:pointer;font-family:var(--sans)}
        .btn-primary{background:var(--green);color:#fff}
        .btn-primary:hover{background:var(--green-2);transform:translateY(-1px)}
        .btn-outline{border-color:var(--green);color:var(--green);background:transparent}
        .btn-outline:hover{background:var(--green);color:#fff}
        .btn-rose{background:var(--rose);color:#fff}
        .btn-rose:hover{filter:brightness(1.08);transform:translateY(-1px)}
        .btn-light{background:#fff;color:var(--green)}
        section{padding:110px 0}
        .section-head{display:flex;justify-content:space-between;align-items:end;gap:30px;margin-bottom:54px;flex-wrap:wrap}
        .section-head h2{margin-top:10px}

        /* topbar & header */
        .topbar{background:var(--green);color:#dfeae5;font-size:13px}
        .topbar .wrap{display:flex;justify-content:space-between;gap:16px;padding-top:9px;padding-bottom:9px;flex-wrap:wrap}
        .topbar a{color:#fff;font-weight:600}
        header.nav{position:sticky;top:0;z-index:50;background:rgba(251,248,244,.92);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
        .nav .wrap{display:flex;align-items:center;justify-content:space-between;height:78px;gap:20px}
        .brand{display:flex;align-items:center;gap:12px}
        .brand-mark{width:42px;height:42px;border-radius:12px;background:var(--green);display:grid;place-items:center;color:#fff;font-size:26px;font-weight:700;line-height:1}
        .brand b{display:block;font-family:var(--serif);font-size:24px;color:var(--green);line-height:1}
        .brand small{font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:var(--muted)}
        .menu{display:flex;gap:28px;font-size:14.5px;font-weight:500}
        .menu a{color:var(--ink);opacity:.85}
        .menu a:hover{color:var(--green);opacity:1}
        .menu a.diva{color:var(--rose);font-weight:600}
        .nav-cta{display:flex;gap:10px;align-items:center}
        .burger{display:none;background:none;border:0;cursor:pointer;padding:8px}
        .burger span{display:block;width:24px;height:2px;background:var(--green);margin:5px 0}

        /* hero */
        .hero{padding:70px 0 100px;position:relative;overflow:hidden}
        .hero::before{content:"";position:absolute;right:-180px;top:-120px;width:620px;height:620px;border-radius:50%;background:radial-gradient(circle,var(--rose-soft),transparent 70%);z-index:-1}
        .hero .wrap{display:grid;grid-template-columns:1.05fr .95fr;gap:60px;align-items:center}
        .hero h1{font-size:clamp(46px,6vw,80px);margin:18px 0 22px;letter-spacing:-.5px}
        .hero h1 em{font-style:italic;color:var(--rose)}
        .hero .lead{font-size:18px;margin-bottom:34px}
        .hero-actions{display:flex;gap:12px;flex-wrap:wrap}
        .hero-stats{display:flex;gap:40px;margin-top:48px;padding-top:28px;border-top:1px solid var(--line)}
        .hero-stats b{display:block;font-family:var(--serif);font-size:38px;color:var(--green);line-height:1}
        .hero-stats span{font-size:13px;color:var(--muted)}
        .hero-media{position:relative;height:600px}
        .hero-media .main{position:absolute;right:0;top:0;width:78%;height:88%;border-radius:200px 200px var(--radius) var(--radius);overflow:hidden;box-shadow:var(--shadow)}
        .hero-media .main img,.hero-media .sub img{width:100%;height:100%;object-fit:cover}
        .hero-media .sub{position:absolute;left:0;bottom:0;width:46%;height:46%;border-radius:var(--radius);overflow:hidden;border:8px solid var(--cream);box-shadow:var(--shadow)}
        .hero-badge{position:absolute;left:4%;top:12%;background:#fff;border-radius:16px;padding:14px 18px;box-shadow:var(--shadow);display:flex;gap:12px;align-items:center;font-size:13px}
        .hero-badge i{width:38px;height:38px;border-radius:50%;background:var(--rose-soft);display:grid;place-items:center;color:var(--rose);font-style:normal;font-weight:700}
        .hero-badge b{display:block;color:var(--green);font-size:14px}

        /* intro */
        .intro{background:#fff}
        .intro .wrap{display:grid;grid-template-columns:.9fr 1.1fr;gap:70px;align-items:center}
        .intro-img{border-radius:var(--radius);overflow:hidden;aspect-ratio:4/5;box-shadow:var(--shadow)}
        .intro-img img{width:100%;height:100%;object-fit:cover}
        .intro h2{margin:12px 0 22px}
        .intro p{color:var(--muted);margin-bottom:16px}
        .signature{display:flex;gap:16px;margin-top:28px;flex-wrap:wrap}
        .signature div{padding:14px 20px;border-left:3px solid var(--gold);background:var(--cream);border-radius:0 12px 12px 0}
        .signature b{display:block;font-family:var(--serif);font-size:20px;color:var(--green)}
        .signature span{font-size:13px;color:var(--muted)}

        /* diva */
        .diva{background:linear-gradient(180deg,var(--rose-soft),var(--cream))}
        .diva h2{color:#7d2c48}
        .diva .eyebrow{color:var(--rose)}
        .diva-brand{display:flex;align-items:center;gap:18px}
        .diva-brand img{width:84px;height:84px;border-radius:50%;object-fit:cover;box-shadow:0 8px 24px -10px rgba(196,91,124,.5)}
        .program{display:grid;grid-template-columns:repeat(4,1fr);gap:22px}
        .card-p{background:#fff;border-radius:var(--radius);overflow:hidden;box-shadow:0 10px 30px -18px rgba(125,44,72,.35);display:flex;flex-direction:column;transition:.25s}
        .card-p:hover{transform:translateY(-6px)}
        .card-p .ph{aspect-ratio:4/3.4;overflow:hidden}
        .card-p .ph img{width:100%;height:100%;object-fit:cover;transition:.6s}
        .card-p:hover .ph img{transform:scale(1.06)}
        .card-p .bd{padding:24px 22px 26px;flex:1;display:flex;flex-direction:column}
        .card-p h3{font-size:34px;color:#7d2c48}
        .card-p .sub{font-size:13px;color:var(--rose);font-weight:600;margin-bottom:14px}
        .card-p ul{list-style:none;font-size:14px;color:var(--muted);flex:1}
        .card-p li{padding:6px 0;border-bottom:1px dashed #f0d9e1}
        .card-p li:last-child{border:0}
        .card-p a{margin-top:18px;font-size:14px;font-weight:600;color:var(--rose)}
        .diva-note{margin-top:40px;display:flex;justify-content:space-between;align-items:center;gap:20px;background:#fff;border-radius:var(--radius);padding:26px 32px;flex-wrap:wrap}
        .diva-note p{color:var(--muted)}
        .diva-note b{color:#7d2c48}

        /* why */
        .why{background:var(--green);color:#e7f0ec}
        .why h2{color:#fff}
        .why .lead{color:#b9cfc6}
        .why-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:1px;background:rgba(255,255,255,.12);border-radius:var(--radius);overflow:hidden}
        .why-item{background:var(--green);padding:34px 26px}
        .why-item .num{font-family:var(--serif);font-size:46px;color:var(--gold);line-height:1}
        .why-item h3{color:#fff;font-size:24px;margin:16px 0 10px}
        .why-item p{font-size:14px;color:#b9cfc6}

        /* layanan */
        .svc{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
        .svc-item{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:32px 30px;transition:.25s}
        .svc-item:hover{border-color:var(--green);box-shadow:var(--shadow)}
        .svc-ico{width:56px;height:56px;border-radius:16px;background:var(--green-soft);display:grid;place-items:center;color:var(--green);margin-bottom:22px}
        .svc-ico svg{width:28px;height:28px}
        .svc-item h3{font-size:28px;margin-bottom:10px}
        .svc-item p{color:var(--muted);font-size:15px}

        /* dokter */
        .doctors{background:#fff}
        .doctors .wrap{display:grid;grid-template-columns:1fr 1fr;gap:70px;align-items:center}
        .doc-photo{border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow);aspect-ratio:3/4}
        .doc-photo img{width:100%;height:100%;object-fit:cover;object-position:center 35%}
        .doc-list{display:grid;gap:16px;margin-top:34px}
        .doc{display:flex;gap:18px;align-items:flex-start;padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--cream)}
        .doc-av{width:54px;height:54px;flex:none;border-radius:50%;background:var(--green);color:#fff;display:grid;place-items:center;font-family:var(--serif);font-size:24px}
        .doc b{display:block;font-size:17px}
        .doc span{font-size:14px;color:var(--muted)}
        .doc .jd{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
        .doc .jd em{font-style:normal;font-size:12px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:4px 10px;color:var(--green)}

        /* galeri */
        .gal{columns:3 260px;column-gap:16px}
        .gal figure{break-inside:avoid;margin-bottom:16px;border-radius:14px;overflow:hidden;position:relative}
        .gal figcaption{position:absolute;left:0;right:0;bottom:0;padding:30px 14px 12px;color:#fff;font-size:13px;background:linear-gradient(transparent,rgba(0,0,0,.6));opacity:0;transition:.3s}
        .gal figure:hover figcaption{opacity:1}

        /* artikel */
        .art{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
        .art a{background:#fff;border-radius:var(--radius);overflow:hidden;border:1px solid var(--line);display:block;transition:.25s}
        .art a:hover{box-shadow:var(--shadow)}
        .art .ph{aspect-ratio:16/10;background:var(--green-soft);overflow:hidden}
        .art .ph img{width:100%;height:100%;object-fit:cover}
        .art .bd{padding:22px}
        .art time{font-size:12px;color:var(--gold);letter-spacing:.1em;text-transform:uppercase}
        .art h3{font-size:24px;margin-top:6px}

        /* lokasi */
        .loc .wrap{display:grid;grid-template-columns:1fr 1.15fr;gap:50px;align-items:stretch}
        .loc-card{background:#fff;border-radius:var(--radius);padding:40px;border:1px solid var(--line)}
        .loc-card h2{margin:10px 0 24px}
        .loc-row{display:flex;gap:14px;padding:16px 0;border-bottom:1px solid var(--line);font-size:15px}
        .loc-row:last-of-type{border:0}
        .loc-row .k{width:110px;flex:none;color:var(--muted);font-size:13px;text-transform:uppercase;letter-spacing:.08em;padding-top:2px}
        .hours div{display:grid;grid-template-columns:120px 1fr;gap:12px;padding:2px 0}
        .hours div b{font-weight:600}
        .map{border-radius:var(--radius);overflow:hidden;min-height:440px;box-shadow:var(--shadow)}
        .map iframe{width:100%;height:100%;border:0;min-height:440px}

        /* cta */
        .cta{padding:0 0 110px}
        .cta-box{position:relative;border-radius:28px;overflow:hidden;color:#fff;padding:80px 60px;background:var(--green)}
        .cta-box img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.28}
        .cta-box > div{position:relative;max-width:620px}
        .cta-box h2{color:#fff;margin:12px 0 18px}
        .cta-box p{color:#dfeae5;margin-bottom:30px}

        footer{background:#0b3a2c;color:#a9c2b8;padding:70px 0 30px;font-size:14px}
        .foot{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:40px}
        footer h4{color:#fff;font-size:14px;letter-spacing:.12em;text-transform:uppercase;margin-bottom:18px}
        footer li{list-style:none;padding:5px 0}
        footer a:hover{color:#fff}
        .foot-bottom{margin-top:50px;padding-top:24px;border-top:1px solid rgba(255,255,255,.1);display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;font-size:13px}

        /* floating wa & modal */
        .wa-float{position:fixed;right:22px;bottom:22px;z-index:60;background:#25d366;color:#fff;border-radius:999px;padding:14px 20px;display:flex;gap:10px;align-items:center;font-weight:600;box-shadow:0 12px 30px -10px rgba(37,211,102,.7)}
        .wa-float svg{width:22px;height:22px}
        .modal{position:fixed;inset:0;z-index:100;background:rgba(15,30,25,.55);display:none;align-items:center;justify-content:center;padding:20px}
        .modal.open{display:flex}
        .modal-box{background:#fff;border-radius:22px;max-width:520px;width:100%;padding:34px;position:relative;max-height:92vh;overflow:auto}
        .modal-box h3{font-size:34px;margin-bottom:6px}
        .modal-box p.s{color:var(--muted);font-size:14px;margin-bottom:22px}
        .modal-close{position:absolute;right:18px;top:14px;background:none;border:0;font-size:28px;cursor:pointer;color:var(--muted)}
        .field{margin-bottom:14px}
        .field label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
        .field input,.field select,.field textarea{width:100%;padding:12px 14px;border:1px solid var(--line);border-radius:12px;font:inherit;font-size:15px;background:var(--cream)}
        .field input:focus,.field select:focus,.field textarea:focus{outline:2px solid var(--green-soft);border-color:var(--green)}
        .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}

        .brand b{font-size:21px;white-space:nowrap}
        .menu{gap:20px}
        .menu a{white-space:nowrap}
        .brand-logo{width:54px;height:54px;border-radius:50%;background:#fff;object-fit:contain;flex:none}
        footer .brand-logo{box-shadow:0 0 0 3px rgba(255,255,255,.15)}
        @media (max-width:640px){.brand-logo{width:42px;height:42px}}
        /* BTN: darurat, rawat inap, jadwal */
        .live{display:inline-block;width:8px;height:8px;border-radius:50%;background:#7CFC9a;margin-right:4px;box-shadow:0 0 0 0 rgba(124,252,154,.7);animation:live 1.6s infinite}
        @keyframes live{70%{box-shadow:0 0 0 8px rgba(124,252,154,0)}100%{box-shadow:0 0 0 0 rgba(124,252,154,0)}}
        .sos{padding:0;background:var(--rose);color:#fff}
        .sos .wrap{display:flex;justify-content:space-between;align-items:center;gap:20px;padding-top:22px;padding-bottom:22px;flex-wrap:wrap}
        .sos b{display:block;font-size:20px}
        .sos span{opacity:.92}
        .sos .btn-light{color:var(--rose)}
        .legal{margin-top:22px;font-size:13.5px;color:var(--muted)}
        .inap{background:var(--green-soft)}
        .inap .wrap{display:grid;grid-template-columns:1fr 1fr;gap:64px;align-items:center}
        .inap-img{border-radius:var(--radius);overflow:hidden;aspect-ratio:4/3;box-shadow:var(--shadow)}
        .inap-img img{width:100%;height:100%;object-fit:cover}
        .checks{list-style:none;margin-top:22px}
        .checks li{position:relative;padding:9px 0 9px 32px;border-bottom:1px dashed #c9e3d3;color:var(--muted)}
        .checks li::before{content:"✓";position:absolute;left:0;top:9px;width:22px;height:22px;border-radius:50%;background:var(--green);color:#fff;font-size:12px;display:grid;place-items:center}
        .checks b{color:var(--ink)}
        .sched{margin-top:26px;background:#fff;border-radius:var(--radius);padding:8px 22px 14px;box-shadow:0 10px 30px -20px rgba(0,0,0,.3)}
        .sched-poli{margin-top:14px;padding:6px 12px;border-radius:8px;background:var(--green);color:#fff;font-size:13px;font-weight:700;letter-spacing:.03em}
        .sched-row{display:grid;grid-template-columns:1.4fr 1fr auto;gap:12px;padding:9px 4px;border-bottom:1px solid var(--line);font-size:14.5px}
        .sched-row:last-child{border-bottom:0}
        .sched-row span{color:var(--muted)}
        .sched-row em{font-style:normal;font-weight:600;color:var(--green)}

        @media (min-width:1201px){ .svc{grid-template-columns:repeat(5,1fr)} }
        @media (max-width:1280px){
            .menu{display:none}
            .burger{display:block}
            .menu.open{display:flex;position:absolute;top:78px;left:0;right:0;flex-direction:column;background:var(--cream);padding:20px 24px;border-bottom:1px solid var(--line)}
        }
        @media (max-width:1024px){
            .inap .wrap{grid-template-columns:1fr}
            .menu{display:none}
            .burger{display:block}
            .menu.open{display:flex;position:absolute;top:78px;left:0;right:0;flex-direction:column;background:var(--cream);padding:20px 24px;border-bottom:1px solid var(--line)}
            .hero .wrap,.intro .wrap,.doctors .wrap,.loc .wrap{grid-template-columns:1fr}
            .hero-media{height:480px}
            .program{grid-template-columns:repeat(2,1fr)}
            .why-grid{grid-template-columns:repeat(2,1fr)}
            .svc,.art{grid-template-columns:repeat(2,1fr)}
            .foot{grid-template-columns:1fr 1fr}
        }
        @media (max-width:640px){
            section{padding:76px 0}
            .nav-cta .btn-outline,.nav-cta .btn-rose{display:none}
            .sched-row{grid-template-columns:1fr;gap:2px}
            .hero{padding-top:40px}
            .hero-media{height:400px}
            .hero-stats{gap:24px}
            .program,.why-grid,.svc,.art,.foot{grid-template-columns:1fr}
            .cta-box{padding:50px 28px}
            .loc-card{padding:28px}
            .wa-float span{display:none}
            .row2{grid-template-columns:1fr}
            .brand b{font-size:20px;white-space:nowrap}
            .brand small{display:none}
            .brand-mark{width:36px;height:36px;font-size:22px}
            .nav-cta .btn-primary{padding:10px 16px;font-size:14px}
            .loc-row{flex-direction:column;gap:6px}
            .loc-row .k{width:auto}
            .hours div{grid-template-columns:1fr;gap:0;padding:4px 0}
            .topbar .wrap span:first-child{display:none}
        }
    </style>
    @include('frontend.partials.meta-pixel')
</head>
<body>

<div class="topbar">
    <div class="wrap">
        <span>📍 {{ \Illuminate\Support\Str::limit($klinik['alamat'], 80) }}</span>
        <span><b class="live"></b> IGD &amp; Rawat Inap 24 jam · Telp/WA: <a href="tel:+{{ $klinik['wa_klinik'] }}">{{ $klinik['telepon'] }}</a></span>
    </div>
</div>

<header class="nav">
    <div class="wrap">
        <a href="{{ url('/') }}" class="brand" aria-label="{{ $klinik['nama'] }}">
            <img class="brand-logo" src="{{ $img('btn-logo-ikon.png') }}" alt="Logo {{ $klinik['nama'] }}">
            <span><b>{{ $klinik['nama'] }}</b><small>{{ $cfg['jenis'] }}</small></span>
        </a>
        <nav class="menu" id="menu">
            <a href="#tentang">Tentang</a>
            <a href="#layanan">Layanan</a>
            <a href="#rawat-inap">Rawat Inap</a>
            <a href="#jadwal">Jadwal Dokter</a>
            <a href="#galeri">Galeri</a>
            @if ($artikel->isNotEmpty())<a href="#artikel">Artikel</a>@endif
            <a href="#lokasi">Lokasi</a>
            @if ($ecommerceAktif)<a href="{{ route('home-page') }}">Klinik Online</a>@endif
        </nav>
        <div class="nav-cta">
            <a href="tel:+{{ $klinik['wa_klinik'] }}" class="btn btn-rose">IGD 24 Jam</a>
            <button type="button" class="btn btn-primary" data-open-janji>Buat Janji</button>
            <button class="burger" type="button" aria-label="Menu" onclick="document.getElementById('menu').classList.toggle('open')"><span></span><span></span><span></span></button>
        </div>
    </div>
</header>

<main>
    {{-- HERO --}}
    <section class="hero">
        <div class="wrap">
            <div>
                <span class="eyebrow">{{ $cfg['jenis'] }} · {{ $cfg['kota'] }}</span>
                <h1>Siaga <em>24 jam</em>,<br>untuk keluarga Anda.</h1>
                <p class="lead">IGD dan rawat inap yang buka setiap saat, didukung poli umum, poli gigi, kebidanan, dokter spesialis, laboratorium, dan farmasi — semua dalam satu klinik.</p>
                <div class="hero-actions">
                    <a href="tel:+{{ $klinik['wa_klinik'] }}" class="btn btn-rose">Hubungi IGD</a>
                    <a href="#layanan" class="btn btn-primary">Layanan Kami</a>
                    <a href="#lokasi" class="btn btn-outline">Lokasi Kami</a>
                </div>
                <div class="hero-stats">
                    <div><b>24/7</b><span>IGD &amp; rawat inap</span></div>
                    <div><b>{{ collect($cfg['jadwal_dokter'])->flatMap(fn ($p) => $p['dokter'])->filter(fn ($d) => $d[0] !== '')->count() }}</b><span>Dokter &amp; dokter gigi</span></div>
                    <div><b>3</b><span>Poli spesialis</span></div>
                </div>
            </div>
            <div class="hero-media">
                <div class="main"><img src="{{ $img('btn-tampak-depan.jpg') }}" alt="Gedung {{ $klinik['nama'] }}" fetchpriority="high"></div>
                <div class="sub"><img src="{{ $img('btn-lobi.jpg') }}" alt="Lobi dan pendaftaran {{ $klinik['nama'] }}" loading="lazy"></div>
                <div class="hero-badge"><i>+</i><div><b>IGD buka 24 jam</b>Ambulans &amp; dokter jaga siaga</div></div>
            </div>
        </div>
    </section>

    {{-- DARURAT --}}
    <section class="sos">
        <div class="wrap">
            <div>
                <b>Keadaan darurat?</b>
                <span>Langsung datang ke IGD kami atau telepon — kami siaga 24 jam, termasuk hari libur.</span>
            </div>
            <a href="tel:+{{ $klinik['wa_klinik'] }}" class="btn btn-light">Telepon {{ $klinik['telepon'] }}</a>
        </div>
    </section>

    {{-- TENTANG --}}
    <section class="intro" id="tentang">
        <div class="wrap">
            <div class="intro-img"><img src="{{ $img('btn-ruang-tunggu.jpg') }}" alt="Ruang tunggu dan instalasi farmasi {{ $klinik['nama'] }}" loading="lazy"></div>
            <div>
                <span class="eyebrow">Tentang Kami</span>
                <h2>{{ $cfg['jenis'] }} di {{ $cfg['kota'] }}.</h2>
                <p>{{ $klinik['nama'] }} melayani masyarakat Subah dan sekitarnya dengan IGD dan rawat inap 24 jam, rawat jalan poli umum &amp; gigi, kebidanan dan persalinan, hingga dokter spesialis.</p>
                <p>Dengan semboyan <b>{{ $cfg['semboyan'] }}</b>, kami berkomitmen memberikan pelayanan yang cepat, tanggap, dan akurat — didukung laboratorium, USG, rekam jantung, dan instalasi farmasi.</p>
                <div class="signature">
                    <div><b>{{ $cfg['pemilik']['nama'] }}</b><span>{{ $cfg['pemilik']['peran'] }}</span></div>
                    <div><b>{{ $cfg['apoteker']['nama'] }}</b><span>{{ $cfg['apoteker']['peran'] }} · SIPA {{ $cfg['apoteker']['sipa'] }}</span></div>
                </div>
                <p class="legal">No. Sertifikat Standar: <b>{{ $cfg['no_sertifikat'] }}</b></p>
            </div>
        </div>
    </section>

    {{-- LAYANAN --}}
    <section id="layanan">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Layanan Klinik</span>
                    <h2>Pelayanan lengkap dalam satu atap</h2>
                </div>
                <p class="lead" style="max-width:420px">Untuk rawat jalan, Anda bisa daftar lebih dulu lewat WhatsApp agar antrean lebih singkat.</p>
            </div>
            <div class="svc">
                @foreach ($cfg['layanan'] as $s)
                    <div class="svc-item">
                        <div class="svc-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$s['ikon']] ?? $icons['sparkle'] !!}</svg></div>
                        <h3>{{ $s['judul'] }}</h3>
                        <p>{{ $s['teks'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- RAWAT INAP & IGD --}}
    <section class="inap" id="rawat-inap">
        <div class="wrap">
            <div class="inap-img"><img src="{{ $img('btn-igd-malam.jpg') }}" alt="Pintu masuk IGD {{ $klinik['nama'] }} di malam hari" loading="lazy"></div>
            <div>
                <span class="eyebrow">IGD &amp; Rawat Inap</span>
                <h2>Tetap buka saat klinik lain tutup</h2>
                <p class="lead" style="margin-top:16px">Sebagai Klinik Pratama Rawat Inap, kami menerima pasien gawat darurat dan pasien yang memerlukan perawatan inap kapan saja.</p>
                <ul class="checks">
                    <li><b>IGD 24 jam</b> dengan dokter jaga bergantian pagi, sore, dan malam.</li>
                    <li><b>Rawat inap</b> dengan pemantauan dokter dan perawat sepanjang hari.</li>
                    <li><b>Persalinan</b> dan layanan kebidanan, didukung dokter spesialis kandungan.</li>
                    <li><b>Penunjang medis</b>: laboratorium, USG, dan rekam jantung (EKG).</li>
                    <li><b>Farmasi</b> dengan apoteker, serta <b>ambulans</b> &amp; <b>home care</b>.</li>
                </ul>
                <div style="display:flex;gap:10px;margin-top:26px;flex-wrap:wrap">
                    <a href="tel:+{{ $klinik['wa_klinik'] }}" class="btn btn-rose">Telepon IGD</a>
                    <a href="{{ $waKlinik }}" target="_blank" rel="noopener" class="btn btn-outline">Tanya via WhatsApp</a>
                </div>
            </div>
        </div>
    </section>

    {{-- KEUNGGULAN --}}
    <section class="why">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Klinik BTN "CEGAT"</span>
                    <h2>Cepat, Tanggap, Akurat</h2>
                </div>
            </div>
            <div class="why-grid">
                @foreach ($cfg['keunggulan'] as $i => $k)
                    <div class="why-item">
                        <div class="num">0{{ $i + 1 }}</div>
                        <h3>{{ $k['judul'] }}</h3>
                        <p>{{ $k['teks'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- JADWAL DOKTER --}}
    <section class="doctors" id="jadwal">
        <div class="wrap">
            <div class="doc-photo"><img src="{{ $img('btn-ruang-periksa.jpg') }}" alt="Ruang periksa dokter {{ $klinik['nama'] }}" loading="lazy"></div>
            <div>
                <span class="eyebrow">Tim Dokter</span>
                <h2>Jadwal praktik dokter</h2>
                <p class="lead" style="margin-top:16px">IGD dilayani dokter jaga 24 jam. Jadwal poli dapat berubah sewaktu-waktu — konfirmasi lewat WhatsApp sebelum datang.</p>
                <div class="sched">
                    @foreach ($cfg['jadwal_dokter'] as $p)
                        <div class="sched-poli">{{ $p['poli'] }}</div>
                        @foreach ($p['dokter'] as [$nm, $hari, $jam])
                            <div class="sched-row"><b>{{ $nm }}</b><span>{{ $hari }}</span><em>{{ $jam }}</em></div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- GALERI --}}
    <section id="galeri">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Galeri</span>
                    <h2>Suasana klinik kami</h2>
                </div>
            </div>
            <div class="gal">
                @foreach ($cfg['galeri'] as [$f, $cap])
                    <figure><img src="{{ $img($f) }}" alt="{{ $cap }}" loading="lazy"><figcaption>{{ $cap }}</figcaption></figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ARTIKEL --}}
    @if ($artikel->isNotEmpty())
        <section id="artikel" style="background:#fff">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Info Kesehatan</span>
                        <h2>Artikel terbaru</h2>
                    </div>
                    <a href="{{ route('artikel.all') }}" class="btn btn-outline">Lihat semua</a>
                </div>
                <div class="art">
                    @foreach ($artikel as $a)
                        <a href="{{ route('article.show', $a->slug) }}">
                            <div class="ph">@if ($a->thumbnail)<img src="{{ asset('storage/'.$a->thumbnail) }}" alt="{{ $a->title }}" loading="lazy">@endif</div>
                            <div class="bd">
                                <time>{{ $a->created_at?->format('d M Y') }}</time>
                                <h3>{{ $a->title }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- LOKASI --}}
    <section class="loc" id="lokasi">
        <div class="wrap">
            <div class="loc-card">
                <span class="eyebrow">Kunjungi Kami</span>
                <h2>Lokasi &amp; jam pelayanan</h2>
                <div class="loc-row"><span class="k">Alamat</span><span>{{ $klinik['alamat'] }}</span></div>
                <div class="loc-row"><span class="k">Jam</span>
                    <div class="hours" style="flex:1">
                        @foreach ($cfg['jam_buka'] as [$label, $jam])
                            <div><span style="color:var(--muted)">{{ $label }}</span><b>{{ $jam }}</b></div>
                        @endforeach
                    </div>
                </div>
                <div class="loc-row"><span class="k">Kontak</span>
                    <span>Telp / WhatsApp: <a href="{{ $waKlinik }}" target="_blank" rel="noopener" style="color:var(--green);font-weight:600">{{ $klinik['telepon'] }}</a><br>
                    Instagram &amp; TikTok: <a href="{{ $cfg['instagram'] }}" target="_blank" rel="noopener" style="color:var(--green);font-weight:600">&#64;klinikbtn</a></span>
                </div>
                <div style="display:flex;gap:10px;margin-top:22px;flex-wrap:wrap">
                    <a class="btn btn-primary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($klinik['maps_query']) }}">Petunjuk Arah</a>
                    <button type="button" class="btn btn-outline" data-open-janji>Buat Janji</button>
                </div>
            </div>
            <div class="map">
                <iframe src="https://maps.google.com/maps?q={{ rawurlencode($klinik['maps_query']) }}&z=16&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi {{ $klinik['nama'] }}"></iframe>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="cta">
        <div class="wrap">
            <div class="cta-box">
                <img src="{{ $img('btn-lobi.jpg') }}" alt="" loading="lazy">
                <div>
                    <span class="eyebrow" style="color:#ffe08a">{{ $klinik['nama'] }}</span>
                    <h2>Daftar berobat lebih mudah lewat WhatsApp.</h2>
                    <p>Pilih layanan dan rencana tanggal, petugas pendaftaran kami akan mengonfirmasi jadwal Anda.</p>
                    <button type="button" class="btn btn-light" data-open-janji>Buat Janji Sekarang</button>
                </div>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <div class="foot">
            <div>
                <div class="brand" style="margin-bottom:18px"><img class="brand-logo" src="{{ $img('btn-logo-ikon.png') }}" alt="Logo {{ $klinik['nama'] }}"><span><b style="color:#fff">{{ $klinik['nama'] }}</b><small style="color:#a9c2b8">{{ $cfg['jenis'] }}</small></span></div>
                <p>{{ $klinik['alamat'] }}</p>
                <p style="margin-top:10px">No. Sertifikat Standar: {{ $cfg['no_sertifikat'] }}</p>
            </div>
            <div>
                <h4>Layanan</h4>
                <ul>@foreach (array_slice($cfg['layanan'], 0, 6) as $s)<li><a href="#layanan">{{ $s['judul'] }}</a></li>@endforeach</ul>
            </div>
            <div>
                <h4>Informasi</h4>
                <ul>
                    <li><a href="#jadwal">Jadwal Dokter</a></li>
                    <li><a href="#rawat-inap">IGD &amp; Rawat Inap</a></li>
                    <li><a href="{{ $cfg['instagram'] }}" target="_blank" rel="noopener">Instagram</a></li>
                    <li><a href="{{ $cfg['tiktok'] }}" target="_blank" rel="noopener">TikTok</a></li>
                </ul>
            </div>
            <div>
                <h4>Tautan</h4>
                <ul>
                    <li><a href="{{ $waKlinik }}" target="_blank" rel="noopener">WhatsApp Klinik</a></li>
                    @if ($ecommerceAktif)<li><a href="{{ route('home-page') }}">Klinik Online</a></li>@endif
                    @if ($artikel->isNotEmpty())<li><a href="{{ route('artikel.all') }}">Artikel Kesehatan</a></li>@endif
                    <li><a href="{{ route('admin.login.form') }}">Login Staf</a></li>
                </ul>
            </div>
        </div>
        <div class="foot-bottom">
            <span>© {{ date('Y') }} {{ $klinik['nama'] }}. Hak cipta dilindungi.</span>
            <span>Informasi di website ini bukan pengganti pemeriksaan dokter.</span>
        </div>
    </div>
</footer>

<a href="{{ $waKlinik }}" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp">
    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.2 1.4 2.5 1.5.3.2.5.1.6 0l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg>
    <span>Konsultasi</span>
</a>

{{-- Modal buat janji: menyusun pesan WhatsApp ke nomor klinik --}}
<div class="modal" id="janji" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-labelledby="janji-title">
        <button class="modal-close" type="button" data-close-janji aria-label="Tutup">×</button>
        <h3 id="janji-title">Buat Janji</h3>
        <p class="s">Isi data singkat di bawah, kami akan membalas lewat WhatsApp untuk konfirmasi jadwal. Untuk keadaan darurat, langsung datang ke IGD.</p>
        <form id="janji-form">
            <div class="field"><label for="j-nama">Nama lengkap</label><input id="j-nama" required maxlength="80"></div>
            <div class="row2">
                <div class="field"><label for="j-hp">No. WhatsApp</label><input id="j-hp" inputmode="tel" required maxlength="20" placeholder="08xx"></div>
                <div class="field"><label for="j-tgl">Rencana tanggal</label><input id="j-tgl" type="date"></div>
            </div>
            <div class="field"><label for="j-layanan">Layanan / Poli</label>
                <select id="j-layanan">
                    @foreach ($cfg['jadwal_dokter'] as $p)<option>{{ $p['poli'] }}</option>@endforeach
                    <option>Khitan Center</option>
                    <option>Home Care</option>
                    <option>Lainnya</option>
                </select>
            </div>
            <div class="field"><label for="j-pesan">Keluhan / catatan (opsional)</label><textarea id="j-pesan" rows="3" maxlength="400"></textarea></div>
            <button class="btn btn-primary" type="submit" style="width:100%;justify-content:center">Kirim via WhatsApp</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('janji');
        const waNo = @json($klinik['wa_klinik']);
        const tgl = document.getElementById('j-tgl');
        tgl.min = new Date().toISOString().slice(0, 10);

        document.querySelectorAll('[data-open-janji]').forEach(b => b.addEventListener('click', () => {
            if (b.dataset.layanan) document.getElementById('j-layanan').value = b.dataset.layanan;
            modal.classList.add('open');
            document.getElementById('j-nama').focus();
        }));
        const close = () => modal.classList.remove('open');
        document.querySelectorAll('[data-close-janji]').forEach(b => b.addEventListener('click', close));
        modal.addEventListener('click', e => { if (e.target === modal) close(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        document.querySelectorAll('#menu a').forEach(a => a.addEventListener('click', () => document.getElementById('menu').classList.remove('open')));

        document.getElementById('janji-form').addEventListener('submit', function (e) {
            e.preventDefault();
            const v = id => document.getElementById(id).value.trim();
            const tanggal = v('j-tgl') ? new Date(v('j-tgl') + 'T00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : '-';
            const pesan = [
                'Halo ' + @json($klinik['nama']) + ', saya ingin membuat janji.',
                '', 'Nama: ' + v('j-nama'), 'No. WA: ' + v('j-hp'), 'Layanan: ' + v('j-layanan'), 'Rencana tanggal: ' + tanggal,
                v('j-pesan') ? 'Catatan: ' + v('j-pesan') : '',
            ].filter((l, i) => l !== '' || i === 1).join('\n');
            window.open('https://wa.me/' + waNo + '?text=' + encodeURIComponent(pesan), '_blank', 'noopener');
            close();
        });
    })();
</script>
</body>
</html>
