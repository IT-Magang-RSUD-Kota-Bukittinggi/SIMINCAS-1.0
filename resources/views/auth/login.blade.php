<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Login — RSUD Kota Bukittinggi</title>

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Google Fonts: Plus Jakarta Sans & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />

  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            heading: ['"Plus Jakarta Sans"', 'sans-serif'],
            sans: ['"Inter"', 'sans-serif'],
          },
          colors: {
            canvas: '#ECEFF3',
            surface: '#FFFFFF',
            borderline: '#DDE3EA',
            rsud: {
              dark: '#2F6F9F',
              primary: '#3B82B6',
              medium: '#4B9CD3',
              soft: '#A6C8E0',
              tint: '#EFF6FB',
            },
            ink: {
              primary: '#182430',
              secondary: '#526375',
              muted: '#7B8A9B',
            }
          }
        }
      }
    };
  </script>

  <style>
    body {
      background-color: #F4F6F8;
      background-image: radial-gradient(#CBD5E1 0.8px, transparent 0.8px);
      background-size: 24px 24px;
      color: #182430;
      -webkit-font-smoothing: antialiased;
    }

    @keyframes fadeSlideUp {
      from {
        opacity: 0;
        transform: translateY(14px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .animate-in-1 { animation: fadeSlideUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.05s both; }
    .animate-in-2 { animation: fadeSlideUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.15s both; }
    .animate-in-3 { animation: fadeSlideUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.25s both; }
    .animate-in-4 { animation: fadeSlideUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.35s both; }

    .squircle-track {
      transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
      will-change: transform;
    }

    .squircle-stage {
      position: relative;
      width: 290px;
      height: 270px;
    }

    @media (min-width: 640px) {
      .squircle-stage {
        width: 356px;
        height: 300px;
      }
    }

    .squircle-card {
      position: absolute;
      top: 50%;
      width: 224px;
      height: 236px;
      border-radius: 36%;
      cursor: pointer;
      user-select: none;
      transition:
        transform 0.62s cubic-bezier(0.22, 1, 0.36, 1),
        opacity 0.45s cubic-bezier(0.22, 1, 0.36, 1),
        filter 0.45s cubic-bezier(0.22, 1, 0.36, 1),
        box-shadow 0.5s cubic-bezier(0.22, 1, 0.36, 1),
        background-color 0.4s ease;
      will-change: transform, opacity, filter;
      outline: none;
    }

    @media (min-width: 640px) {
      .squircle-card {
        width: 256px;
        height: 266px;
      }
    }

    .squircle-card:focus-visible {
      box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.45), 0 22px 42px -18px rgba(24, 36, 48, 0.28);
    }

    .squircle-slot-left { left: 0; }
    .squircle-slot-right { right: 0; }

    .squircle-card.is-front {
      z-index: 20;
      opacity: 1;
      filter: blur(0px);
      transform: translate3d(0, -50%, 0) scale(1);
    }

    .squircle-slot-left.is-back {
      z-index: 10;
      opacity: 0.78;
      filter: blur(1px);
      transform: translate3d(-16px, -50%, 0) scale(0.86);
    }

    .squircle-slot-right.is-back {
      z-index: 10;
      opacity: 0.78;
      filter: blur(1px);
      transform: translate3d(16px, -50%, 0) scale(0.86);
    }

    .squircle-slot-left.is-back:hover {
      opacity: 0.92;
      filter: blur(0px);
      transform: translate3d(-10px, -50%, 0) scale(0.89);
    }

    .squircle-slot-right.is-back:hover {
      opacity: 0.92;
      filter: blur(0px);
      transform: translate3d(10px, -50%, 0) scale(0.89);
    }

    .squircle-content {
      transition: opacity 0.35s ease, transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .squircle-card.is-back .squircle-content {
      opacity: 0.45;
      transform: scale(0.95);
    }

    .squircle-card.is-front .squircle-content {
      opacity: 1;
      transform: scale(1);
    }

    @keyframes gentleFloat {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-4px); }
    }

    .float-subtle {
      animation: gentleFloat 6s ease-in-out infinite;
    }

    .input-shell:focus-within {
      border-color: #3B82B6;
      box-shadow: 0 0 0 3px rgba(59, 130, 182, 0.14);
    }

    .input-shell.is-error {
      border-color: #DC2626;
      box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .btn-spinner {
      animation: spin 0.75s linear infinite;
    }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
      }
    }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-10 font-sans">

  <main class="w-full max-w-[980px] mx-auto">
    <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-10 lg:gap-14">

      <!-- PANEL KIRI: Identitas & Dua Bentuk Squircle Bertumpuk -->
      <section
        id="brandPanel"
        class="lg:col-span-6 flex flex-col items-center text-center select-none px-2 py-4"
        aria-label="Identitas RSUD Kota Bukittinggi"
      >
        <header class="animate-in-1 mb-6 sm:mb-7">
          <h1 class="font-heading text-[26px] sm:text-[32px] font-bold tracking-[-0.025em] text-ink-primary leading-tight">
            RSUD Kota Bukittinggi
          </h1>
          <p class="mt-1.5 text-[13px] sm:text-[14px] font-medium text-ink-secondary">
            Sistem Informasi Manajemen Rumah Sakit
          </p>
        </header>

        <div id="squircleParallaxWrap" class="squircle-track float-subtle">
          <div
            id="squircleStage"
            class="squircle-stage flex items-center justify-center"
            role="region"
            aria-label="Kartu informasi RSUD Kota Bukittinggi yang dapat ditukar"
          >
            <!-- Squircle 1 -->
            <div
              id="cardLogo"
              class="squircle-card squircle-slot-left is-front bg-[#5DA9D6] border border-white/35 flex flex-col items-center justify-center px-5 py-6 text-white"
              style="box-shadow: 0 22px 38px -18px rgba(37, 99, 148, 0.42);"
              role="button"
              tabindex="0"
              aria-pressed="true"
              aria-label="Tampilkan Profil dan Logo RSUD Kota Bukittinggi"
            >
              <div class="squircle-content flex flex-col items-center text-center">
                <div class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl bg-white/95 border border-white flex items-center justify-center shadow-sm mb-3">
                  <svg class="w-11 h-11 sm:w-12 sm:h-12" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="4" y="4" width="56" height="56" rx="16" fill="#EFF6FB" stroke="#CFE3F2" stroke-width="1.5"/>
                    <path d="M27 16h10v11h11v10H37v11H27V37H16V27h11V16Z" fill="#0F766E" opacity="0.14"/>
                    <path d="M27 16h10v11h11v10H37v11H27V37H16V27h11V16Z" stroke="#0F766E" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M26 24l6-5 6 5" stroke="#1E4766" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="28" y="25" width="8" height="20" rx="1.5" fill="#1E4766"/>
                    <circle cx="32" cy="31" r="2.2" fill="#FFFFFF"/>
                    <path d="M32 30.1V31l.8.6" stroke="#1E4766" stroke-width="0.9" stroke-linecap="round"/>
                    <path d="M25.5 45h13" stroke="#1E4766" stroke-width="2" stroke-linecap="round"/>
                  </svg>
                </div>

                <h2 class="font-heading text-[15px] sm:text-[17px] font-bold tracking-[-0.015em] text-white leading-snug">
                  RSUD Kota Bukittinggi
                </h2>
                <p class="mt-1 text-[11px] sm:text-[11.5px] leading-snug text-white/90 max-w-[175px]">
                  Pelayanan Kesehatan Terpadu &amp; Profesional
                </p>

                <span class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/90 text-[#0F766E] text-[10.5px] font-semibold tracking-wide">
                  <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5"/>
                  </svg>
                  Terakreditasi Paripurna
                </span>
              </div>
            </div>

            <!-- Squircle 2 -->
            <div
              id="cardInfo"
              class="squircle-card squircle-slot-right is-back bg-[#A8CAE0] border border-white/50 flex flex-col items-center justify-center px-5 py-6 text-[#13324A]"
              style="box-shadow: 0 20px 36px -18px rgba(24, 36, 48, 0.24);"
              role="button"
              tabindex="0"
              aria-pressed="false"
              aria-label="Tampilkan Informasi Layanan dan IGD 24 Jam"
            >
              <div class="squircle-content w-full max-w-[196px] text-left space-y-2.5">
                <div class="flex items-center justify-between border-b border-[#13324A]/15 pb-1.5">
                  <span class="font-heading text-[12px] font-bold uppercase tracking-wider text-[#13324A]">
                    Layanan &amp; IGD
                  </span>
                  <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-900 bg-white/75 px-2 py-0.5 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Online
                  </span>
                </div>

                <div class="flex items-start gap-2">
                  <span class="mt-0.5 w-6 h-6 rounded-lg bg-white/80 flex items-center justify-center text-rose-600 shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                  </span>
                  <div class="min-w-0">
                    <p class="text-[10.5px] font-semibold uppercase tracking-wide text-[#1E4766]">IGD 24 Jam</p>
                    <p class="text-[12.5px] font-bold tabular-nums text-[#13324A] leading-tight">(0752) 123-456</p>
                  </div>
                </div>

                <div class="flex items-start gap-2">
                  <span class="mt-0.5 w-6 h-6 rounded-lg bg-white/80 flex items-center justify-center text-[#0F766E] shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                    </svg>
                  </span>
                  <div class="min-w-0">
                    <p class="text-[10.5px] font-semibold uppercase tracking-wide text-[#1E4766]">Poliklinik</p>
                    <p class="text-[11px] font-medium text-[#13324A] leading-tight tabular-nums">Sen–Sab, 07.30–14.00 WIB</p>
                  </div>
                </div>

                <div class="flex items-start gap-2">
                  <span class="mt-0.5 w-6 h-6 rounded-lg bg-white/80 flex items-center justify-center text-[#2563EB] shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                    </svg>
                  </span>
                  <div class="min-w-0">
                    <p class="text-[10.5px] font-semibold uppercase tracking-wide text-[#1E4766]">Lokasi</p>
                    <p class="text-[11px] font-medium text-[#13324A] leading-tight">Bukittinggi, Sumbar</p>
                  </div>
                </div>

                <div class="pt-1 flex items-center gap-1.5 text-[10.5px] font-semibold text-[#1E4766]">
                  <svg class="w-3.5 h-3.5 text-[#0F766E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                  </svg>
                  <span>SIMRS Online &amp; BPJS</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="animate-in-3 mt-6 sm:mt-7 flex flex-col items-center gap-2.5">
          <div
            class="inline-flex items-center p-1 rounded-full bg-white border border-borderline shadow-sm"
            role="tablist"
            aria-label="Pilih tampilan kartu"
          >
            <button
              type="button"
              id="switchLogoBtn"
              role="tab"
              aria-selected="true"
              class="min-h-[36px] px-4 rounded-full text-[12.5px] font-semibold transition-all duration-200 bg-[#0F766E] text-white cursor-pointer"
            >
              Profil RS
            </button>
            <button
              type="button"
              id="switchInfoBtn"
              role="tab"
              aria-selected="false"
              class="min-h-[36px] px-4 rounded-full text-[12.5px] font-semibold transition-all duration-200 text-ink-secondary hover:text-ink-primary cursor-pointer"
            >
              Layanan &amp; IGD
            </button>
          </div>

          <p id="switchHint" class="text-[11.5px] text-ink-muted transition-opacity duration-500">
            Klik kartu biru atau gunakan tombol panah untuk menukar tampilan
          </p>
        </div>
      </section>

      <!-- PANEL KANAN: Kartu Form Login -->
      <section class="lg:col-span-6 w-full max-w-[440px] mx-auto animate-in-2">
        <div class="bg-surface border border-borderline rounded-2xl p-6 sm:p-8 shadow-[0_10px_30px_-15px_rgba(24,36,48,0.08)]">

          <div class="mb-6">
            <h2 class="font-heading text-[20px] sm:text-[22px] font-bold text-ink-primary tracking-[-0.015em]">
              Portal Pegawai &amp; Admin
            </h2>
            <p class="mt-1 text-[13.5px] text-ink-secondary leading-relaxed">
              Masuk ke SIMINCAS RSUD Kota Bukittinggi menggunakan username terdaftar.
            </p>
          </div>

          <!-- Session Status (Breeze) -->
          @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-[13px] text-emerald-800" role="status">
              {{ session('status') }}
            </div>
          @endif

          <!-- Notifikasi Info (mis. klik Lupa kata sandi) -->
          <div
            id="alertBox"
            class="hidden mb-5 rounded-xl border border-rsud-soft bg-rsud-tint px-3.5 py-3 text-[13px] leading-snug text-rsud-dark flex items-start gap-2.5"
            role="alert"
            aria-live="polite"
          >
            <svg class="w-4 h-4 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
            </svg>
            <span id="alertMessage"></span>
          </div>

          <!-- Form Login Laravel Breeze -->
          <form id="loginForm" method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <!-- Field: Username -->
            <div>
              <label for="username" class="block text-[13px] font-medium text-ink-primary mb-1.5">
                Username
              </label>
              <div
                id="usernameShell"
                class="input-shell flex items-center bg-[#F8FAFC] border border-borderline rounded-xl px-3.5 h-[46px] transition-all duration-150 @error('username') is-error @enderror"
              >
                <svg class="w-[18px] h-[18px] text-ink-muted shrink-0 mr-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
                <input
                  id="username"
                  name="username"
                  type="text"
                  value="{{ old('username') }}"
                  autocomplete="username"
                  autofocus
                  required
                  placeholder="contoh: superadmin"
                  class="w-full bg-transparent text-[14px] text-ink-primary placeholder:text-ink-muted focus:outline-none"
                />
              </div>
              @error('username')
                <p class="mt-1.5 text-[12px] text-red-600 font-medium">{{ $message }}</p>
              @enderror
            </div>

            <!-- Field: Password -->
            <div>
              <label for="password" class="block text-[13px] font-medium text-ink-primary mb-1.5">
                Kata Sandi
              </label>
              <div
                id="passwordShell"
                class="input-shell flex items-center bg-[#F8FAFC] border border-borderline rounded-xl px-3.5 h-[46px] transition-all duration-150 @error('password') is-error @enderror"
              >
                <svg class="w-[18px] h-[18px] text-ink-muted shrink-0 mr-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <input
                  id="password"
                  name="password"
                  type="password"
                  autocomplete="current-password"
                  required
                  placeholder="Masukkan kata sandi"
                  class="w-full bg-transparent text-[14px] text-ink-primary placeholder:text-ink-muted focus:outline-none"
                />
                <button
                  type="button"
                  id="togglePassword"
                  class="ml-2 p-1 rounded-lg text-ink-muted hover:text-ink-primary hover:bg-slate-200/60 transition-colors focus:outline-none"
                  aria-label="Tampilkan kata sandi"
                  aria-pressed="false"
                >
                  <svg id="eyeIcon" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                </button>
              </div>
              @error('password')
                <p class="mt-1.5 text-[12px] text-red-600 font-medium">{{ $message }}</p>
              @enderror
            </div>

            <!-- Baris Opsi -->
            <div class="flex items-center justify-between pt-1 pb-2 text-[13px]">
              <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none text-ink-secondary hover:text-ink-primary transition-colors">
                <input
                  id="remember_me"
                  name="remember"
                  type="checkbox"
                  value="1"
                  @checked(old('remember'))
                  class="w-4 h-4 rounded border-borderline text-rsud-primary accent-[#3B82B6] cursor-pointer"
                />
                <span>Ingat perangkat ini</span>
              </label>

              @if (Route::has('password.request'))
                <a
                  href="{{ route('password.request') }}"
                  class="font-medium text-rsud-primary hover:text-rsud-dark hover:underline underline-offset-4 transition-colors"
                >
                  Lupa kata sandi?
                </a>
              @else
                <a
                  href="#lupa-sandi"
                  id="forgotLink"
                  class="font-medium text-rsud-primary hover:text-rsud-dark hover:underline underline-offset-4 transition-colors"
                >
                  Lupa kata sandi?
                </a>
              @endif
            </div>

            <!-- Tombol Login -->
            <button
              type="submit"
              id="submitBtn"
              class="w-full h-[52px] rounded-xl bg-rsud-primary hover:bg-rsud-dark active:scale-[0.985] text-white font-heading font-semibold text-[15px] tracking-[0.01em] transition-all duration-150 flex items-center justify-center gap-2.5 shadow-[0_8px_18px_-8px_rgba(59,130,182,0.55)] cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
            >
              <span id="btnSpinner" class="hidden w-4 h-4 border-2 border-white/35 border-t-white rounded-full btn-spinner"></span>
              <span id="btnText">Login</span>
            </button>
          </form>

          <div class="mt-6 pt-5 border-t border-borderline/80 flex items-center justify-between text-[12px] text-ink-muted">
            <span>Butuh bantuan akses?</span>
            <span class="font-medium text-ink-secondary">Unit IT &amp; SIMRS (Ext. 104)</span>
          </div>
        </div>

        <p class="animate-in-4 mt-5 text-center text-[12px] text-ink-muted tabular-nums">
          &copy; {{ date('Y') }} RSUD Kota Bukittinggi &bull; SIMINCAS
        </p>
      </section>

    </div>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      // 1. Switchable 2 Squircle Cards + Keyboard Support
      const cardLogo = document.getElementById('cardLogo');
      const cardInfo = document.getElementById('cardInfo');
      const switchLogoBtn = document.getElementById('switchLogoBtn');
      const switchInfoBtn = document.getElementById('switchInfoBtn');
      const switchHint = document.getElementById('switchHint');

      let activeSlide = 'logo';
      let hintDismissed = false;

      function setActiveSlide(target) {
        activeSlide = target;
        const isLogoActive = target === 'logo';

        cardLogo.classList.toggle('is-front', isLogoActive);
        cardLogo.classList.toggle('is-back', !isLogoActive);
        cardLogo.setAttribute('aria-pressed', String(isLogoActive));

        cardInfo.classList.toggle('is-front', !isLogoActive);
        cardInfo.classList.toggle('is-back', isLogoActive);
        cardInfo.setAttribute('aria-pressed', String(!isLogoActive));

        if (isLogoActive) {
          switchLogoBtn.setAttribute('aria-selected', 'true');
          switchLogoBtn.classList.add('bg-[#0F766E]', 'text-white');
          switchLogoBtn.classList.remove('text-ink-secondary', 'hover:text-ink-primary');

          switchInfoBtn.setAttribute('aria-selected', 'false');
          switchInfoBtn.classList.remove('bg-[#0F766E]', 'text-white');
          switchInfoBtn.classList.add('text-ink-secondary', 'hover:text-ink-primary');
        } else {
          switchInfoBtn.setAttribute('aria-selected', 'true');
          switchInfoBtn.classList.add('bg-[#0F766E]', 'text-white');
          switchInfoBtn.classList.remove('text-ink-secondary', 'hover:text-ink-primary');

          switchLogoBtn.setAttribute('aria-selected', 'false');
          switchLogoBtn.classList.remove('bg-[#0F766E]', 'text-white');
          switchLogoBtn.classList.add('text-ink-secondary', 'hover:text-ink-primary');
        }

        if (!hintDismissed && switchHint) {
          hintDismissed = true;
          switchHint.style.opacity = '0.45';
        }
      }

      cardLogo.addEventListener('click', () => setActiveSlide(activeSlide === 'logo' ? 'info' : 'logo'));
      cardInfo.addEventListener('click', () => setActiveSlide(activeSlide === 'info' ? 'logo' : 'info'));
      switchLogoBtn.addEventListener('click', () => setActiveSlide('logo'));
      switchInfoBtn.addEventListener('click', () => setActiveSlide('info'));

      [cardLogo, cardInfo].forEach((card) => {
        card.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            setActiveSlide(activeSlide === 'logo' ? 'info' : 'logo');
          } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setActiveSlide('info');
          } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setActiveSlide('logo');
          }
        });
      });

      // 2. Parallax Halus pada Stage Squircle
      const brandPanel = document.getElementById('brandPanel');
      const squircleParallaxWrap = document.getElementById('squircleParallaxWrap');

      if (brandPanel && squircleParallaxWrap && window.matchMedia('(pointer: fine)').matches) {
        brandPanel.addEventListener('mousemove', (e) => {
          const rect = brandPanel.getBoundingClientRect();
          const x = (e.clientX - rect.left) / rect.width - 0.5;
          const y = (e.clientY - rect.top) / rect.height - 0.5;
          squircleParallaxWrap.style.transform = `translate3d(${x * 12}px, ${y * 10}px, 0)`;
        });

        brandPanel.addEventListener('mouseleave', () => {
          squircleParallaxWrap.style.transform = 'translate3d(0px, 0px, 0)';
        });
      }

      // 3. Toggle Tampilkan / Sembunyikan Kata Sandi
      const passwordInput = document.getElementById('password');
      const togglePasswordBtn = document.getElementById('togglePassword');
      const eyeIcon = document.getElementById('eyeIcon');

      togglePasswordBtn.addEventListener('click', () => {
        const isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        togglePasswordBtn.setAttribute('aria-pressed', String(isHidden));
        togglePasswordBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

        eyeIcon.innerHTML = isHidden
          ? `<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>`
          : `<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>`;
      });

      // 4. Info Lupa Kata Sandi (jika route tidak aktif)
      const forgotLink = document.getElementById('forgotLink');
      const alertBox = document.getElementById('alertBox');
      const alertMessage = document.getElementById('alertMessage');

      if (forgotLink && alertBox && alertMessage) {
        forgotLink.addEventListener('click', (e) => {
          e.preventDefault();
          alertMessage.textContent = 'Untuk reset kata sandi akun pegawai, silakan hubungi Unit IT & SIMRS melalui Ext. 104.';
          alertBox.classList.remove('hidden');
        });
      }

      // 5. Loading State saat Submit ke Laravel (tanpa preventDefault)
      const form = document.getElementById('loginForm');
      const submitBtn = document.getElementById('submitBtn');
      const btnSpinner = document.getElementById('btnSpinner');
      const btnText = document.getElementById('btnText');

      form.addEventListener('submit', () => {
        submitBtn.disabled = true;
        btnSpinner.classList.remove('hidden');
        btnText.textContent = 'Memverifikasi...';
      });
    });
  </script>
</body>
</html>