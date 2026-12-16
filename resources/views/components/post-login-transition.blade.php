@props(['name' => ''])

@php
    $firstName = trim(\Illuminate\Support\Str::before(trim($name), ' '));
@endphp

<div class="sigap-welcome" data-post-login-transition aria-hidden="true">
    <svg class="sigap-welcome__contours" viewBox="0 0 800 800" fill="none" focusable="false" aria-hidden="true">
        <g stroke="#D2002F" stroke-width="1.5" stroke-linecap="round">
            <path stroke-opacity=".40" d="M400 262c62-4 118 38 122 100s-52 100-120 104-120-38-124-100 60-100 122-104Z"/>
            <path stroke-opacity=".28" d="M400 196c92-6 170 54 176 154s-76 162-174 168-172-66-178-166 84-150 176-156Z"/>
            <path stroke-opacity=".19" d="M400 130c124-8 226 70 234 210s-104 234-232 242-228-96-236-236 110-208 234-216Z"/>
            <path stroke-opacity=".12" d="M400 64c156-10 282 86 292 266s-132 306-290 316-284-124-294-304 136-268 292-278Z"/>
        </g>
    </svg>

    <div class="sigap-welcome__content">
        <img
            class="sigap-welcome__logo"
            src="{{ asset('images/SigapBencanaLogo.png') }}"
            alt=""
            width="132"
            height="31">
        <p class="sigap-welcome__greeting">
            @if ($firstName !== '')
                Selamat datang, {{ $firstName }}
            @else
                Selamat datang
            @endif
        </p>
        <p class="sigap-welcome__tagline">Bersama kita lebih siap.</p>
        <span class="sigap-welcome__rule" aria-hidden="true"></span>
    </div>

    <noscript>
        <style>.sigap-welcome { display: none; }</style>
    </noscript>

    <script>
        (function () {
            var overlay = document.currentScript.closest('[data-post-login-transition]');
            if (!overlay) {
                return;
            }

            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var hold = reducedMotion ? 700 : 1850;
            var exit = reducedMotion ? 0 : 560;

            setTimeout(function () {
                overlay.classList.add('is-leaving');
            }, hold);

            setTimeout(function () {
                overlay.remove();
            }, hold + exit + 60);
        })();
    </script>
</div>

<style>
    .sigap-welcome {
        position: fixed;
        inset: 0;
        z-index: 5000;
        display: grid;
        place-items: center;
        overflow: hidden;
        background: #ffffff;
        color: #1f2937;
        font-family: Poppins, ui-sans-serif, system-ui, sans-serif;
        transition: opacity 560ms ease-out;
        animation: sigap-welcome-guard 1ms linear 3600ms forwards;
    }

    .sigap-welcome.is-leaving {
        opacity: 0;
        pointer-events: none;
    }

    .sigap-welcome__contours {
        position: absolute;
        top: 50%;
        left: 50%;
        width: min(86vw, 760px);
        height: min(86vw, 760px);
        opacity: 0;
        animation: sigap-welcome-contours 1300ms cubic-bezier(0.16, 1, 0.3, 1) 60ms both;
    }

    .sigap-welcome__content {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        max-width: min(90vw, 520px);
        padding: 24px;
        text-align: center;
    }

    .sigap-welcome__logo {
        width: auto;
        height: 34px;
        opacity: 0;
        animation: sigap-welcome-rise 520ms cubic-bezier(0.16, 1, 0.3, 1) 100ms both;
    }

    .sigap-welcome__greeting {
        margin: 22px 0 0;
        font-size: clamp(1.35rem, 4.2vw, 1.75rem);
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: -0.01em;
        overflow-wrap: anywhere;
        opacity: 0;
        animation: sigap-welcome-rise 560ms cubic-bezier(0.16, 1, 0.3, 1) 280ms both;
    }

    .sigap-welcome__tagline {
        margin: 8px 0 0;
        color: #4b5563;
        font-size: 0.875rem;
        line-height: 1.5;
        opacity: 0;
        animation: sigap-welcome-rise 560ms cubic-bezier(0.16, 1, 0.3, 1) 400ms both;
    }

    .sigap-welcome__rule {
        width: 44px;
        height: 2px;
        margin-top: 18px;
        border-radius: 999px;
        background: #d2002f;
        opacity: 0;
        animation: sigap-welcome-rule 580ms cubic-bezier(0.16, 1, 0.3, 1) 540ms both;
    }

    @keyframes sigap-welcome-contours {
        from {
            opacity: 0;
            transform: translate(-50%, -50%) scale(0.88);
        }
        to {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1.03);
        }
    }

    @keyframes sigap-welcome-rise {
        from {
            opacity: 0;
            transform: translate3d(0, 10px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes sigap-welcome-rule {
        from {
            opacity: 0;
            transform: scaleX(0.3);
        }
        to {
            opacity: 1;
            transform: scaleX(1);
        }
    }

    @keyframes sigap-welcome-guard {
        to {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .sigap-welcome {
            transition: none;
            animation: sigap-welcome-guard 1ms linear 1500ms forwards;
        }

        .sigap-welcome__contours {
            display: none;
        }

        .sigap-welcome__logo,
        .sigap-welcome__greeting,
        .sigap-welcome__tagline,
        .sigap-welcome__rule {
            opacity: 1;
            transform: none;
            animation: none;
        }
    }
</style>
