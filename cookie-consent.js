// js/cookie-consent.js
document.addEventListener('DOMContentLoaded', function() {
    if (localStorage.getItem('concerthub_cookie_consent') === 'accepted') return;

    const banner = document.createElement('div');
    banner.id = 'cookie-consent-banner';
    banner.innerHTML = `
        <div class="cookie-content">
            <p>🍪 We use cookies to enhance your experience. By continuing to visit this site you agree to our use of cookies.</p>
            <button id="accept-cookies" class="btn-cookie">Accept All Cookies</button>
        </div>
    `;
    banner.style.cssText = `
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(26,26,46,0.95);
        backdrop-filter: blur(12px);
        border-top: 1px solid #6c63ff;
        color: white;
        padding: 15px 20px;
        z-index: 9999;
        font-family: 'Inter', sans-serif;
        text-align: center;
        box-shadow: 0 -5px 20px rgba(0,0,0,0.3);
    `;
    document.body.appendChild(banner);

    const style = document.createElement('style');
    style.textContent = `
        .cookie-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        .cookie-content p { margin: 0; font-size: 14px; }
        .btn-cookie {
            background: #6c63ff;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-cookie:hover { background: #5a54e6; transform: translateY(-2px); }
        @media (max-width: 600px) { .cookie-content { flex-direction: column; text-align: center; } }
    `;
    document.head.appendChild(style);

    document.getElementById('accept-cookies').addEventListener('click', () => {
        localStorage.setItem('concerthub_cookie_consent', 'accepted');
        banner.remove();
    });
});