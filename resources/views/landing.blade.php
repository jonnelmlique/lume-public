<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lume - Financial Clarity, Simplified</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink-950: #0f172a;
            --ink-700: #334155;
            --ink-500: #64748b;
            --mist-100: #f1f5f9;
            --mist-200: #e2e8f0;
            --panel: rgba(255, 255, 255, 0.82);
            --brand: #0f766e;
            --brand-soft: #ccfbf1;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Manrope", sans-serif;
            color: var(--ink-950);
            background:
                radial-gradient(1200px 500px at 10% -5%, #ccfbf1 0%, transparent 60%),
                radial-gradient(900px 420px at 95% 0%, #e0f2fe 0%, transparent 58%),
                #f8fafc;
        }

        .container {
            width: min(1120px, 100% - 2.5rem);
            margin: 0 auto;
            padding: 1.5rem 0 2rem;
        }

        .fade-up {
            opacity: 0;
            transform: translateY(14px);
            animation: fadeUp 0.7s ease forwards;
        }

        .fade-delay-1 {
            animation-delay: 0.1s;
        }

        .fade-delay-2 {
            animation-delay: 0.2s;
        }

        .fade-delay-3 {
            animation-delay: 0.3s;
        }

        @keyframes fadeUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            border: 1px solid var(--mist-200);
            border-radius: 16px;
            background: var(--panel);
            backdrop-filter: blur(6px);
            position: relative;
            z-index: 40;
        }

        .header-inner {
            height: 64px;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .nav-scrim {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.22);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
            z-index: 30;
        }

        .nav-scrim.is-visible {
            opacity: 1;
            pointer-events: auto;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--ink-950);
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        .brand-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--brand-soft);
            color: var(--brand);
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-toggle {
            display: none;
            width: 40px;
            height: 40px;
            border: 1px solid var(--mist-200);
            border-radius: 10px;
            background: #fff;
            color: var(--ink-950);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .nav-toggle svg {
            width: 18px;
            height: 18px;
        }

        .btn {
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.2s ease, background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-ghost {
            color: var(--ink-700);
            background: transparent;
        }

        .btn-ghost:hover {
            background: #fff;
        }

        .btn-dark {
            background: var(--ink-950);
            color: #fff;
        }

        .btn-dark:hover {
            background: #020617;
        }

        .main {
            padding-top: 3rem;
        }

        .hero {
            display: grid;
            gap: 2rem;
        }

        .eyebrow {
            display: inline-flex;
            border: 1px solid var(--mist-200);
            border-radius: 999px;
            background: #fff;
            color: var(--ink-700);
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .hero h1 {
            margin: 18px 0 0;
            font-size: clamp(2.2rem, 6.2vw, 4.1rem);
            line-height: 1.05;
            letter-spacing: -0.03em;
        }

        .accent {
            color: var(--brand);
        }

        .hero-copy {
            margin: 16px 0 0;
            max-width: 620px;
            color: var(--ink-700);
            font-size: clamp(1rem, 2.8vw, 1.2rem);
            line-height: 1.55;
        }

        .hero-actions {
            margin-top: 28px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-brand {
            background: var(--brand);
            color: #fff;
        }

        .btn-brand:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(15, 118, 110, 0.2);
        }

        .btn-light {
            background: #fff;
            border-color: var(--mist-200);
            color: var(--ink-950);
        }

        .btn-light:hover {
            background: var(--mist-100);
        }

        .panel {
            border: 1px solid var(--mist-200);
            border-radius: 16px;
            background: #fff;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }

        .panel-label {
            margin: 0;
            color: var(--ink-500);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .metric-list {
            margin-top: 14px;
            display: grid;
            gap: 10px;
        }

        .metric-item {
            background: var(--mist-100);
            border-radius: 10px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 14px;
            font-weight: 700;
        }

        .metric-item .good {
            color: var(--brand);
        }

        .panel-foot {
            margin: 14px 0 0;
            color: var(--ink-700);
            font-size: 14px;
        }

        .panel-foot strong {
            color: var(--ink-950);
        }

        .feature-grid {
            margin-top: 3.5rem;
            display: grid;
            gap: 12px;
        }

        .feature {
            border: 1px solid var(--mist-200);
            border-radius: 16px;
            background: #fff;
            padding: 24px;
        }

        .feature h3 {
            margin: 0;
            font-size: 1.12rem;
            letter-spacing: -0.01em;
        }

        .feature p {
            margin: 10px 0 0;
            color: var(--ink-700);
            line-height: 1.5;
        }

        .cta {
            margin-top: 3.5rem;
            border: 1px solid var(--mist-200);
            border-radius: 24px;
            background: var(--ink-950);
            color: #fff;
            text-align: center;
            padding: 2.5rem 1.25rem;
        }

        .cta h2 {
            margin: 0;
            font-size: clamp(1.8rem, 4.8vw, 2.55rem);
            letter-spacing: -0.02em;
            line-height: 1.14;
        }

        .cta p {
            max-width: 700px;
            margin: 12px auto 0;
            color: #cbd5e1;
            line-height: 1.6;
        }

        .cta .btn {
            margin-top: 26px;
        }

        .footer {
            margin-top: 3rem;
            border-top: 1px solid var(--mist-200);
            padding: 2rem 0 0.5rem;
            text-align: center;
            color: var(--ink-700);
            font-size: 14px;
        }

        .footer .logo {
            margin: 0;
            color: var(--ink-950);
            font-weight: 800;
        }

        .footer p {
            margin: 6px 0 0;
        }

        .copyright {
            margin-top: 12px;
            color: var(--ink-500);
            font-size: 12px;
        }

        @media (min-width: 840px) {
            .container {
                width: min(1120px, 100% - 4rem);
            }

            .header-inner {
                padding: 0 1.5rem;
            }

            .hero {
                grid-template-columns: 1.15fr 0.85fr;
                align-items: end;
                gap: 2.2rem;
            }

            .feature-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .cta {
                padding: 3rem 2rem;
            }
        }

        @media (max-width: 839px) {
            .nav-toggle {
                display: inline-flex;
            }

            .nav {
                display: none;
                position: absolute;
                top: calc(100% + 8px);
                right: 0.75rem;
                left: 0.75rem;
                z-index: 50;
                flex-direction: column;
                align-items: stretch;
                padding: 10px;
                border: 1px solid var(--mist-200);
                border-radius: 12px;
                background: #fff;
                box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
            }

            .nav.is-open {
                display: flex;
            }

            .nav .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="nav-scrim" data-nav-scrim aria-hidden="true"></div>
    <div class="container">
        <header class="header fade-up">
            <div class="header-inner">
                <a href="/" class="brand">
                    <span class="brand-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </span>
                    <span>Lume</span>
                </a>
                <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav" aria-label="Toggle navigation">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
                <nav id="site-nav" class="nav">
                    <a href="{{ route('login') }}" class="btn btn-ghost">Sign In</a>
                    <a href="{{ route('login') }}" class="btn btn-dark">Get Started</a>
                </nav>
            </div>
        </header>

        <main class="main">
            <section class="hero">
                <div>
                    <p class="eyebrow fade-up fade-delay-1">Simpler Money Management</p>
                    <h1 class="fade-up fade-delay-2">
                        Minimal tools.
                        <span class="accent">Maximum clarity.</span>
                    </h1>
                    <p class="hero-copy fade-up fade-delay-3">
                        Lume keeps your spending, goals, and progress in one clean flow so you can focus on decisions, not dashboards.
                    </p>
                    <div class="hero-actions fade-up fade-delay-3">
                        <a href="{{ route('login') }}" class="btn btn-brand">Start Free</a>
                        <a href="{{ route('login') }}" class="btn btn-light">View Demo</a>
                    </div>
                </div>

                <div class="panel fade-up fade-delay-2">
                    <p class="panel-label">Today</p>
                    <div class="metric-list">
                        <div class="metric-item">
                            <span>Needs</span>
                            <span>$1,250</span>
                        </div>
                        <div class="metric-item">
                            <span>Savings</span>
                            <span class="good">$620</span>
                        </div>
                        <div class="metric-item">
                            <span>Investing</span>
                            <span>$380</span>
                        </div>
                    </div>
                    <p class="panel-foot">Weekly score: <strong>+14%</strong> healthier habits.</p>
                </div>
            </section>

            <section class="feature-grid">
                <article class="feature fade-up">
                    <h3>Unified Timeline</h3>
                    <p>All transactions in one chronological feed with clean category tags.</p>
                </article>
                <article class="feature fade-up fade-delay-1">
                    <h3>Goal Momentum</h3>
                    <p>Track each goal with progress snapshots and next-step nudges.</p>
                </article>
                <article class="feature fade-up fade-delay-2">
                    <h3>Private by Default</h3>
                    <p>Your data is encrypted end-to-end with secure access controls.</p>
                </article>
            </section>

            <section class="cta">
                <h2>Build calm confidence with your money.</h2>
                <p>Skip financial noise. Keep only the metrics that matter and move forward every week.</p>
                <a href="{{ route('login') }}" class="btn btn-light">Create Your Account</a>
            </section>
        </main>

        <footer class="footer">
            <p class="logo">Lume</p>
            <p>Financial clarity, simplified.</p>
            <p class="copyright">&copy; 2026 Lume Financial Tracker. All rights reserved.</p>
        </footer>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var toggle = document.querySelector('[data-nav-toggle]');
            var nav = document.getElementById('site-nav');
            var scrim = document.querySelector('[data-nav-scrim]');

            if (!toggle || !nav) {
                return;
            }

            function closeNav() {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                if (scrim) {
                    scrim.classList.remove('is-visible');
                }
            }

            toggle.addEventListener('click', function () {
                var isOpen = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (scrim) {
                    scrim.classList.toggle('is-visible', isOpen);
                }
            });

            nav.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', closeNav);
            });

            document.addEventListener('click', function (event) {
                if (window.innerWidth >= 840) {
                    return;
                }

                if (!nav.contains(event.target) && !toggle.contains(event.target)) {
                    closeNav();
                }
            });

            if (scrim) {
                scrim.addEventListener('click', closeNav);
            }

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 840) {
                    closeNav();
                }
            });
        });
    </script>
</body>
</html>
