<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require_auth();

$pageTitle = 'SowSure AI Copilot';
$bodyClass = 'ai-studio-page';
$profile = current_profile();
$ownerFirst = trim(explode(' ', trim((string) ($profile['full_name'] ?? 'Farmer')))[0] ?: 'Farmer');
$farmName = trim((string) ($profile['farm_name'] ?? 'My Farm'));
$csrfToken = (string) ($_SESSION['csrf_token'] ?? $_SESSION['_csrf'] ?? $_SESSION['_csrf_token'] ?? '');

require dirname(__DIR__) . '/includes/header.php';
?>

<style>
html, body.ai-studio-page {
    height: 100dvh !important;
    max-height: 100dvh !important;
    overflow: hidden !important;
    margin: 0 !important;
}
body.ai-studio-page .app-shell {
    height: 100dvh !important;
    max-height: 100dvh !important;
    overflow: hidden !important;
}
body.ai-studio-page .content-shell {
    height: 100dvh !important;
    max-height: 100dvh !important;
    max-width: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    padding: 0.75rem 0.9rem !important;
    overflow: hidden !important;
    box-sizing: border-box !important;
}
body.ai-studio-page main#main-content {
    flex: 1 1 0% !important;
    min-height: 0 !important;
    height: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
}
body.ai-studio-page footer,
body.ai-studio-page .site-footer {
    display: none !important;
}
@media (max-width: 1023px) {
    body.ai-studio-page .content-shell {
        height: calc(100dvh - 3.6rem) !important;
        max-height: calc(100dvh - 3.6rem) !important;
        padding: 0.45rem 0.5rem 4.35rem !important;
    }
}

.ai-workspace {
    --ai-font-scale: 1;
    --ai-bg: #ffffff;
    --ai-drawer-bg: #f4f7f5;
    --ai-card-bg: #f8faf9;
    --ai-hover-bg: rgba(33, 78, 52, 0.08);
    --ai-active-bg: rgba(33, 78, 52, 0.14);
    --ai-ink: #14221b;
    --ai-muted: #52665c;
    --ai-border: rgba(20, 34, 27, 0.16);
    --ai-accent: #214e34;
    --ai-accent-hover: #2b6343;
    --ai-badge-bg: rgba(33, 78, 52, 0.12);
    --ai-badge-ink: #1b5e38;
    --ai-danger-ink: #dc2626;
    --ai-danger-border: rgba(220, 38, 38, 0.35);

    flex: 1 1 0%;
    min-height: 0;
    height: 100%;
    width: 100%;
    display: grid;
    grid-template-columns: 280px minmax(0, 1fr);
    grid-template-rows: minmax(0, 1fr);
    border-radius: 18px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-bg);
    color: var(--ai-ink);
    overflow: hidden;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.18);
    position: relative;
}

html[data-theme="dark"] .ai-workspace {
    --ai-bg: #151f1a;
    --ai-drawer-bg: #101814;
    --ai-card-bg: #1c2922;
    --ai-hover-bg: rgba(74, 222, 128, 0.1);
    --ai-active-bg: rgba(74, 222, 128, 0.16);
    --ai-ink: #eef4f0;
    --ai-muted: #9eb0a6;
    --ai-border: #2a3b32;
    --ai-accent: #214e34;
    --ai-accent-hover: #2c6846;
    --ai-badge-bg: rgba(74, 222, 128, 0.15);
    --ai-badge-ink: #4ade80;
    --ai-danger-ink: #f87171;
    --ai-danger-border: rgba(248, 113, 113, 0.38);
}

.ai-workspace.is-drawer-collapsed {
    grid-template-columns: 0px minmax(0, 1fr);
}
.ai-workspace.is-large-text {
    --ai-font-scale: 1.15;
}

.ai-drawer {
    display: flex;
    flex-direction: column;
    min-height: 0;
    height: 100%;
    background-color: var(--ai-drawer-bg);
    color: var(--ai-ink);
    border-right: 1px solid var(--ai-border);
    overflow: hidden;
    min-width: 0;
}
.ai-drawer-top {
    flex-shrink: 0;
    padding: 0.85rem;
    border-bottom: 1px solid var(--ai-border);
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
}
.ai-new-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    min-height: 42px;
    padding: 0.55rem 0.95rem;
    border-radius: 12px;
    border: none;
    background: var(--ai-accent);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.92rem;
    cursor: pointer;
    transition: transform 0.16s ease, background-color 0.18s ease;
}
.ai-new-btn:hover {
    background: var(--ai-accent-hover);
    transform: translateY(-1px);
}
.ai-search-input {
    width: 100%;
    min-height: 38px;
    padding: 0.42rem 0.78rem;
    border-radius: 10px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-bg);
    color: var(--ai-ink);
    font-size: 0.86rem;
    box-sizing: border-box;
}
.ai-filter-tabs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.35rem;
    background-color: var(--ai-card-bg);
    border: 1px solid var(--ai-border);
    padding: 0.22rem;
    border-radius: 10px;
}
.ai-filter-tab {
    min-height: 32px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: var(--ai-muted);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
}
.ai-filter-tab.is-active {
    background: var(--ai-accent);
    color: #ffffff;
}
.ai-thread-list {
    flex: 1 1 0%;
    min-height: 0;
    overflow-y: auto;
    padding: 0.55rem;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.ai-thread-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.45rem;
    padding: 0.62rem 0.7rem;
    border-radius: 11px;
    border: 1px solid transparent;
    cursor: pointer;
}
.ai-thread-item:hover {
    background-color: var(--ai-hover-bg);
}
.ai-thread-item.is-active {
    background-color: var(--ai-active-bg);
    border-color: rgba(74, 222, 128, 0.45);
}
.ai-thread-meta {
    flex: 1;
    min-width: 0;
}
.ai-thread-title {
    display: block;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--ai-ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ai-thread-sub {
    display: block;
    font-size: 0.74rem;
    color: var(--ai-muted);
    margin-top: 0.1rem;
}
.ai-thread-actions {
    display: flex;
    align-items: center;
    gap: 0.15rem;
    flex-shrink: 0;
}
.ai-icon-mini {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: var(--ai-muted);
    display: inline-grid;
    place-items: center;
    cursor: pointer;
    font-size: 0.9rem;
}
.ai-icon-mini:hover {
    background-color: var(--ai-hover-bg);
    color: var(--ai-ink);
}
.ai-icon-mini.is-starred {
    color: #eab308;
}
.ai-icon-mini.is-danger:hover {
    color: var(--ai-danger-ink);
    background-color: rgba(239, 68, 68, 0.12);
}
.ai-drawer-footer {
    flex-shrink: 0;
    padding: 0.65rem 0.85rem;
    border-top: 1px solid var(--ai-border);
}

.ai-stage {
    display: flex;
    flex-direction: column;
    min-height: 0;
    height: 100%;
    min-width: 0;
    background-color: var(--ai-bg);
    color: var(--ai-ink);
    position: relative;
    overflow: hidden;
}
.ai-topbar {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.65rem 1rem;
    border-bottom: 1px solid var(--ai-border);
    background-color: var(--ai-bg);
    flex-wrap: wrap;
    z-index: 10;
}
.ai-topbar-left, .ai-topbar-right {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
    min-width: 0;
}
.ai-title-group {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
    min-width: 0;
}
.ai-pill-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.36rem;
    min-height: 36px;
    padding: 0.35rem 0.74rem;
    border-radius: 10px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-card-bg);
    color: var(--ai-ink);
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.16s ease, transform 0.14s ease;
}
.ai-pill-btn:hover:not(:disabled) {
    background-color: var(--ai-hover-bg);
    transform: translateY(-1px);
}
.ai-pill-btn:disabled {
    opacity: 0.42;
    cursor: not-allowed;
}
.ai-pill-btn.is-active {
    border-color: #eab308;
    background-color: rgba(234, 179, 8, 0.16);
    color: #eab308;
}
.ai-pill-btn.is-danger {
    color: var(--ai-danger-ink);
    border-color: var(--ai-danger-border);
}
.ai-pill-btn.is-danger:hover:not(:disabled) {
    background-color: rgba(239, 68, 68, 0.14);
}
.ai-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.32rem;
    padding: 0.2rem 0.62rem;
    border-radius: 999px;
    background-color: var(--ai-badge-bg);
    color: var(--ai-badge-ink);
    font-size: 0.75rem;
    font-weight: 700;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.ai-pinned-bar {
    flex-shrink: 0;
    display: none;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 1rem;
    background-color: rgba(234, 179, 8, 0.12);
    border-bottom: 1px solid rgba(234, 179, 8, 0.28);
    overflow-x: auto;
    white-space: nowrap;
}
.ai-pinned-bar.has-items {
    display: flex;
}
.ai-pinned-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.24rem 0.65rem;
    border-radius: 999px;
    border: 1px solid rgba(234, 179, 8, 0.5);
    background-color: var(--ai-card-bg);
    color: var(--ai-ink);
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
}

.ai-messages {
    flex: 1 1 0%;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    overscroll-behavior: contain;
    padding: 1.15rem 1.2rem 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.05rem;
    font-size: calc(1rem * var(--ai-font-scale));
    line-height: 1.6;
    color: var(--ai-ink);
}
.ai-messages::-webkit-scrollbar {
    width: 8px;
}
.ai-messages::-webkit-scrollbar-thumb {
    background: rgba(128, 128, 128, 0.35);
    border-radius: 999px;
}

.ai-empty-hero {
    margin: 0.75rem auto;
    max-width: 720px;
    width: 100%;
    text-align: center;
    padding: 0.5rem 0.25rem;
    animation: aiFadeSlide 0.3s ease both;
    box-sizing: border-box;
}
.ai-empty-hero h2 {
    font-size: 1.55rem;
    margin: 0.5rem 0 0.35rem;
    color: var(--ai-ink);
    overflow-wrap: break-word;
}
.ai-empty-hero p {
    color: var(--ai-muted);
    margin: 0 auto 1.15rem;
    max-width: 580px;
    overflow-wrap: break-word;
}
.ai-starter-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
    text-align: left;
    width: 100%;
}
@media (max-width: 600px) {
    .ai-starter-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
.ai-starter-card {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    min-width: 0;
    width: 100%;
    padding: 0.88rem 1rem;
    border-radius: 14px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-card-bg);
    color: var(--ai-ink);
    cursor: pointer;
    box-sizing: border-box;
    transition: transform 0.18s ease, border-color 0.18s ease, background-color 0.18s ease;
}
.ai-starter-card:hover {
    transform: translateY(-2px);
    border-color: #4ade80;
    background-color: var(--ai-active-bg);
}
.ai-starter-card strong {
    display: block;
    font-size: 0.94rem;
    line-height: 1.35;
    color: var(--ai-ink);
    min-width: 0;
    overflow-wrap: break-word;
    word-break: break-word;
}
.ai-starter-card span {
    display: block;
    font-size: 0.82rem;
    color: var(--ai-muted);
    line-height: 1.42;
    min-width: 0;
    overflow-wrap: break-word;
    word-break: break-word;
}

.ai-msg-row {
    display: flex;
    gap: 0.75rem;
    max-width: 820px;
    width: 100%;
    margin: 0 auto;
    flex-shrink: 0;
    animation: aiMessagePop 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.ai-msg-row.is-user {
    justify-content: flex-end;
}
.ai-msg-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    overflow: hidden;
    background: #142e1f;
    border: 1.5px solid rgba(74, 222, 128, 0.45);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    margin-top: 0.15rem;
    padding: 0;
}
.ai-msg-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ai-msg-body {
    max-width: 86%;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.ai-msg-bubble {
    padding: 0.88rem 1.08rem;
    border-radius: 16px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-card-bg);
    color: var(--ai-ink);
    word-break: break-word;
    overflow-wrap: break-word;
}
.ai-msg-row.is-user .ai-msg-bubble {
    background: linear-gradient(135deg, #214e34, #2b6343);
    color: #ffffff;
    border-color: #367852;
    border-bottom-right-radius: 4px;
}
.ai-msg-row.is-model .ai-msg-bubble {
    border-top-left-radius: 4px;
}
.ai-msg-row.is-important .ai-msg-bubble {
    border-color: #eab308;
    box-shadow: 0 0 0 1px rgba(234, 179, 8, 0.38);
}
.ai-msg-bubble ul {
    margin: 0.4rem 0 0.4rem 1.2rem;
    padding: 0;
}
.ai-msg-bubble li {
    margin-bottom: 0.25rem;
}
.ai-msg-actions {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}
.ai-msg-btn {
    min-height: 28px;
    padding: 0.2rem 0.58rem;
    border-radius: 8px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-card-bg);
    color: var(--ai-muted);
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
}
.ai-msg-btn:hover {
    color: var(--ai-ink);
    background-color: var(--ai-hover-bg);
}
.ai-msg-btn.is-pinned {
    border-color: #eab308;
    color: #eab308;
    background-color: rgba(234, 179, 8, 0.14);
}

.ai-scroll-bottom {
    position: absolute;
    right: 1.35rem;
    bottom: 7.4rem;
    z-index: 15;
    display: none;
    align-items: center;
    gap: 0.38rem;
    min-height: 36px;
    padding: 0.38rem 0.85rem;
    border-radius: 999px;
    border: 1px solid rgba(74, 222, 128, 0.55);
    background-color: #18231d;
    color: #eef4f0;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.45);
    cursor: pointer;
}
.ai-scroll-bottom.is-visible {
    display: inline-flex;
}

.ai-composer-wrap {
    flex-shrink: 0;
    padding: 0.6rem 1rem 0.85rem;
    border-top: 1px solid var(--ai-border);
    background-color: var(--ai-bg);
    z-index: 10;
}
.ai-composer-shell {
    max-width: 820px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}
.ai-quick-strip {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    overflow-x: auto;
    scrollbar-width: none;
}
.ai-quick-strip::-webkit-scrollbar {
    display: none;
}
.ai-quick-chip {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.25rem 0.68rem;
    border-radius: 999px;
    border: 1px solid var(--ai-border);
    background-color: var(--ai-card-bg);
    color: var(--ai-muted);
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: transform 0.16s ease, border-color 0.16s ease, color 0.16s ease;
}
.ai-quick-chip:hover {
    transform: translateY(-1px);
    border-color: #4ade80;
    color: var(--ai-ink);
}

.ai-composer-glow {
    position: relative;
    border-radius: 17px;
    padding: 2px;
    background: var(--ai-border);
    transition: transform 0.22s ease, box-shadow 0.25s ease;
}
.ai-composer-glow::before {
    content: "";
    position: absolute;
    inset: -1px;
    border-radius: 18px;
    background: linear-gradient(90deg, #22c55e, #34d399, #eab308, #4ade80, #22c55e);
    background-size: 300% 300%;
    opacity: 0;
    transition: opacity 0.28s ease;
    animation: aiGradientFlow 4.5s ease infinite;
    z-index: 0;
}
.ai-composer-glow:focus-within {
    transform: translateY(-2px);
    box-shadow: 0 10px 26px rgba(34, 197, 94, 0.22);
}
.ai-composer-glow:focus-within::before,
.ai-composer-glow.is-thinking::before {
    opacity: 1;
}
.ai-composer-form {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: flex-end;
    gap: 0.55rem;
    padding: 0.5rem 0.6rem 0.5rem 0.9rem;
    border-radius: 15px;
    background-color: var(--ai-card-bg);
}
.ai-composer-spark {
    display: inline-grid;
    place-items: center;
    width: 30px;
    height: 34px;
    color: #4ade80;
    font-size: 1.05rem;
    flex-shrink: 0;
    animation: aiSparkPulse 2.6s ease-in-out infinite;
}
.ai-input-stack {
    position: relative;
    flex: 1;
    display: flex;
    align-items: center;
    min-width: 0;
}
.ai-animated-placeholder {
    position: absolute;
    left: 0;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ai-muted);
    font-size: calc(0.95rem * var(--ai-font-scale));
    pointer-events: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: opacity 0.28s ease, transform 0.28s ease;
}
.ai-animated-placeholder.is-fading {
    opacity: 0;
    transform: translateY(-30%);
}
.ai-animated-placeholder.is-hidden {
    opacity: 0 !important;
}
.ai-composer-input {
    width: 100%;
    border: none !important;
    background: transparent !important;
    color: var(--ai-ink) !important;
    font: inherit;
    font-size: calc(0.98rem * var(--ai-font-scale));
    line-height: 1.45;
    resize: none;
    max-height: 120px;
    min-height: 26px;
    padding: 0.25rem 0;
    outline: none;
    box-shadow: none !important;
}
.ai-send-btn {
    min-width: 44px;
    min-height: 40px;
    padding: 0 1rem;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #214e34, #2f6e49);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    flex-shrink: 0;
    transition: transform 0.18s ease, box-shadow 0.2s ease;
}
.ai-send-btn:hover:not(:disabled) {
    transform: scale(1.03);
    box-shadow: 0 6px 16px rgba(34, 197, 94, 0.35);
}
.ai-send-btn:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.ai-typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.28rem 0.2rem;
}
.ai-typing-dots span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #4ade80;
    animation: aiBounce 1.1s infinite ease-in-out both;
}
.ai-typing-dots span:nth-child(2) { animation-delay: 0.16s; }
.ai-typing-dots span:nth-child(3) { animation-delay: 0.32s; }

.ai-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 0, 0, 0.72);
    backdrop-filter: blur(4px);
    display: none;
    place-items: center;
    padding: 1rem;
}
.ai-modal-backdrop.is-open {
    display: grid;
}
.ai-modal-dialog {
    max-width: 420px;
    width: 100%;
    padding: 1.45rem;
    border-radius: 18px;
    border: 1px solid #2e4238;
    background-color: #18231d !important;
    color: #eef4f0 !important;
    box-shadow: 0 24px 56px rgba(0, 0, 0, 0.65);
    animation: aiMessagePop 0.2s ease both;
}
html:not([data-theme="dark"]) .ai-modal-dialog {
    background-color: #ffffff !important;
    color: #14221b !important;
    border-color: rgba(20, 34, 27, 0.2);
}
.ai-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    margin-top: 1.25rem;
}

@keyframes aiFadeSlide {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes aiMessagePop {
    from { opacity: 0; transform: translateY(10px) scale(0.985); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes aiBounce {
    0%, 80%, 100% { transform: scale(0.65); opacity: 0.45; }
    40% { transform: scale(1); opacity: 1; }
}
@keyframes aiGradientFlow {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
@keyframes aiSparkPulse {
    0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.85; }
    50% { transform: scale(1.15) rotate(12deg); opacity: 1; }
}

@media (max-width: 900px) {
    .ai-workspace {
        grid-template-columns: minmax(0, 1fr);
    }
    .ai-drawer {
        position: absolute;
        inset: 0 auto 0 0;
        width: 285px;
        max-width: 85vw;
        z-index: 30;
        box-shadow: 12px 0 32px rgba(0, 0, 0, 0.5);
        transform: translateX(-102%);
        transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .ai-workspace.is-mobile-drawer-open .ai-drawer {
        transform: translateX(0);
    }
}
@media (max-width: 640px) {
    .ai-btn-hide-sm {
        display: none;
    }
    .ai-msg-body {
        max-width: 92%;
    }
}
</style>

<section class="ai-workspace" id="aiWorkspace" aria-label="SowSure AI Copilot Workspace">
    <aside class="ai-drawer" id="aiDrawer" aria-label="Chat history">
        <div class="ai-drawer-top">
            <button type="button" class="ai-new-btn" id="aiNewChatBtn">
                <span>+ New Conversation</span>
            </button>
            <input type="search" class="ai-search-input" id="aiSearchInput" placeholder="Search past chats..." aria-label="Search past chats">
            <div class="ai-filter-tabs" role="tablist">
                <button type="button" class="ai-filter-tab is-active" data-filter="all">All Chats (<span id="aiCountAll">0</span>)</button>
                <button type="button" class="ai-filter-tab" data-filter="important">★ Important (<span id="aiCountStar">0</span>)</button>
            </div>
        </div>

        <div class="ai-thread-list" id="aiThreadList"></div>

        <div class="ai-drawer-footer">
            <button type="button" class="ai-pill-btn is-danger" id="aiClearUnpinnedBtn" style="width:100%;justify-content:center;">
                <span>🗑 Clear Unpinned History</span>
            </button>
        </div>
    </aside>

    <div class="ai-stage">
        <header class="ai-topbar">
            <div class="ai-topbar-left">
                <button type="button" class="ai-pill-btn" id="aiToggleDrawerBtn" aria-label="Toggle chat history drawer">
                    <span>☰ History</span>
                </button>
                <div class="ai-title-group">
                    <span class="ai-msg-avatar" style="width:28px;height:28px;margin-top:0;"><img src="<?= e(url('/assets/img/logo.jpeg')) ?>" alt="SowSure AI"></span>
                    <strong style="font-size:1rem;">SowSure AI Copilot</strong>
                    <span class="ai-badge">● Live Herd · <?= e($farmName) ?></span>
                </div>
            </div>

            <div class="ai-topbar-right">
                <button type="button" class="ai-pill-btn" id="aiFontToggleBtn" title="Switch between normal and large text">
                    <span>A / A+ <span class="ai-btn-hide-sm">Text Size</span></span>
                </button>
                <button type="button" class="ai-pill-btn" id="aiStarThreadBtn" title="Mark this chat as important">
                    <span id="aiStarThreadIcon">☆</span>
                    <span>Important</span>
                </button>
                <button type="button" class="ai-pill-btn is-danger" id="aiDeleteThreadBtn" title="Delete this conversation">
                    <span>🗑 <span class="ai-btn-hide-sm">Delete Chat</span></span>
                </button>
                <a href="<?= e(url('/dashboard.php')) ?>" class="ai-pill-btn">
                    <span>← <span class="ai-btn-hide-sm">Dashboard</span></span>
                </a>
            </div>
        </header>

        <div class="ai-pinned-bar" id="aiPinnedBar" aria-label="Pinned important messages"></div>

        <div class="ai-messages" id="aiMessages" role="log" aria-live="polite" tabindex="0"></div>

        <button type="button" class="ai-scroll-bottom" id="aiScrollBottomBtn">
            <span>↓ Jump to latest</span>
        </button>

        <div class="ai-composer-wrap">
            <div class="ai-composer-shell">
                <div class="ai-quick-strip" aria-label="Quick farm prompts">
                    <button type="button" class="ai-quick-chip" data-quick-prompt="Give me a daily farm briefing for my active sows and upcoming farrowing dates.">✨ Daily Farm Briefing</button>
                    <button type="button" class="ai-quick-chip" data-quick-prompt="What is the 114-day farrowing preparation checklist for my sow?">📅 114-Day Farrowing Prep</button>
                    <button type="button" class="ai-quick-chip" data-quick-prompt="Ano ang tamang feeding ration sa buntis na inahin?">🌾 Gestation Feeding</button>
                    <button type="button" class="ai-quick-chip" data-quick-prompt="Unsa ang buhaton kung nagluya o may hilanat ang inahin?">🩺 Health &amp; Isolation</button>
                </div>

               <div class="ai-composer-glow" id="aiComposerGlow">
                    <form class="ai-composer-form" id="aiComposerForm" data-no-loading="true" novalidate>
                        <span class="ai-composer-spark" aria-hidden="true">✦</span>
                        <div class="ai-input-stack">
                            <span class="ai-animated-placeholder" id="aiAnimatedPlaceholder">Ask SowSure AI about your sows or farrowing dates...</span>
                            <textarea
                                id="aiComposerInput"
                                class="ai-composer-input"
                                rows="1"
                                aria-label="Message SowSure AI"
                            ></textarea>
                        </div>
                        <button type="submit" class="ai-send-btn" id="aiSendBtn">
                            <span id="aiSendLabel">Send</span>
                            <span id="aiSendIcon" aria-hidden="true">➤</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="ai-modal-backdrop" id="aiConfirmModal" role="dialog" aria-modal="true" aria-labelledby="aiModalTitle">
    <div class="ai-modal-dialog">
        <h3 id="aiModalTitle" style="margin:0 0 0.5rem;font-size:1.15rem;">Confirm Action</h3>
        <p id="aiModalDesc" style="margin:0;opacity:0.88;line-height:1.5;font-size:0.95rem;"></p>
        <div class="ai-modal-actions">
            <button type="button" class="ai-pill-btn" id="aiModalCancel">Cancel</button>
            <button type="button" class="ai-pill-btn" id="aiModalConfirm" style="background:#dc2626;color:#ffffff;border-color:#dc2626;">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
(function () {
    const API_URL = <?= json_encode(url('/api/ai_assistant.php')) ?>;
    const LOGO_URL = <?= json_encode(url('/assets/img/logo.jpeg')) ?>;
    const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
    const OWNER_NAME = <?= json_encode($ownerFirst) ?>;
    const STORAGE_KEY = 'sowsure_ai_threads_v2';
    const FONT_KEY = 'sowsure_ai_large_text';

    const workspace = document.getElementById('aiWorkspace');
    const threadListEl = document.getElementById('aiThreadList');
    const messagesEl = document.getElementById('aiMessages');
    const pinnedBarEl = document.getElementById('aiPinnedBar');
    const scrollBottomBtn = document.getElementById('aiScrollBottomBtn');
    const composerGlow = document.getElementById('aiComposerGlow');
    const composerForm = document.getElementById('aiComposerForm');
    const composerInput = document.getElementById('aiComposerInput');
    const animatedPlaceholder = document.getElementById('aiAnimatedPlaceholder');
    const sendBtn = document.getElementById('aiSendBtn');
    const sendLabel = document.getElementById('aiSendLabel');
    const sendIcon = document.getElementById('aiSendIcon');
    const searchInput = document.getElementById('aiSearchInput');
    const starThreadBtn = document.getElementById('aiStarThreadBtn');
    const starThreadIcon = document.getElementById('aiStarThreadIcon');
    const deleteThreadBtn = document.getElementById('aiDeleteThreadBtn');

    let threads = loadThreads();
    let activeId = threads[0]?.id || null;
    let filterMode = 'all';
    let searchQuery = '';
    let isSending = false;
    let pendingModalAction = null;

    if (localStorage.getItem(FONT_KEY) === '1') {
        workspace.classList.add('is-large-text');
    }

    const placeholderHints = [
        'Ask SowSure AI about your sows or farrowing dates...',
        'Magtanong sa Tagalog: "Kailan manganganak ang inahin ko?"',
        'Pangutana sa Bisaya: "Unsay maayong pakaon sa buntis nga anay?"',
        'Ask about 114-day farrowing prep, vaccines, or piglet care...'
    ];
    let hintIndex = 0;
    setInterval(() => {
        if (composerInput.value.trim() !== '' || document.activeElement === composerInput) return;
        animatedPlaceholder.classList.add('is-fading');
        setTimeout(() => {
            hintIndex = (hintIndex + 1) % placeholderHints.length;
            animatedPlaceholder.textContent = placeholderHints[hintIndex];
            animatedPlaceholder.classList.remove('is-fading');
        }, 280);
    }, 3800);

    function syncPlaceholderVisibility() {
        animatedPlaceholder.classList.toggle('is-hidden', composerInput.value.length > 0);
    }

    function scrollToBottom(smooth = false) {
        requestAnimationFrame(() => {
            messagesEl.scrollTo({
                top: messagesEl.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto'
            });
        });
    }

    function loadThreads() {
        try {
            const raw = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            if (Array.isArray(raw)) return raw;
        } catch (e) {}
        return [];
    }

    function saveThreads() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(threads));
        } catch (e) {}
    }

    function getActiveThread() {
        if (activeId) {
            const found = threads.find(x => x.id === activeId);
            if (found) return found;
        }
        return null;
    }

    function ensureActiveThread() {
        let t = getActiveThread();
        if (!t) {
            t = {
                id: 'chat_' + Date.now(),
                title: 'New Farm Consultation',
                important: false,
                updatedAt: new Date().toISOString(),
                messages: []
            };
            threads.unshift(t);
            activeId = t.id;
            saveThreads();
        }
        return t;
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function botAvatarHtml() {
        return `<div class="ai-msg-avatar" aria-hidden="true"><img src="${escapeHtml(LOGO_URL)}" alt="SowSure AI"></div>`;
    }

    function formatMarkdown(text) {
        const lines = escapeHtml(text).split(/\r?\n/);
        let html = '';
        let inList = false;
        for (const line of lines) {
            const trimmed = line.trim();
            if (/^[-*•]\s+/.test(trimmed)) {
                if (!inList) { html += '<ul>'; inList = true; }
                html += '<li>' + trimmed.replace(/^[-*•]\s+/, '').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>') + '</li>';
            } else {
                if (inList) { html += '</ul>'; inList = false; }
                if (trimmed !== '') {
                    html += '<p style="margin:0 0 0.5rem;">' + trimmed.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>') + '</p>';
                }
            }
        }
        if (inList) html += '</ul>';
        return html || '<p style="margin:0;">' + escapeHtml(text) + '</p>';
    }

    function openConfirmModal(title, desc, confirmLabel, onConfirm) {
        document.getElementById('aiModalTitle').textContent = title;
        document.getElementById('aiModalDesc').textContent = desc;
        document.getElementById('aiModalConfirm').textContent = confirmLabel;
        pendingModalAction = onConfirm;
        document.getElementById('aiConfirmModal').classList.add('is-open');
    }

    function closeConfirmModal() {
        document.getElementById('aiConfirmModal').classList.remove('is-open');
        pendingModalAction = null;
    }

    document.getElementById('aiModalCancel').addEventListener('click', closeConfirmModal);
    document.getElementById('aiConfirmModal').addEventListener('click', (e) => {
        if (e.target === e.currentTarget) closeConfirmModal();
    });
    document.getElementById('aiModalConfirm').addEventListener('click', () => {
        if (typeof pendingModalAction === 'function') pendingModalAction();
        closeConfirmModal();
    });

    function renderThreadList() {
        document.getElementById('aiCountAll').textContent = String(threads.length);
        document.getElementById('aiCountStar').textContent = String(threads.filter(t => t.important).length);

        const filtered = threads.filter(t => {
            if (filterMode === 'important' && !t.important) return false;
            if (searchQuery !== '') {
                const hay = (t.title + ' ' + t.messages.map(m => m.text).join(' ')).toLowerCase();
                if (!hay.includes(searchQuery.toLowerCase())) return false;
            }
            return true;
        });

        filtered.sort((a, b) => (b.important ? 1 : 0) - (a.important ? 1 : 0));

        if (filtered.length === 0) {
            threadListEl.innerHTML = '<div style="padding:1.2rem;text-align:center;color:var(--ai-muted);font-size:0.86rem;">No saved conversations yet.<br>Send a message below to start!</div>';
            return;
        }

        threadListEl.innerHTML = filtered.map(t => {
            const isActive = t.id === activeId;
            const count = t.messages.length;
            return `
                <div class="ai-thread-item ${isActive ? 'is-active' : ''}" data-thread-id="${escapeHtml(t.id)}">
                    <div class="ai-thread-meta">
                        <span class="ai-thread-title">${t.important ? '★ ' : ''}${escapeHtml(t.title)}</span>
                        <span class="ai-thread-sub">${count} message${count === 1 ? '' : 's'}</span>
                    </div>
                    <div class="ai-thread-actions">
                        <button type="button" class="ai-icon-mini ${t.important ? 'is-starred' : ''}" data-star-id="${escapeHtml(t.id)}" title="Mark important">
                            ${t.important ? '★' : '☆'}
                        </button>
                        <button type="button" class="ai-icon-mini is-danger" data-del-id="${escapeHtml(t.id)}" title="Delete chat">
                            🗑
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderActiveChat() {
        const thread = getActiveThread();
        const hasMessages = Boolean(thread && thread.messages.length > 0);

        starThreadBtn.disabled = !thread;
        deleteThreadBtn.disabled = !thread;
        starThreadBtn.classList.toggle('is-active', Boolean(thread && thread.important));
        starThreadIcon.textContent = (thread && thread.important) ? '★' : '☆';

        const pinnedMsgs = thread
            ? thread.messages.map((m, idx) => ({ ...m, idx })).filter(m => m.important)
            : [];

        if (pinnedMsgs.length > 0) {
            pinnedBarEl.classList.add('has-items');
            pinnedBarEl.innerHTML = '<strong style="font-size:0.78rem;">★ Important in this chat:</strong>' +
                pinnedMsgs.map(m => {
                    const snippet = m.text.slice(0, 34) + (m.text.length > 34 ? '…' : '');
                    return `<button type="button" class="ai-pinned-chip" data-jump-idx="${m.idx}">#${m.idx + 1}: ${escapeHtml(snippet)}</button>`;
                }).join('');
        } else {
            pinnedBarEl.classList.remove('has-items');
            pinnedBarEl.innerHTML = '';
        }

        if (!hasMessages) {
            messagesEl.innerHTML = `
                <div class="ai-empty-hero">
                    <span class="ai-badge">✨ SowSure AI Copilot</span>
                    <h2>Kumusta, ${escapeHtml(OWNER_NAME)}!</h2>
                    <p>Ask anything about your sows, 114-day farrowing countdowns, feeding rations, or herd health in English, Tagalog, or Bisaya.</p>
                    <div class="ai-starter-grid">
                        <button type="button" class="ai-starter-card" data-prompt="Give me a daily farm briefing for my active herd and upcoming farrowing dates.">
                            <strong>✨ Daily Farm Briefing</strong>
                            <span>Check active sows, upcoming farrowing countdowns, and care tasks.</span>
                        </button>
                        <button type="button" class="ai-starter-card" data-prompt="What is the 114-day farrowing preparation checklist for my pregnant sow?">
                            <strong>📅 114-Day Farrowing Prep</strong>
                            <span>Pen sanitation, feeding adjustments, and farrowing readiness steps.</span>
                        </button>
                        <button type="button" class="ai-starter-card" data-prompt="Ano ang tamang isolation at unang pag-aalaga kapag may lagnat o matamlay ang inahin?">
                            <strong>🩺 Isolated Sow Checklist</strong>
                            <span>Immediate biosecurity, hydration, and temperature checks.</span>
                        </button>
                        <button type="button" class="ai-starter-card" data-prompt="Give me a practical gestation feeding and vaccination schedule for sows.">
                            <strong>🌾 Gestation Care Routine</strong>
                            <span>Trimester nutrition guide and key deworming/vaccine timing.</span>
                        </button>
                    </div>
                </div>
            `;
            return;
        }

        messagesEl.innerHTML = thread.messages.map((m, idx) => {
            const isUser = m.role === 'user';
            return `
                <div class="ai-msg-row ${isUser ? 'is-user' : 'is-model'} ${m.important ? 'is-important' : ''}" id="msg_${idx}">
                    ${isUser ? '' : botAvatarHtml()}
                    <div class="ai-msg-body">
                        <div class="ai-msg-bubble">
                            ${isUser ? escapeHtml(m.text) : formatMarkdown(m.text)}
                        </div>
                        <div class="ai-msg-actions">
                            <button type="button" class="ai-msg-btn ${m.important ? 'is-pinned' : ''}" data-pin-msg="${idx}">
                                ${m.important ? '★ Important (Pinned)' : '☆ Mark Important'}
                            </button>
                            <button type="button" class="ai-msg-btn" data-copy-msg="${idx}">📋 Copy</button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        scrollToBottom(false);
    }

    async function sendMessage(text) {
        const clean = text.trim();
        if (!clean || isSending) return;

        const thread = ensureActiveThread();
        const priorHistory = thread.messages.slice(-12);

        if (thread.messages.length === 0) {
            thread.title = clean.slice(0, 42) + (clean.length > 42 ? '…' : '');
        }
        thread.messages.push({ role: 'user', text: clean, important: false });
        thread.updatedAt = new Date().toISOString();
        saveThreads();
        renderThreadList();
        renderActiveChat();

        isSending = true;
        sendBtn.disabled = true;
        if (sendLabel) sendLabel.textContent = 'Thinking...';
        if (sendIcon) sendIcon.textContent = '⏳';
        composerGlow.classList.add('is-thinking');

        const loader = document.createElement('div');
        loader.className = 'ai-msg-row is-model';
        loader.id = 'aiThinkingRow';
        loader.innerHTML = `
            ${botAvatarHtml()}
            <div class="ai-msg-body">
                <div class="ai-msg-bubble">
                    <div class="ai-typing-dots"><span></span><span></span><span></span></div>
                </div>
            </div>
        `;
        messagesEl.appendChild(loader);
        scrollToBottom(true);

        try {
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({
                    _csrf: CSRF_TOKEN,
                    message: clean,
                    history: priorHistory
                })
            });
            const rawText = await res.text();
            let data = {};
            try { data = JSON.parse(rawText); } catch (e) {}
            loader.remove();

            if (!res.ok || data.error) {
                const detail = data.error || ('HTTP ' + res.status + ' error from server.');
                thread.messages.push({
                    role: 'model',
                    text: '⚠️ ' + detail,
                    important: false
                });
            } else {
                thread.messages.push({
                    role: 'model',
                    text: data.reply,
                    important: false
                });
            }
        } catch (err) {
            loader.remove();
            thread.messages.push({
                role: 'model',
                text: '⚠️ Could not reach /api/ai_assistant.php (' + (err?.message || 'Network error') + ').',
                important: false
            });
        } finally {
            isSending = false;
            sendBtn.disabled = false;
            if (sendLabel) sendLabel.textContent = 'Send';
            if (sendIcon) sendIcon.textContent = '➤';
            composerGlow.classList.remove('is-thinking');
            thread.updatedAt = new Date().toISOString();
            saveThreads();
            renderThreadList();
            renderActiveChat();
            scrollToBottom(true);
            composerInput.focus();
        }
    }

    composerForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const val = composerInput.value;
        composerInput.value = '';
        composerInput.style.height = 'auto';
        syncPlaceholderVisibility();
        sendMessage(val);
    });

    composerInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            composerForm.dispatchEvent(new Event('submit'));
        }
    });

    composerInput.addEventListener('input', () => {
        syncPlaceholderVisibility();
        composerInput.style.height = 'auto';
        composerInput.style.height = Math.min(composerInput.scrollHeight, 120) + 'px';
    });

    document.querySelectorAll('[data-quick-prompt]').forEach(chip => {
        chip.addEventListener('click', () => {
            sendMessage(chip.getAttribute('data-quick-prompt'));
        });
    });

    messagesEl.addEventListener('click', (e) => {
        const starter = e.target.closest('[data-prompt]');
        if (starter) {
            sendMessage(starter.getAttribute('data-prompt'));
            return;
        }
        const pinBtn = e.target.closest('[data-pin-msg]');
        if (pinBtn) {
            const idx = Number(pinBtn.getAttribute('data-pin-msg'));
            const thread = getActiveThread();
            if (thread && thread.messages[idx]) {
                thread.messages[idx].important = !thread.messages[idx].important;
                saveThreads();
                renderActiveChat();
            }
            return;
        }
        const copyBtn = e.target.closest('[data-copy-msg]');
        if (copyBtn) {
            const idx = Number(copyBtn.getAttribute('data-copy-msg'));
            const thread = getActiveThread();
            if (thread && thread.messages[idx]) {
                navigator.clipboard?.writeText(thread.messages[idx].text);
                copyBtn.textContent = '✓ Copied';
                setTimeout(() => { copyBtn.textContent = '📋 Copy'; }, 1400);
            }
        }
    });

    pinnedBarEl.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-jump-idx]');
        if (!chip) return;
        const target = document.getElementById('msg_' + chip.getAttribute('data-jump-idx'));
        target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    messagesEl.addEventListener('scroll', () => {
        const distanceFromBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight;
        scrollBottomBtn.classList.toggle('is-visible', distanceFromBottom > 120);
    });

    scrollBottomBtn.addEventListener('click', () => {
        scrollToBottom(true);
    });

    document.getElementById('aiNewChatBtn').addEventListener('click', () => {
        activeId = null;
        renderThreadList();
        renderActiveChat();
        workspace.classList.remove('is-mobile-drawer-open');
        composerInput.focus();
    });

    threadListEl.addEventListener('click', (e) => {
        const starBtn = e.target.closest('[data-star-id]');
        if (starBtn) {
            e.stopPropagation();
            const id = starBtn.getAttribute('data-star-id');
            const t = threads.find(x => x.id === id);
            if (t) {
                t.important = !t.important;
                saveThreads();
                renderThreadList();
                renderActiveChat();
            }
            return;
        }
        const delBtn = e.target.closest('[data-del-id]');
        if (delBtn) {
            e.stopPropagation();
            const id = delBtn.getAttribute('data-del-id');
            openConfirmModal(
                'Delete this conversation?',
                'This chat history will be permanently removed from this browser.',
                'Delete Chat',
                () => {
                    threads = threads.filter(x => x.id !== id);
                    if (activeId === id) activeId = threads[0]?.id || null;
                    saveThreads();
                    renderThreadList();
                    renderActiveChat();
                }
            );
            return;
        }
        const item = e.target.closest('[data-thread-id]');
        if (item) {
            activeId = item.getAttribute('data-thread-id');
            renderThreadList();
            renderActiveChat();
            workspace.classList.remove('is-mobile-drawer-open');
        }
    });

    starThreadBtn.addEventListener('click', () => {
        const t = getActiveThread();
        if (!t) return;
        t.important = !t.important;
        saveThreads();
        renderThreadList();
        renderActiveChat();
    });

    deleteThreadBtn.addEventListener('click', () => {
        const t = getActiveThread();
        if (!t) return;
        openConfirmModal(
            'Delete "' + t.title + '"?',
            'Are you sure you want to delete this conversation?',
            'Delete Chat',
            () => {
                threads = threads.filter(x => x.id !== t.id);
                activeId = threads[0]?.id || null;
                saveThreads();
                renderThreadList();
                renderActiveChat();
            }
        );
    });

    document.getElementById('aiClearUnpinnedBtn').addEventListener('click', () => {
        const unpinnedCount = threads.filter(t => !t.important).length;
        if (unpinnedCount === 0) return;
        openConfirmModal(
            'Clear ' + unpinnedCount + ' unpinned conversation' + (unpinnedCount === 1 ? '' : 's') + '?',
            'All regular chats will be deleted, while your ★ Important chats stay safely saved.',
            'Clear Unpinned',
            () => {
                threads = threads.filter(t => t.important);
                activeId = threads[0]?.id || null;
                saveThreads();
                renderThreadList();
                renderActiveChat();
            }
        );
    });

    document.querySelectorAll('.ai-filter-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.ai-filter-tab').forEach(x => x.classList.remove('is-active'));
            tab.classList.add('is-active');
            filterMode = tab.getAttribute('data-filter') || 'all';
            renderThreadList();
        });
    });

    searchInput.addEventListener('input', () => {
        searchQuery = searchInput.value;
        renderThreadList();
    });

    document.getElementById('aiToggleDrawerBtn').addEventListener('click', () => {
        if (window.innerWidth <= 900) {
            workspace.classList.toggle('is-mobile-drawer-open');
        } else {
            workspace.classList.toggle('is-drawer-collapsed');
        }
    });

    document.getElementById('aiFontToggleBtn').addEventListener('click', () => {
        const isLarge = workspace.classList.toggle('is-large-text');
        localStorage.setItem(FONT_KEY, isLarge ? '1' : '0');
    });

    renderThreadList();
    renderActiveChat();
    syncPlaceholderVisibility();

    const params = new URLSearchParams(window.location.search);
    const initialPrompt = params.get('q');
    if (initialPrompt && initialPrompt.trim() !== '') {
        window.history.replaceState({}, '', window.location.pathname);
        sendMessage(initialPrompt.trim());
    }
})();
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>