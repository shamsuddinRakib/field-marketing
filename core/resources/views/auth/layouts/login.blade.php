@extends('auth.master')

@section('meta')
    <title>Sign In - {{ optional($companySettings)->name ?? config('app.name', 'Field Marketing') }}</title>
    <meta name="description" content="Sign in to Field Marketing Management System">
@endsection

@section('content')
    <style>
        .fmm-login-stage {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            overflow: hidden;
            background:
                radial-gradient(circle at 16% 20%, rgba(14, 165, 233, 0.28), transparent 38%),
                radial-gradient(circle at 84% 80%, rgba(16, 185, 129, 0.24), transparent 40%),
                linear-gradient(135deg, #06283d 0%, #0a4d68 52%, #088395 100%);
        }

        .fmm-bg-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0.22;
            pointer-events: none;
        }

        .fmm-login-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 20px;
            box-shadow: 0 24px 60px rgba(3, 24, 38, 0.38);
            padding: 36px 32px 30px;
        }

        @media (max-width: 575.98px) {
            .fmm-login-card {
                padding: 28px 20px 24px;
                border-radius: 16px;
            }
        }

        .fmm-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 14px;
            background: linear-gradient(135deg, #f0f9ff 0%, #ecfdf5 100%);
            border: 1px solid #bae6fd;
            margin-bottom: 18px;
        }

        .fmm-logo-wrap img {
            max-width: 180px;
            max-height: 54px;
            width: auto;
            height: auto;
            object-fit: contain;
        }

        .fmm-input-wrap {
            position: relative;
            margin-bottom: 16px;
        }

        .fmm-input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 19px;
            display: inline-flex;
            align-items: center;
            pointer-events: none;
            z-index: 3;
        }

        .fmm-input {
            width: 100%;
            height: 50px;
            padding: 10px 44px 10px 44px !important;
            border-radius: 12px !important;
            border: 1px solid #cbd5e1 !important;
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-size: 14px !important;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .fmm-input:focus {
            background-color: #ffffff !important;
            border-color: #0284c7 !important;
            box-shadow: 0 0 0 3.5px rgba(14, 165, 233, 0.16) !important;
            outline: none;
        }

        .fmm-eye-btn {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            cursor: pointer;
            font-size: 18px;
            z-index: 3;
            padding: 4px;
            transition: color 0.15s ease;
        }

        .fmm-eye-btn:hover {
            color: #0284c7;
        }

        .fmm-submit-btn {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(90deg, #0284c7 0%, #0d9488 100%);
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            letter-spacing: 0.2px;
            box-shadow: 0 10px 22px rgba(2, 132, 199, 0.28);
            transition: transform 0.15s ease, box-shadow 0.2s ease, opacity 0.2s ease;
        }

        .fmm-submit-btn:hover {
            opacity: 0.96;
            transform: translateY(-1px);
            box-shadow: 0 14px 26px rgba(2, 132, 199, 0.34);
            color: #ffffff;
        }

        .fmm-submit-btn:active {
            transform: translateY(0);
        }

        .fmm-secure-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 3px 10px;
            border-radius: 999px;
        }
    </style>

    <section class="fmm-login-stage">
        {{-- Field Marketing Territory & Network SVG Background --}}
        <svg class="fmm-bg-svg" viewBox="0 0 1440 900" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
            <defs>
                <pattern id="fmmGrid" width="44" height="44" patternUnits="userSpaceOnUse">
                    <path d="M 44 0 L 0 0 0 44" stroke="#38bdf8" stroke-opacity="0.35" stroke-width="0.7" />
                </pattern>
            </defs>
            <rect width="1440" height="900" fill="url(#fmmGrid)" />

            {{-- Territory Route Paths --}}
            <path d="M90 740 Q 280 510, 480 560 T 910 340 T 1340 190" stroke="#38bdf8" stroke-width="2" stroke-dasharray="7 7" />
            <path d="M120 210 Q 380 310, 620 200 T 1260 640" stroke="#34d399" stroke-width="1.8" stroke-dasharray="6 6" />
            <path d="M240 820 Q 540 690, 760 720 T 1320 460" stroke="#7dd3fc" stroke-width="1.4" stroke-dasharray="5 7" />

            {{-- Network Nodes --}}
            <circle cx="90" cy="740" r="8" fill="#38bdf8" />
            <circle cx="480" cy="560" r="9" fill="#34d399" />
            <circle cx="910" cy="340" r="8" fill="#38bdf8" />
            <circle cx="1340" cy="190" r="10" fill="#34d399" />
            <circle cx="120" cy="210" r="7" fill="#38bdf8" />
            <circle cx="620" cy="200" r="7" fill="#34d399" />
            <circle cx="1260" cy="640" r="9" fill="#38bdf8" />

            {{-- Subtle Location Pin Motifs --}}
            <path d="M190 470c0-20 16-36 36-36s36 16 36 36c0 27-36 58-36 58s-36-31-36-58z" stroke="#38bdf8" stroke-width="2" />
            <circle cx="226" cy="470" r="11" stroke="#38bdf8" stroke-width="2" />

            <path d="M1160 320c0-22 18-40 40-40s40 18 40 40c0 30-40 64-40 64s-40-34-40-64z" stroke="#34d399" stroke-width="2" />
            <circle cx="1200" cy="320" r="12" stroke="#34d399" stroke-width="2" />
        </svg>

        <div class="fmm-login-card">
            <div class="text-center mb-24">
                <a href="{{ url('/') }}" class="fmm-logo-wrap text-decoration-none">
                    @php
                        $logoUrl = optional($companySettings)->logo
                            ? image($companySettings->logo)
                            : asset('theme/admin/assets/images/logo1.png');
                    @endphp
                    <img src="{{ $logoUrl }}" alt="Logo">
                </a>
                <h4 class="fw-bold mb-6 text-neutral-900" style="font-size: 22px;">Sign In to your Account</h4>
                <p class="mb-0 text-secondary-light text-sm">Welcome back! Please enter your details</p>
            </div>

            @if (session('fw_block_msg'))
                <div class="alert alert-danger py-10 px-14 radius-10 text-sm mb-16">
                    {{ session('fw_block_msg') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-10 px-14 radius-10 text-sm mb-16">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('backend.login.action') }}">
                {{-- CSRF Token --}}
                @csrf

                <div class="fmm-input-wrap">
                    <span class="fmm-input-icon">
                        <iconify-icon icon="mage:email"></iconify-icon>
                    </span>
                    <input type="text" name="identifier" value="{{ old('identifier') }}"
                        class="form-control fmm-input" placeholder="Email or Phone" autocomplete="username" required>
                </div>

                <div class="fmm-input-wrap mb-16">
                    <span class="fmm-input-icon">
                        <iconify-icon icon="solar:lock-password-outline"></iconify-icon>
                    </span>
                    <input type="password" name="password" class="form-control fmm-input"
                        id="your-password" placeholder="Password" autocomplete="current-password" required>
                    <span class="toggle-password ri-eye-line fmm-eye-btn" data-toggle="#your-password"
                        title="Show / Hide Password"></span>
                </div>

                <div class="d-flex align-items-center justify-content-between gap-2 mb-24">
                    <div class="form-check style-check d-flex align-items-center m-0">
                        <input class="form-check-input border border-neutral-300" type="checkbox" name="remember"
                            value="1" id="remeber" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label text-sm text-secondary-light" for="remeber">Remember me</label>
                    </div>
                    <span class="fmm-secure-pill">
                        <iconify-icon icon="solar:shield-check-outline" class="text-sm"></iconify-icon>
                        Field Portal
                    </span>
                </div>

                <button type="submit" class="btn fmm-submit-btn">
                    Sign In
                </button>

                <div class="mt-24 text-center text-sm">
                    <p class="mb-0 text-secondary-light">
                        Don’t have an account?
                        <a href="{{ route('backend.register') }}" class="text-primary-600 fw-semibold ms-1">Sign Up</a>
                    </p>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('script')
    <script src="{{ asset('theme/admin/assets/plugins/sweetalert/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('theme/admin/assets/plugins/sweetalert/sweetalerts.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            // Toggle Password Visibility
            $('.toggle-password').on('click', function() {
                const target = $(this).data('toggle');
                const input = $(target);

                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    $(this).removeClass('ri-eye-line').addClass('ri-eye-off-line');
                } else {
                    input.attr('type', 'password');
                    $(this).removeClass('ri-eye-off-line').addClass('ri-eye-line');
                }
            });
        });
    </script>
@endsection
