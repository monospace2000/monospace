<?php
// The panels and their look come from home-config.json, published by the control screen (/control/); no file = the starting
// panels in control/defaults.php, exactly the page as it was. In preview (?ms_preview=1) the control screen can POST a draft.
$homeDefaults = require __DIR__ . '/control/defaults.php';
$homeConfig = json_decode((string) @file_get_contents(__DIR__ . '/home-config.json'), true);
if (!is_array($homeConfig)) $homeConfig = [];
$isPreview = isset($_GET['ms_preview']);
// The page changes whenever the control screen applies something: never let the CDN or a browser keep an old copy (2026-10-28: the host's CDN served a stale home page)
header($isPreview ? 'Cache-Control: no-store' : 'Cache-Control: no-cache, must-revalidate, max-age=0');
$draft = null;
if ($isPreview && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['draft'])) {
    define('MS_CONTROL', 1);
    require __DIR__ . '/control/lib.php';
    $draft = json_decode((string) $_POST['draft'], true);
    if (is_array($draft)) {
        $homeConfig['panels'] = ms_panels_settings($draft['panels'] ?? []);
        $homeConfig['panels_css'] = ms_panels_css($homeConfig['panels']);
        $homeConfig['site'] = ms_site_settings($draft['site'] ?? []);
        $homeConfig['logo_css'] = ms_logo_css($homeConfig['site']);
        $homeConfig['oval_css'] = ms_oval_css($homeConfig['site']);
        $homeConfig['contact_css'] = ms_contact_css($homeConfig['site']);
        $homeConfig['tagline_css'] = ms_tagline_css($homeConfig['site']);
    }
}
$homePanels = array_values(array_filter(is_array($homeConfig['panels'] ?? null) ? $homeConfig['panels'] : $homeDefaults['panels'], fn($p) => !isset($p['show']) || $p['show']));
if (!$homePanels) $homePanels = $homeDefaults['panels'];
$focusIndex = 0;
foreach ($homePanels as $i => $p) if (isset($draft['focus']) && $p['id'] === $draft['focus']) $focusIndex = $i;
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$homeSite = ($homeConfig['site'] ?? []) + $homeDefaults['site'];
$safeUrl = fn($u) => preg_match('~^\s*(javascript|data|vbscript):~i', (string) $u) ? '' : (string) $u;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>document.documentElement.classList.add('js');</script>
<?php require __DIR__ . '/monospace-seo/static.php'; monospace_seo_static_head( '/' ); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@600&family=Oswald:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

<style>
/* Base styles */
html, body {
    margin: 0;
    font-family: "Courier New", monospace;
    font-size: 1.2em;
    color: white;
    min-height: 100vh;
    min-height: 100dvh;
    overscroll-behavior: none;
    scrollbar-width: none;
    background-color: #000;
}
/* Without JavaScript the page is an ordinary scrolling page (panels stacked, titles are links). With it (html.js) the page never scrolls:
   the panels are moved by script, so lock it, and rotating a phone cannot bring up scrollbars */
.js body { height: 100vh; height: 100dvh; overflow: hidden; }
html.js { position: fixed; inset: 0; width: 100%; overflow: clip; }
/* A finger only moves the panels up and down: no sideways drag of the page on a phone (pinch-zoom stays) */
html, body { touch-action: pan-y pinch-zoom; overscroll-behavior: none; max-width: 100%; }
/* With script the page itself never pans: tell Safari so (pinch-zoom only), or its own scrolling engages at the start of every swipe and
   the first touch moves arrive late - the swipe starts with a hitch */
.js, .js body { touch-action: pinch-zoom; }
html::-webkit-scrollbar, body::-webkit-scrollbar { display: none; }
/* The page's light: --spot-pool is the glow behind the logo. The control screen (/control/)
   replaces it, and adds the beam (body::after), through the CSS in home-config.json - printed after this block. */
:root {
    --spot-pool: radial-gradient(ellipse 60% 40% at 20% 0vh, rgba(0,0,255,0.75) 0%, rgba(0,0,255,0) 55vw);
    /* The panels' look - the control screen replaces these through the CSS in home-config.json */
    --panel-w: clamp(250px, 30vw, 400px);
    --panel-radius: 16px;
    --panel-blur: 5px;
    --panel-tint: rgba(0,0,0,0.3);
    --panel-border-a: 0.3;
    --panel-shine: 1;
    --panel-glow-a: 0.5;
    --panel-title-size: 24px;
    --panel-text-size: 18px;
    --panel-color: white;
}
body {
    position: relative;
    z-index: 0; /* its own stacking context, so the light (z-index -2) sits above the black but below the panels */
}
body::before {
    content: '';
    position: fixed;
    inset: 0;
    z-index: -2;
    background-image: url('/assets/images/logo_xl_transp.png'), var(--spot-pool);
    background-position: 10% 10vh, 0 0;
    background-repeat: no-repeat;
    background-color: #000;
    background-size: 55%, 100%;
}

.section {
    display: flex;
    justify-content: flex-start; /* moved left of center */
    align-items: center;
    padding: 3vh 0 3vh 10vw; /* left offset; without JavaScript the panels simply stack */
}
.js .section {
    position: absolute;
    top: 0; /* moved by script (transform) */
    width: 100%;
    height: 100vh;
    height: 100dvh;
    padding: 0 0 0 10vw;
}
/* A panel's title is a real link (works without JavaScript: right click, new tab, long press); looks like plain text with it */
.panel-link { color: inherit; text-decoration: none; }
html:not(.js) .panel-link { text-decoration: underline; text-underline-offset: 3px; }
html:not(.js) .panel:has(.panel-link) { position: relative; } /* the whole panel is the tap target */
html:not(.js) .panel-link::after { content: ''; position: absolute; inset: 0; border-radius: var(--panel-radius); }
html:not(.js) .panel-link:focus-visible { outline: 3px solid rgba(255,255,255,0.8); outline-offset: 4px; }
/* the logo and glow scroll away with the page (they are only fixed when script moves the panels) and the panels start below them */
html:not(.js) body::before { position: absolute; inset: 0 0 auto 0; height: 80vh; }
html:not(.js) main { padding-top: 26vh; }
@media (max-width: 500px) { html:not(.js) main { padding-top: 34vh; } }
html:not(.js) .spotlight { display: none; } /* its image is set by script */
html:not(.js) #copyright { position: static; padding: 24px 0 32px; }

/* The tagline: hidden until the control screen's CSS (#ms-tagline) places and shows it */
#tagline { display: none; }

/* The logo as its own layer - only used when the control screen moves it out of the light's layer (z-index) */
.logo-layer {
    display: none;
    position: fixed;
    inset: 0;
    pointer-events: none;
    background: url('/assets/images/logo_xl_transp.png') 10% 10vh / 55% no-repeat;
}
@media (max-width: 500px) { .logo-layer { background-position: center 5vh; background-size: 90%; } }

/* panel panels */
.panel-wrap {
    width: 30vw;
    border-radius: var(--panel-radius);
}
.panel {
    box-shadow: 10px 10px 10px rgba(0,0,0,0.3),
                -10px 10px 10px rgba(0,0,0,0.3),
                inset 5px 5px 10px rgba(0,0,0,0.2),
                inset -5px -5px 10px rgba(0,0,0,0.2);
    background: linear-gradient(to bottom, rgba(255,255,255,calc(0.3 * var(--panel-shine))) 0px, rgba(255,255,255,0) 40px, rgba(255,255,255,0) 90%),
                linear-gradient(to top, rgba(255,255,255,calc(0.3 * var(--panel-shine))) 0px, rgba(255,255,255,0) 20px, rgba(255,255,255,calc(0.1 * var(--panel-shine))) 40%, rgba(255,255,255,0) 100%),
                var(--panel-tint);
    border-radius: var(--panel-radius);
    border: solid 1px rgba(255,255,255,var(--panel-border-a));
    color: var(--panel-color);
    cursor: pointer;
    backdrop-filter: blur(var(--panel-blur));
}
.panel-clear{
    box-shadow: none;
    background: none;
    border: none;
    cursor: default;
    backdrop-filter: none;
    padding-bottom:10vh !important;
}
.panel-top {
    height: 20px;
    margin: 4px 4px 0 4px;
    background: linear-gradient(rgba(255,255,255,calc(0.5 * var(--panel-shine))) 0px, rgba(255,255,255,0) 20px);
    border-radius: 10px 10px 0 0;
}
.panel-header {
    font-family: 'Oswald', sans-serif;
    font-size: calc(var(--panel-title-size) * var(--fit, 1)); /* --fit: set by script when a panel must shrink to clear the spotlight (phone) */
    font-weight: 500;
    margin: -16px 20px 0px 20px;
}
.panel-content {
    font-family: 'Roboto', sans-serif;
    font-size: calc(var(--panel-text-size) * var(--fit, 1));
    line-height: 1.4;
    font-weight: 300;
    margin: 10px 20px 20px;
}

/* Spotlight */
.spotlight {
    position: fixed;
    width: 20vw;
    height: auto;
    aspect-ratio: 320/720;
    right: 20%;
    bottom: 10%;
    pointer-events: none;
    z-index: 0;
}
.spotlight .item {
    position: absolute;
    width: 100%;
    height: 100%;
    background-size: contain;
    background-repeat: no-repeat;
    background-position: bottom;
}
/* A white oval that stays behind the image while only the figure fades (the control screen turns it on; sizes in frame percentages: the frame is 320 x 720) */
.spotlight-oval {
    display: none;
    --oval-grow: 2;
    position: absolute;
    left: calc(var(--oval-grow) * -100% / 320);
    right: calc(var(--oval-grow) * -100% / 320);
    bottom: calc(var(--oval-grow) * -100% / 720);
    height: calc((120 + 2 * var(--oval-grow)) * 100% / 720);
    border-radius: 50%;
    background: #fff;
}
#spotlight-base{
    background-image: url(assets/images/spotlight/base.png);
    display: none;
}

/* Footer */
#copyright {
    font-size: 12px;
    width: 100%;
    text-align: center;
    color: gray;
}
.js #copyright { position: fixed; bottom: 20px; }

/* Keyboard focus styles */
.panel-wrap:focus-visible {
    outline: 3px solid rgba(255, 255, 255, 0.8);
    outline-offset: 4px;
}
.panel-wrap:focus-visible .panel:not(.panel-clear) {
    box-shadow: 0 0 20px 8px rgba(255,255,255,0.6),
                10px 10px 10px rgba(0,0,0,0.3),
                -10px 10px 10px rgba(0,0,0,0.3),
                inset 5px 5px 10px rgba(0,0,0,0.2),
                inset -5px -5px 10px rgba(0,0,0,0.2);
}

/* Skip link for accessibility */
.skip-link {
    position: absolute;
    top: -48px;
    left: 0;
    background: #000;
    color: white;
    padding: 8px;
    text-decoration: none;
    z-index: 100;
    border: 2px solid white;
}

.skip-link:focus {
    top: 0;
}

.arrow-up, .arrow-down{
    text-align: left;

}
@media (hover: hover) and (pointer: fine) {
    /* Base panel-wrap: smooth transition, no glow */
    .panel-wrap:not(.is-clear) {
        transition: box-shadow 0.2s ease-in-out;
        box-shadow: 0 0 0 0 rgba(255,255,255,0); /* no glow initially */
    }

    /* Hover: subtle outer glow */
    .panel-wrap:not(.is-clear):hover {
        box-shadow: 0 0 12px 4px rgba(255,255,255,var(--panel-glow-a));
    }
}


/* Reduced motion: the hover glow appears at once (the script handles the rest) */
@media (prefers-reduced-motion: reduce) {
    .panel-wrap { transition: none !important; }
}

/* Mobile responsive */
@media (max-width: 500px) {
    :root {
        --spot-pool: radial-gradient(circle at 50% 33vh, rgba(0,0,255,0.75) 0%, rgba(0,0,255,0) 60vw);
    }
    body::before {
        background-position: center 5vh, 0 0;
        background-size: 90%, 100%;
    }
}
@media (max-width: 500px) {
        /* Reset section padding and keep full viewport */

    .section { justify-content: center; padding-left: 0; }
    .js .section {
    align-items: flex-end;
    padding-left: 0; /* left offset */
    padding-bottom: 10vh; /* space for panels at bottom */

    }

    .panel-wrap {
        width: 90% !important;
        pointer-events: auto;
        cursor: pointer;
    }


    .spotlight {
        left: 50%;
        top: 10vh;
        transform: translate(-50%, 0);
        width: min(200px, 50vw);
        height: auto;
        aspect-ratio: 320/720;
        right: auto;
        bottom: auto;
        max-height: 40vh;
        max-width: calc(40vh * 320 / 720);
    }
    #copyright {
        font-size: 10px;
    }
    .js #copyright { bottom: 10px; }
}


/* A phone on its side (short and wide): the panel sits low, the logo and the spotlight image are sized by the screen's height, the small print is smaller */
@media (max-height: 500px) and (orientation: landscape) {
    body::before { background-position: 6% 8vh, 0 0; background-size: 42%, 100%; }
    .logo-layer { background-position: 6% 8vh; background-size: 42%; }
    .js .section { box-sizing: border-box; align-items: flex-end; padding-left: 6vw; padding-bottom: 10vh; }
    .spotlight { right: 10%; bottom: 6vh; }
    .panel-clear { padding-bottom: 0 !important; }
    .clear-text { font-size: var(--panel-text-size); }
    #copyright { font-size: 10px; }
    .js #copyright { bottom: 4px; }
    .static-link { top: 6px; right: 12px; }
}

/* rotation tweaks for mobile */
/* Ensure panels always fit nicely */
.panel-wrap {
    width: var(--panel-w); /* default: min 250px, max 400px, responsive in-between */
}

/* Spotlight size remains responsive - and never taller than the screen (the image is 320 x 720) */
.spotlight {
    width: min(clamp(150px, 20vw, 250px), 34vh);
    aspect-ratio: 320/720;
}


.static-link{
    position: fixed;
    top: 10px;
    right: 20px;
    z-index: 100;
}
.static-link a{
    color: white;
    text-decoration: none;
}
/* The tilt button sits left of the contact button and takes its look (the control screen styles #contact-link a); dimmed while off */
#contact-link #tilt-btn { margin-right: 8px; transition: opacity .15s ease; }
#contact-link #tilt-btn[aria-pressed="false"] { opacity: .55; }
#contact-link #tilt-btn[hidden] { display: none; }

@media (max-width: 600px) {
.static-link a{
    font-size: 14px;
}
}

</style>
<?php
// Published by the control screen (/control/); absent = the page as it always was
$cssSpot = $draft['spot'] ?? ($homeConfig['spotlight_css'] ?? '');
$cssLook = $draft['look'] ?? ($homeConfig['look_css'] ?? '');
echo '<style id="ms-spotlight">' . str_replace('<', '', (string) $cssSpot) . "</style>\n";
echo '<style id="ms-look">' . str_replace('<', '', (string) $cssLook) . "</style>\n";
echo '<style id="ms-oval">' . str_replace('<', '', (string) ($homeConfig['oval_css'] ?? '')) . "</style>\n";
echo '<style id="ms-contact">' . str_replace('<', '', (string) ($homeConfig['contact_css'] ?? '')) . "</style>\n";
echo '<style id="ms-tagline">' . str_replace('<', '', (string) ($homeConfig['tagline_css'] ?? '')) . "</style>\n";
echo '<style id="ms-logo">' . str_replace('<', '', (string) ($homeConfig['logo_css'] ?? '')) . "</style>\n";
echo '<style id="ms-panels">' . str_replace('<', '', (string) ($homeConfig['panels_css'] ?? '')) . "</style>\n";
?>
</head>
<body>


<div class="logo-layer" id="logo-layer" aria-hidden="true"></div>

<?php if (!empty($homeSite['tagline_show']) && trim((string) ($homeSite['tagline_text'] ?? '')) !== ''): ?>
<p id="tagline"><?= $e($homeSite['tagline_text']) ?></p>
<?php endif; ?>

<a href="#<?= $e($homePanels[0]["id"]) ?>" class="skip-link">Skip to main content</a>

<div class="static-link" id="contact-link">
    <a href="#" id="tilt-btn" role="button" aria-pressed="false" title="Tilt your phone: the panels float over the stage" hidden>tilt</a>
<?php if (!empty($homeSite['contact_show'])): ?>
    <a href="<?= $e($safeUrl($homeSite['contact_url'])) ?>"><?= $e($homeSite['contact_text']) ?></a>
<?php endif; ?>
</div>

<div class="spotlight" aria-hidden="true">
    <div class="spotlight-oval" id="spotlight-oval"></div>
    <div class="item" id="spotlight-base"></div>
    <div class="item" id="spotlight-item"></div>
</div>

<main role="main" aria-label="Portfolio sections">
<?php foreach ($homePanels as $p):
    $label = $p['label'] ?? '' ?: ($p['title'] ?? '');
    $text = nl2br($e($p['text'] ?? ''));
    $href = $safeUrl($p['url'] ?? ''); ?>
<div class="section">
    <div class="panel-wrap<?= !empty($p['clear']) ? ' is-clear' : '' ?>" id="<?= $e($p['id']) ?>" data-spotlight="<?= $e($p['id']) ?>" role="article" aria-label="<?= $e($label) ?>">
<?php if (!empty($p['clear'])): ?>
        <div class="panel panel-clear">
            <div class="arrow-up"></div>
            <div class="clear-text" style="padding:12px;"><?= $text ?></div>
            <div class="arrow-down"></div>
        </div>
<?php else: ?>
        <div class="panel">
            <div class="panel-top"></div>
            <div class="panel-header"><?php if ($href !== ''): ?><a class="panel-link" href="<?= $e($href) ?>"><?= $e($p['title']) ?></a><?php else: ?><?= $e($p['title']) ?><?php endif; ?></div>
            <div class="panel-content">
                <?= $text ?>
            </div>
        </div>
<?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</main>

<footer id="copyright" role="contentinfo">
    <?= $e($homeSite['footer']) ?>
</footer>

<script>
// Sections spotlight setup
const spotlight = document.getElementById('spotlight-item');
const panelData = <?= json_encode(array_map(fn($p) => ['id' => $p['id'], 'image' => $p['image'] ? $p['image'] . '?v=' . (int) @filemtime(__DIR__ . '/' . $p['image']) : null, 'url' => ($safeUrl($p['url'] ?? '') ?: null)], $homePanels), JSON_UNESCAPED_SLASHES) ?>;
const PREVIEW = <?= $isPreview ? 'true' : 'false' ?>;
const sectionsObject = {};
panelData.forEach(p => {
    sectionsObject[p.id] = { isActive: false, spotlightImage: p.image, panel: document.getElementById(p.id), url: p.url };
});
const firstId = panelData[0].id;
function setSpotlightImage(src) { spotlight.style.backgroundImage = src ? `url(${src})` : 'none'; }
// Navigate - not in the control screen's preview, where a click must leave the page alone
function go(url) { if (!PREVIEW) window.location.href = url; }

// preload images
Object.values(sectionsObject).forEach(panel => {
    if (!panel.spotlightImage) return;
    const img = new Image();
    img.src = panel.spotlightImage;
});

function setActiveSection(name) {
    if (!sectionsObject[name]) return;
    Object.values(sectionsObject).forEach(sec => sec.isActive = false);
    sectionsObject[name].isActive = true;
}

function getActiveSection() {
    for (const [name, sectionObject] of Object.entries(sectionsObject)) {
        if (sectionObject.isActive) return { name, panel: sectionObject };
    }
    return null;
}

// Initialize with the first panel's image
setActiveSection(firstId);
setSpotlightImage(sectionsObject[firstId].spotlightImage);

// Expose for other scripts
window.getActiveSection = getActiveSection;
window.setActiveSection = setActiveSection;


// With script the panels are the tab stops (Enter/Space opens them), so the title links inside leave the tab order. Without script it is the other way round.
document.querySelectorAll('.panel-wrap').forEach(w => w.tabIndex = 0);
document.querySelectorAll('.panel-link').forEach(a => {
    a.tabIndex = -1;
    a.addEventListener('click', e => {
        if (PREVIEW || !(e.button === 0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey)) {
            if (PREVIEW) e.preventDefault();
            e.stopPropagation(); // new tab or window (or the control screen's preview): the panel's own click must not also navigate
            return;
        }
        e.preventDefault(); // the panel's click handler below navigates (and ignores a mouse drag)
    });
});

// Make panels clickable and keyboard accessible
Object.values(sectionsObject).forEach(section => {
    if (section.url) {
        // Touch: navigate on touchend to avoid iOS bfcache synthetic-click failures
        let tapStartX = 0, tapStartY = 0;
        section.panel.addEventListener('touchstart', e => {
            tapStartX = e.touches[0].clientX;
            tapStartY = e.touches[0].clientY;
        }, { passive: true });
        section.panel.addEventListener('touchend', e => {
            const t = e.changedTouches[0];
            if (Math.abs(t.clientX - tapStartX) < 10 && Math.abs(t.clientY - tapStartY) < 10) {
                e.preventDefault(); // suppress synthetic click so we don't navigate twice
                go(section.url);
            }
        });

        // Click handler (mouse / non-touch)
        section.panel.addEventListener('click', () => {
            if (dragDistance > 5) return; // the mouse was dragging, not clicking
            go(section.url);
        });

        // Enter/Space key handler
        section.panel.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                go(section.url);
            }
        });
    }
});
</script>

<?php foreach (['gsap.min.js', 'Observer.min.js'] as $js): ?>
<script src="/assets/vendor/gsap/<?= $js ?>?v=<?= (int) @filemtime(__DIR__ . '/assets/vendor/gsap/' . $js) ?>"></script>
<?php endforeach; ?>
<script>
/* All movement is GSAP: Observer reads swipes, drags and the wheel; tweens do the gliding. */
/* --------------------------------------------------------- BASIC SETUP --------------------------------------------------------- */
gsap.registerPlugin(Observer);

const sections = Array.from(document.querySelectorAll('.section'));
const count = sections.length;
// How far apart the panels are: 3/4 of the screen's height - a short, wide screen (a phone on its side) gets more, so the next panel does not show
const shortLandscape = () => window.matchMedia('(max-height: 500px) and (orientation: landscape)').matches;
const step = () => window.innerHeight * (shortLandscape() ? 0.92 : 0.75);
let vh = step();
const pos = { y: -(<?= (int) $focusIndex ?>) * vh }; // the control screen's preview opens at the panel being edited
let dragging = false;
let lastTime = 0;
let velocity = 0; // of the finger or mouse, in pixels per 1/60 s
let dragDistance = 0;
let gestureFromY = 0; // where the swipe, drag or wheel turn began (for snapping)
let wheelTimer = 0;
let settling = false; // a snap is under way
let wheelLastDy = 0, wheelLastT = 0;
// How far (pixels) a finger or mouse must travel before the panels follow it: 0 = at once. A few pixels make a small "bump" to swipe over.
// (Safari adds its own few pixels unless the page says it never pans: see touch-action under .js in the CSS.)
const DRAG_START = 0;
// Draw at most once per screen frame: touch events can come faster than the screen (120 Hz iPhones)
let renderQueued = 0;
function requestRender() { if (!renderQueued) renderQueued = requestAnimationFrame(() => { renderQueued = 0; renderScene(); }); }
let wheelSwallow = false; // the snap took over a trackpad's momentum: ignore the rest of it, even after the snap has landed

// The glide after a swipe or a wheel turn: it slows down exponentially. GLIDE_TIME sets how far and how long it carries.
const GLIDE_TIME = 0.208;  // seconds; larger = more slippery
const GLIDE_LENGTH = 1.5;  // seconds until it is still
const glideEase = p => (1 - Math.exp(-p * GLIDE_LENGTH / GLIDE_TIME)) / (1 - Math.exp(-GLIDE_LENGTH / GLIDE_TIME));

// Reduced motion: the panels still follow the finger and the wheel, but nothing moves on its own
let motion = false;
gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    motion = true;
    return () => { motion = false; halt(); if (typeof tilt !== 'undefined') { gsap.killTweensOf(tilt); tilt.x = tilt.y = 0; requestRender(); } };
});

function halt() { gsap.killTweensOf(pos); settling = false; }

// Snapping (presets with snap: true): after a swipe, drag or wheel turn the panels settle on a panel, in ONE movement that starts at exactly
// the speed the finger (or the trackpad's own momentum) left off. Fast: it only slows down from there. Slow, with a way still to go: a gentle
// ease into place (like an iPhone's paging), never a stop and then a sprint.
// v = the speed at release in pixels per 1/60 s (0 = still), fromY = where the gesture began.
const THROW = 0.3; // seconds: a flick carries on about speed x THROW before it is rounded to a panel
function settle(v, fromY) {
    halt();
    const speed = v * 60; // pixels per second
    const here = -pos.y / vh;
    const k0 = Math.round(-fromY / vh);
    let k = Math.round(-(pos.y + speed * THROW) / vh);
    const moved = pos.y - fromY;
    if (k === k0 && Math.abs(moved) > 0.1 * vh) k = k0 + (moved < 0 ? 1 : -1); // a slow nudge past a tenth of a panel still moves on
    k = gsap.utils.clamp(Math.floor(here) - 1, Math.ceil(here) + 1, k); // a flick carries at most one panel past the next
    const y = -k * vh, d = y - pos.y;
    if (!motion || Math.abs(d) < 0.5) { pos.y = y; renderScene(); return; } // reduced motion: straight there
    let duration, ease;
    if (d * speed > 0 && 3 * Math.abs(d / speed) <= 1.5) {
        // Fast enough to coast there: the curve 1 - (1 - t)^n starts at speed n * d / duration and only slows down
        duration = Math.max(0.3, 3 * Math.abs(d / speed));
        const n = Math.abs(speed) * duration / Math.abs(d); // 3, or more for a short hop at speed
        ease = t => 1 - Math.pow(1 - t, n);
    } else {
        // Slow, still, or drifting the other way: a curve that starts at the release speed m and arrives at rest
        // (cubic Hermite; at m = 3 it is the curve above, so the two meet without a seam)
        duration = 0.45 + 0.6 * Math.abs(d) / vh;
        const m = gsap.utils.clamp(-2, 3, speed * duration / d);
        ease = t => (t * t * t - 2 * t * t + t) * m + (3 * t * t - 2 * t * t * t);
    }
    settling = true;
    gsap.to(pos, { y, duration, ease, onUpdate: renderScene, onComplete: () => { settling = false; } });
}
function glide(v) {
    halt();
    if (!motion || Math.abs(v) <= 0.01) return;
    gsap.to(pos, { y: pos.y + v * 60 * GLIDE_TIME, duration: GLIDE_LENGTH, ease: glideEase, onUpdate: renderScene });
}

// Rotating the phone changes the step: keep the same place between the panels, drop any momentum, and re-measure once the browser has settled
function refit() {
    const place = -pos.y / vh;
    halt();
    vh = step();
    pos.y = -place * vh;
    dragging = false;
    fitPanels();
    renderScene();
    window.scrollTo(0, 0);
}
window.addEventListener("resize", refit);

/* On a phone the spotlight stands above the panels. A long panel on a short screen (Safari's bars take 100-180 px) would cover the object,
   so its type shrinks, step by step, until the panel's top clears the middle of the oval - never below FIT_MIN of the set size (then a
   little overlap is better than tiny type). Panels that fit keep their size. The control screen's sizes stay the starting point. */
const FIT_MIN = 0.78;        // smallest type, as a share of the set size
const FIT_OVERLAP = 0.5;     // how much of the oval's height a panel may cover (0.5 = up to its middle)
function fitPanels() {
    const wraps = sections.map(s => s.querySelector('.panel-wrap'));
    wraps.forEach(w => w.style.removeProperty('--fit'));
    if (!(window.innerWidth <= 500) || shortLandscape()) return; // the phone layout only (spotlight above the panels)
    const spot = document.querySelector('.spotlight').getBoundingClientRect();
    if (!spot.height) return;
    const ovalH = spot.height * 120 / 720; // the oval is the bottom 120 of the image's 720
    const limit = spot.bottom - ovalH * FIT_OVERLAP;
    sections.forEach((s, i) => {
        const w = wraps[i];
        if (w.classList.contains('is-clear')) return;
        const top = () => w.getBoundingClientRect().top - s.getBoundingClientRect().top; // where its top is when the panel is in place
        let fit = 1;
        for (let k = 0; k < 6 && top() < limit - 0.5 && fit > FIT_MIN; k++) {
            const h = w.getBoundingClientRect().height;
            const want = Math.max(1, h - (limit - top())); // the height that would clear it
            fit = Math.max(FIT_MIN, fit * Math.pow(want / h, 0.7)); // text height grows faster than the type (more lines), hence the power
            w.style.setProperty('--fit', fit.toFixed(3));
        }
    });
}
window.addEventListener("orientationchange", () => { refit(); setTimeout(refit, 250); });

// Reset when the page is restored from bfcache (iOS back navigation)
window.addEventListener('pageshow', e => {
    if (!e.persisted) return;
    halt();
    dragging = false;
    pos.y = Math.round(pos.y / vh) * vh;
    renderScene();
});

function getCurrentSectionIndex() {
    return gsap.utils.wrap(0, count, Math.round(-pos.y / vh));
}

/* --------------------------------------------------------- THE SCENE --------------------------------------------------------- */
/* pos.y is the one number that moves everything. Each frame it becomes p, a float panel index (3 = panel 3 is centered).
   Four actors are placed from it: the panels, the spotlight (oval + object), the logo and the beam. A preset says how each one
   moves (x, y, z, rotation, scale, opacity, blur ... anything GSAP can set); "flat" is the page as it always was.
   Every preset must leave a plain, readable page for reduced motion (see `motion`) - and the page works without script at all. */
const PRESETS = {
    flat: {
        // A panel: offset is its distance from the center in panels (0 = centered, -1 = one panel up), y the same in pixels
        panel(el, { y, i, viewportHeight, isMobile, tx, ty }) {
            let opacity = 1;
            // On mobile: fade panels at the viewport edges (the panel sits between about 70% and 90% of its section)
            if (isMobile) {
                const fadeZone = 100; // fade distance in pixels
                const panelTop = y + 0.7 * viewportHeight;
                const panelBottom = y + 0.9 * viewportHeight;
                if (panelTop < fadeZone) opacity = Math.max(0, panelTop / fadeZone);
                if (panelBottom > viewportHeight - fadeZone) {
                    opacity = Math.min(opacity, Math.max(0, 1 + (viewportHeight - panelBottom) / fadeZone));
                }
            }
            gsap.set(el, { x: tx, y: y + ty, opacity, force3D: true }); // translate3d: each panel is its own GPU layer from the start, no repaint on the first move
        },
        // The spotlight: dist is 0 when a panel is centered, 1 halfway between two. Plateau-fade: full near the center, then fading to 0
        spotlight(el, { dist }) {
            gsap.set(el, { opacity: dist < 0.25 ? 1 : 1 - (dist - 0.25) / 0.75 });
        },
        logo() {},  // still: the logo is part of the page's light (body::before) or the #logo-layer the control screen turns on
        beam() {}   // still: the beam is CSS from the control screen
    }
};
// snap: the panels settle on a panel after every swipe, wheel turn or drag (a flick can carry one or two panels on)
PRESETS.snap = { ...PRESETS.flat, snap: true };
const scene = {
    preset: PRESETS.snap, // the default since 2026-12-02 (owner); ?preset=flat = the old free glide
    use(name) { if (PRESETS[name]) { this.preset = PRESETS[name]; this.render(); } },
    render() {
        const p = -pos.y / vh;
        const nearest = Math.round(p);
        const ctx = {
            p, count, vh,
            dist: Math.min(Math.abs(p - nearest) * 2, 1), // 0 -> 1 (1 = halfway between two panels)
            viewportHeight: window.innerHeight,
            isMobile: window.innerWidth <= 500,
            tx: tilt.x * PARALLAX, ty: tilt.y * PARALLAX, // the tilt's drift for things that float above the stage (pixels)
            motion
        };
        const wrap = gsap.utils.wrap(-vh, count * vh - vh); // the panels go round endlessly
        sections.forEach((el, i) => {
            const y = wrap(i * vh + pos.y);
            this.preset.panel(el, { ...ctx, i, y, offset: y / vh });
        });
        this.preset.spotlight(spotlight, ctx);
        this.preset.logo(logoLayer, ctx);
        this.preset.beam(document.documentElement, ctx);

        // Switch the spotlight image at the nearest panel's center
        const sectionId = sections[getCurrentSectionIndex()].querySelector('.panel-wrap').dataset.spotlight;
        if (!sectionsObject[sectionId].isActive) {
            setSpotlightImage(sectionsObject[sectionId].spotlightImage);
            setActiveSection(sectionId);
        }
    }
};
// ?preset=flat (or another name) tries a preset; without it the page snaps
const wanted = new URLSearchParams(location.search).get('preset');
if (PRESETS[wanted]) scene.preset = PRESETS[wanted];
const logoLayer = document.getElementById('logo-layer');
const renderScene = () => scene.render();
window.msScene = scene; // to try presets from the console: msScene.use('name')

/* --------------------------------------------------------- SWIPE / MOUSE DRAG --------------------------------------------------------- */
const pinching = self => self.event.touches && self.event.touches.length > 1; // pinch-zoom, not a scroll

Observer.create({
    target: window,
    type: 'touch,pointer',
    debounce: false,
    dragMinimum: DRAG_START,
    onPress: self => {
        halt();
        gestureFromY = pos.y;
        dragging = !pinching(self);
        velocity = 0;
        dragDistance = 0;
        lastTime = performance.now();
    },
    onDrag: self => {
        if (!dragging) return;
        if (pinching(self)) { dragging = false; velocity = 0; return; }
        const dy = self.deltaY;
        const now = performance.now();
        dragDistance += Math.abs(dy);
        velocity = dy / (now - lastTime || 16) * 16.66;
        lastTime = now;
        pos.y += dy;
        requestRender();
    },
    onRelease: () => {
        if (!dragging) return;
        dragging = false;
        const flung = performance.now() - lastTime < 100; // a finger that rested before lifting does not fling
        if (scene.preset.snap) settle(flung ? velocity : 0, gestureFromY);
        else if (flung) glide(velocity);
    }
});

/* --------------------------------------------------------- WHEEL / TRACKPAD --------------------------------------------------------- */
Observer.create({
    target: window,
    type: 'wheel',
    debounce: false,
    preventDefault: true,
    onChangeY: self => {
        const dy = self.deltaY, now = performance.now(), dt = now - wheelLastT;
        // A trackpad keeps sending turns after the fingers lift (the system's own momentum): same direction, each one no bigger than the last
        const tail = dt < 100 && dy * wheelLastDy > 0 && Math.abs(dy) <= Math.abs(wheelLastDy) + 1;
        wheelLastDy = dy;
        wheelLastT = now;
        if (scene.preset.snap) {
            if (!tail) wheelSwallow = false;
            if (tail && (settling || wheelSwallow)) return; // the snap has taken that momentum over
            halt();
            if (!wheelTimer) gestureFromY = pos.y;
            clearTimeout(wheelTimer);
            pos.y -= dy;
            renderScene();
            if (tail && Math.abs(dy) < 16) {
                // the momentum is fading: hand it to the snap at its own speed (pixels per 1/60 s)
                wheelTimer = 0;
                wheelSwallow = true;
                settle(-dy * 16.67 / gsap.utils.clamp(8, 50, dt), gestureFromY);
                return;
            }
            wheelTimer = setTimeout(() => { wheelTimer = 0; settle(0, gestureFromY); }, 130); // a mouse wheel's click, or a turn that stopped dead
            return;
        }
        halt();
        pos.y -= self.deltaY;
        renderScene();
        glide(-self.deltaY);
    }
});

/* --------------------------------------------------------- KEYBOARD NAVIGATION --------------------------------------------------------- */
document.addEventListener("keydown", e => {
    if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') return;
    e.preventDefault();
    halt();

    const direction = e.key === 'ArrowUp' ? 1 : -1;
    gsap.to(pos, {
        y: (Math.round(pos.y / vh) + direction) * vh,
        duration: motion ? 0.4 : 0,
        ease: 'power2.out',
        onUpdate: renderScene,
        // Focus the current panel after navigation
        onComplete: () => sections[getCurrentSectionIndex()].querySelector('.panel-wrap').focus({ preventScroll: true })
    });
});

<?php if ($isPreview): ?>
/* Live preview inside the control screen (/control/, same site): it posts the CSS, the page shows it at once */
window.addEventListener('message', e => {
    if (e.origin !== location.origin || !e.data || e.data.type !== 'ms-css') return;
    for (const [id, css] of [['ms-spotlight', e.data.spot], ['ms-look', e.data.look]]) {
        if (typeof css === 'string') document.getElementById(id).textContent = css;
    }
    fitPanels();
    renderScene();
});
if (window.parent !== window) window.parent.postMessage({ type: 'ms-ready' }, location.origin);
<?php endif; ?>

/* --------------------------------------------------------- TILT (gyroscope parallax) --------------------------------------------------------- */
/* Like the old iOS wallpaper: turn the phone and the glass panels drift a few pixels over the stage, so they seem to float above it.
   The stage stays put (the beam, the logo, the oval and the object never move). Read from the gyroscope's turning speed, in the screen's own
   left-right and up-down (portrait or landscape), so it has no blind spots when the device is held upright. Whatever angle the device is held
   at drifts back to the middle. Optics: turn the right edge toward you and a layer in front drifts right; the top edge toward you, it drifts down.
   On with the "tilt" button (touch screens only; an iPhone asks permission then). Off with reduced motion, as iOS does with its own. */
const PARALLAX = 10;      // pixels of drift at full tilt
const TILT_RANGE = 15;    // degrees of turn for the full drift
const TILT_RECENTER = 3;  // seconds: how quickly a held angle becomes the middle again
const TILT_SMOOTH = 0.1;  // seconds of smoothing (more = softer, but lags)
const tilt = { x: 0, y: 0 };
const tiltTo = {
    x: gsap.quickTo(tilt, 'x', { duration: TILT_SMOOTH, ease: 'power1.out', onUpdate: requestRender }),
    y: gsap.quickTo(tilt, 'y', { duration: TILT_SMOOTH, ease: 'power1.out', onUpdate: requestRender })
};
const turned = { yaw: 0, pitch: 0 };
let tiltOn = false, tiltSeen = false, tiltLast = 0;
// How the screen is turned: 0 portrait, 90 turned left (top edge on the left), 270 turned right, 180 upside down.
// Safari's screen.orientation.angle does not follow that (it can say 90 in portrait), so: iOS's own window.orientation first,
// then the orientation's name, then the window's shape.
function screenAngle() {
    if (typeof window.orientation === 'number') return (window.orientation + 360) % 360;
    const type = screen.orientation && screen.orientation.type;
    if (type) return { 'portrait-primary': 0, 'portrait-secondary': 180, 'landscape-primary': 90, 'landscape-secondary': 270 }[type] ?? 0;
    return window.innerWidth > window.innerHeight ? 90 : 0;
}
// Safari on iPhone / iPad names the turning speeds differently from the standard (and from Android): there alpha is the turn about the
// device's left-right line and beta about its up-down line; in the standard those are beta and gamma. (Safari is the one that asks permission.)
const SAFARI_RATES = typeof DeviceMotionEvent !== 'undefined' && typeof DeviceMotionEvent.requestPermission === 'function';
const tiltDebug = new URLSearchParams(location.search).has('tiltdebug') ? document.body.appendChild(Object.assign(document.createElement('pre'), {
    style: 'position:fixed;left:8px;bottom:28px;z-index:200;margin:0;padding:6px 8px;font:11px/1.35 ui-monospace,monospace;color:#9f9;background:rgba(0,0,0,.7);border-radius:6px;pointer-events:none'
})) : null;
function onTurn(e) {
    const r = e.rotationRate;
    if (!r) return;
    const aboutX = SAFARI_RATES ? r.alpha : r.beta;  // degrees/s about the device's left-right line (+ = top edge toward you)
    const aboutY = SAFARI_RATES ? r.beta : r.gamma;  // degrees/s about its up-down line (+ = right edge toward you)
    if (aboutX == null || aboutY == null) return;
    tiltSeen = true;
    const now = performance.now();
    const dt = tiltLast ? Math.min(0.1, (now - tiltLast) / 1000) : 0;
    tiltLast = now;
    if (!motion || !dt) return;
    const a = screenAngle() * Math.PI / 180, sin = Math.sin(a), cos = Math.cos(a);
    const yawRate = aboutX * sin + aboutY * cos;   // degrees/s about the screen's up-down line (+ = right edge toward you)
    const pitchRate = aboutX * cos - aboutY * sin; // degrees/s about its left-right line (+ = top edge toward you)
    const keep = Math.exp(-dt / TILT_RECENTER);
    turned.yaw = (turned.yaw + yawRate * dt) * keep;
    turned.pitch = (turned.pitch + pitchRate * dt) * keep;
    tiltTo.x(gsap.utils.clamp(-1, 1, turned.yaw / TILT_RANGE));
    tiltTo.y(gsap.utils.clamp(-1, 1, turned.pitch / TILT_RANGE));
    if (tiltDebug) {
        const f = v => (v == null ? '-' : (v >= 0 ? ' ' : '') + v.toFixed(1)).padStart(7);
        tiltDebug.textContent = `raw  alpha${f(r.alpha)}  beta${f(r.beta)}  gamma${f(r.gamma)}\n` +
            `used about-x${f(aboutX)}  about-y${f(aboutY)}  (${SAFARI_RATES ? 'Safari' : 'standard'} names)\n` +
            `screen ${screenAngle()}deg  turned: side${f(turned.yaw)}  front-back${f(turned.pitch)}`;
    }
}
const tiltBtn = document.getElementById('tilt-btn');
function setTilt(on) {
    tiltOn = on;
    tiltBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    try { localStorage.setItem('ms-tilt', on ? '1' : '0'); } catch (err) {}
    if (on) { tiltLast = 0; window.addEventListener('devicemotion', onTurn); return; }
    window.removeEventListener('devicemotion', onTurn);
    turned.yaw = turned.pitch = 0;
    tiltTo.x(0); tiltTo.y(0);
}
if (tiltBtn && motion && !PREVIEW && 'DeviceMotionEvent' in window && window.matchMedia('(any-pointer: coarse)').matches) {
    tiltBtn.hidden = false;
    tiltBtn.addEventListener('click', e => {
        e.preventDefault();
        if (tiltOn) { setTilt(false); return; }
        setTilt(true); // answers the tap at once; undone if the visitor says no
        if (typeof DeviceMotionEvent.requestPermission === 'function') { // iPhone / iPad: Safari asks, once
            DeviceMotionEvent.requestPermission().then(r => { if (r !== 'granted') setTilt(false); }).catch(() => setTilt(false));
        }
    });
    // On last time: try again; if no readings come (an iPhone wants a tap to ask again), show it as off
    let was = null;
    try { was = localStorage.getItem('ms-tilt'); } catch (err) {}
    if (was === '1') { setTilt(true); setTimeout(() => { if (!tiltSeen) setTilt(false); }, 1500); }
}

/* Initial paint */
fitPanels();
if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { fitPanels(); renderScene(); }); // the web fonts change the text's height
renderScene();

</script>

</body>
</html>
