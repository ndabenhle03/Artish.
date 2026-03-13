<?php
// Shared styles matching original style.css theme exactly
// --bg-color: #0a0a0a | --text-color: #ffffff | --accent-blue: #004e92
function artish_styles($hero_word = '') {
?>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg-color: #0a0a0a;
    --text-color: #ffffff;
    --accent-blue: #004e92;
    --font-title: 'Playfair Display', serif;
    --font-body: 'Montserrat', sans-serif;
    --header-height: 80px;
    --border: rgba(255,255,255,0.08);
    --muted: #aaa;
}
html { scroll-behavior: smooth; }
body { background-color: var(--bg-color); color: var(--text-color); font-family: var(--font-body); font-weight: 300; overflow-x: hidden; }

/* HEADER */
header { position: fixed; top: 0; left: 0; right: 0; width: 100%; height: var(--header-height); z-index: 1000; background: rgba(10,10,10,0.95); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
nav { display: flex; justify-content: space-between; align-items: center; width: 100%; max-width: 1400px; margin: 0 auto; padding: 0 5%; }
.logo { font-family: var(--font-title); font-size: 1.8rem; letter-spacing: 4px; font-weight: 700; color: var(--text-color); text-decoration: none; }
.back-btn { display: inline-flex; align-items: center; gap: 10px; color: var(--text-color); text-decoration: none; font-size: 0.75rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; padding: 10px 22px; border: 1px solid rgba(255,255,255,0.2); transition: all 0.3s; }
.back-btn:hover { background: var(--accent-blue); border-color: var(--accent-blue); box-shadow: 0 0 20px rgba(0,78,146,0.4); }
.back-btn i { transition: transform 0.3s; }
.back-btn:hover i { transform: translateX(-4px); }

/* PAGE HERO */
.page-hero { padding: 140px 5% 70px; border-bottom: 1px solid rgba(255,255,255,0.06); position: relative; overflow: hidden; max-width: 1400px; margin: 0 auto; }
.page-hero::before { content: '<?= $hero_word ?>'; position: absolute; top: 50%; right: -20px; transform: translateY(-50%); font-family: var(--font-title); font-size: clamp(80px, 15vw, 220px); font-weight: 900; color: rgba(0,78,146,0.06); pointer-events: none; white-space: nowrap; letter-spacing: -5px; }
.hero-tag { font-size: 0.7rem; letter-spacing: 4px; color: var(--accent-blue); text-transform: uppercase; margin-bottom: 18px; display: flex; align-items: center; gap: 12px; }
.hero-tag::before { content: ''; display: block; width: 40px; height: 2px; background: var(--accent-blue); }
.page-hero h1 { font-family: var(--font-title); font-size: clamp(2.5rem, 6vw, 4.5rem); font-weight: 700; line-height: 1.05; letter-spacing: 2px; }
.page-hero h1 span { color: var(--accent-blue); }

/* CONTENT */
.content-wrapper { max-width: 1000px; margin: 0 auto; padding: 70px 5% 100px; }

/* SECTION */
.policy-section { margin-bottom: 60px; padding-bottom: 60px; border-bottom: 1px solid rgba(255,255,255,0.06); opacity: 0; transform: translateY(24px); transition: opacity 0.6s ease, transform 0.6s ease; }
.policy-section.visible { opacity: 1; transform: none; }
.policy-section:last-child { border-bottom: none; }
.section-num { font-size: 0.65rem; letter-spacing: 4px; color: var(--accent-blue); text-transform: uppercase; margin-bottom: 10px; display: flex; align-items: center; gap: 10px; }
.section-num::after { content: ''; flex: 1; height: 1px; background: rgba(0,78,146,0.3); max-width: 60px; }
.policy-section h2 { font-family: var(--font-title); font-size: clamp(1.5rem, 3vw, 2.2rem); font-weight: 700; margin-bottom: 24px; letter-spacing: 2px; }
.policy-section h3 { font-size: 0.7rem; letter-spacing: 3px; text-transform: uppercase; color: var(--accent-blue); margin: 28px 0 12px; font-weight: 600; }
.policy-section p { font-size: 0.88rem; color: var(--muted); margin-bottom: 14px; line-height: 1.9; }

/* INFO CARDS */
.info-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; margin: 24px 0; }
.info-card { background: #111; padding: 26px 22px; transition: background 0.3s; }
.info-card:hover { background: #161616; }
.info-card .card-icon { font-size: 1.2rem; color: var(--accent-blue); margin-bottom: 12px; }
.info-card .card-label { font-size: 0.65rem; letter-spacing: 3px; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; }
.info-card .card-value { font-family: var(--font-title); font-size: 1rem; color: var(--text-color); font-weight: 700; }
.info-card .card-sub { font-size: 0.72rem; color: var(--muted); margin-top: 4px; }

/* LISTS */
.policy-list { list-style: none; margin: 14px 0; }
.policy-list li { font-size: 0.86rem; color: var(--muted); padding: 10px 0 10px 22px; border-bottom: 1px solid rgba(255,255,255,0.04); position: relative; line-height: 1.7; }
.policy-list li:last-child { border-bottom: none; }
.policy-list li::before { content: '—'; position: absolute; left: 0; color: var(--accent-blue); }

/* STEPS */
.steps { margin: 18px 0; }
.step { display: flex; gap: 18px; margin-bottom: 18px; align-items: flex-start; }
.step-num { min-width: 40px; height: 40px; background: transparent; border: 1px solid var(--accent-blue); color: var(--accent-blue); font-family: var(--font-title); font-size: 0.9rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; }
.step-content strong { display: block; font-size: 0.72rem; letter-spacing: 2px; text-transform: uppercase; color: var(--text-color); margin-bottom: 4px; font-weight: 600; }
.step-content p { margin: 0; font-size: 0.84rem; }

/* ALERT */
.alert-box { background: rgba(0,78,146,0.07); border: 1px solid rgba(0,78,146,0.25); border-left: 3px solid var(--accent-blue); padding: 18px 22px; border-radius: 4px; margin: 18px 0; font-size: 0.84rem; color: rgba(255,255,255,0.75); line-height: 1.8; }
.alert-box strong { color: var(--accent-blue); }

/* FOOTER */
.page-footer { border-top: 1px solid rgba(255,255,255,0.06); padding: 32px 5%; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; max-width: 1400px; margin: 0 auto; }
.page-footer p { font-size: 0.72rem; color: var(--muted); letter-spacing: 1px; }
.footer-back { display: flex; align-items: center; gap: 8px; color: var(--accent-blue); text-decoration: none; font-size: 0.72rem; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; transition: gap 0.3s; }
.footer-back:hover { gap: 14px; }

/* PRODUCTS GRID */
.products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem; padding: 60px 5%; max-width: 1400px; margin: 0 auto; }
.product-card { background: linear-gradient(145deg, #111 0%, #0a0a0a 100%); border: 1px solid rgba(255,255,255,0.07); border-radius: 16px; overflow: hidden; position: relative; transition: all 0.4s cubic-bezier(0.25,0.8,0.25,1); box-shadow: 0 8px 32px rgba(0,0,0,0.3); }
.product-card:hover { transform: translateY(-10px) scale(1.01); border-color: rgba(0,78,146,0.35); box-shadow: 0 16px 40px rgba(0,78,146,0.15); }
.product-card img { width: 100%; aspect-ratio: 3/4; object-fit: cover; display: block; transition: transform 0.6s ease; }
.product-card:hover img { transform: scale(1.06); }
.product-info { padding: 1.6rem; }
.product-cat { font-size: 0.65rem; letter-spacing: 3px; color: var(--muted); text-transform: uppercase; margin-bottom: 6px; }
.product-name { font-family: var(--font-title); font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; letter-spacing: 1px; }
.product-price { font-family: var(--font-title); font-size: 1.3rem; font-weight: 700; color: var(--accent-blue); }
.rank-badge, .new-badge { position: absolute; top: 14px; left: 14px; background: var(--accent-blue); color: white; font-size: 0.65rem; font-weight: 700; padding: 4px 12px; letter-spacing: 1.5px; text-transform: uppercase; border-radius: 4px; }
.rank-badge { font-family: var(--font-title); font-size: 1rem; width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; padding: 0; border-radius: 6px; }
.sold-count { font-size: 0.7rem; color: var(--muted); margin-top: 4px; letter-spacing: 1px; }
.add-btn { display: block; width: 100%; padding: 12px; background: transparent; border: 1px solid rgba(255,255,255,0.15); color: var(--text-color); font-family: var(--font-body); font-size: 0.72rem; letter-spacing: 2px; text-transform: uppercase; cursor: pointer; margin-top: 14px; transition: all 0.3s; text-align: center; text-decoration: none; border-radius: 6px; font-weight: 600; }
.add-btn:hover { background: var(--accent-blue); border-color: var(--accent-blue); box-shadow: 0 8px 20px rgba(0,78,146,0.4); }

/* FORM ELEMENTS */
.contact-form label { display: block; font-size: 0.65rem; letter-spacing: 3px; text-transform: uppercase; color: var(--muted); margin-bottom: 8px; margin-top: 22px; font-weight: 600; }
.contact-form label:first-child { margin-top: 0; }
.contact-form input, .contact-form textarea { width: 100%; background: #0a0a0a; border: 1px solid rgba(255,255,255,0.1); color: var(--text-color); padding: 14px 16px; font-family: var(--font-body); font-size: 0.85rem; font-weight: 300; outline: none; transition: border-color 0.3s; border-radius: 6px; }
.contact-form input:focus, .contact-form textarea:focus { border-color: var(--accent-blue); box-shadow: 0 0 0 2px rgba(0,78,146,0.15); }
.contact-form textarea { resize: vertical; min-height: 140px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.submit-btn { margin-top: 26px; width: 100%; padding: 16px; background: var(--accent-blue); border: none; color: white; font-family: var(--font-body); font-size: 0.75rem; letter-spacing: 3px; text-transform: uppercase; font-weight: 600; cursor: pointer; transition: all 0.3s; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,78,146,0.3); }
.submit-btn:hover { background: #003d73; box-shadow: 0 8px 25px rgba(0,78,146,0.5); }
.error-box { background: rgba(220,50,50,0.08); border: 1px solid rgba(220,50,50,0.3); padding: 12px 16px; margin-bottom: 18px; font-size: 0.82rem; color: #ff6b6b; border-radius: 6px; }
.success-box { background: rgba(0,78,146,0.08); border: 1px solid rgba(0,78,146,0.3); padding: 30px; text-align: center; border-radius: 8px; }
.success-box i { font-size: 2.5rem; color: var(--accent-blue); margin-bottom: 14px; display: block; }
.success-box h3 { font-family: var(--font-title); font-size: 1.5rem; margin-bottom: 8px; }
.success-box p { font-size: 0.85rem; color: var(--muted); }

/* CONTACT INFO */
.ci-item { display: flex; gap: 16px; align-items: flex-start; margin-bottom: 28px; }
.ci-icon { color: var(--accent-blue); font-size: 1rem; margin-top: 3px; min-width: 20px; }
.ci-label { font-size: 0.65rem; letter-spacing: 3px; text-transform: uppercase; color: var(--muted); margin-bottom: 4px; font-weight: 600; }
.ci-value { font-size: 0.87rem; color: var(--text-color); line-height: 1.6; }
.ci-value a { color: var(--accent-blue); text-decoration: none; }
.social-links { display: flex; gap: 14px; margin-top: 36px; }
.social-link { width: 42px; height: 42px; border: 1px solid rgba(255,255,255,0.12); display: flex; align-items: center; justify-content: center; color: var(--muted); text-decoration: none; transition: all 0.3s; font-size: 0.9rem; border-radius: 6px; }
.social-link:hover { border-color: var(--accent-blue); color: white; background: var(--accent-blue); }

/* SIZE TABLE */
.size-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
.size-table th { background: #111; color: var(--accent-blue); font-size: 0.65rem; letter-spacing: 2px; text-transform: uppercase; padding: 14px 16px; text-align: left; font-weight: 600; border-bottom: 1px solid rgba(255,255,255,0.08); }
.size-table td { padding: 13px 16px; border-bottom: 1px solid rgba(255,255,255,0.04); color: var(--muted); }
.size-table tr:hover td { background: #111; }
.size-table tr:last-child td { border-bottom: none; }
.size-tag { display: inline-block; background: var(--accent-blue); color: white; font-size: 0.68rem; font-weight: 700; padding: 3px 10px; letter-spacing: 1px; border-radius: 4px; }
.measure-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 18px; margin-top: 26px; }
.measure-card { background: #111; border: 1px solid rgba(255,255,255,0.07); padding: 22px; border-radius: 8px; transition: border-color 0.3s; }
.measure-card:hover { border-color: rgba(0,78,146,0.4); }
.measure-card .m-icon { font-size: 1.3rem; color: var(--accent-blue); margin-bottom: 12px; }
.measure-card .m-title { font-size: 0.68rem; letter-spacing: 2px; text-transform: uppercase; color: var(--muted); margin-bottom: 7px; font-weight: 600; }
.measure-card .m-desc { font-size: 0.82rem; color: rgba(255,255,255,0.6); line-height: 1.7; }

/* NEWSLETTER */
.hero-section-full { flex: 1; display: flex; align-items: center; justify-content: center; padding: 130px 40px 80px; position: relative; overflow: hidden; text-align: center; }
.hero-section-full::before { content: ''; position: absolute; inset: 0; background: radial-gradient(ellipse at center, rgba(0,78,146,0.08) 0%, transparent 70%); pointer-events: none; }
.hero-section-full::after { content: 'ARTISH'; position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); font-family: var(--font-title); font-size: clamp(80px,20vw,300px); font-weight: 900; color: rgba(0,78,146,0.04); pointer-events: none; white-space: nowrap; letter-spacing: -5px; }
.hero-inner { position: relative; z-index: 1; max-width: 560px; }
.hero-inner h1 { font-family: var(--font-title); font-size: clamp(2.5rem, 6vw, 4rem); font-weight: 700; line-height: 1.1; margin-bottom: 20px; letter-spacing: 2px; }
.hero-inner h1 span { color: var(--accent-blue); }
.hero-inner p { font-size: 0.88rem; color: var(--muted); line-height: 1.8; margin-bottom: 36px; }
.hero-tag-center { font-size: 0.7rem; letter-spacing: 4px; color: var(--accent-blue); text-transform: uppercase; margin-bottom: 22px; display: flex; align-items: center; justify-content: center; gap: 12px; }
.hero-tag-center::before, .hero-tag-center::after { content: ''; display: block; width: 30px; height: 2px; background: var(--accent-blue); }
.perks { display: flex; justify-content: center; gap: 28px; margin-bottom: 40px; flex-wrap: wrap; }
.perk { display: flex; align-items: center; gap: 8px; font-size: 0.72rem; color: var(--muted); letter-spacing: 1px; }
.perk i { color: var(--accent-blue); }
.subscribe-form { display: flex; flex-direction: column; gap: 14px; }
.subscribe-form input { background: #111; border: 1px solid rgba(255,255,255,0.1); color: var(--text-color); padding: 15px 18px; font-family: var(--font-body); font-size: 0.85rem; font-weight: 300; outline: none; transition: border-color 0.3s; border-radius: 6px; width: 100%; }
.subscribe-form input:focus { border-color: var(--accent-blue); box-shadow: 0 0 0 2px rgba(0,78,146,0.15); }
.subscribe-btn { padding: 16px 40px; background: var(--accent-blue); border: none; color: white; font-family: var(--font-body); font-size: 0.75rem; letter-spacing: 3px; text-transform: uppercase; font-weight: 700; cursor: pointer; transition: all 0.3s; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,78,146,0.35); }
.subscribe-btn:hover { background: #003d73; box-shadow: 0 8px 25px rgba(0,78,146,0.5); }
.privacy-note { font-size: 0.7rem; color: var(--muted); margin-top: 12px; }
.success-large { text-align: center; }
.success-large .check { font-size: 3.5rem; color: var(--accent-blue); margin-bottom: 18px; }
.success-large h2 { font-family: var(--font-title); font-size: 2.2rem; margin-bottom: 14px; letter-spacing: 2px; }
.success-large p { font-size: 0.87rem; color: var(--muted); line-height: 1.8; margin-bottom: 28px; }
.home-link { display: inline-flex; align-items: center; gap: 10px; color: var(--text-color); text-decoration: none; font-size: 0.75rem; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; border: 1px solid rgba(255,255,255,0.2); padding: 12px 24px; transition: all 0.3s; border-radius: 4px; }
.home-link:hover { background: var(--accent-blue); border-color: var(--accent-blue); box-shadow: 0 0 20px rgba(0,78,146,0.4); }
.empty-state { padding: 100px 5%; text-align: center; }
.empty-state h2 { font-family: var(--font-title); font-size: 2rem; margin-bottom: 14px; opacity: 0.35; letter-spacing: 2px; }
.section-label { font-size: 0.65rem; letter-spacing: 4px; color: var(--accent-blue); text-transform: uppercase; margin-bottom: 14px; display: flex; align-items: center; gap: 12px; font-weight: 600; }
.section-label::after { content: ''; flex: 1; height: 1px; background: rgba(0,78,146,0.25); }
.size-section { margin-bottom: 56px; }
.size-section h2 { font-family: var(--font-title); font-size: 1.8rem; font-weight: 700; margin-bottom: 26px; letter-spacing: 2px; }
.tip-box { background: rgba(0,78,146,0.07); border: 1px solid rgba(0,78,146,0.2); border-left: 3px solid var(--accent-blue); padding: 18px 22px; margin-bottom: 48px; font-size: 0.84rem; color: rgba(255,255,255,0.75); line-height: 1.8; border-radius: 4px; }
.tip-box strong { color: var(--accent-blue); }

/* CONTACT LAYOUT */
.contact-layout { display: grid; grid-template-columns: 1fr 1.6fr; gap: 70px; }
.contact-info h2 { font-family: var(--font-title); font-size: 1.6rem; font-weight: 700; margin-bottom: 28px; letter-spacing: 1px; }

/* RESPONSIVE */
@media(max-width:900px) { .contact-layout { grid-template-columns: 1fr; gap: 40px; } .form-row { grid-template-columns: 1fr; } }
@media(max-width:768px) { nav { padding: 0 4%; } .page-hero { padding: 110px 4% 56px; } .content-wrapper { padding: 46px 4% 70px; } .products-grid { padding: 36px 4%; gap: 1.2rem; } .page-footer { padding: 28px 4%; } .hero-section-full { padding: 120px 24px 60px; } }
</style>
<?php } ?>