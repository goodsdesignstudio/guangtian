<?php
// poster（選填）：直式首幀圖，例如 'poster' => 'images/kol-video/kol-discovery-poster.webp'
$videos = [
    [
        'id' => 'vme12nt0',
        'src' => 'images/kol-video/kol-discovery.mp4',
        'title' => '發現廣天宮：走進台中財神開基祖廟，認識財神借庫的由來與心意',
        'description' => '跟著影片走進台中廣天宮，看看廟裡的香火與儀式，認識信眾為什麼會向財神爺借庫。財神借庫是帶著祈願來到廟裡，象徵性地向財神爺借取財庫。無論你是第一次聽到財神借庫，還是想把每個步驟弄清楚，都可以從這支影片開始，再接著看煉丹、開庫與借庫篇。活動資訊與報名方式可由下方按鈕查看。',
    ],
    ['id' => 'fuwuiu5d', 'src' => 'images/kol-video/kol-alchemy.mp4', 'title' => '煉丹', 'description' => '從煉丹篇走進廣天宮的故事。'],
    ['id' => '4dyqu0s0', 'src' => 'images/kol-video/kol-opening.mp4', 'title' => '開庫', 'description' => '一起看看財神開庫。'],
    ['id' => 'ap13fclv', 'src' => 'images/kol-video/kol-borrowing.mp4', 'title' => '借庫', 'description' => '了解如何向財神爺借庫。'],
];
?>
<!doctype html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>財神借庫影片｜台中廣天宮</title>
    <link rel="icon" href="images/fav.png">
    <link rel="stylesheet" href="stylesheets/fly.css?t=1707">
    <link rel="stylesheet" href="stylesheets/style.css?t=1507">
    <style>
/* 基礎樣式與雙欄版面 */
:root {
    color-scheme: dark;
    --ink: #0d0b0b;
    --surface: #292526;
    --text: #fff8f2;
    --muted: #cac0ba;
    --line: #594341;
    --gold: #ffd079;
    font-family: "Noto Sans TC", "Microsoft JhengHei", sans-serif;
    background: var(--ink);
    color: var(--text);
}

*, *::before, *::after { box-sizing: border-box; }
[hidden] { display: none !important; }
::selection { background: var(--gold); color: var(--ink); }

html, body {
    margin: 0;
    height: 100%;
    overflow: hidden;
    overscroll-behavior: none;
}

button, input { font: inherit; }

button:focus-visible, a:focus-visible, input:focus-visible, .kol-copy-area:focus-visible {
    outline: 2px solid var(--gold);
    outline-offset: 3px;
}

.kol-layout {
    display: grid;
    grid-template-rows: minmax(0, 1fr);
    height: 100vh;
    height: 100dvh;
    background: var(--ink);
    color: var(--text);
    font-family: inherit;
}

/* 共用選單保留網站的固定位置，直接覆蓋在播放器上方。 */
.kol-topmenu {
    position: absolute;
    inset: 0 0 auto;
    background: transparent;
}

.kol-topmenu .logo-fixed { translate: env(safe-area-inset-left) env(safe-area-inset-top); }
.kol-topmenu .topmenuWrap { translate: calc(-1 * env(safe-area-inset-right)) env(safe-area-inset-top); }

.kol-topmenu :is(#preload, .topmenu-bg, .cart-container .member, .menu-item:has(a[href="member_login.php"])) {
    display: none;
}

.kol-topmenu[data-open] :is(.topmenuopenWrap, .mobile-topmenuopenWrap) { display: block; }

.kol-topmenu .mobile-topmenuopenWrap {
    height: 100dvh;
    padding-top: max(15px, env(safe-area-inset-top));
    padding-inline: max(20px, env(safe-area-inset-left)) max(20px, env(safe-area-inset-right));
    overflow-y: auto;
    overscroll-behavior: contain;
}

.kol-topmenu .mobile-topmenuopenWrap .close {
    top: max(20px, env(safe-area-inset-top));
    right: max(20px, env(safe-area-inset-right));
}

.kol-topmenu [role="button"]:focus-visible {
    outline: 2px solid var(--gold);
    outline-offset: 3px;
}

.kol-page {
    min-height: 0;
    overflow: hidden;
}

.kol-stage {
    position: relative;
    display: grid;
    width: 100%;
    height: 100%;
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
    grid-template-rows: minmax(0, 1fr);
    touch-action: pinch-zoom;
}

.kol-screen {
    --kol-player-inset: max(1.125rem, env(safe-area-inset-right));
    position: relative;
    grid-area: 1 / 1;
    min-height: 0;
    overflow: hidden;
    isolation: isolate;
    container-type: size;
    background: #080606;
}

.kol-slide, .kol-film, .kol-poster {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}

.kol-film, .kol-poster { object-fit: contain; }
.kol-film { background: #080606; }

.kol-poster {
    pointer-events: none;
    transition: opacity .2s ease;
}

.kol-slide[data-started] .kol-poster { opacity: 0; }

@media (prefers-reduced-motion: reduce) {
    .kol-poster { transition: none; }
}

/* 桌面文字區與報名按鈕 */
.kol-sidebar {
    grid-area: 1 / 2;
    display: grid;
    grid-template-rows: minmax(0, 1fr) auto;
    min-height: 0;
    background: #202020;
    gap: 1rem;
}

.kol-copy-area {
    display: flex;
    flex-direction: column;
    justify-content: safe center;
    min-height: 0;
    margin-inline: clamp(1rem, 3vw, 3rem) max(clamp(1rem, 3vw, 3rem), env(safe-area-inset-right));
    margin-block-start: max(.75rem, env(safe-area-inset-top));
    overflow: auto;
    overscroll-behavior: contain;
    touch-action: pan-y pinch-zoom;
    scrollbar-width: thin;
    scrollbar-color: var(--line) transparent;
}

.kol-copy {
    flex: 0 0 auto;
    max-width: 28rem;
    overflow-wrap: anywhere;
}

.kol-copy h1, .kol-copy p {
    margin: 0;
    font-family: inherit;
    letter-spacing: .1em;
}

.kol-copy h1 {
    font-size: clamp(1.3rem, 1.9vw, 1.9rem);
    font-weight: 800;
    line-height: 1.3;
}

.kol-copy p {
    margin-top: 1rem;
    color: var(--muted);
    font-size: .95rem;
    line-height: 1.55;
}

.kol-signup {
    --kol-signup-height: 57px;
    --kol-signup-tracking: .1em;
    display: grid;
    place-items: center;
    min-height: var(--kol-signup-height);
    padding-inline: max(16px, env(safe-area-inset-left)) max(16px, env(safe-area-inset-right));
    padding-bottom: env(safe-area-inset-bottom);
    background: #fc462d;
    color: #fff;
    font-size: clamp(16px, calc(12px + .416667vw), 20px);
    font-weight: 700;
    letter-spacing: var(--kol-signup-tracking);
    line-height: 1.35;
    text-align: center;
    white-space: nowrap;
    text-decoration: none;
    transition: background-color .3s ease;
}

.kol-signup-label {
    padding-inline-start: var(--kol-signup-tracking);
}

.kol-signup:is(:hover, :focus-visible) { background-color: #ffbc00; }

.kol-signup:focus-visible {
    outline-color: #fff;
    outline-offset: -4px;
}

/* 切片與播放控制 */
.kol-navigation {
    position: absolute;
    z-index: 2;
    inset-inline-start: max(1.125rem, env(safe-area-inset-left));
    inset-block-start: 50%;
    translate: 0 -50%;
    display: grid;
    grid-template-rows: repeat(2, 2.75rem);
    gap: .65rem;
}

.kol-navigation [data-step="1"] { grid-row: 2; }

.kol-icon-button {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 2.75rem;
    height: 2.75rem;
    padding: 0;
    border: 0;
    border-radius: 50%;
    color: var(--text);
    background: var(--surface);
    cursor: pointer;
}

.kol-icon-button:disabled { cursor: default; opacity: .5; }
.kol-icon-button:not(:disabled):hover { background: #423a39; }

.kol-icon-button svg, .kol-unmute svg {
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.kol-icon-button svg { width: 1.25rem; height: 1.25rem; }

#kol-play, .kol-unmute {
    position: absolute;
    z-index: 1;
    inset: 50% auto auto 50%;
    translate: -50% -50%;
}

#kol-play {
    width: 4.5rem;
    height: 4.5rem;
    color: #fff;
    background: rgb(14 10 10 / 36%);
    pointer-events: auto;
}

#kol-play svg { width: 2.75rem; height: 2.75rem; }
#kol-play .kol-play-icon { fill: currentColor; stroke: none; }
#kol-play .kol-pause-icon { stroke-width: 2.6; }

#kol-play[data-playing="true"],
#kol-play:disabled {
    opacity: 0;
    pointer-events: none;
}

#kol-play[data-playing="true"] .kol-play-icon,
#kol-play[data-playing="false"] .kol-pause-icon,
.kol-sound[data-muted="true"] .kol-sound-on,
.kol-sound[data-muted="false"] .kol-sound-off { display: none; }

.kol-timeline {
    position: absolute;
    inset-inline-start: 50%;
    inset-block-end: max(0px, env(safe-area-inset-bottom));
    translate: -50% 0;
    width: 100%;
    width: min(calc(100% - 7rem), calc(100cqh * var(--kol-video-ratio, .5625)));
    display: flex;
    align-items: center;
    gap: .65rem;
    padding: 1rem clamp(.55rem, 2.2cqw, .95rem) .5rem;
    background: linear-gradient(transparent, rgb(0 0 0 / 70%));
    pointer-events: none;
}

.kol-progress {
    --played: 0%;
    appearance: none;
    flex: 1;
    min-width: 0;
    height: 2rem;
    margin: 0;
    background: transparent;
    cursor: pointer;
    touch-action: none;
    pointer-events: auto;
}

.kol-progress::-webkit-slider-runnable-track {
    height: 3px;
    border-radius: 2px;
    background: linear-gradient(to right, #fff var(--played), #ffffff59 var(--played));
}

.kol-progress::-webkit-slider-thumb {
    appearance: none;
    width: .6rem;
    height: .6rem;
    margin-top: -3.3px;
    border-radius: 50%;
    background: #fff;
}

.kol-progress::-moz-range-track {
    height: 3px;
    border-radius: 2px;
    background: #ffffff59;
}

.kol-progress::-moz-range-progress { height: 3px; background: #fff; }
.kol-progress::-moz-range-thumb { width: .6rem; height: .6rem; border: 0; background: #fff; }
.kol-progress:disabled { cursor: default; opacity: .5; }

.kol-time {
    color: #fff;
    font-size: .75rem;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.kol-sound { pointer-events: auto; }
.kol-sound, .kol-sound:not(:disabled):hover { background: transparent; }
.kol-sound svg { filter: drop-shadow(0 1px 2px rgb(0 0 0 / 75%)); }

.kol-unmute {
    display: flex;
    align-items: center;
    gap: .45rem;
    max-width: calc(100% - 1.5rem);
    min-height: 2.75rem;
    padding: .5rem 1rem;
    border: 0;
    border-radius: 999px;
    color: #fff;
    font-size: .875rem;
    white-space: nowrap;
    background: rgb(14 10 10 / 68%);
    cursor: pointer;
}

.kol-unmute:hover { background: rgb(14 10 10 / 85%); }

.kol-unmute svg { width: 1.1rem; height: 1.1rem; }

/* 載入、錯誤與重試提示 */
.kol-status {
    position: absolute;
    z-index: 2;
    left: 50%;
    top: 50%;
    translate: -50% -50%;
    width: max-content;
    max-width: calc(100% - 1rem);
    padding: .7rem .9rem;
    border-radius: .5rem;
    text-align: center;
    background: var(--surface);
}

.kol-status:not(:has(button:not([hidden]))) { top: calc(50% + 4rem); }
.kol-status p { margin: 0; }

.kol-status-actions {
    display: flex;
    justify-content: center;
    gap: .5rem;
}

.kol-status-actions:not(:has(button:not([hidden]))) { display: none; }

.kol-status-action {
    min-height: 2.75rem;
    margin-top: .5rem;
    padding: .25rem .75rem;
    border: 1px solid var(--line);
    border-radius: .5rem;
    color: var(--gold);
    background: var(--ink);
    cursor: pointer;
}

/* 收藏、分享與操作提示 */
.kol-video-actions {
    --kol-action-size: 52px;
    --kol-action-icon-size: 40px;
    position: absolute;
    z-index: 1;
    inset: auto var(--kol-player-inset) 4.35rem auto;
    display: grid;
    gap: .65rem;
}

.kol-video-actions .kol-icon-button {
    width: var(--kol-action-size);
    height: var(--kol-action-size);
    color: #fff;
    background: transparent;
}

.kol-video-actions .kol-icon-button:not(:disabled):hover { background: transparent; }

.kol-video-actions .kol-icon-button svg {
    width: var(--kol-action-icon-size);
    height: var(--kol-action-icon-size);
    fill: currentColor;
    stroke: none;
    filter: drop-shadow(0 1px 2px rgb(0 0 0 / 55%));
}
.kol-favorite[aria-pressed="true"] { color: var(--gold); }

.kol-dialog {
    --kol-share-tint: #efe2d5;
    --kol-share-accent: #79451e;
    --kol-share-offset: translateX(.5rem);
    position: fixed;
    inset: auto clamp(.75rem, var(--kol-share-right, .75rem), max(.75rem, calc(100% - 19rem - .75rem))) var(--kol-share-bottom, .75rem) auto;
    width: min(calc(100% - 1.5rem), 19rem);
    max-width: none;
    max-height: calc(100dvh - var(--kol-share-bottom, .75rem) - .75rem);
    margin: 0;
    padding: .9rem 1rem 1rem;
    border: 0;
    border-radius: .9rem;
    color-scheme: light;
    color: #33261e;
    background: #fff7ee;
    box-shadow: 0 .6rem 1.65rem rgb(0 0 0 / 45%);
    overscroll-behavior: contain;
    opacity: 0;
    transform: var(--kol-share-offset);
    transition: transform 240ms cubic-bezier(.22,.61,.36,1), opacity 200ms ease;
}

.kol-dialog[data-visible] { opacity: 1; transform: none; }
.kol-dialog:not([data-visible]) { pointer-events: none; }
.kol-dialog::backdrop { background: transparent; opacity: 0; transition: opacity 240ms ease; }
.kol-dialog[data-visible]::backdrop { opacity: 1; }
.kol-dialog :is(button, a, input):focus-visible { outline-color: var(--kol-share-accent); }

.kol-share-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    margin-bottom: .65rem;
}

.kol-share-heading h2 { margin: 0; font-size: 1rem; }
.kol-share-close { width: 2rem; height: 2rem; color: inherit; background: var(--kol-share-tint); }
.kol-share-close:not(:disabled):hover { background: #e8d7c8; }

.kol-share-options {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    gap: .35rem;
}

.kol-share-option {
    display: grid;
    justify-items: center;
    align-content: start;
    gap: .42rem;
    min-width: 0;
    padding: .35rem .1rem .45rem;
    border: 0;
    border-radius: .5rem;
    color: inherit;
    background: transparent;
    font-size: .75rem;
    line-height: 1.2;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
}

.kol-share-option:hover { background: var(--kol-share-tint); }
.kol-share-mark {
    display: grid;
    place-items: center;
    width: 2.55rem;
    height: 2.55rem;
    border-radius: 50%;
    color: inherit;
    background: var(--kol-share-tint);
}

.kol-share-copy .kol-share-mark { color: var(--ink); background: var(--gold); }
.kol-share-mark svg { width: 1.25rem; height: 1.25rem; }
.kol-share-mark img { display: block; width: 100%; height: 100%; object-fit: contain; }

.kol-share-feedback { margin: .6rem 0 0; color: var(--kol-share-accent); font-size: .8rem; }
.kol-share-feedback:empty { display: none; }

.kol-share-toast {
    position: fixed;
    z-index: 10;
    inset: max(calc(env(safe-area-inset-top) + .6rem), calc(var(--kol-topmenu-bottom, 0px) + 1.5rem)) auto auto 50%;
    translate: -50% 0;
    width: max-content;
    max-width: calc(100% - 2rem);
    margin: 0;
    padding: .6rem 1rem;
    border: 0;
    border-radius: .65rem;
    color: #33261e;
    background: #fff7ee;
    box-shadow: 0 .35rem 1rem rgb(0 0 0 / 28%);
    font-size: .9rem;
    font-weight: 600;
    pointer-events: none;
}

.kol-dialog-link {
    width: 100%;
    margin-top: .45rem;
    padding: .5rem;
    border: 1px solid #cbb6a1;
    border-radius: .35rem;
    color: inherit;
    background: #fffdf9;
    font-size: .85rem;
}

@media (prefers-reduced-motion: reduce) {
    .kol-dialog, .kol-dialog::backdrop { transition: none; }
}

@media (max-height: 380px) and (orientation: landscape) {
    .kol-copy h1 { font-size: 1.25rem; }
    .kol-copy p { font-size: .82rem; }
}

/* 手機版面與影片文字遮罩 */
.kol-mobile-copy { display: none; }

@media (max-width: 767px) and (orientation: portrait), (pointer: coarse) and (orientation: landscape) and (max-height: 540px) and (max-width: 950px) {
    .kol-stage {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: minmax(0, 1fr) auto;
        padding-top: env(safe-area-inset-top);
    }

    .kol-screen { --kol-player-inset: max(.75rem, env(safe-area-inset-right)); }
    .kol-navigation, .kol-copy-area { display: none; }

    .kol-video-actions {
        --kol-action-size: 40px;
        --kol-action-icon-size: 32px;
    }

    .kol-dialog {
        --kol-share-offset: translateY(100%);
        inset: auto 0 0;
        width: 100%;
        max-height: calc(100dvh - 1rem);
        padding: .95rem max(1rem, env(safe-area-inset-right)) max(1.15rem, env(safe-area-inset-bottom)) max(1rem, env(safe-area-inset-left));
        border-radius: 1rem 1rem 0 0;
    }

    .kol-dialog::backdrop { background: rgb(0 0 0 / 54%); }
    .kol-share-options { gap: .65rem; }
    .kol-share-option { padding-block: .45rem; font-size: .82rem; }
    .kol-share-mark { width: 3rem; height: 3rem; }

    .kol-timeline {
        inset-block-end: 0;
        width: 100%;
        padding-inline: max(.75rem, env(safe-area-inset-left)) var(--kol-player-inset);
        padding-block: 0 .15rem;
        background: rgb(0 0 0 / 68%);
    }

    .kol-slide::after {
        content: "";
        position: absolute;
        z-index: 0;
        inset: auto 0 0;
        height: max(min(52%, 15rem), min(100%, var(--kol-caption-shade, 0px)));
        background: linear-gradient(to bottom, transparent, rgb(0 0 0 / 65%) 48%, rgb(0 0 0 / 92%));
        transition: height 300ms cubic-bezier(.22,.61,.36,1);
        pointer-events: none;
    }

    /* 展開時讓漸層蓋過中央播放鍵，側邊與底部控制項仍在遮罩上方。 */
    .kol-slide:has(.kol-mobile-copy[data-expanded])::after { z-index: 2; }
    .kol-slide:has(.kol-mobile-copy[data-expanded]) :is(.kol-video-actions, .kol-timeline) { z-index: 3; }

    @media (prefers-reduced-motion: reduce) {
        .kol-slide::after { transition: none; }
    }

    .kol-mobile-copy, .kol-timeline { z-index: 1; }

    .kol-mobile-copy {
        position: absolute;
        inset: auto max(4.75rem, calc(var(--kol-player-inset) + 3.5rem)) 3.5rem max(.9rem, env(safe-area-inset-left));
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        max-height: calc(100cqh - 4.75rem);
        overflow: hidden;
        color: #fff;
        text-shadow: 0 1px 4px #000;
    }

    .kol-mobile-copy h1, .kol-mobile-copy p {
        margin: 0;
        font-family: inherit;
        letter-spacing: .07em;
        overflow-wrap: anywhere;
    }
    .kol-mobile-copy h1 { margin-bottom: .4rem; font-size: 1.2rem; line-height: 1.25; }
    .kol-mobile-copy p {
        color: #dedede;
        font-size: .875rem;
        line-height: 1.45;
        white-space: pre-wrap;
    }

    .kol-mobile-text { width: 100%; min-height: 0; }

    .kol-mobile-copy:not([data-expanded]) h1 {
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .kol-mobile-copy:not([data-expanded]) p {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
    }

    .kol-mobile-copy[data-expanded] { z-index: 4; }

    .kol-mobile-copy[data-expanded] .kol-mobile-text {
        overflow: auto;
        overscroll-behavior: contain;
        scrollbar-width: none;
    }

    .kol-mobile-copy[data-expanded] .kol-mobile-text::-webkit-scrollbar { display: none; }

    .kol-mobile-copy[data-scrollable] .kol-mobile-text {
        touch-action: pan-y pinch-zoom;
    }

    .kol-more {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        padding: 0;
        border: 0;
        background: transparent;
        pointer-events: none;
    }

    .kol-mobile-copy:has(.kol-more:not([hidden])) { cursor: pointer; }
    .kol-more:focus-visible { outline-offset: -2px; }

    .kol-sidebar {
        grid-area: 2 / 1;
        grid-template-rows: auto;
    }

    .kol-signup {
        --kol-signup-height: calc(56px + env(safe-area-inset-bottom));
        font-size: 16px;
    }
}

    </style>
</head>
<body class="kol-layout">
    <header class="kol-topmenu" aria-label="網站主選單">
        <?php include __DIR__ . '/topmenu.php'; ?>
    </header>
    <main class="kol-page">
        <section class="kol-stage" aria-label="財神借庫影片">
            <div class="kol-screen">
                <template id="kol-slide-template">
                    <div class="kol-slide">
                        <video class="kol-film" playsinline></video>
                        <img class="kol-poster" alt="" hidden>
                        <div class="kol-mobile-copy">
                            <div class="kol-mobile-text">
                                <h1></h1>
                                <p></p>
                            </div>
                            <button type="button" class="kol-more" aria-label="展開影片介紹" aria-expanded="false" hidden></button>
                        </div>
                        <div class="kol-video-actions" role="group" aria-label="影片操作" hidden>
                            <button type="button" class="kol-icon-button kol-favorite" aria-label="收藏" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z"/></svg>
                            </button>
                            <button type="button" class="kol-icon-button kol-share" aria-label="分享" aria-haspopup="dialog" aria-controls="kol-share-dialog">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 5v4C7 9 4 13 4 19c2.8-4 6.2-5 10-5v4l6-6.5z"/></svg>
                            </button>
                        </div>
                        <div class="kol-timeline" aria-label="影片進度與音量" hidden>
                            <input class="kol-progress" type="range" min="0" max="1000" value="0" aria-label="播放進度" disabled>
                            <span class="kol-time" aria-hidden="true">0:00 / 0:00</span>
                            <button type="button" class="kol-icon-button kol-sound" aria-label="靜音" data-muted="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M4 9h4l5-4v14l-5-4H4z"/>
                                    <path class="kol-sound-on" d="M17 9a4 4 0 0 1 0 6m2.5-8.5a7.5 7.5 0 0 1 0 11"/>
                                    <path class="kol-sound-off" d="m17 9 5 6m0-6-5 6"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>

                <div class="kol-status" hidden>
                    <p role="status"></p>
                    <div class="kol-status-actions">
                        <button type="button" class="kol-status-action kol-retry" hidden>重試播放</button>
                        <button type="button" class="kol-status-action kol-skip" hidden>跳下一支</button>
                    </div>
                </div>

                <button type="button" class="kol-unmute" hidden>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z"/><path d="m17 9 5 6m0-6-5 6"/></svg>
                    <span>點一下開啟聲音</span>
                </button>

                <button type="button" class="kol-icon-button" id="kol-play" aria-label="播放影片" data-playing="false" hidden>
                    <svg class="kol-play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.7a1 1 0 0 1 1.5-.87l12 7a1.35 1.35 0 0 1 0 2.34l-12 7A1 1 0 0 1 7 19.3Z"/></svg>
                    <svg class="kol-pause-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6v12m6-12v12"/></svg>
                </button>
            </div>

            <div class="kol-sidebar">
                <div class="kol-copy-area" role="region" aria-label="影片介紹" tabindex="0">
                    <header class="kol-copy" aria-live="polite" aria-atomic="true">
                        <h1></h1>
                        <p></p>
                    </header>
                </div>

                <a class="kol-signup" href="wealth.php">
                    <span class="kol-signup-label">立即報名財神借庫</span>
                </a>
            </div>

            <div class="kol-navigation" aria-label="切換影片" hidden>
                <button type="button" class="kol-icon-button" data-step="-1" aria-label="上一支影片">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 15 7-7 7 7"/></svg>
                </button>
                <button type="button" class="kol-icon-button" data-step="1" aria-label="下一支影片">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 9 7 7 7-7"/></svg>
                </button>
            </div>
        </section>
    </main>
    <dialog class="kol-dialog" id="kol-share-dialog" aria-labelledby="kol-dialog-title">
        <header class="kol-share-heading">
            <h2 id="kol-dialog-title">分享於</h2>
            <form method="dialog">
                <button class="kol-icon-button kol-share-close" type="submit" aria-label="關閉分享">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>
                </button>
            </form>
        </header>
        <div class="kol-share-options">
            <button class="kol-share-option kol-share-copy" type="button" autofocus>
                <span class="kol-share-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m10 13 4-4m-5 7-1 1a3.5 3.5 0 0 1-5-5l4-4a3.5 3.5 0 0 1 5 0m3 0 1-1a3.5 3.5 0 0 1 5 5l-4 4a3.5 3.5 0 0 1-5 0"/></svg>
                </span>
                複製連結
            </button>
            <a class="kol-share-option kol-share-line" target="_blank" rel="noopener noreferrer">
                <span class="kol-share-mark"><img src="images/news-line.svg" alt=""></span>
                LINE
            </a>
            <a class="kol-share-option kol-share-facebook" target="_blank" rel="noopener noreferrer">
                <span class="kol-share-mark"><img src="images/news-fb.svg" alt=""></span>
                Facebook
            </a>
            <button class="kol-share-option kol-share-more" type="button" hidden>
                <span class="kol-share-mark">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.65"/><circle cx="12" cy="12" r="1.65"/><circle cx="19" cy="12" r="1.65"/></svg>
                </span>
                更多
            </button>
        </div>
        <p class="kol-share-feedback" role="status"></p>
        <input class="kol-dialog-link" type="url" aria-label="影片分享連結" readonly hidden>
    </dialog>
    <p class="kol-share-toast" popover="manual" role="status" hidden></p>
    <script type="application/json" id="kol-playlist"><?= json_encode($videos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <script>
(() => {
    // PHP 提供影片清單，前端讀取資料後依影片 ID 選片。
    const playlist = JSON.parse(document.querySelector('#kol-playlist').textContent);
    const topmenu = document.querySelector('.kol-topmenu');
    const stage = document.querySelector('.kol-stage');
    const screen = stage.querySelector('.kol-screen');
    const status = stage.querySelector('.kol-status');
    const statusText = status.querySelector('[role="status"]');
    const retryButton = status.querySelector('.kol-retry');
    const skipButton = status.querySelector('.kol-skip');
    const unmuteButton = screen.querySelector('.kol-unmute');
    const title = stage.querySelector('.kol-copy h1');
    const description = stage.querySelector('.kol-copy p');
    const copyArea = stage.querySelector('.kol-copy-area');
    const navigation = stage.querySelector('.kol-navigation');
    const previousButton = navigation.querySelector('[data-step="-1"]');
    const playButton = screen.querySelector('#kol-play');
    const dialog = document.querySelector('.kol-dialog');
    const dialogLink = dialog.querySelector('.kol-dialog-link');
    const shareCopy = dialog.querySelector('.kol-share-copy');
    const shareLine = dialog.querySelector('.kol-share-line');
    const shareFacebook = dialog.querySelector('.kol-share-facebook');
    const shareMore = dialog.querySelector('.kol-share-more');
    const shareFeedback = dialog.querySelector('.kol-share-feedback');
    const shareToast = document.querySelector('.kol-share-toast');
    const slideTemplate = screen.querySelector('#kol-slide-template');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const failedClips = new Set();
    const positions = new Map();
    const slides = new Map();
    const bufferingMessage = '影片載入中…';
    const mutedStorageKey = 'kol-video-muted';
    const copyObserver = new ResizeObserver(() => updateMoreButton());
    const retryDelays = [500, 1000, 2000];
    const loadingDelay = 200;
    const stallRecoverDelay = 8000;
    const stallPromptDelay = 15000;

    // 沒有 v 參數或找不到對應 ID 時，從第一支影片開始。
    const requestedId = new URLSearchParams(window.location.search).get('v');
    let index = Math.max(0, playlist.findIndex(clip => clip.id === requestedId));
    let playlistRound = 0;
    let activeSlide;
    let playbackFeedback;
    let suppressTouchClick = false;
    let dialogPlayback;
    let shareData;
    let shareTrigger;
    let shareToastTimer;
    let shareToastAnimation;
    let muted = readMutedPreference();
    let autoMuted = false;
    let transitioning = false;
    let unavailable = false;
    let statusKind = '';
    let statusRetry = null;
    let touch;
    let touchDrag;
    let wheel = { time: -Infinity, direction: 0, magnitude: 0, distance: 0, consumed: false };

    // 分享與網址列共用這個方法，只替換 v 參數並保留網址的其他部分。
    function clipUrl(clipIndex) {
        const url = new URL(window.location.href);
        url.searchParams.set('v', playlist[clipIndex].id);
        return url;
    }

    // 切片時更新網址，不重新載入頁面，也不新增瀏覽歷史紀錄。
    function syncAddress() {
        const url = clipUrl(index);
        if (url.href !== window.location.href) history.replaceState(history.state, '', url);
    }

    // ---- 分享與操作提示 ----

    function positionShareDialog() {
        const anchor = shareTrigger.getBoundingClientRect();
        dialog.style.setProperty('--kol-share-right', (innerWidth - anchor.left + 12) + 'px');
        dialog.style.setProperty('--kol-share-bottom', Math.max(12, innerHeight - anchor.bottom) + 'px');
    }

    function openShareDialog(slideIndex, trigger) {
        if (dialog.open || transitioning || slideIndex !== index) return;
        const url = clipUrl(slideIndex).href;
        const { title } = playlist[slideIndex];
        shareData = { title, url };
        shareTrigger = trigger;

        const lineUrl = new URL('https://social-plugins.line.me/lineit/share');
        lineUrl.searchParams.set('url', url);
        lineUrl.searchParams.set('text', title);
        shareLine.href = lineUrl.href;
        const facebookUrl = new URL('https://www.facebook.com/sharer/sharer.php');
        facebookUrl.searchParams.set('u', url);
        shareFacebook.href = facebookUrl.href;
        shareMore.hidden = typeof navigator.share !== 'function' ||
            (typeof navigator.canShare === 'function' && !navigator.canShare(shareData));
        dialogLink.value = url;
        dialogLink.hidden = true;
        shareFeedback.textContent = '';
        positionShareDialog();
        dialog.showModal();
        // 先套用位移，再開始進場，讓剛開啟就關閉時也能順勢反向。
        dialog.getBoundingClientRect();
        dialog.setAttribute('data-visible', '');
        if (!activeSlide.video.paused && !activeSlide.video.ended) {
            dialogPlayback = activeSlide;
            activeSlide.video.pause();
        }
    }

    function hideShareToast() {
        shareToast.hidePopover?.();
        shareToast.hidden = true;
        shareToast.textContent = '';
        shareToastAnimation?.cancel();
        shareToastAnimation = undefined;
    }

    function showShareToast() {
        clearTimeout(shareToastTimer);
        shareToastAnimation?.cancel();
        shareToastAnimation = undefined;
        shareToast.hidden = false;
        shareToast.showPopover?.();
        shareToast.textContent = '已複製連結';
        if (reducedMotion.matches || typeof shareToast.animate !== 'function') {
            shareToastTimer = setTimeout(hideShareToast, 1800);
            return;
        }

        const visible = { opacity: 1, transform: 'translateY(0)' };
        const animation = shareToast.animate([
            { opacity: 0, transform: 'translateY(-.55rem)', easing: 'ease-out' },
            { ...visible, offset: .1 },
            { ...visible, offset: .87, easing: 'ease-in' },
            { ...visible, opacity: 0 },
        ], { duration: 2050, fill: 'both' });
        shareToastAnimation = animation;
        animation.onfinish = () => {
            if (shareToastAnimation === animation) hideShareToast();
        };
    }

    async function closeShareDialog() {
        if (!dialog.hasAttribute('data-visible')) return;
        dialog.removeAttribute('data-visible');
        const transitions = dialog.getAnimations();
        await Promise.allSettled(transitions.map(animation => animation.finished));
        dialog.close();
    }

    dialog.addEventListener('submit', (event) => {
        event.preventDefault();
        closeShareDialog();
    });

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeShareDialog();
    });

    for (const shareLink of [shareLine, shareFacebook]) {
        shareLink.addEventListener('click', closeShareDialog);
    }

    shareCopy.addEventListener('click', async () => {
        const data = shareData;
        try {
            await navigator.clipboard.writeText(data.url);
        } catch {
            if (!dialog.hasAttribute('data-visible') || shareData !== data) return;
            shareFeedback.textContent = '請手動複製影片連結';
            dialogLink.hidden = false;
            dialogLink.focus();
            dialogLink.select();
            return;
        }
        if (!dialog.hasAttribute('data-visible') || shareData !== data) return;
        showShareToast();
        closeShareDialog();
    });

    shareMore.addEventListener('click', async () => {
        const data = shareData;
        try {
            await navigator.share(data);
            if (dialog.open && shareData === data) closeShareDialog();
        } catch (error) {
            if (error.name !== 'AbortError' && dialog.open && shareData === data) {
                shareFeedback.textContent = '無法開啟系統分享，請選擇其他方式';
            }
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) closeShareDialog();
    });
    window.addEventListener('resize', () => {
        if (dialog.open) positionShareDialog();
    });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        if (dialogPlayback === activeSlide && !unavailable) playVideo(activeSlide);
        dialogPlayback = undefined;
        shareData = undefined;
        shareTrigger = undefined;
    });

    // ---- 影片介紹與手機版展開 ----

    function updateSidebar() {
        const clip = playlist[index];
        title.textContent = clip.title;
        description.textContent = clip.description;
        copyArea.scrollTop = 0;
    }
    // 量測手機版的文字是否被截斷，並依展開高度調整漸層範圍。
    function updateMoreButton() {
        if (!activeSlide) return;
        const { element, mobileCopy, mobileText, mobileTitle, mobileDescription, more, copyAnimation } = activeSlide;
        const clipped = mobileTitle.scrollWidth > mobileTitle.clientWidth + 1 ||
            mobileDescription.scrollHeight > mobileDescription.clientHeight + 1;
        more.hidden = !mobileCopy.hasAttribute('data-expanded') && !clipped;
        const expanded = more.getAttribute('aria-expanded') === 'true';
        if (!copyAnimation) {
            const scrollable = expanded && mobileText.scrollHeight > mobileText.clientHeight + 1;
            mobileCopy.toggleAttribute('data-scrollable', scrollable);
            if (scrollable) mobileText.tabIndex = 0;
            else mobileText.removeAttribute('tabindex');
        }
        if (expanded && !copyAnimation) {
            element.style.setProperty('--kol-caption-shade', `${mobileCopy.getBoundingClientRect().height + 100}px`);
        }
    }

    function setCopyExpanded(slide, expanded, animate = true) {
        const { element, mobileCopy, mobileText, more, video } = slide;
        const motion = animate && !reducedMotion.matches && typeof mobileCopy.animate === 'function';
        const fromHeight = motion ? mobileCopy.getBoundingClientRect().height : 0;
        slide.copyAnimation?.cancel();
        slide.copyAnimation = undefined;
        // 閱讀展開的介紹時讓這支影片重播，收合後恢復播完換片。
        video.loop = expanded;
        mobileCopy.toggleAttribute('data-expanded', expanded);
        more.setAttribute('aria-expanded', String(expanded));
        more.setAttribute('aria-label', expanded ? '收合影片介紹' : '展開影片介紹');
        const toHeight = mobileCopy.getBoundingClientRect().height;
        if (expanded) element.style.setProperty('--kol-caption-shade', `${toHeight + 100}px`);
        else element.style.removeProperty('--kol-caption-shade');

        if (!motion || fromHeight === toHeight) {
            if (!expanded) mobileText.scrollTop = 0;
            if (slide === activeSlide) updateMoreButton();
            return;
        }

        // 收合動畫結束後才套用行數限制，避免文字提前跳動。
        if (!expanded) mobileCopy.setAttribute('data-expanded', '');
        const animation = mobileCopy.animate([
            { height: `${fromHeight}px` },
            { height: `${toHeight}px` },
        ], { duration: 300, easing: 'cubic-bezier(.22,.61,.36,1)' });
        slide.copyAnimation = animation;
        animation.onfinish = () => {
            if (slide.copyAnimation !== animation) return;
            slide.copyAnimation = undefined;
            if (!expanded) {
                mobileCopy.removeAttribute('data-expanded');
                mobileText.scrollTop = 0;
            }
            if (slide === activeSlide) updateMoreButton();
        };
    }

    function toggleMobileCopy(slide) {
        if (slide !== activeSlide || transitioning || slide.more.hidden) return;
        const expanded = slide.more.getAttribute('aria-expanded') !== 'true';
        setCopyExpanded(slide, expanded);
    }

    // ---- 播放、音量與進度控制 ----

    function readMutedPreference() {
        try {
            return sessionStorage.getItem(mutedStorageKey) === 'true';
        } catch {
            return false;
        }
    }

    function saveMutedPreference() {
        try {
            sessionStorage.setItem(mutedStorageKey, String(muted));
        } catch {
            // 隱私模式等情況無法寫入時，只在本頁記住。
        }
    }

    function formatTime(seconds) {
        const whole = Number.isFinite(seconds) ? Math.floor(seconds) : 0;
        return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`;
    }

    function updateControls() {
        const { video, progress, time, soundButton, saved } = activeSlide;
        const { paused, ended } = video;
        const duration = Number.isFinite(video.duration) ? video.duration : saved?.duration;
        const currentTime = video.readyState ? video.currentTime : (saved?.time ?? 0);
        const playing = !paused && !ended;
        const hasDuration = Number.isFinite(duration) && duration > 0;
        const changed = playButton.dataset.playing !== String(playing);
        playButton.dataset.playing = String(playing);
        if (changed) {
            playbackFeedback?.cancel();
            if (!playing && !transitioning && !unavailable) animatePlaybackControl(false);
        }
        playButton.setAttribute('aria-label', playing ? '暫停影片' : '播放影片');
        soundButton.dataset.muted = String(muted);
        soundButton.setAttribute('aria-label', muted ? '開啟聲音' : '靜音');
        unmuteButton.hidden = !autoMuted || !playing || unavailable;
        playButton.disabled = unavailable;
        soundButton.disabled = unavailable;
        progress.disabled = unavailable || !video.readyState || !hasDuration;
        progress.value = hasDuration ? Math.round(currentTime / duration * 1000) : 0;
        progress.style.setProperty('--played', `${Number(progress.value) / 10}%`);
        time.textContent = `${formatTime(currentTime)} / ${formatTime(duration)}`;
        progress.setAttribute('aria-valuetext', time.textContent);
        navigation.hidden = playlist.length - failedClips.size < 2;
        previousButton.hidden = nextIndex(-1) === index;
    }

    function applyMuted() {
        for (const slide of slides.values()) slide.video.muted = muted;
    }

    // 使用者明確選擇的靜音狀態會記住；被瀏覽器擋下而改成靜音則不會。
    function setMuted(value) {
        muted = value;
        autoMuted = false;
        applyMuted();
        saveMutedPreference();
        updateControls();
    }

    // 有聲自動播放遭瀏覽器阻擋時，改用靜音再試一次。
    async function playVideo(slide) {
        const { video } = slide;
        if (video.readyState < video.HAVE_FUTURE_DATA) startWaiting(slide);
        try {
            await video.play();
        } catch (error) {
            if (slide !== activeSlide || unavailable || error.name === 'AbortError') return;
            stopWaiting(slide);
            if (error.name === 'NotAllowedError' && !muted) {
                muted = true;
                autoMuted = true;
                applyMuted();
                updateControls();
                await playVideo(slide);
            } else if (error.name === 'NotAllowedError') {
                showStatus('請點選播放按鈕開始觀看');
            } else if (error.name === 'NotSupportedError') {
                skipFailedClip(slide);
            }
        }
    }

    // 播放時圖示放大淡出，暫停時由大縮小並淡入。
    function animatePlaybackControl(playing) {
        if (reducedMotion.matches || typeof playButton.animate !== 'function') return;
        const visible = { transform: 'scale(1)', opacity: 1 };
        const keyframes = playing
            ? [visible, { transform: 'scale(1.14)', opacity: 0 }]
            : [{ transform: 'scale(1.14)', opacity: 0 }, visible];
        playbackFeedback = playButton.animate(keyframes, { duration: 220, easing: 'ease-out' });
    }

    function togglePlayback() {
        if (transitioning || unavailable) return;
        const { video } = activeSlide;
        if (!video.paused) {
            video.pause();
            updateControls();
            return;
        }

        playVideo(activeSlide);
        updateControls();
        if (!video.paused) animatePlaybackControl(true);
    }

    // 因自動播放限制而被迫靜音時，使用者第一次操作頁面就恢復聲音。
    function restoreSoundOnGesture(event) {
        if (!autoMuted || unavailable || dialog.open) return;
        if (event.type === 'keydown' && (event.key === 'Escape' || event.repeat)) return;
        if (event.target.closest?.('.kol-sound, .kol-unmute')) return;
        muted = false;
        autoMuted = false;
        applyMuted();
        updateControls();
    }
    // ---- 緩衝與卡頓 ----

    function showStatus(message = '', { kind = message ? 'message' : '', retry = null, skip = false } = {}) {
        status.hidden = !message;
        statusText.textContent = message;
        statusKind = kind;
        statusRetry = retry;
        retryButton.hidden = !retry;
        skipButton.hidden = !skip;
    }

    function clearWaitTimers(slide) {
        clearTimeout(slide.loadingTimer);
        clearTimeout(slide.recoverTimer);
        clearTimeout(slide.promptTimer);
        slide.waiting = false;
    }

    function startWaiting(slide) {
        if (slide !== activeSlide || slide.waiting || unavailable) return;
        slide.waiting = true;
        slide.loadingTimer = setTimeout(() => {
            if (slide === activeSlide && !statusKind) showStatus(bufferingMessage, { kind: 'buffering' });
        }, loadingDelay);
        slide.recoverTimer = setTimeout(() => recoverStall(slide), stallRecoverDelay);
        slide.promptTimer = setTimeout(() => showStalledPrompt(slide), stallPromptDelay);
    }

    function stopWaiting(slide) {
        clearWaitTimers(slide);
        if (slide === activeSlide && statusKind === 'buffering') showStatus();
    }

    function recoverStall(slide) {
        if (slide !== activeSlide || slide.video.paused || unavailable) return;
        const { video } = slide;
        const time = video.currentTime;
        for (let i = 0; i < video.buffered.length; i++) {
            const start = video.buffered.start(i);
            const end = video.buffered.end(i);
            if (start <= time && end - time > .5) {
                video.currentTime = time + .1;
                return;
            }
            if (start > time && start - time < 1.5) {
                video.currentTime = start + .05;
                return;
            }
        }
        reloadSlide(slide);
        playVideo(slide);
    }

    function showStalledPrompt(slide) {
        if (slide !== activeSlide || unavailable) return;
        clearTimeout(slide.loadingTimer);
        clearTimeout(slide.recoverTimer);
        showStatus('影片載入較慢，請檢查網路連線。', {
            kind: 'stalled',
            retry: () => retrySlide(slide),
            skip: nextIndex(1) !== index,
        });
    }

    function retrySlide(slide) {
        if (slide !== activeSlide || transitioning) return;
        slide.retries = 0;
        showStatus();
        reloadSlide(slide);
        playVideo(slide);
    }

    // ---- 載入、錯誤與重試 ----

    function reloadSlide(slide, time = slide.lastTime) {
        const { video } = slide;
        const duration = Number.isFinite(video.duration) ? video.duration : slide.saved?.duration;
        clearWaitTimers(slide);
        clearTimeout(slide.retryTimer);
        slide.broken = false;
        slide.saved = time > 0 ? { time, duration } : undefined;
        video.src = playlist[slide.index].src;
        if (time > 0) video.currentTime = time;
    }

    function handleMediaError(slide) {
        const code = slide.video.error?.code;
        if (!code || slide.released) return;
        if (slide !== activeSlide) {
            // 預載中的影片失敗時先記下，輪到它播放時再重新載入。
            slide.broken = true;
            return;
        }
        if (unavailable) return;
        clearWaitTimers(slide);
        if (code === MediaError.MEDIA_ERR_SRC_NOT_SUPPORTED) {
            skipFailedClip(slide);
        } else if (slide.retries < retryDelays.length) {
            const delay = retryDelays[slide.retries++];
            showStatus(bufferingMessage, { kind: 'buffering' });
            clearTimeout(slide.retryTimer);
            slide.retryTimer = setTimeout(() => {
                if (slide !== activeSlide || transitioning || unavailable) return;
                reloadSlide(slide);
                playVideo(slide);
            }, delay);
        } else {
            showStalledPrompt(slide);
        }
    }

    function skipFailedClip(slide) {
        if (slide !== activeSlide || unavailable) return;
        failedClips.add(index);
        if (failedClips.size === playlist.length) {
            unavailable = true;
            showStatus('目前無法播放影片，請稍後重試。', { kind: 'unavailable', retry: restartPlaylist });
            updateControls();
        } else if (!transitioning) {
            changeClip(1, { resume: false });
        }
    }

    function restartPlaylist() {
        if (transitioning) return;
        for (const slide of [...slides.values()]) {
            if (slide !== activeSlide) releaseSlide(slide);
        }
        failedClips.clear();
        positions.clear();
        playlistRound = 0;
        unavailable = false;
        showStatus();
        if (index === 0) {
            activeSlide.retries = 0;
            reloadSlide(activeSlide, 0);
            updateControls();
            playVideo(activeSlide);
        } else {
            changeClip(1, { to: 0, resume: false });
        }
        playButton.focus();
    }

    window.addEventListener('online', () => {
        const slide = activeSlide;
        if (unavailable || transitioning) return;
        if (slide.video.error || slide.broken || statusKind === 'stalled') retrySlide(slide);
    });

    // ---- 播放器實例：保留上一支、目前、下一支 ----

    function bindSlide(element, slideIndex, saved) {
        const video = element.querySelector('video');
        const timeline = element.querySelector('.kol-timeline');
        const progress = timeline.querySelector('.kol-progress');
        const soundButton = timeline.querySelector('.kol-sound');
        const mobileCopy = element.querySelector('.kol-mobile-copy');
        const mobileText = mobileCopy.querySelector('.kol-mobile-text');
        const mobileTitle = mobileText.querySelector('h1');
        const mobileDescription = mobileText.querySelector('p');
        const more = mobileCopy.querySelector('.kol-more');
        const actions = element.querySelector('.kol-video-actions');
        const favoriteButton = actions.querySelector('.kol-favorite');
        const clip = playlist[slideIndex];
        mobileText.id = `kol-text-${clip.id}`;
        more.setAttribute('aria-controls', mobileText.id);
        mobileTitle.textContent = clip.title;
        mobileDescription.textContent = clip.description;
        // 收藏只切換按鈕狀態，換片時重設。
        favoriteButton.addEventListener('click', () => {
            const pressed = favoriteButton.getAttribute('aria-pressed') === 'true';
            favoriteButton.setAttribute('aria-pressed', String(!pressed));
        });
        actions.querySelector('.kol-share').addEventListener('click', (event) => openShareDialog(slideIndex, event.currentTarget));
        actions.hidden = false;
        const slide = {
            index: slideIndex,
            element,
            video,
            progress,
            soundButton,
            favoriteButton,
            mobileCopy,
            mobileText,
            mobileTitle,
            mobileDescription,
            more,
            time: timeline.querySelector('.kol-time'),
            saved,
            lastTime: saved?.time ?? 0,
            retries: 0,
            broken: false,
            released: false,
            waiting: false,
        };
        mobileCopy.addEventListener('click', () => toggleMobileCopy(slide));
        timeline.hidden = false;
        video.muted = muted;
        video.addEventListener('loadedmetadata', () => {
            if (video.videoWidth && video.videoHeight) {
                element.style.setProperty('--kol-video-ratio', String(video.videoWidth / video.videoHeight));
            }
        });
        soundButton.addEventListener('click', () => setMuted(!muted));
        progress.addEventListener('input', () => {
            if (slide !== activeSlide || progress.disabled) return;
            video.currentTime = Number(progress.value) / 1000 * video.duration;
            updateControls();
        });
        for (const eventName of ['loadedmetadata', 'durationchange', 'timeupdate', 'play', 'pause']) {
            video.addEventListener(eventName, () => {
                if (slide === activeSlide) updateControls();
            });
        }
        video.addEventListener('timeupdate', () => {
            if (video.readyState) slide.lastTime = video.currentTime;
        });
        video.addEventListener('playing', () => {
            element.dataset.started = '';
            if (slide !== activeSlide) return;
            slide.retries = 0;
            stopWaiting(slide);
            if (statusKind === 'stalled') showStatus();
            if (!transitioning) preloadNeighbors();
        });
        video.addEventListener('waiting', () => {
            if (slide === activeSlide && !video.paused) startWaiting(slide);
        });
        video.addEventListener('pause', () => {
            if (slide === activeSlide) stopWaiting(slide);
        });
        video.addEventListener('ended', () => {
            if (slide === activeSlide) advanceAfterPlayback(slide);
        });
        video.addEventListener('error', () => handleMediaError(slide));
        slides.set(slideIndex, slide);
        return slide;
    }

    // 每支影片從同一個 HTML 範本建立，進度條和控制項跟著該影片一起移動。
    function createSlide(slideIndex, { saved, preload = 'auto' } = {}) {
        const element = slideTemplate.content.firstElementChild.cloneNode(true);
        element.hidden = true;
        element.inert = true;
        screen.prepend(element);
        const slide = bindSlide(element, slideIndex, saved);
        const clip = playlist[slideIndex];
        const poster = element.querySelector('.kol-poster');
        if (clip.poster) {
            poster.src = clip.poster;
            poster.hidden = false;
        }
        positions.delete(slideIndex);
        slide.video.preload = preload;
        slide.video.src = clip.src;
        if (saved) slide.video.currentTime = saved.time;
        return slide;
    }

    // 釋放播放器前記下未播完的進度，手動切回時可續播。
    function releaseSlide(slide) {
        const { video } = slide;
        const duration = Number.isFinite(video.duration) ? video.duration : slide.saved?.duration;
        if (!video.ended && slide.lastTime > 0 && Number.isFinite(duration) && slide.lastTime < duration) {
            positions.set(slide.index, { time: slide.lastTime, duration });
        } else {
            positions.delete(slide.index);
        }
        slide.released = true;
        copyObserver.unobserve(slide.mobileText);
        clearWaitTimers(slide);
        clearTimeout(slide.retryTimer);
        slides.delete(slide.index);
        slide.element.remove();
        video.removeAttribute('src');
        video.load();
    }

    function evictDistantSlides() {
        const keep = new Set([index, nextIndex(1), nextIndex(-1)]);
        for (const slide of [...slides.values()]) {
            if (slide !== activeSlide && !keep.has(slide.index)) releaseSlide(slide);
        }
    }

    // 目前影片開始播放後才預載鄰近影片，避免搶走目前影片的頻寬。
    function preloadNeighbors() {
        if (unavailable) return;
        evictDistantSlides();
        const next = nextIndex(1);
        const previous = nextIndex(-1);
        if (next !== index) {
            const slide = slides.get(next);
            if (!slide) createSlide(next, { saved: positions.get(next) });
            else if (slide.video.preload !== 'auto') slide.video.preload = 'auto';
        }
        if (previous !== index && !slides.has(previous)) {
            createSlide(previous, { saved: positions.get(previous), preload: 'metadata' });
        }
    }

    // ---- 播放清單與切換動畫 ----

    // 只有第一輪的開頭是邊界，後續輪次可以回到上一輪的結尾。
    function nextIndex(direction) {
        for (let offset = 1; offset <= playlist.length; offset++) {
            const position = index + direction * offset;
            if (position < 0 && playlistRound === 0) break;
            const candidate = (position + playlist.length) % playlist.length;
            if (!failedClips.has(candidate)) return candidate;
        }
        return index;
    }

    function advanceAfterPlayback(slide) {
        if (transitioning || unavailable || slide.video.loop) return;
        if (nextIndex(1) === index) {
            slide.video.currentTime = 0;
            playVideo(slide);
        } else {
            changeClip(1, { resume: false });
        }
    }

    // 手動切片可續播，自動接播從頭開始。轉場期間只處理一次切換。
    async function changeClip(direction, { to, resume = true } = {}) {
        if (transitioning || unavailable) return;
        const target = to ?? nextIndex(direction);
        if (target === index) return;

        const continuingDrag = touchDrag?.direction === direction && touchDrag.incoming?.index === target && !touchDrag.returnAnimations;
        const dragOffset = continuingDrag ? touchDrag.offset : 0;
        resetTouchDrag();
        if (touch) touch.consumed = true;
        transitioning = true;
        const outgoing = activeSlide;
        if (outgoing.mobileCopy.hasAttribute('data-expanded')) setCopyExpanded(outgoing, false);
        clearWaitTimers(outgoing);
        clearTimeout(outgoing.retryTimer);

        let incoming = slides.get(target);
        if (!incoming) {
            incoming = createSlide(target, { saved: resume ? positions.get(target) : undefined });
        } else if (incoming.broken) {
            reloadSlide(incoming, resume && !incoming.video.ended ? incoming.lastTime : 0);
        } else if (!resume || incoming.video.ended) {
            incoming.video.currentTime = 0;
        }
        activeSlide = incoming;
        copyObserver.unobserve(outgoing.mobileText);
        copyObserver.observe(incoming.mobileText);
        setCopyExpanded(incoming, false, false);
        incoming.retries = 0;
        incoming.video.preload = 'auto';
        incoming.video.muted = muted;
        incoming.favoriteButton.setAttribute('aria-pressed', 'false');
        incoming.element.hidden = false;
        incoming.element.inert = false;
        if (outgoing.element.contains(document.activeElement)) playButton.focus({ preventScroll: true });
        outgoing.element.inert = true;
        outgoing.video.pause();
        if (to === undefined && (target - index) * direction < 0) playlistRound += direction;
        index = target;
        syncAddress();
        updateSidebar();
        updateMoreButton();
        showStatus();
        updateControls();
        playVideo(incoming);

        if (!reducedMotion.matches && typeof incoming.element.animate === 'function') {
            const timing = { duration: 260, easing: 'cubic-bezier(.22,.61,.36,1)', fill: 'both' };
            const depart = outgoing.element.animate([
                { transform: slideOffset(0, dragOffset) },
                { transform: `translateY(${-direction * 100}%)` },
            ], timing);
            const arrive = incoming.element.animate([
                { transform: slideOffset(direction, dragOffset) },
                { transform: 'translateY(0)' },
            ], timing);
            await Promise.allSettled([depart.finished, arrive.finished]);
            outgoing.element.hidden = true;
            depart.cancel();
            arrive.cancel();
        } else {
            outgoing.element.hidden = true;
        }

        transitioning = false;
        evictDistantSlides();

        if (failedClips.has(index) && !unavailable) changeClip(1, { resume: false });
        else if (incoming.video.ended) advanceAfterPlayback(incoming);
        else if (!incoming.video.paused && incoming.video.readyState >= incoming.video.HAVE_FUTURE_DATA) preloadNeighbors();
    }

    // ---- 共用選單 ----

    if (topmenu) {
        const menuToggle = topmenu.querySelector('.hamburger');
        const mobileMenuClose = topmenu.querySelector('.mobile-topmenuopenWrap .close');
        const logo = topmenu.querySelector('.logo-fixed');
        const menuBar = topmenu.querySelector('.topmenuWrap');
        const menuHeaderItems = [logo, menuBar, menuToggle];
        // 播放頁固定採用官網頁首的紅色版本，無須依捲動更新。
        logo.classList.add('is-red');
        menuBar.classList.add('is-red');

        function positionPlayerNotices() {
            const menuBottom = Math.max(logo.getBoundingClientRect().bottom, menuBar.getBoundingClientRect().bottom);
            document.body.style.setProperty('--kol-topmenu-bottom', Math.ceil(menuBottom) + 'px');
        }

        // 複製連結提示避開各尺寸下選單的實際下緣。
        const menuObserver = new ResizeObserver(positionPlayerNotices);
        for (const element of [logo, menuBar, screen]) menuObserver.observe(element);
        positionPlayerNotices();

        function setTopmenuOpen(open) {
            topmenu.toggleAttribute('data-open', open);
            for (const item of menuHeaderItems) item.classList.toggle('is-open', open);
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.setAttribute('aria-label', open ? '關閉網站選單' : '開啟網站選單');
            stage.inert = open;
            if (open && mobileMenuClose.getClientRects().length) mobileMenuClose.focus();
            if (!open) menuToggle.focus();
        }

        for (const [control, label] of [[menuToggle, '開啟網站選單'], [mobileMenuClose, '關閉網站選單']]) {
            control.tabIndex = 0;
            control.setAttribute('role', 'button');
            control.setAttribute('aria-label', label);
            control.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                if (!event.repeat) control.click();
            });
        }
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.addEventListener('click', () => setTopmenuOpen(!topmenu.hasAttribute('data-open')));
        mobileMenuClose.addEventListener('click', () => setTopmenuOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && topmenu.hasAttribute('data-open')) setTopmenuOpen(false);
        });
    }

    // ---- 頁面控制、滾輪、觸控與鍵盤 ----

    playButton.addEventListener('click', togglePlayback);
    retryButton.addEventListener('click', () => statusRetry?.());
    skipButton.addEventListener('click', () => {
        if (transitioning) return;
        showStatus();
        changeClip(1, { resume: false });
    });
    unmuteButton.addEventListener('click', (event) => {
        event.stopPropagation();
        const slide = activeSlide;
        const wasPlaying = !slide.video.paused && !slide.video.ended;
        setMuted(false);
        if (wasPlaying && slide.video.paused) playVideo(slide);
    });
    for (const button of navigation.querySelectorAll('[data-step]')) {
        button.addEventListener('click', () => changeClip(Number(button.dataset.step)));
    }

    stage.addEventListener('pointerup', restoreSoundOnGesture, true);
    stage.addEventListener('keydown', restoreSoundOnGesture, true);

    function isReadingDescription(target) {
        return (copyArea.contains(target) && copyArea.scrollHeight > copyArea.clientHeight) ||
            (activeSlide.mobileCopy.hasAttribute('data-scrollable') && activeSlide.mobileText.contains(target));
    }

    // 同一次滾輪手勢只換一支，避免觸控板慣性連續跳片。
    stage.addEventListener('wheel', (event) => {
        if (event.ctrlKey || event.target.closest('input') || isReadingDescription(event.target)) return;
        if (event.cancelable) event.preventDefault();
        if (Math.abs(event.deltaX) >= Math.abs(event.deltaY)) return;

        const multiplier = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? stage.clientHeight : 1;
        const delta = event.deltaY * multiplier;
        const direction = Math.sign(delta);
        const magnitude = Math.abs(delta);
        const now = performance.now();
        const gap = now - wheel.time;
        const reversed = direction !== wheel.direction && magnitude >= 12;
        const accelerated = gap >= 45 && magnitude >= 30 && magnitude > Math.max(wheel.magnitude * 2, wheel.magnitude + 14);
        const fresh = gap >= 180 || reversed || (accelerated && !transitioning);
        const distance = fresh ? magnitude : wheel.distance + (direction === wheel.direction ? magnitude : 0);
        wheel = { time: now, direction, magnitude, distance, consumed: fresh ? false : wheel.consumed };

        if (transitioning) wheel.consumed = true;
        if (wheel.consumed || distance < 25) return;
        wheel.consumed = true;
        changeClip(direction);
    }, { passive: false });

    function slideOffset(direction, offset) {
        return `translateY(calc(${direction * 100}% + ${offset}px))`;
    }

    function resetTouchDrag() {
        if (!touchDrag) return;
        const { outgoing, incoming, returnAnimations } = touchDrag;
        touchDrag = undefined;
        outgoing.element.style.removeProperty('transform');
        incoming.element.hidden = true;
        incoming.element.style.removeProperty('transform');
        returnAnimations?.forEach(animation => animation.cancel());
    }

    // 有相鄰影片時才拖曳兩支影片，預覽中的影片保持暫停。
    function previewTouchDrag(distance, height) {
        const direction = distance > 0 ? -1 : 1;
        if (touchDrag?.direction !== direction) {
            resetTouchDrag();
            const target = nextIndex(direction);
            if (target === index) return;
            const incoming = slides.get(target) ?? createSlide(target, { saved: positions.get(target), preload: 'metadata' });
            incoming.element.hidden = false;
            touchDrag = { outgoing: activeSlide, incoming, direction, offset: 0 };
        }
        const { outgoing, incoming } = touchDrag;
        const offset = Math.sign(distance) * Math.min(Math.abs(distance) * .8, height * .55);
        touchDrag.offset = offset;
        outgoing.element.style.transform = slideOffset(0, offset);
        incoming.element.style.transform = slideOffset(direction, offset);
    }

    function returnTouchDrag() {
        if (!touchDrag || touchDrag.returnAnimations) return;
        const drag = touchDrag;
        const timing = { duration: 200, easing: 'cubic-bezier(.22,.61,.36,1)', fill: 'both' };
        const tracks = [[drag.outgoing.element, 0], [drag.incoming.element, drag.direction]];
        drag.returnAnimations = tracks.map(([element, direction]) => element.animate([
            { transform: element.style.transform },
            { transform: slideOffset(direction, 0) },
        ], timing));
        Promise.allSettled(drag.returnAnimations.map(animation => animation.finished)).then(() => {
            if (touchDrag === drag) resetTouchDrag();
        });
    }

    // 滑動後可能仍收到點擊事件，避免誤觸播放鈕或影片介紹。
    stage.addEventListener('click', (event) => {
        if (!suppressTouchClick || event.detail === 0) return;
        suppressTouchClick = false;
        event.stopPropagation();
    }, true);

    stage.addEventListener('pointerdown', (event) => {
        if (event.isPrimary) suppressTouchClick = false;
        if (event.pointerType !== 'touch') return;
        if (!event.isPrimary) {
            suppressTouchClick = Boolean(touch?.dragging);
            returnTouchDrag();
            touch = undefined;
            return;
        }
        const fromPlayButton = playButton.contains(event.target);
        const fromCopy = activeSlide.mobileCopy.contains(event.target);
        if (!fromPlayButton && (event.target.closest('button, input, a') || isReadingDescription(event.target))) return;
        resetTouchDrag();
        const mobile = getComputedStyle(copyArea).display === 'none';
        touch = {
            id: event.pointerId, x: event.clientX, y: event.clientY, consumed: transitioning,
            fromPlayButton, fromCopy, mobile, dragging: false,
            height: mobile && !reducedMotion.matches && typeof screen.animate === 'function' ? screen.clientHeight : 0,
        };
    });

    stage.addEventListener('pointermove', (event) => {
        if (touch?.id !== event.pointerId || touch.consumed) return;
        const dx = event.clientX - touch.x;
        const dy = event.clientY - touch.y;
        if (touch.dragging || (Math.abs(dy) >= 10 && Math.abs(dy) > Math.abs(dx) * 1.2)) {
            if (touch.mobile) {
                touch.dragging = true;
                if (touch.height && !unavailable) previewTouchDrag(dy, touch.height);
            } else if (Math.abs(dy) >= 48) {
                touch.consumed = true;
                changeClip(dy < 0 ? 1 : -1);
            }
        }
    });

    stage.addEventListener('pointerup', (event) => {
        if (touch?.id !== event.pointerId) return;
        const dy = event.clientY - touch.y;
        const isTap = !touch.consumed && !touch.dragging && Math.hypot(event.clientX - touch.x, dy) < 12;
        suppressTouchClick = !isTap && (touch.dragging || touch.consumed || touch.fromPlayButton);
        if (!touch.consumed && touch.dragging && Math.abs(dy) >= 48 && !unavailable) {
            const direction = dy < 0 ? 1 : -1;
            if (nextIndex(direction) !== index) changeClip(direction);
            else returnTouchDrag();
        } else if (touch.dragging) {
            returnTouchDrag();
        } else if (isTap && !touch.fromPlayButton && !touch.fromCopy && screen.contains(event.target)) {
            togglePlayback();
        }
        touch = undefined;
    });
    stage.addEventListener('pointercancel', (event) => {
        if (touch?.id !== event.pointerId) return;
        returnTouchDrag();
        touch = undefined;
    });
    screen.addEventListener('click', (event) => {
        if (event.target === activeSlide.video && event.pointerType !== 'touch') togglePlayback();
    });

    document.addEventListener('keydown', (event) => {
        if (stage.inert || topmenu?.contains(event.target)) return;
        if (dialog.open || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey || event.target.closest?.('input, textarea, select')) return;
        if (isReadingDescription(event.target)) return;
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        event.preventDefault();
        if (!event.repeat) changeClip(event.key === 'ArrowDown' ? 1 : -1);
    });

    // 建立網址指定的首支影片，同步文字、控制項和網址後嘗試播放。
    activeSlide = createSlide(index);
    activeSlide.element.hidden = false;
    activeSlide.element.inert = false;
    updateSidebar();
    copyObserver.observe(activeSlide.mobileText);
    updateMoreButton();
    syncAddress();
    playButton.hidden = false;
    updateControls();
    if (activeSlide.video.error) handleMediaError(activeSlide);
    else playVideo(activeSlide);
})();
    </script>
</body>
</html>
