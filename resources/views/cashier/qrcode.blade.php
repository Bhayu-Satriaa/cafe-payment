<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR — {{ $table->name ?? 'Meja '.$table->code }}</title>
    @if($cafeLogoUrl)
    <link rel="icon" type="image/png" href="{{ $cafeLogoUrl }}">
    @else
    <link rel="icon" href="data:,">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: #e8e5e1;
            min-height: 100vh;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 2rem 1rem; gap: 1.5rem;
        }
        .btn {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .6rem 1.25rem; border-radius: 99px;
            font-size: .8rem; font-weight: 600; font-family: inherit;
            cursor: pointer; border: none; text-decoration: none; transition: opacity .15s;
        }
        .btn:hover { opacity: .8; }
        .btn-dark    { background: #1c1917; color: #fff; }
        .btn-outline { background: #fff; color: #1c1917; border: 1.5px solid #d4d0ca; }
        .actions { display: flex; gap: .75rem; flex-wrap: wrap; justify-content: center; }
        .qr-box {
            background: #fff; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .qr-box svg { display: block; }

        /* ═══════════════════════════════════════════════
           COMPACT — square-ish, no steps
        ═══════════════════════════════════════════════ */
        .card-compact {
            width: 300px; border-radius: 24px;
            overflow: hidden; position: relative;
        }
        .compact-inner {
            display: flex; flex-direction: column;
            align-items: center; padding: 1.75rem 1.5rem 1.5rem;
            gap: .875rem; position: relative; z-index: 1;
        }
        .compact-brand { display: flex; align-items: center; gap: .5rem; width: 100%; }
        .compact-logo {
            width: 28px; height: 28px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: .875rem; font-weight: 800; overflow: hidden; flex-shrink: 0;
        }
        .compact-logo img { width: 100%; height: 100%; object-fit: cover; }
        .compact-cafe-name { font-size: .75rem; font-weight: 600; letter-spacing: .25px; }
        .compact-qr { padding: .75rem; border-radius: 14px; }
        .compact-table { text-align: center; }
        .compact-table-prefix { font-size: .6rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; }
        .compact-table-num { font-size: 3rem; font-weight: 900; line-height: 1; letter-spacing: -.03em; }
        .compact-hint { font-size: .7rem; font-weight: 500; opacity: .5; display: flex; align-items: center; justify-content: center; gap: .3rem; margin-top: .25rem; }
        /* shapes */
        .compact-deco-dots { position: absolute; top: .875rem; right: .875rem; pointer-events: none; }
        .compact-deco-ring { position: absolute; bottom: -30px; right: -20px; pointer-events: none; }

        .theme-classic .card-compact { background: #1c1917; }
        .theme-classic .compact-logo { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .compact-cafe-name { color: rgba(255,255,255,.55); }
        .theme-classic .compact-qr { background: #fff; }
        .theme-classic .compact-table-prefix { color: {{ $accentColor }}; }
        .theme-classic .compact-table-num { color: #fff; }
        .theme-classic .compact-hint { color: rgba(255,255,255,.4); }
        .theme-classic .compact-deco-dots circle { fill: #fff; opacity: .12; }
        .theme-classic .compact-deco-ring circle { stroke: #fff; fill: none; opacity: .06; }

        .theme-minimal .card-compact { background: #fff; border: 1.5px solid #e7e5e4; }
        .theme-minimal .compact-logo { background: #f5f4f2; border: 1px solid #e7e5e4; color: {{ $accentColor }}; }
        .theme-minimal .compact-cafe-name { color: #78716c; }
        .theme-minimal .compact-qr { background: #f5f4f2; }
        .theme-minimal .compact-table-prefix { color: #a8a29e; }
        .theme-minimal .compact-table-num { color: #1c1917; }
        .theme-minimal .compact-hint { color: #a8a29e; }
        .theme-minimal .compact-deco-dots circle { fill: {{ $accentColor }}; opacity: .15; }
        .theme-minimal .compact-deco-ring circle { stroke: {{ $accentColor }}; fill: none; opacity: .08; }

        .theme-color .card-compact { background: {{ $accentColor }}; }
        .theme-color .compact-logo { background: rgba(255,255,255,.2); color: #fff; }
        .theme-color .compact-cafe-name { color: rgba(255,255,255,.7); }
        .theme-color .compact-qr { background: #fff; }
        .theme-color .compact-table-prefix { color: rgba(255,255,255,.6); }
        .theme-color .compact-table-num { color: #fff; }
        .theme-color .compact-hint { color: rgba(255,255,255,.5); }
        .theme-color .compact-deco-dots circle { fill: #fff; opacity: .15; }
        .theme-color .compact-deco-ring circle { stroke: #fff; fill: none; opacity: .07; }

        /* ═══════════════════════════════════════════════
           STANDARD — portrait, brand + QR + steps
        ═══════════════════════════════════════════════ */
        .card-standard { width: 360px; border-radius: 24px; overflow: hidden; position: relative; }
        .std-header { padding: 1.75rem 1.75rem 1.5rem; position: relative; }
        .std-brand { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
        .std-logo {
            width: 36px; height: 36px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem; font-weight: 800; overflow: hidden;
        }
        .std-logo img { width: 100%; height: 100%; object-fit: cover; }
        .std-cafe-name { font-size: .75rem; font-weight: 600; letter-spacing: .25px; }
        .std-table-tag { font-size: .65rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: .25rem .625rem; border-radius: 6px; display: flex; align-items: center; gap: .3rem; }
        .std-table-row { display: flex; align-items: baseline; gap: .5rem; }
        .std-table-label { font-size: .7rem; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }
        .std-table-num { font-size: 3.5rem; font-weight: 800; line-height: 1; letter-spacing: -.03em; }
        .std-qr-area { padding: 0 1.75rem 1.5rem; display: flex; flex-direction: column; align-items: center; gap: .75rem; }
        .std-qr-wrap { padding: .875rem; border-radius: 16px; }
        .std-scan-label { font-size: .8rem; font-weight: 600; display: flex; align-items: center; gap: .375rem; }
        .std-steps { padding: 1.25rem 1.75rem; border-top: 1px solid; display: flex; justify-content: space-between; gap: .25rem; }
        .std-step-item { display: flex; flex-direction: column; align-items: center; gap: .375rem; flex: 1; }
        .std-step-n { width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .std-step-n svg { display: block; }
        .std-step-text { font-size: .65rem; font-weight: 600; text-align: center; line-height: 1.2; }
        .std-footer { padding: .875rem 1.75rem; border-top: 1px solid; text-align: center; }
        .std-footer p { font-size: .7rem; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: .35rem; }
        /* shapes */
        .std-deco-dots { position: absolute; top: .875rem; right: .875rem; pointer-events: none; }
        .std-deco-arc { position: absolute; bottom: -50px; left: -50px; pointer-events: none; }

        .theme-classic .card-standard { background: #1c1917; }
        .theme-classic .std-logo { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .std-cafe-name { color: rgba(255,255,255,.5); }
        .theme-classic .std-table-tag { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .std-table-label { color: rgba(255,255,255,.4); }
        .theme-classic .std-table-num { color: #fff; }
        .theme-classic .std-qr-wrap { background: #fff; }
        .theme-classic .std-scan-label { color: {{ $accentColor }}; }
        .theme-classic .std-steps { border-color: rgba(255,255,255,.08); }
        .theme-classic .std-step-n { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .std-step-text { color: rgba(255,255,255,.8); }
        .theme-classic .std-footer { border-color: rgba(255,255,255,.08); }
        .theme-classic .std-footer p { color: rgba(255,255,255,.3); }
        .theme-classic .std-deco-dots circle { fill: #fff; opacity: .1; }
        .theme-classic .std-deco-arc circle { stroke: #fff; fill: none; opacity: .05; }

        .theme-minimal .card-standard { background: #fff; border: 1.5px solid #e7e5e4; }
        .theme-minimal .std-logo { background: #f5f4f2; border: 1px solid #e7e5e4; color: {{ $accentColor }}; }
        .theme-minimal .std-cafe-name { color: #78716c; }
        .theme-minimal .std-table-tag { background: #f5f4f2; color: #57534e; border: 1px solid #e7e5e4; }
        .theme-minimal .std-table-label { color: #a8a29e; }
        .theme-minimal .std-table-num { color: #1c1917; }
        .theme-minimal .std-qr-wrap { background: #f5f4f2; }
        .theme-minimal .std-scan-label { color: {{ $accentColor }}; }
        .theme-minimal .std-steps { border-color: #f0eeec; background: #fafaf9; }
        .theme-minimal .std-step-n { background: {{ $accentColor }}; color: #fff; }
        .theme-minimal .std-step-text { color: #44403c; }
        .theme-minimal .std-footer { border-color: #f0eeec; }
        .theme-minimal .std-footer p { color: #a8a29e; }
        .theme-minimal .std-deco-dots circle { fill: {{ $accentColor }}; opacity: .15; }
        .theme-minimal .std-deco-arc circle { stroke: {{ $accentColor }}; fill: none; opacity: .07; }

        .theme-color .card-standard { background: {{ $accentColor }}; }
        .theme-color .std-logo { background: rgba(255,255,255,.2); color: #fff; }
        .theme-color .std-cafe-name { color: rgba(255,255,255,.65); }
        .theme-color .std-table-tag { background: rgba(0,0,0,.2); color: #fff; }
        .theme-color .std-table-label { color: rgba(255,255,255,.5); }
        .theme-color .std-table-num { color: #fff; }
        .theme-color .std-qr-wrap { background: #fff; }
        .theme-color .std-scan-label { color: rgba(255,255,255,.8); }
        .theme-color .std-steps { border-color: rgba(255,255,255,.15); background: rgba(0,0,0,.12); }
        .theme-color .std-step-n { background: rgba(255,255,255,.25); color: #fff; }
        .theme-color .std-step-text { color: rgba(255,255,255,.9); }
        .theme-color .std-footer { border-color: rgba(255,255,255,.15); }
        .theme-color .std-footer p { color: rgba(255,255,255,.45); }
        .theme-color .std-deco-dots circle { fill: #fff; opacity: .15; }
        .theme-color .std-deco-arc circle { stroke: #fff; fill: none; opacity: .07; }

        /* ═══════════════════════════════════════════════
           TALL — dramatic portrait, watermark number
        ═══════════════════════════════════════════════ */
        .card-tall { width: 320px; border-radius: 28px; overflow: hidden; position: relative; }
        .tall-top { padding: 1.5rem 1.5rem .75rem; display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1; }
        .tall-logo { width: 32px; height: 32px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .875rem; font-weight: 800; overflow: hidden; }
        .tall-logo img { width: 100%; height: 100%; object-fit: cover; }
        .tall-cafe-name { font-size: .7rem; font-weight: 600; }
        .tall-table-badge { font-size: .6rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: .2rem .5rem; border-radius: 5px; display: flex; align-items: center; gap: .3rem; }
        .tall-hero { position: relative; padding: 0 1.5rem .5rem; overflow: hidden; }
        .tall-hero-num { font-size: 9rem; font-weight: 900; line-height: 1; letter-spacing: -.06em; opacity: .12; position: absolute; bottom: -1rem; left: .75rem; pointer-events: none; }
        .tall-hero-ring { position: absolute; top: -20px; right: -30px; pointer-events: none; }
        .tall-qr-center { display: flex; flex-direction: column; align-items: center; gap: .75rem; position: relative; z-index: 1; }
        .tall-qr-wrap { padding: 1rem; border-radius: 18px; }
        .tall-scan { font-size: .8rem; font-weight: 600; display: flex; align-items: center; gap: .35rem; }
        .tall-table-row { padding: .5rem 1.5rem 1.25rem; display: flex; align-items: baseline; gap: .375rem; position: relative; z-index: 1; }
        .tall-table-label { font-size: .65rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; }
        .tall-table-num-show { font-size: 2.5rem; font-weight: 900; line-height: 1; letter-spacing: -.02em; }
        .tall-steps { padding: 1rem 1.5rem 1.5rem; display: flex; justify-content: space-between; gap: .25rem; border-top: 1px solid; }
        .tall-step { display: flex; flex-direction: column; align-items: center; gap: .375rem; flex: 1; }
        .tall-step-ic { width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .tall-step-ic svg { display: block; }
        .tall-step-text { font-size: .65rem; font-weight: 700; text-align: center; line-height: 1.2; }

        .theme-classic .card-tall { background: #1c1917; }
        .theme-classic .tall-logo { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .tall-cafe-name { color: rgba(255,255,255,.5); }
        .theme-classic .tall-table-badge { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .tall-hero-num { color: #fff; }
        .theme-classic .tall-hero-ring circle { stroke: #fff; fill: none; opacity: .06; }
        .theme-classic .tall-qr-wrap { background: #fff; }
        .theme-classic .tall-scan { color: {{ $accentColor }}; }
        .theme-classic .tall-table-label { color: rgba(255,255,255,.4); }
        .theme-classic .tall-table-num-show { color: #fff; }
        .theme-classic .tall-steps { border-color: rgba(255,255,255,.08); }
        .theme-classic .tall-step-ic { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .tall-step-text { color: rgba(255,255,255,.85); }

        .theme-minimal .card-tall { background: #fff; border: 1.5px solid #e7e5e4; }
        .theme-minimal .tall-logo { background: #f5f4f2; color: {{ $accentColor }}; border: 1px solid #e7e5e4; }
        .theme-minimal .tall-cafe-name { color: #78716c; }
        .theme-minimal .tall-table-badge { background: #f5f4f2; color: #57534e; }
        .theme-minimal .tall-hero-num { color: {{ $accentColor }}; }
        .theme-minimal .tall-hero-ring circle { stroke: {{ $accentColor }}; fill: none; opacity: .08; }
        .theme-minimal .tall-qr-wrap { background: #f5f4f2; }
        .theme-minimal .tall-scan { color: {{ $accentColor }}; }
        .theme-minimal .tall-table-label { color: #a8a29e; }
        .theme-minimal .tall-table-num-show { color: #1c1917; }
        .theme-minimal .tall-steps { border-color: #f0eeec; background: #fafaf9; }
        .theme-minimal .tall-step-ic { background: {{ $accentColor }}; color: #fff; }
        .theme-minimal .tall-step-text { color: #292524; }

        .theme-color .card-tall { background: {{ $accentColor }}; }
        .theme-color .tall-logo { background: rgba(255,255,255,.2); color: #fff; }
        .theme-color .tall-cafe-name { color: rgba(255,255,255,.65); }
        .theme-color .tall-table-badge { background: rgba(0,0,0,.2); color: #fff; }
        .theme-color .tall-hero-num { color: #fff; }
        .theme-color .tall-hero-ring circle { stroke: #fff; fill: none; opacity: .07; }
        .theme-color .tall-qr-wrap { background: #fff; }
        .theme-color .tall-scan { color: rgba(255,255,255,.8); }
        .theme-color .tall-table-label { color: rgba(255,255,255,.5); }
        .theme-color .tall-table-num-show { color: #fff; }
        .theme-color .tall-steps { border-color: rgba(255,255,255,.15); background: rgba(0,0,0,.12); }
        .theme-color .tall-step-ic { background: rgba(255,255,255,.25); color: #fff; }
        .theme-color .tall-step-text { color: #fff; }

        /* ═══════════════════════════════════════════════
           BANNER — landscape, QR left | info right
        ═══════════════════════════════════════════════ */
        .card-banner { width: 500px; height: 300px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; position: relative; }
        .ban-topbar { height: 44px; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; position: relative; z-index: 1; }
        .ban-brand { display: flex; align-items: center; gap: .5rem; }
        .ban-logo { width: 26px; height: 26px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 800; overflow: hidden; }
        .ban-logo img { width: 100%; height: 100%; object-fit: cover; }
        .ban-cafe-name { font-size: .75rem; font-weight: 700; }
        .ban-badge { font-size: .6rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; padding: .2rem .625rem; border-radius: 5px; display: flex; align-items: center; gap: .3rem; }
        .ban-body { flex: 1; display: grid; grid-template-columns: 220px 1fr; position: relative; z-index: 1; }
        .ban-left { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: .5rem 1.25rem .5rem 1.5rem; gap: .5rem; position: relative; overflow: hidden; }
        .ban-qr-box { padding: .875rem; border-radius: 14px; position: relative; z-index: 1; }
        .ban-scan-text { font-size: .65rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; display: flex; align-items: center; gap: .3rem; position: relative; z-index: 1; }
        .ban-right { padding: .625rem 1.5rem .625rem 1.25rem; display: flex; flex-direction: column; justify-content: space-between; border-left: 1px solid; position: relative; overflow: hidden; }
        .ban-headline-sub { font-size: .6rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin-bottom: .25rem; }
        .ban-headline-main { font-size: 1.25rem; font-weight: 900; line-height: 1.15; letter-spacing: -.01em; }
        .ban-steps-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .4rem .25rem; align-items: center; }
        .ban-step { display: flex; align-items: center; gap: .375rem; }
        .ban-step-dot { width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .ban-step-dot svg { display: block; }
        .ban-step-label { font-size: .68rem; font-weight: 700; line-height: 1.2; }
        .ban-table-row { display: flex; align-items: baseline; gap: .375rem; }
        .ban-table-prefix { font-size: .6rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; }
        .ban-table-num { font-size: 2.25rem; font-weight: 900; line-height: 1; letter-spacing: -.03em; }
        /* shapes */
        .ban-deco-arc { position: absolute; bottom: -55px; left: -55px; pointer-events: none; }
        .ban-deco-dots { position: absolute; top: .375rem; right: .375rem; pointer-events: none; }

        .theme-classic .card-banner { background: #1c1917; }
        .theme-classic .ban-topbar { border-bottom: 1px solid rgba(255,255,255,.07); }
        .theme-classic .ban-logo { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .ban-cafe-name { color: rgba(255,255,255,.55); }
        .theme-classic .ban-badge { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .ban-qr-box { background: #fff; }
        .theme-classic .ban-scan-text { color: {{ $accentColor }}; }
        .theme-classic .ban-right { border-color: rgba(255,255,255,.08); }
        .theme-classic .ban-headline-sub { color: rgba(255,255,255,.4); }
        .theme-classic .ban-headline-main { color: #fff; }
        .theme-classic .ban-step-dot { background: {{ $accentColor }}; color: #fff; }
        .theme-classic .ban-step-label { color: rgba(255,255,255,.8); }
        .theme-classic .ban-table-prefix { color: rgba(255,255,255,.4); }
        .theme-classic .ban-table-num { color: {{ $accentColor }}; }
        .theme-classic .ban-deco-arc circle { stroke: #fff; fill: none; opacity: .05; }
        .theme-classic .ban-deco-dots circle { fill: #fff; opacity: .1; }

        .theme-minimal .card-banner { background: #fff; border: 1.5px solid #e7e5e4; }
        .theme-minimal .ban-topbar { border-bottom: 1px solid #f0eeec; background: #fafaf9; }
        .theme-minimal .ban-logo { background: #f0eeec; color: {{ $accentColor }}; border: 1px solid #e7e5e4; }
        .theme-minimal .ban-cafe-name { color: #57534e; }
        .theme-minimal .ban-badge { background: {{ $accentColor }}; color: #fff; }
        .theme-minimal .ban-qr-box { background: #f5f4f2; border: 1px solid #e7e5e4; }
        .theme-minimal .ban-scan-text { color: {{ $accentColor }}; }
        .theme-minimal .ban-right { border-color: #f0eeec; }
        .theme-minimal .ban-headline-sub { color: #a8a29e; }
        .theme-minimal .ban-headline-main { color: #1c1917; }
        .theme-minimal .ban-step-dot { background: {{ $accentColor }}; color: #fff; }
        .theme-minimal .ban-step-label { color: #44403c; }
        .theme-minimal .ban-table-prefix { color: #a8a29e; }
        .theme-minimal .ban-table-num { color: {{ $accentColor }}; }
        .theme-minimal .ban-deco-arc circle { stroke: {{ $accentColor }}; fill: none; opacity: .07; }
        .theme-minimal .ban-deco-dots circle { fill: {{ $accentColor }}; opacity: .15; }

        .theme-color .card-banner { background: {{ $accentColor }}; }
        .theme-color .ban-topbar { border-bottom: 1px solid rgba(255,255,255,.12); }
        .theme-color .ban-logo { background: rgba(255,255,255,.2); color: #fff; }
        .theme-color .ban-cafe-name { color: rgba(255,255,255,.7); }
        .theme-color .ban-badge { background: rgba(0,0,0,.2); color: #fff; }
        .theme-color .ban-qr-box { background: #fff; }
        .theme-color .ban-scan-text { color: rgba(255,255,255,.65); }
        .theme-color .ban-right { border-color: rgba(255,255,255,.15); }
        .theme-color .ban-headline-sub { color: rgba(255,255,255,.5); }
        .theme-color .ban-headline-main { color: #fff; }
        .theme-color .ban-step-dot { background: rgba(255,255,255,.25); color: #fff; }
        .theme-color .ban-step-label { color: rgba(255,255,255,.9); }
        .theme-color .ban-table-prefix { color: rgba(255,255,255,.5); }
        .theme-color .ban-table-num { color: #fff; }
        .theme-color .ban-deco-arc circle { stroke: #fff; fill: none; opacity: .06; }
        .theme-color .ban-deco-dots circle { fill: #fff; opacity: .15; }

        /* embed mode (iframe preview — no padding, no actions) */
        body.embed { background: transparent; padding: 0; min-height: 0; gap: 0; justify-content: flex-start; align-items: center; }
        body.embed .actions { display: none; }

        @media print {
            body { background: white; padding: 1cm; justify-content: flex-start; gap: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body class="{{ request()->boolean('embed') ? 'embed' : '' }}">

@php
// Step icons (stroke-based SVG, sized for 22px circle)
$stepIcons = [
    // Scan QR — scan frame corners + inner square
    '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>',
    // Pilih Menu — list lines
    '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M9 6h9M9 12h9M9 18h9M4 6h.5M4 12h.5M4 18h.5"/></svg>',
    // Bayar — credit card
    '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>',
    // Nikmati — coffee cup
    '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8z"/></svg>',
];
$qrSizes = ['compact' => 180, 'standard' => 200, 'tall' => 210, 'banner' => 155];
$qrPx    = $qrSizes[$qrSize] ?? 200;
$initial = strtoupper(substr($cafeName, 0, 1));
@endphp

<div class="theme-{{ $qrTheme }}">

{{-- ═══════ COMPACT ═══════ --}}
@if($qrSize === 'compact')
<div class="card-compact">
    {{-- dot grid top-right --}}
    <svg class="compact-deco-dots" width="50" height="36" viewBox="0 0 50 36" style="overflow:visible">
        @for($r=0;$r<2;$r++) @for($c=0;$c<4;$c++)
        <circle cx="{{ 4+$c*14 }}" cy="{{ 4+$r*14 }}" r="2.5"/>
        @endfor @endfor
    </svg>
    {{-- concentric rings bottom-right --}}
    <svg class="compact-deco-ring" width="160" height="160" viewBox="0 0 160 160" style="overflow:visible">
        <circle cx="130" cy="130" r="85" stroke-width="22"/>
        <circle cx="130" cy="130" r="52" stroke-width="12"/>
    </svg>
    <div class="compact-inner">
        <div class="compact-brand">
            <div class="compact-logo">
                @if($cafeLogoUrl)<img src="{{ $cafeLogoUrl }}" alt="">@else{{ $initial }}@endif
            </div>
            <span class="compact-cafe-name">{{ $cafeName }}</span>
        </div>
        <a href="{{ $url }}" target="_blank" style="text-decoration:none">
            <div class="compact-qr qr-box">{!! QrCode::size($qrPx)->generate($url) !!}</div>
        </a>
        <div class="compact-table">
            <div class="compact-table-prefix">Meja No.</div>
            <div class="compact-table-num">{{ $table->code }}</div>
            <div class="compact-hint">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>
                Scan untuk pesan
            </div>
        </div>
    </div>
</div>

{{-- ═══════ STANDARD ═══════ --}}
@elseif($qrSize === 'standard')
<div class="card-standard">
    <div class="std-header">
        {{-- dot grid top-right --}}
        <svg class="std-deco-dots" width="58" height="44" viewBox="0 0 58 44" style="overflow:visible">
            @for($r=0;$r<3;$r++) @for($c=0;$c<4;$c++)
            <circle cx="{{ 4+$c*16 }}" cy="{{ 4+$r*16 }}" r="2.5"/>
            @endfor @endfor
        </svg>
        <div class="std-brand">
            <div style="display:flex;align-items:center;gap:.5rem">
                <div class="std-logo">
                    @if($cafeLogoUrl)<img src="{{ $cafeLogoUrl }}" alt="">@else{{ $initial }}@endif
                </div>
                <span class="std-cafe-name">{{ $cafeName }}</span>
            </div>
            <span class="std-table-tag">
                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>
                Scan &amp; Pesan
            </span>
        </div>
        <div class="std-table-row">
            <span class="std-table-label">Meja</span>
            <span class="std-table-num">{{ $table->code }}</span>
        </div>
    </div>
    <div class="std-qr-area">
        {{-- arc bottom-left (behind QR area) --}}
        <svg class="std-deco-arc" width="180" height="180" viewBox="0 0 180 180" style="overflow:visible">
            <circle cx="0" cy="180" r="110" stroke-width="26"/>
            <circle cx="0" cy="180" r="68" stroke-width="13"/>
        </svg>
        <a href="{{ $url }}" target="_blank" style="text-decoration:none;position:relative;z-index:1">
            <div class="std-qr-wrap qr-box">{!! QrCode::size($qrPx)->generate($url) !!}</div>
        </a>
        <span class="std-scan-label" style="position:relative;z-index:1">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="5" y="2" width="14" height="20" rx="2"/><circle cx="12" cy="17" r="1" fill="currentColor" stroke="none"/></svg>
            Scan QR untuk mulai pesan
        </span>
    </div>
    <div class="std-steps">
        @foreach([['Scan QR'],['Pilih Menu'],['Bayar'],['Nikmati']] as $si => $sl)
        <div class="std-step-item">
            <span class="std-step-n">{!! $stepIcons[$si] !!}</span>
            <span class="std-step-text">{{ $sl[0] }}</span>
        </div>
        @endforeach
    </div>
    <div class="std-footer">
        <p>
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8z"/></svg>
            Pesan mudah · Bayar cashless · Santai
        </p>
    </div>
</div>

{{-- ═══════ TALL ═══════ --}}
@elseif($qrSize === 'tall')
<div class="card-tall">
    <div class="tall-top">
        <div style="display:flex;align-items:center;gap:.5rem">
            <div class="tall-logo">
                @if($cafeLogoUrl)<img src="{{ $cafeLogoUrl }}" alt="">@else{{ $initial }}@endif
            </div>
            <span class="tall-cafe-name">{{ $cafeName }}</span>
        </div>
        <span class="tall-table-badge">
            <svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>
            QR Order
        </span>
    </div>
    <div class="tall-hero">
        <div class="tall-hero-num">{{ $table->code }}</div>
        {{-- concentric rings top-right --}}
        <svg class="tall-hero-ring" width="150" height="150" viewBox="0 0 150 150" style="overflow:visible">
            <circle cx="140" cy="10" r="80" stroke-width="24"/>
            <circle cx="140" cy="10" r="48" stroke-width="11"/>
        </svg>
        <div class="tall-qr-center">
            <a href="{{ $url }}" target="_blank" style="text-decoration:none">
                <div class="tall-qr-wrap qr-box">{!! QrCode::size($qrPx)->generate($url) !!}</div>
            </a>
            <span class="tall-scan">
                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>
                Scan untuk pesan &amp; bayar
            </span>
        </div>
    </div>
    <div class="tall-table-row">
        <span class="tall-table-label">Meja</span>
        <span class="tall-table-num-show">{{ $table->code }}</span>
    </div>
    <div class="tall-steps">
        @foreach([['Scan QR'],['Pilih Menu'],['Bayar'],['Nikmati']] as $si => $sl)
        <div class="tall-step">
            <span class="tall-step-ic">{!! $stepIcons[$si] !!}</span>
            <span class="tall-step-text">{{ $sl[0] }}</span>
        </div>
        @endforeach
    </div>
</div>

{{-- ═══════ BANNER ═══════ --}}
@elseif($qrSize === 'banner')
<div class="card-banner">
    <div class="ban-topbar">
        <div class="ban-brand">
            <div class="ban-logo">
                @if($cafeLogoUrl)<img src="{{ $cafeLogoUrl }}" alt="">@else{{ $initial }}@endif
            </div>
            <span class="ban-cafe-name">{{ $cafeName }}</span>
        </div>
        <span class="ban-badge">
            <svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>
            Scan &amp; Pesan
        </span>
    </div>
    <div class="ban-body">
        <div class="ban-left">
            {{-- arc behind QR --}}
            <svg class="ban-deco-arc" width="180" height="180" viewBox="0 0 180 180" style="overflow:visible">
                <circle cx="0" cy="180" r="120" stroke-width="28"/>
                <circle cx="0" cy="180" r="74" stroke-width="13"/>
            </svg>
            <a href="{{ $url }}" target="_blank" style="text-decoration:none;position:relative;z-index:1">
                <div class="ban-qr-box qr-box">{!! QrCode::size($qrPx)->generate($url) !!}</div>
            </a>
            <span class="ban-scan-text">
                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4h4M17 4h4v3M21 17v3h-4M7 20H3v-3"/><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>
                Scan QR Code
            </span>
        </div>
        <div class="ban-right">
            {{-- dot grid top-right --}}
            <svg class="ban-deco-dots" width="44" height="32" viewBox="0 0 44 32" style="overflow:visible">
                @for($r=0;$r<2;$r++) @for($c=0;$c<3;$c++)
                <circle cx="{{ 4+$c*16 }}" cy="{{ 4+$r*14 }}" r="2.5"/>
                @endfor @endfor
            </svg>
            <div>
                <div class="ban-headline-sub">Pesan disini</div>
                <div class="ban-headline-main">Tanpa<br>antri.</div>
            </div>
            <div class="ban-steps-grid">
                @foreach([['Scan QR'],['Pilih Menu'],['Bayar'],['Nikmati']] as $si => $sl)
                <div class="ban-step">
                    <span class="ban-step-dot">{!! $stepIcons[$si] !!}</span>
                    <span class="ban-step-label">{{ $sl[0] }}</span>
                </div>
                @endforeach
            </div>
            <div class="ban-table-row">
                <span class="ban-table-prefix">Meja</span>
                <span class="ban-table-num">{{ $table->code }}</span>
            </div>
        </div>
    </div>
</div>
@endif

</div>{{-- end theme --}}

<div class="actions">
    <button class="btn btn-dark" onclick="window.print()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Print QR
    </button>
    @auth
    <a href="{{ route('cashier.tables.manage') }}" class="btn btn-outline">← Kembali</a>
    @endauth
</div>

</body>
</html>
