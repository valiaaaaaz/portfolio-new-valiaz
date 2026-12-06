<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valiaz ── Portofolio</title>
            <link rel="icon" type="image/png" href="profile 3.png">
            <link rel="apple-touch-icon" href="profile 3.png">
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <style>
                {!! file_get_contents(resource_path('css/app.css')) !!}
            </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">{{ mb_strtolower($profile?->name_main ?? '') }}<span class="text-gradient-blue">{{ $profile?->name_accent }}.</span></div>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#about">About Me</a></li>
                <li><a href="#projects">Project</a></li>
                <li><a href="#socmed">Sosial Media</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <button class="hamburger" id="hamburger" aria-label="Menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <!-- Overlay -->
<div class="mobile-overlay" id="mobileOverlay"></div>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
<button class="mobile-menu-close" id="mobileMenuClose">
    ✕
</button>
    <ul>
        <li><a href="#home" onclick="closeMenu()">Home</a></li>
        <li><a href="#about" onclick="closeMenu()">About Me</a></li>
        <li><a href="#projects" onclick="closeMenu()">Project</a></li>
        <li><a href="#socmed" onclick="closeMenu()">Sosial Media</a></li>
        <li><a href="#contact" onclick="closeMenu()">Contact</a></li>
    </ul>

</div>

    <!-- Hero  -->
    <section id="home" class="hero">
        <canvas id="particleCanvas"></canvas>
        <div class="container">
            <div class="hero-content">
                <div class="profile-image">
                    <img src="{{ $profile?->profile_image ? asset('storage/'.$profile->profile_image) : asset('images/profile.png') }}" alt="Profile">
                </div>
                <h1 class="fade-in">{{ $profile?->greeting ?? 'Halo, Saya' }} {{ $profile?->name_main ?? 'App' }}<span class="text-gradient-blue">{{ $profile?->name_accent ?? 'dod' }}</span></h1>
                <p class="fade-in-delay"><span id="typewriter"></span><span class="cursor">|</span></p>
                <div class="hero-btns fade-in-delay-2">
                    <a href="#about" class="btn">{{ $profile?->button_primary_label ?? 'About Me' }}</a>
                    <a href="{{ $profile?->button_secondary_url ?? '#' }}" target="_blank" class="btn-outline">{{ $profile?->button_secondary_label ?? 'Appdod Community' }}</a>
                </div>
            </div>
        </div>
    </section>

    <!-- About  -->
    <section id="about" class="about">
        <div class="container">
            <h2 class="section-title">About Me</h2>
            <div class="about-content">
                <p>{!! nl2br(e($profile?->about_paragraph_1)) !!}</p>
                <p>{!! nl2br(e($profile?->about_paragraph_2)) !!}</p>
                <div class="skills">
                    @foreach ($skills as $skill)
                        <div class="skill-item">
                            <i class="{{ $skill->icon }}"></i>
                            <h3>{{ $skill->title }}</h3>
                            <p>{{ $skill->description }}</p>
                        </div>
                    @endforeach
                </div>
                </div>
            </div>
        </div>
    </section>

<section id="projects" class="projects"></section>
<div class="project-slider-viewport" id="projectScroll">
<div class="portfolio-section">
    <span class="header-tag">Build Design</span>
    <h1 class="section-title">Map Build</h1>
    <p class="section-desc">Designing clean and user-friendly interfaces for Roblox experiences. Focusing on player retention and ease of use while being aesthetically pleasing.</p>

    <div class="slider-wrapper">
        <button class="nav-btn prev-btn" id="prevBtn">&#x276E;</button>

        @foreach ($projects as $project)
        <div class="project-card {{ $loop->first ? 'active' : '' }}">
            <div class="project-info">
                <span class="project-tag">{{ $project->tag }}</span>
                <h3>{{ $project->title }}</h3>
                <p>{{ $project->description }}</p>
                <ul class="project-features">
                    @foreach ($project->features ?? [] as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>
                @if ($project->link_url)
                    <a href="{{ $project->link_url }}" class="btn-case-study">{{ $project->link_label }}</a>
                @endif
            </div>
            <div class="project-media">
                <div class="main-image">
                    <img src="{{ asset('storage/'.$project->main_image) }}" alt="{{ $project->title }}" class="clickable-image">
                </div>
                <div class="thumbnail-gallery">
                    @foreach ($project->gallery ?? [] as $img)
                        <div class="thumb-image">
                            <img src="{{ asset('storage/'.$img) }}" alt="{{ $project->title }}" class="clickable-image">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach

        <button class="nav-btn next-btn" id="nextBtn">&#x276F;</button>
    </div>
</div>
</div>
<!-- Dots -->
<div class="project-dots">
    @foreach ($projects as $project)
        <span class="project-dot {{ $loop->first ? 'active' : '' }}" data-slide="{{ $loop->index }}"></span>
    @endforeach
</div>

<section id="contact" class="contact">
    <div class="container">

        <h2 class="section-title">{{ $profile?->order_title ?? 'Order ' }}</h2>
        <p class="contact-subtitle">{{ $profile?->order_subtitle }}</p>

        <div class="contact-cards">
            <div class="contact-card">
                <div class="contact-card-icon discord-icon">
                    <span class="discord-icon"><i class="fa-brands fa-discord"></i></span>
                </div>
                <h3>{{ $profile?->order_card_title ?? 'Order Now' }}</h3>
                <p>{{ $profile?->order_card_text }}</p>
                <a href="{{ $profile?->order_url ?? '#' }}" target="_blank">
                    {{ $profile?->order_button_label ?? 'Mulai Order' }}
                </a>
            </div>
        </div>

    </div>
</section>

<section id="socmed" class="contact socmed-section">
    <div class="container">
        <h2 class="section-title">{{ $profile?->socmed_title ?? 'Sosial Media' }}</h2>
        <p class="contact-subtitle">{{ $profile?->socmed_subtitle }}</p>

        <div class="contact-cards">
            @foreach ($socials as $social)
                <div class="contact-card">
                    <div class="contact-card-icon {{ $social->platform }}-icon">
                        <i class="fa-brands fa-{{ $social->platform }}"></i>
                    </div>
                    <h3>{{ ucfirst($social->platform) }}</h3>
                    <p>{{ $social->username }}</p>
                    <a href="{{ $social->url }}" target="_blank" rel="noopener">Kunjungi Profil</a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!--partnerkerja-->
<section class="support-section">
    <h5>DI DUKUNG OLEH</h5>
    <div class="support-logo">
        <img src="{{ asset('storage/images/sponsor.png') }}" alt="Supported By">
    </div>
</section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-top">
                <div class="footer-brand">
                    <h2>{{ mb_strtolower($profile?->name_main ?? '') }}{{ $profile?->name_accent }}.</span></h2>
                    <p>Professional Roblox Map Builder yang berdedikasi menciptakan dunia virtual berkualitas tinggi untuk komunitas Roblox Indonesia.</p>
                </div>

                <div class="footer-links">
                    <div class="footer-col">
                        <h4>Navigasi</h4>
                        <ul class="footer-nav-list">
                            <li><a href="#home">Home</a></li>
                            <li><a href="#about">Tentang Saya</a></li>
                            <li><a href="#projects">Project</a></li>
                            <li><a href="#socmed">Sosial Media</a></li>
                            <li><a href="#contact">Kontak</a></li>
                        </ul>
                    </div>

                    <div class="footer-col">
                        <h4>Layanan</h4>
                        <ul>
                            @foreach ($profile?->service_texts ?? [] as $service)
                                <li>{{ $service }}</li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="footer-col">
                        <h4>Sosial Media</h4>
                        <ul class="footer-social-list">
                            @foreach ($socials as $social)
                                <li>
                                    <a href="{{ $social->url }}" target="_blank" class="footer-social-link">
                                        <span class="footer-social-icon"><i class="fa-brands fa-{{ $social->platform }}"></i></span>
                                        <span class="footer-social-text">{{ $social->username }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="footer-divider"></div>

            <div class="footer-bottom">
                <p>{{ $profile?->footer_text }}</p>
                <p>Made with love for Roblox Community</p>
            </div>
        </div>
    </footer>

    <!-- Floating Chat Button + Popup -->
    <div class="chat-widget" id="chatWidget">
        <!-- Popup -->
        <div class="chat-popup" id="chatPopup">
            <div class="chat-popup-header">
                <div class="chat-popup-avatar">
                    <img src="profile 3.png" alt="Appdod">
                </div>
                <div>
                    <div class="chat-popup-name">{{ $profile?->name_main }}{{ $profile->name_accent }} </div>
                    <div class="chat-popup-status">Scripter</div>
                </div>
                <button class="chat-popup-close" id="chatClose" aria-label="Close">✕</button>
            </div>
            <div class="chat-popup-body">
                <p class="chat-popup-greeting">Halo! 👋</p>
                <p class="chat-popup-sub">Mau order map Roblox? Saya siap bantu wujudkan konsep kamu.</p>
                <div class="chat-popup-action">
                    <p class="chat-popup-action-label">Mulai percakapan</p>
                    <a href="https://discord.gg/AeqXtpbu98" target="_blank" class="chat-popup-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="16" height="16">
                            <path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028c.462-.63.874-1.295 1.226-1.994a.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/>
                        </svg>
                        Order di Discord
                    </a>
                </div>
            </div>
        </div>


        <!-- Toggle Button -->
        <button class="chat-toggle" id="chatToggle" aria-label="Chat">
            <!-- Icon chat (default) -->
            <svg class="chat-icon-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/>
            </svg>
            <!-- Icon close (saat popup terbuka) -->
            <svg class="chat-icon-close" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
            </svg>
        </button>
    </div>

        <!-- IMAGE MODAL -->
<div class="image-modal" id="imageModal">

    <button class="modal-close" id="modalClose">
        <i class="fas fa-times"></i>
    </button>

    <button class="modal-prev" id="modalPrev">
        <i class="fas fa-chevron-left"></i>
    </button>

    <img id="modalImage" src="" alt="Preview">

    <button class="modal-next" id="modalNext">
        <i class="fas fa-chevron-right"></i>
    </button>

</div>
    <script>
        window.TYPEWRITER_TEXTS = @json($profile?->typewriter_texts ?? []);
    </script>
    <script>
        {!! file_get_contents(resource_path('js/app.js')) !!}
    </script>
</body>
</html>
