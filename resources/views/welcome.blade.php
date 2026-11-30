<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="GPCCI HRIS — a clear, connected way to manage people information and everyday HR processes.">

        <title>GPCCI HRIS | Human Resource Information System</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
        <style>
            .landing-sections-nav{display:flex;align-items:center;justify-content:center;gap:clamp(22px,5vw,68px);min-height:54px;padding:10px 24px;background:#0b4381;color:#fff}
            .landing-sections-nav a{font-size:12px;font-weight:700;transition:color .2s ease}
            .landing-sections-nav a:hover,.landing-sections-nav a:focus-visible{color:#f5c13d}
            .hero--photo{position:relative;display:flex;min-height:600px;align-items:center;padding:80px clamp(28px,9vw,140px);overflow:hidden;background:#102e4c}
            .hero--photo:before,.hero--photo:after{display:none}
            .hero-photo{position:absolute;inset:0}
            .hero-photo img{width:100%;height:100%;object-fit:cover;object-position:center 42%}
            .hero-photo:after{position:absolute;inset:0;background:linear-gradient(90deg,rgba(6,28,51,.88) 0%,rgba(6,28,51,.72) 42%,rgba(6,28,51,.24) 78%,rgba(6,28,51,.16) 100%);content:""}
            .hero--photo .hero-copy{z-index:1;max-width:660px;padding:0;color:#fff}
            .hero--photo .hero-copy .eyebrow{margin-bottom:20px;color:#e0eaf4}
            .hero--photo h1{max-width:650px;margin:0 0 22px;color:#fff;font-size:clamp(44px,6vw,76px);line-height:1.04;letter-spacing:-.055em}
            .hero--photo h1 em{color:#f4c13e}
            .hero--photo h1:after{display:none}
            .hero--photo .hero-intro{max-width:550px;color:#eef3f8;font-size:17px}
            .hero--photo .hero-actions{gap:26px;margin-top:32px}
            .hero--photo .button-primary{border-radius:3px;background:#f4b400;color:#172c41}
            .hero--photo .text-link{color:#fff}
            .hero--photo .text-link span{color:#f4c13e}
            .hero--photo .hero-note{margin-top:30px;color:#e0e9f1}
            .hero--photo .note-check{border-color:#b9c9d6;color:#f4c13e}
            @media(max-width:700px){.landing-sections-nav{justify-content:flex-start;gap:24px;overflow-x:auto;white-space:nowrap}.hero--photo{min-height:560px;padding:64px 28px}.hero-photo img{object-position:55% center}.hero-photo:after{background:linear-gradient(90deg,rgba(6,28,51,.84),rgba(6,28,51,.58) 70%,rgba(6,28,51,.32))}}
            @media(max-width:450px){.landing-sections-nav{min-height:48px;gap:20px;padding:9px 18px}.landing-sections-nav a{font-size:11px}.hero--photo{min-height:540px;padding:52px 22px}.hero--photo h1{font-size:clamp(40px,11vw,52px)}.hero--photo .hero-intro{font-size:15px}.hero--photo .hero-actions{align-items:flex-start;flex-direction:column;gap:18px}}
            @media(prefers-reduced-motion:reduce){.landing-sections-nav a{transition:none}}
        </style>
        <script>
            const savedTheme = localStorage.getItem('gpcci-theme');
            document.documentElement.dataset.theme = savedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <main class="site-shell">
            <nav class="topbar" aria-label="Main navigation">
                <a class="brand" href="/" aria-label="GPCCI HRIS home">
                    <img class="brand-logo" src="{{ asset('images/gpcci-ahk-logo.png') }}" alt="GPCCI AHK German-Philippine Chamber of Commerce and Industry">
                </a>

                <div class="nav-links">
                    <a href="#why-hris">Why HRIS</a>
                    <a href="#built-for-people">Built for people</a>
                </div>

                <div class="nav-actions">
                    <button class="theme-toggle" type="button" aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                        <svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.3A8.5 8.5 0 0 1 8.7 3.8 8.5 8.5 0 1 0 20.2 15.3Z"/></svg>
                        <svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    </button>
                    <a class="nav-action" href="{{ route('login') }}">Sign in</a>
                    <a class="nav-action" href="{{ route('register.email') }}">Register <span aria-hidden="true">↗</span></a>
                </div>
            </nav>

            <nav class="landing-sections-nav" aria-label="HRIS sections">
                <a href="#hero-title">Home</a>
                <a href="#built-for-people">Our HRIS</a>
                <a href="#why-hris">Our approach</a>
                <a href="#get-started">Get started</a>
            </nav>

            <section class="hero hero--photo" aria-labelledby="hero-title">
                <div class="hero-photo" aria-hidden="true">
                    <img src="{{ asset('images/gpcci-team.png') }}" alt="">
                </div>
                <div class="hero-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span> German-Philippine Chamber of Commerce and Industry</p>
                    <h1 id="hero-title" tabindex="0">People are at the heart of <em>everything we do.</em></h1>
                    <p class="hero-intro">A more connected way to support your people. Bring essential HR information and everyday processes together in one clear, dependable place.</p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="{{ route('register.email') }}">Explore GPCCI HRIS <span aria-hidden="true">↗</span></a>
                        <a class="text-link" href="#built-for-people">Discover more <span aria-hidden="true">↓</span></a>
                    </div>
                    <p class="hero-note"><span class="note-check">✓</span> Designed for clarity, built around people</p>
                </div>
            </section>

            <section class="impact-strip" aria-label="GPCCI HRIS benefits">
                <div class="impact-intro"><span class="impact-star">✦</span><span>One system.<br><strong>Many possibilities.</strong></span></div>
                <div class="impact-item"><strong>01</strong><span>People-first<br>operations</span></div>
                <div class="impact-item"><strong>02</strong><span>Clearer<br>decisions</span></div>
                <div class="impact-item"><strong>03</strong><span>Stronger<br>organizations</span></div>
            </section>

            <section class="trust-strip" aria-label="GPCCI mission">
                <p><span class="line"></span> Built with the spirit of</p>
                <strong>German–Philippine partnership</strong>
                <p class="trust-description">Supporting the people and organizations that move business forward.</p>
            </section>

            <section class="capabilities-section" id="built-for-people" aria-labelledby="capabilities-title">
                <div class="capabilities-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span> Everything in one place</p>
                    <h2 id="capabilities-title">The calm behind<br><em>great people work.</em></h2>
                    <p>From the first day to every day after, GPCCI HRIS gives your organization a clearer way to move forward.</p>
                    <a class="text-link" href="#get-started">See what’s possible <span aria-hidden="true">↗</span></a>
                </div>
                <div class="capability-grid">
                    <article class="capability-card capability-card-wide">
                        <span class="capability-number">01</span>
                        <div class="capability-icon icon-people"><i></i><i></i><i></i></div>
                        <h3>Employee records</h3>
                        <p>One trusted home for the information that keeps your team moving.</p>
                        <span class="card-arrow">↗</span>
                    </article>
                    <article class="capability-card capability-card-gold">
                        <span class="capability-number">02</span>
                        <div class="capability-icon icon-time">◷</div>
                        <h3>Leave & attendance</h3>
                        <p>Make requests and approvals feel simple for everyone.</p>
                        <span class="card-arrow">↗</span>
                    </article>
                    <article class="capability-card capability-card-blue">
                        <span class="capability-number">03</span>
                        <div class="capability-icon icon-growth">↗</div>
                        <h3>Growth insights</h3>
                        <p>See the patterns that help your organization grow with intention.</p>
                        <span class="card-arrow">↗</span>
                    </article>
                </div>
            </section>

            <section class="value-section" id="why-hris" aria-labelledby="value-title">
                <div class="section-heading">
                    <p class="eyebrow">A better way to work</p>
                    <h2 id="value-title">Less admin.<br><em>More impact.</em></h2>
                </div>
                <div class="value-content">
                    <p>GPCCI HRIS brings the essentials into one thoughtful place, so your HR team can spend less time chasing information and more time building a workplace where people can do their best work.</p>
                    <div class="feature-list">
                        <div class="feature-item"><span>01</span><div><h3>One clear source of truth</h3><p>Keep employee information organized, accessible, and ready when you need it.</p></div></div>
                        <div class="feature-item"><span>02</span><div><h3>Built around your people</h3><p>Make everyday HR moments simpler for employees, managers, and administrators.</p></div></div>
                        <div class="feature-item"><span>03</span><div><h3>Ready to grow with you</h3><p>A reliable foundation for the next chapter of your organization.</p></div></div>
                    </div>
                </div>
            </section>

            <section class="cta-section" id="get-started" aria-labelledby="cta-title">
                <div>
                    <p class="eyebrow">Your next chapter starts here</p>
                    <h2 id="cta-title">Make room for<br><em>what matters.</em></h2>
                </div>
                <div class="cta-side">
                    <p>We’re preparing a better way to manage your people and your work. GPCCI HRIS is coming soon.</p>
                    <a class="button button-light" href="{{ route('register.email') }}">Register <span aria-hidden="true">↗</span></a>
                </div>
            </section>

            <footer class="footer">
                <a class="brand" href="/" aria-label="GPCCI HRIS home"><img class="brand-logo" src="{{ asset('images/gpcci-ahk-logo.png') }}" alt="GPCCI AHK German-Philippine Chamber of Commerce and Industry"></a>
                <p>German Philippine Chamber of Commerce and Industry</p>
                <span>© {{ date('Y') }} GPCCI HRIS</span>
            </footer>
        </main>
    </body>
</html>
