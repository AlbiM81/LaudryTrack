<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3efe7">
    <meta name="description" content="Pantau status cucian dan kelola pesanan laundry dengan LaundryTrack.">
    <title>LaundryTrack - Pantau cucian dengan mudah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page">
    <header class="landing-header">
        <div class="landing-header-inner">
            <a class="landing-brand" href="{{ route('home') }}" aria-label="LaundryTrack beranda">
                <span class="landing-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <rect x="3.5" y="3.5" width="17" height="17" rx="4"></rect>
                        <circle cx="12" cy="13" r="4.25"></circle>
                        <circle class="landing-brand-dot" cx="17.25" cy="7.5" r="0.8"></circle>
                    </svg>
                </span>
                LaundryTrack
            </a>
            <nav class="landing-nav" aria-label="Navigasi utama">
                <a href="#track">Lacak pesanan</a>
                <a href="#features">Fitur</a>
                <a href="#services">Layanan</a>
                <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
            </nav>
        </div>
    </header>

    <main class="landing-container">
        <section class="landing-hero" id="track" aria-labelledby="landing-title">
            <div class="landing-copy">
                <p class="landing-eyebrow">LAUNDRY DALAM GENGGAMAN</p>
                <h1 id="landing-title">Kelola pesanan laundry dengan lebih mudah.</h1>
                <p class="landing-description">
                    Pencatatan digital membantu kasir dan pemilik mengelola operasional laundry dengan lebih rapi.
                </p>

                <div class="landing-track-form">
                    <label for="tracking-code">Kode order di nota Anda</label>
                    <div class="landing-track-controls">
                        <input
                            id="tracking-code"
                            name="order_code"
                            type="text"
                            autocomplete="off"
                            placeholder="Pelacakan segera tersedia"
                            maxlength="64"
                            disabled
                        >
                        <button type="button" disabled>Segera hadir</button>
                    </div>
                    <p class="landing-track-help">Pelacakan pesanan belum tersedia.</p>
                </div>
            </div>

            <aside class="landing-preview" aria-label="Contoh status pesanan">
                <div class="landing-preview-card">
                    <div class="landing-preview-heading">
                        <div>
                            <span class="landing-preview-label">CONTOH KODE ORDER</span>
                            <strong>ORD-••••••</strong>
                        </div>
                        <span class="landing-status landing-status-processing">Diproses</span>
                    </div>
                    <div class="landing-preview-divider"></div>
                    <ol class="landing-preview-progress" aria-label="Contoh progres pesanan">
                        <li class="is-done">Pesanan diterima</li>
                        <li class="is-current">Sedang diproses</li>
                        <li>Siap diambil</li>
                        <li>Sudah diambil</li>
                    </ol>
                    <p class="landing-preview-note">Contoh tampilan pelacakan pesanan</p>
                </div>
                <span class="landing-preview-decoration" aria-hidden="true"></span>
            </aside>
        </section>

        <section class="landing-audiences" id="features" aria-label="Fitur untuk setiap peran">
            <article class="landing-audience-card">
                <span class="landing-card-number">01</span>
                <h2>Untuk pelanggan</h2>
                <p>Fitur untuk melihat status pesanan menggunakan kode pada nota akan segera hadir.</p>
            </article>
            <article class="landing-audience-card">
                <span class="landing-card-number">02</span>
                <h2>Untuk kasir</h2>
                <p>Catat pesanan baru, perbarui status cucian, dan cari pesanan dengan cepat.</p>
            </article>
            <article class="landing-audience-card">
                <span class="landing-card-number">03</span>
                <h2>Untuk pemilik</h2>
                <p>Pantau pesanan dan aktivitas usaha dari dashboard dalam satu tempat.</p>
            </article>
        </section>

        <section class="landing-services" id="services" aria-labelledby="landing-services-title">
            <div>
                <p class="landing-eyebrow">LEBIH RAPI, LEBIH MUDAH</p>
                <h2 id="landing-services-title">Semua pesanan tercatat dengan jelas.</h2>
            </div>
            <p>
                Informasi layanan, berat, total, dan status pesanan tersimpan dalam satu alur kerja yang mudah digunakan kasir dan pemilik.
            </p>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container">
            <span>LaundryTrack</span>
            <a href="{{ route('login') }}">Masuk untuk mengelola pesanan</a>
        </div>
    </footer>
</body>
</html>
