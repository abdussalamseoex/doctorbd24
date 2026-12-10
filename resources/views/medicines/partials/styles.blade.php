<style>
/* ============ DoctorBD24 Medicine Pro UI — Scoped Styles (Navy & Emerald) ============ */
.med-app{
  --navy:#0a2a44; --navy-2:#0d3556; --navy-3:#123f63;
  --green:#22c55e; --green-dark:#16a34a; --green-soft:#e7f8ee; --green-ink:#15803d;
  --bg:#f4f7f6; --card:#ffffff; --card-2:#f8faf9;
  --ink:#102130; --muted:#5b6e80; --line:#e2e8f0;
  --amber:#b45309; --amber-soft:#fdf3e3; --red:#dc2626; --red-soft:#fdecec;
  --shadow:0 4px 20px rgba(10,42,68,.07); --shadow-lg:0 16px 40px rgba(10,42,68,.14);
  --r:16px; --r-sm:10px;
  background:var(--bg); color:var(--ink);
  font-family:"Hind Siliguri","Noto Sans Bengali","Inter",system-ui,-apple-system,sans-serif;
  line-height:1.6; font-size:16px; padding-bottom:44px;
}
html.dark .med-app{
  --bg:#071623; --card:#0e263b; --card-2:#12314a;
  --ink:#ebf3f9; --muted:#9fb6c9; --line:#1d3f5c;
  --green-soft:#103a28; --green-ink:#4ade80;
  --amber:#f5b963; --amber-soft:#382a10; --red:#f87171; --red-soft:#3d1919;
  --shadow:0 4px 20px rgba(0,0,0,.35); --shadow-lg:0 16px 40px rgba(0,0,0,.48);
}
.med-app *{box-sizing:border-box}
.med-app a{color:var(--green-ink);text-decoration:none;font-weight:600}
.med-app a:hover{text-decoration:underline}
.med-app .wrap{max-width:1240px;margin:0 auto;padding:0 24px}
@media(max-width:640px){.med-app .wrap{padding:0 16px}}
.med-app h1{font-size:clamp(30px,4.5vw,50px);line-height:1.15;margin:0 0 14px;letter-spacing:-.015em;font-weight:800}
.med-app h2{font-size:clamp(22px,2.7vw,29px);margin:0;line-height:1.25;font-weight:700}
.med-app h3{font-size:18px;margin:0 0 6px;font-weight:700}
.med-app .lead{color:var(--muted);font-size:17px;max-width:64ch;margin:0}
.med-app .section{padding:44px 0 6px}
.med-app .section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
.med-app .section-head p{margin:4px 0 0;color:var(--muted);font-size:15px}
.med-app .all-link{color:var(--green-ink);font-weight:700;display:inline-flex;align-items:center;gap:5px;min-height:40px;padding:6px 10px;border-radius:10px;white-space:nowrap;transition:background .15s}
.med-app .all-link:hover{background:var(--green-soft);text-decoration:none}
.med-app .btn{min-height:46px;border:0;border-radius:var(--r-sm);padding:10px 22px;font-weight:700;background:var(--green);color:#fff !important;display:inline-flex;align-items:center;gap:8px;justify-content:center;font-size:15px;text-decoration:none !important;cursor:pointer;transition:transform .15s,background .15s,box-shadow .15s;box-shadow:0 4px 12px rgba(34,197,94,.22)}
.med-app .btn:hover{background:var(--green-dark);transform:translateY(-1px)}
.med-app .btn.outline{background:var(--card);color:var(--ink) !important;border:1.5px solid var(--line);box-shadow:none}
.med-app .btn.outline:hover{border-color:var(--green);color:var(--green-ink) !important;background:var(--card)}
.med-app .btn.ghost-light{background:rgba(255,255,255,.12);color:#fff !important;border:1px solid rgba(255,255,255,.24);box-shadow:none}
.med-app .btn.ghost-light:hover{background:rgba(255,255,255,.2)}
.med-app .btn.small{min-height:40px;padding:7px 15px;font-size:14px}
.med-app .tag{display:inline-flex;align-items:center;gap:5px;background:var(--green-soft);color:var(--green-ink);border-radius:999px;padding:3px 11px;font-size:12.5px;font-weight:700}
.med-app .tag.gray{background:var(--card-2);color:var(--muted);border:1px solid var(--line)}
.med-app .tag.amber{background:var(--amber-soft);color:var(--amber)}
.med-app .tag.red{background:var(--red-soft);color:var(--red)}
.med-app .chip{min-height:38px;border:1.5px solid var(--line);background:var(--card);border-radius:999px;padding:6px 14px;font-weight:600;font-size:13.5px;color:var(--ink) !important;display:inline-flex;align-items:center;gap:6px;text-decoration:none !important;cursor:pointer;transition:all .15s}
.med-app .chip:hover{border-color:var(--green);color:var(--green-ink) !important}
.med-app .chip.active{background:var(--navy);border-color:var(--navy);color:#fff !important}
.med-app .crumbs{font-size:14px;color:#bcd2e2;display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.med-app .crumbs a{color:#7ee2a3;font-weight:600}
.med-app .card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow)}
.med-app .disclaimer{background:var(--amber-soft);border:1.5px solid var(--amber);border-radius:var(--r);padding:16px 20px;font-size:14.5px}
.med-app .disclaimer b{color:var(--amber)}

/* Hero — Elevated Navy Grid + Subtle Emerald Ambient Glow */
.med-app .hero{background:
  radial-gradient(620px 280px at 85% 15%, rgba(34,197,94,.16), transparent 70%),
  radial-gradient(540px 260px at 15% 85%, rgba(14,165,233,.14), transparent 70%),
  linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),
  linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px),
  radial-gradient(900px 440px at 50% -80px,var(--navy-3),var(--navy));
  background-size:100% 100%,100% 100%,44px 44px,44px 44px,100% 100%;
  color:#fff;text-align:center;padding:54px 0 92px;position:relative}
.med-app .hero .pill{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);border-radius:999px;padding:6px 18px;font-size:14px;font-weight:600;backdrop-filter:blur(6px)}
.med-app .hero .pill i{width:8px;height:8px;border-radius:50%;background:var(--green);box-shadow:0 0 10px var(--green);display:block}
.med-app .hero h1{max-width:820px;margin:20px auto 14px;color:#fff}
.med-app .hero .sub{color:#d3e3ef;font-size:17.5px;max-width:660px;margin:0 auto}

/* Advanced Search Card */
.med-app .search-card{max-width:900px;margin:30px auto 0;background:var(--card);border:1px solid rgba(255,255,255,.15);border-radius:20px;padding:16px;box-shadow:var(--shadow-lg);text-align:left;position:relative;color:var(--ink)}
.med-app .search-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.med-app .search-tab{min-height:36px;padding:6px 14px;border-radius:999px;border:1.5px solid var(--line);background:var(--card-2);color:var(--muted);font-weight:700;font-size:13.5px;cursor:pointer;transition:all .15s}
.med-app .search-tab.active{background:var(--navy);border-color:var(--navy);color:#fff}
.med-app .search-row-main{display:grid;grid-template-columns:1fr 180px;gap:10px}
.med-app .search-row-sub{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-top:10px}
@media(max-width:700px){.med-app .search-row-main,.med-app .search-row-sub{grid-template-columns:1fr}}
.med-app .field{position:relative}
.med-app .field select,.med-app .field input{width:100%;min-height:50px;border:1.5px solid var(--line);border-radius:var(--r-sm);padding:10px 14px;font-size:15.5px;background:var(--card-2);color:var(--ink);transition:border-color .15s}
.med-app .field input:focus,.med-app .field select:focus{outline:none;border-color:var(--green);background:var(--card)}
.med-app .search-card .btn{min-height:50px;font-size:16px;width:100%}
.med-app .suggest{position:absolute;left:0;right:0;top:calc(100% + 6px);background:var(--card);border:1.5px solid var(--line);border-radius:14px;box-shadow:var(--shadow-lg);z-index:45;overflow:hidden;display:none}
.med-app .suggest.open{display:block}
.med-app .suggest a{display:flex;width:100%;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px solid var(--line);background:var(--card);padding:12px 16px;text-align:left;min-height:52px;color:var(--ink) !important;text-decoration:none !important}
.med-app .suggest a:last-child{border-bottom:0}
.med-app .suggest a:hover{background:var(--green-soft)}
.med-app .suggest b{font-size:15.5px;display:block}
.med-app .suggest span{color:var(--muted);font-size:13px;display:block;font-weight:400}
.med-app .suggest .sp{color:var(--green-ink);font-weight:700;white-space:nowrap;font-size:15px}
.med-app .popular{margin-top:18px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:center;font-size:14px;color:#cfe0ec}
.med-app .popular a{min-height:34px;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.08);color:#fff !important;border-radius:999px;padding:4px 14px;font-weight:600;display:inline-flex;align-items:center;text-decoration:none !important;transition:all .15s}
.med-app .popular a:hover{border-color:var(--green);background:rgba(34,197,94,.22)}

/* Overlapping Quick Cards */
.med-app .quick-row{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:-58px;position:relative;z-index:5}
@media(max-width:900px){.med-app .quick-row{grid-template-columns:repeat(2,1fr)}}
@media(max-width:460px){.med-app .quick-row{grid-template-columns:1fr 1fr;gap:12px}}
.med-app .quick-card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);padding:22px 16px;text-align:center;width:100%;display:block;color:var(--ink) !important;text-decoration:none !important;transition:transform .18s,border-color .18s,box-shadow .18s}
.med-app .quick-card:hover{border-color:var(--green);transform:translateY(-3px);box-shadow:var(--shadow-lg)}
.med-app .quick-ico{width:54px;height:54px;border-radius:14px;margin:0 auto 12px;display:grid;place-items:center;background:var(--green);box-shadow:0 6px 14px rgba(34,197,94,.25)}
.med-app .quick-ico.navy{background:var(--navy);box-shadow:0 6px 14px rgba(10,42,68,.25)}
.med-app .quick-ico.red{background:var(--red);box-shadow:0 6px 14px rgba(220,38,38,.22)}
.med-app .quick-ico.amber{background:#f59e0b;box-shadow:0 6px 14px rgba(245,158,11,.25)}
.med-app .quick-card b{display:block;font-size:17px}
.med-app .quick-card span{color:var(--muted);font-size:13.5px;font-weight:400}

/* 5 DGDA Category Cards */
.med-app .cat-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
@media(max-width:1024px){.med-app .cat-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:560px){.med-app .cat-grid{grid-template-columns:repeat(2,1fr)}}
.med-app .cat-card{background:var(--card);border:1.5px solid var(--line);border-radius:14px;padding:16px;display:flex;flex-direction:column;gap:4px;color:var(--ink) !important;text-decoration:none !important;box-shadow:var(--shadow);transition:transform .15s,border-color .15s}
.med-app .cat-card:hover{border-color:var(--green);transform:translateY(-2px)}
.med-app .cat-card b{font-size:15.5px;line-height:1.3}
.med-app .cat-card span{font-size:13px;color:var(--muted);font-weight:500}
.med-app .cat-card .cat-badge{align-self:flex-start;margin-top:6px;font-size:12px;font-weight:700;padding:2px 9px;border-radius:999px;background:var(--green-soft);color:var(--green-ink)}

/* Dosage form tiles */
.med-app .form-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px}
@media(max-width:980px){.med-app .form-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:520px){.med-app .form-grid{grid-template-columns:repeat(2,1fr)}}
.med-app .form-tile{background:var(--card);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:20px 12px;text-align:center;min-height:124px;width:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--ink) !important;text-decoration:none !important;transition:transform .15s,border-color .15s}
.med-app .form-tile:hover{border-color:var(--green);transform:translateY(-2px)}
.med-app .form-tile .f-ico{width:46px;height:46px;border-radius:12px;background:var(--green-soft);display:grid;place-items:center;margin-bottom:10px}
.med-app .form-tile b{display:block;font-size:15.5px}
.med-app .form-tile span{color:var(--muted);font-size:13px;font-weight:500;margin-top:2px}

/* Medicine cards */
.med-app .med-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
@media(max-width:1020px){.med-app .med-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.med-app .med-grid{grid-template-columns:1fr}}
.med-app .med-card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);padding:20px;display:flex;flex-direction:column;transition:transform .18s,border-color .18s,box-shadow .18s}
.med-app .med-card:hover{border-color:var(--green);transform:translateY(-2px);box-shadow:var(--shadow-lg)}
.med-app .med-top{display:flex;gap:14px;align-items:flex-start}
.med-app .med-thumb{width:58px;height:58px;border-radius:14px;background:var(--green-soft);display:grid;place-items:center;flex:none}
.med-app .med-card .brand{font-size:18.5px;font-weight:700;display:flex;align-items:center;gap:6px;flex-wrap:wrap;color:var(--ink)}
.med-app .verified{width:17px;height:17px;flex:none}
.med-app .med-card .generic{color:var(--muted);font-size:14px;margin-top:2px}
.med-app .med-tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
.med-app .med-meta{color:var(--muted);font-size:13.5px;margin-top:10px;display:flex;align-items:center;gap:6px}
.med-app .med-price{display:flex;align-items:baseline;gap:8px;margin-top:12px;flex-wrap:wrap}
.med-app .med-price b{font-size:21px;color:var(--green-ink)}
.med-app .med-price span{color:var(--muted);font-size:13px}
.med-app .med-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:auto;padding-top:16px;border-top:1px solid var(--line)}

/* Panels & lists */
.med-app .two-col{display:grid;grid-template-columns:1.1fr .9fr;gap:18px;align-items:start}
@media(max-width:880px){.med-app .two-col{grid-template-columns:1fr}}
.med-app .panel{background:var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);padding:22px}
.med-app .list-row{display:flex;align-items:center;justify-content:space-between;gap:14px;width:100%;text-align:left;border-bottom:1px solid var(--line);padding:12px 6px;border-radius:8px;min-height:54px;color:var(--ink) !important;text-decoration:none !important;transition:background .12s}
.med-app .list-row:last-child{border-bottom:0}
.med-app .list-row:hover{background:var(--card-2)}
.med-app .list-row:hover b{color:var(--green-ink)}
.med-app .list-row b{font-size:16px;display:block}
.med-app .list-row small{color:var(--muted);display:block;font-size:13px;font-weight:400}
.med-app .list-row .count{color:var(--green-ink);background:var(--green-soft);border-radius:999px;padding:4px 12px;font-weight:700;white-space:nowrap;font-size:13px}

/* Landing browse grid */
.med-app .browse-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:stretch}
@media(max-width:880px){.med-app .browse-grid{grid-template-columns:1fr}}
.med-app .browse-panel{display:flex;flex-direction:column;height:100%}
.med-app .browse-panel .panel-sub{color:var(--muted);margin:4px 0 14px;font-size:14.5px}
.med-app .company-grid{flex:1;display:grid;grid-template-columns:1fr 1fr;gap:10px;grid-auto-rows:1fr}
.med-app .company-tile{border:1.5px solid var(--line);background:var(--card-2);border-radius:12px;padding:13px 15px;text-align:left;color:var(--ink) !important;min-height:66px;display:flex;align-items:center;gap:12px;text-decoration:none !important;transition:border-color .15s,transform .15s}
.med-app .company-tile:hover{border-color:var(--green);transform:translateY(-1px)}
.med-app .company-mono{width:38px;height:38px;border-radius:10px;background:var(--navy);color:#fff;display:grid;place-items:center;font-weight:800;font-size:16px;flex:none}
.med-app .company-tile b{font-size:15px;line-height:1.25;display:block}
.med-app .company-tile span{color:var(--muted);font-size:12.5px;font-weight:500}
.med-app .company-row{display:flex;gap:9px;flex-wrap:wrap}
.med-app .company-pill{min-height:44px;border:1.5px solid var(--line);background:var(--card);border-radius:999px;padding:8px 18px;font-weight:700;font-size:14px;display:inline-flex;align-items:center;color:var(--ink) !important;text-decoration:none !important;transition:all .15s}
.med-app .company-pill:hover{border-color:var(--green);color:var(--green-ink) !important}
.med-app .company-pill span{color:var(--muted);font-weight:500;font-size:12.5px;margin-left:7px}

/* Safety, Stats, CTA, FAQ */
.med-app .safety{background:linear-gradient(135deg,var(--navy),var(--navy-3));color:#fff;border-radius:var(--r);padding:24px}
.med-app .safety h3{color:#fff;font-size:19px}
.med-app .safety p{color:#cfe0ec;margin:6px 0 14px;font-size:14.5px}
.med-app .safety .row{display:flex;justify-content:space-between;gap:14px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);border-radius:12px;padding:12px 16px;margin-bottom:10px;font-weight:600}
.med-app .safety .row b{color:#7ee2a3;font-size:18px;white-space:nowrap}
.med-app .safety-banner{margin-top:18px;display:flex;align-items:center;justify-content:space-between;gap:24px;padding:22px 26px}
.med-app .safety-banner h3{margin-bottom:4px}
.med-app .safety-banner p{margin:0;max-width:58ch}
.med-app .safety-nums{display:flex;gap:10px;flex:none;flex-wrap:wrap}
.med-app .safety-banner .row{margin:0;align-items:center;gap:22px;min-width:215px}
@media(max-width:880px){.med-app .safety-banner{flex-direction:column;align-items:stretch}.med-app .safety-nums{flex-direction:column}.med-app .safety-banner .row{min-width:0}}
.med-app .stats-band{background:linear-gradient(135deg,var(--navy),var(--navy-2));color:#fff;margin-top:52px;padding:40px 0}
.med-app .stats-band .wrap{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;text-align:center}
@media(max-width:760px){.med-app .stats-band .wrap{grid-template-columns:repeat(2,1fr)}}
.med-app .stats-band b{font-size:clamp(28px,3.6vw,40px);display:block;line-height:1.1}
.med-app .stats-band span{color:#9fd8b4;font-size:14.5px}
.med-app .cta-card{max-width:760px;margin:52px auto 0;background:var(--card);border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow-lg);padding:38px 30px;text-align:center}
.med-app .cta-card p{color:var(--muted);margin:8px 0 22px}
.med-app .cta-card .row{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.med-app details.faq{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:4px 20px;margin-bottom:10px;box-shadow:var(--shadow)}
.med-app details.faq summary{min-height:52px;display:flex;align-items:center;justify-content:space-between;font-weight:700;cursor:pointer;font-size:16px;list-style:none}
.med-app details.faq summary::-webkit-details-marker{display:none}
.med-app details.faq summary::after{content:"+";font-size:20px;color:var(--green-ink);font-weight:700;margin-left:12px;transition:transform .15s}
.med-app details.faq[open] summary::after{content:"−"}
.med-app details.faq p{margin:0 0 18px;color:var(--muted);font-size:15px}

/* Inner pages & Filters */
.med-app .page-head{background:linear-gradient(180deg,var(--navy-2),var(--navy));color:#fff;padding:34px 0 40px}
.med-app .page-head h1{font-size:clamp(26px,3.8vw,40px);margin-bottom:8px;color:#fff}
.med-app .page-head .lead{color:#cfe0ec}
.med-app .page-body{padding:30px 0 10px}
.med-app .az{display:flex;flex-wrap:wrap;gap:5px;margin:0 0 18px}
.med-app .az a{min-width:36px;min-height:36px;border:1.5px solid var(--line);background:var(--card);border-radius:9px;font-weight:700;font-size:13px;padding:4px 9px;display:inline-flex;align-items:center;justify-content:center;color:var(--ink) !important;text-decoration:none !important}
.med-app .az a:hover{border-color:var(--green)}
.med-app .az a.active{background:var(--green);color:#fff !important;border-color:var(--green)}
.med-app .active-filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
.med-app .active-chip{display:inline-flex;align-items:center;gap:6px;background:var(--green-soft);color:var(--green-ink) !important;border-radius:999px;padding:4px 12px;font-size:13px;font-weight:700;text-decoration:none !important}
.med-app .list-layout{display:grid;grid-template-columns:265px 1fr;gap:22px;align-items:start}
@media(max-width:880px){.med-app .list-layout{grid-template-columns:1fr}}
.med-app .filters{padding:20px;position:sticky;top:84px}
@media(max-width:880px){.med-app .filters{position:static}}
.med-app .filters .group{margin-bottom:20px}
.med-app .filters .group>span{display:block;font-weight:700;font-size:13.5px;color:var(--muted);margin-bottom:9px}
.med-app .filters .chips{display:flex;flex-wrap:wrap;gap:7px}
.med-app .toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.med-app .toolbar .field{flex:1;min-width:210px}
.med-app .toolbar select{min-height:50px;border:1.5px solid var(--line);border-radius:var(--r-sm);padding:8px 12px;background:var(--card);color:var(--ink)}
.med-app .view-toggle{display:flex;border:1.5px solid var(--line);border-radius:var(--r-sm);overflow:hidden}
.med-app .view-toggle a{min-height:48px;background:var(--card);padding:8px 16px;font-weight:700;color:var(--muted) !important;display:inline-flex;align-items:center;text-decoration:none !important;font-size:14px}
.med-app .view-toggle a.active{background:var(--navy);color:#fff !important}
.med-app .result-meta{color:var(--muted);font-size:14.5px;margin-bottom:12px}

/* Price Table */
.med-app table.med-table{width:100%;border-collapse:collapse;background:var(--card);border:1px solid var(--line);border-radius:var(--r);overflow:hidden;box-shadow:var(--shadow)}
.med-app .med-table th{background:var(--card-2);text-align:left;padding:13px 16px;font-size:13px;color:var(--muted);border-bottom:1px solid var(--line)}
.med-app .med-table td{padding:14px 16px;border-bottom:1px solid var(--line);vertical-align:top}
.med-app .med-table tr:last-child td{border-bottom:0}
.med-app .med-table tbody tr:hover{background:var(--green-soft)}
.med-app .med-table .brand{font-weight:700;font-size:16.5px;color:var(--ink)}
.med-app .med-table .sub{color:var(--muted);font-size:13px}
.med-app .med-table .num{text-align:right;white-space:nowrap}
.med-app .med-table th.num{text-align:right}
@media(max-width:680px){
  .med-app .med-table thead{display:none}
  .med-app .med-table,.med-app .med-table tbody,.med-app .med-table tr,.med-app .med-table td{display:block;width:100%}
  .med-app .med-table tr{border-bottom:1px solid var(--line);padding:9px 0}
  .med-app .med-table td{border:0;padding:3px 16px}
  .med-app .med-table td.num{text-align:left}
  .med-app .med-table td.num::before{content:attr(data-label)": ";color:var(--muted);font-size:13px}
}
.med-app .empty{border:1.5px dashed var(--line);border-radius:var(--r);padding:40px 20px;text-align:center;color:var(--muted);background:var(--card)}

/* Detail Page + Price Calculator */
.med-app .detail-grid{display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:start}
@media(max-width:920px){.med-app .detail-grid{grid-template-columns:1fr}}
.med-app .detail-main{padding:26px}
.med-app .detail-top{display:flex;gap:22px;flex-wrap:wrap}
.med-app .pack-gallery{width:300px;flex:none}
@media(max-width:520px){.med-app .pack-gallery{width:100%}}
.med-app .pack-main{position:relative;border:1.5px solid var(--line);border-radius:18px;background:linear-gradient(160deg,var(--green-soft),var(--card-2));overflow:hidden;cursor:zoom-in;width:100%;padding:0;display:block}
.med-app .pack-main svg,.med-app .pack-main img{display:block;width:100%;height:auto}
.med-app .pack-zoom{position:absolute;right:10px;top:10px;background:rgba(10,42,68,.9);color:#fff;border-radius:999px;padding:4px 12px;font-size:12px;font-weight:700}
.med-app .pack-thumbs{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:9px}
.med-app .pack-thumbs button{border:1.5px solid var(--line);background:var(--card);border-radius:11px;padding:8px 4px;font-weight:700;font-size:13px;min-height:40px;color:var(--muted);cursor:pointer}
.med-app .pack-thumbs button.active{border-color:var(--green);color:var(--green-ink);background:var(--green-soft)}
.med-app .pack-note{color:var(--muted);font-size:12.5px;margin:8px 2px 0;text-align:center}
.med-app .lightbox{position:fixed;inset:0;background:rgba(6,24,38,.8);z-index:100;display:none;place-items:center;padding:20px}
.med-app .lightbox.open{display:grid}
.med-app .lightbox-box{background:var(--card);border-radius:20px;max-width:640px;width:100%;padding:18px;box-shadow:var(--shadow-lg)}
.med-app .lightbox-box svg,.med-app .lightbox-box img{width:100%;height:auto;display:block;border-radius:14px}
.med-app .lightbox-head{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:12px}
.med-app .lightbox-head b{font-size:18px}
.med-app .lightbox-head button{min-width:40px;min-height:40px;border:1.5px solid var(--line);background:var(--card);border-radius:10px;font-weight:700;cursor:pointer}
.med-app .meta-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px 24px;margin-top:24px;padding-top:22px;border-top:1px solid var(--line)}
@media(max-width:640px){.med-app .meta-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.med-app .meta-grid span{display:block;color:var(--muted);font-size:13px}
.med-app .meta-grid b{font-size:15.5px}
.med-app .price-box{background:linear-gradient(160deg,var(--navy-2),var(--navy));color:#fff;border-radius:var(--r);padding:24px;box-shadow:var(--shadow-lg);position:sticky;top:84px}
@media(max-width:920px){.med-app .price-box{position:static}}
.med-app .price-box .lbl{color:#9fd8b4;font-size:13.5px;font-weight:600}
.med-app .price-box .big{font-size:40px;font-weight:800;line-height:1.1;margin:4px 0 2px}
.med-app .price-box table{width:100%;border-collapse:collapse;margin:14px 0 16px;font-size:14.5px}
.med-app .price-box td{padding:8px 0;border-top:1px solid rgba(255,255,255,.15)}
.med-app .price-box td:last-child{text-align:right;font-weight:700}
.med-app .price-box .note{font-size:12.5px;color:#bcd2e2;margin:12px 0 0}
.med-app .calc-box{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:12px;padding:12px 14px;margin:14px 0 16px}
.med-app .calc-box .calc-title{font-size:12.5px;color:#9fd8b4;font-weight:700;margin-bottom:8px;display:block}
.med-app .calc-pills{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
.med-app .calc-pills button{border:1px solid rgba(255,255,255,.26);background:transparent;color:#fff;border-radius:8px;padding:4px 10px;font-size:13px;font-weight:700;cursor:pointer}
.med-app .calc-pills button.active{background:var(--green);border-color:var(--green)}
.med-app .calc-row{display:flex;align-items:center;justify-content:space-between;gap:10px}
.med-app .calc-row input{width:76px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.28);border-radius:8px;padding:5px 8px;color:#fff;font-weight:700;text-align:center;font-size:14px}
.med-app .calc-total{font-size:20px;font-weight:800;color:#7ee2a3}

/* Detail Sections & TOC */
.med-app .info-card{padding:24px 26px;margin-top:18px}
.med-app .info-card h2{font-size:21px;margin-bottom:8px}
.med-app .info-card p,.med-app .info-card li{color:var(--muted)}
.med-app .info-card p{margin:0}
.med-app .info-card ul{margin:8px 0 0;padding-left:22px;list-style:disc}
.med-app .info-card li{margin-bottom:7px}
.med-app .kv-table{width:100%;border-collapse:collapse;margin-top:6px}
.med-app .kv-table td{padding:11px 4px;border-bottom:1px solid var(--line);vertical-align:top}
.med-app .kv-table tr:last-child td{border-bottom:0}
.med-app .kv-table td:first-child{color:var(--muted);width:42%}
.med-app .kv-table td:last-child{font-weight:600;text-align:right}
.med-app .fact-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:12px}
@media(max-width:760px){.med-app .fact-grid{grid-template-columns:repeat(2,1fr)}}
.med-app .fact-grid div{background:var(--card-2);border:1px solid var(--line);border-radius:12px;padding:14px}
.med-app .fact-grid span{display:block;color:var(--muted);font-size:13px}
.med-app .fact-grid b{font-size:15.5px}
.med-app .strength-row{display:flex;gap:9px;flex-wrap:wrap;margin-top:12px}
.med-app .strength-pill{border:1.5px solid var(--line);background:var(--card-2);border-radius:12px;padding:10px 16px;text-align:left;min-height:52px;color:var(--ink) !important;text-decoration:none !important;display:inline-block}
.med-app .strength-pill:hover{border-color:var(--green)}
.med-app .strength-pill.current{border-color:var(--green);background:var(--green-soft)}
.med-app .strength-pill b{display:block}
.med-app .strength-pill span{color:var(--muted);font-size:13px;font-weight:400}
.med-app .split-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px}
@media(max-width:700px){.med-app .split-grid{grid-template-columns:1fr}}
.med-app .split-box{border:1px solid var(--line);border-radius:12px;padding:16px;background:var(--card-2)}
.med-app .split-box.serious{background:var(--red-soft);border-color:var(--red)}
.med-app .dose-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:12px}
@media(max-width:760px){.med-app .dose-grid{grid-template-columns:1fr}}
.med-app .dose-grid div{background:var(--card-2);border:1px solid var(--line);border-radius:12px;padding:15px 16px}
.med-app .dose-grid b{display:block;margin-bottom:5px}
.med-app .dose-grid p{font-size:14.5px}
.med-app .dose-box{background:var(--green-soft);border-radius:12px;padding:16px 18px;margin-top:10px}
.med-app .dose-box p{margin:0;color:var(--ink)}
.med-app .warn-row{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:14px}
@media(max-width:760px){.med-app .warn-row{grid-template-columns:repeat(2,1fr)}}
.med-app .warn-row div{border:1.5px solid var(--line);border-radius:12px;padding:13px;text-align:center;background:var(--card)}
.med-app .warn-row .w-ico{font-size:24px;display:block;line-height:1.2}
.med-app .warn-row b{display:block;font-size:14px;margin-top:4px}
.med-app .warn-row span{color:var(--muted);font-size:12.5px}
.med-app .redflag{background:var(--red-soft);border:1.5px solid var(--red);border-radius:12px;padding:16px 18px;margin-top:10px}
.med-app .redflag p,.med-app .redflag li{color:var(--ink)}
.med-app .bn-summary{font-size:16.5px;line-height:1.8}
.med-app .toc{margin:22px 0 4px;padding:20px 22px 12px}
.med-app .toc-head{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding-bottom:13px;margin-bottom:15px;border-bottom:1px solid var(--line)}
.med-app .toc-head b{font-size:17px;display:block;line-height:1.3}
.med-app .toc-head span{color:var(--muted);font-size:13.5px}
.med-app .toc-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:6px 26px}
.med-app .toc-group{min-width:0}
.med-app .toc-group+.toc-group{border-left:1px solid var(--line);padding-left:26px}
.med-app .toc-label{display:flex;align-items:center;gap:8px;font-weight:700;font-size:14px;margin-bottom:7px}
.med-app .toc-label i{width:9px;height:9px;border-radius:3px;background:var(--green);flex:none}
.med-app .toc-label.blue i{background:var(--navy-3)}
.med-app .toc-label.amber i{background:#f59e0b}
.med-app .toc-label.gray i{background:var(--muted)}
.med-app .toc-group a{display:flex;align-items:baseline;gap:8px;width:100%;text-align:left;border-radius:8px;padding:7px 9px;margin-left:-9px;min-height:36px;font-size:14px;font-weight:500;color:var(--muted) !important;line-height:1.35;text-decoration:none !important}
.med-app .toc-group a .no{font-family:ui-monospace,Menlo,monospace;font-size:11px;opacity:.55;flex:none;width:17px}
.med-app .toc-group a:hover,.med-app .toc-group a.active{background:var(--green-soft);color:var(--green-ink) !important;font-weight:700}
.med-app .detail-grid section[id]{scroll-margin-top:92px}
@media(max-width:980px){.med-app .toc-grid{grid-template-columns:1fr 1fr;gap:18px 26px}.med-app .toc-group+.toc-group{border-left:0;padding-left:0}}

/* Generic & Company */
.med-app .mini-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:22px}
@media(max-width:760px){.med-app .mini-stats{grid-template-columns:repeat(2,1fr)}}
.med-app .mini-stats div{background:var(--card);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:18px}
.med-app .mini-stats b{font-size:23px;display:block;line-height:1.15;color:var(--green-ink)}
.med-app .mini-stats span{color:var(--muted);font-size:13.5px}
.med-app .company-hero{display:flex;gap:22px;align-items:center;flex-wrap:wrap}
.med-app .company-logo{width:100px;height:100px;border-radius:24px;background:#fff;color:var(--navy);display:grid;place-items:center;font-size:42px;font-weight:800;flex:none;box-shadow:var(--shadow-lg);border:4px solid rgba(255,255,255,.25);overflow:hidden}
@media(max-width:560px){.med-app .company-logo{width:76px;height:76px;font-size:32px;border-radius:18px}}
.med-app .company-hero-main{flex:1;min-width:260px}
.med-app .company-tags{display:flex;gap:7px;flex-wrap:wrap;margin-top:12px}
.med-app .company-tags .tag{background:rgba(255,255,255,.14);color:#d9f5e3}
.med-app .company-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
.med-app .company-layout{display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:start;margin-top:26px}
@media(max-width:920px){.med-app .company-layout{grid-template-columns:1fr}}
.med-app .company-side{position:sticky;top:84px}
@media(max-width:920px){.med-app .company-side{position:static}}
.med-app .form-count-row{display:flex;gap:9px;flex-wrap:wrap;margin-top:12px}
.med-app .other-company-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
@media(max-width:980px){.med-app .other-company-grid{grid-template-columns:repeat(2,1fr)}}
@media print{.med-app .price-box,.med-app .toc,.med-app .cta-card{display:none}}
</style>
