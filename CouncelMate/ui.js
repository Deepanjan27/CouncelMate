/* =============================================
   CounselMate — Global UI Enhancements JS
   Include in every page before </body>:
   <script src="../ui.js"></script>
   (index.php uses: src="ui.js")
   ============================================= */

document.addEventListener('DOMContentLoaded', function() {

    /* ============ 1. LOADING SCREEN ============ */
    const loader = document.getElementById('loading-screen');
    if (loader) {
        window.addEventListener('load', function() {
            setTimeout(() => loader.classList.add('hide'), 600);
        });
        // Fallback — hide after 2s no matter what
        setTimeout(() => { if(loader) loader.classList.add('hide'); }, 2000);
    }

    /* ============ 2. PAGE TRANSITIONS ============ */
    const main = document.querySelector('.container') || document.querySelector('main') || document.querySelector('section');
    if (main) main.classList.add('page-transition');

    // Fade out on link click
    document.querySelectorAll('a[href]').forEach(link => {
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript') || href.startsWith('?') || href.startsWith('mailto:') || href.startsWith('tel:') || link.target === '_blank') return;
        link.addEventListener('click', function(e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            e.preventDefault();
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.25s ease';
            setTimeout(() => { window.location.href = href; }, 260);
        });
    });
    // Fade in on load
    document.body.style.opacity = '0';
    requestAnimationFrame(() => {
        document.body.style.transition = 'opacity 0.35s ease';
        document.body.style.opacity = '1';
    });

    /* ============ 3. DARK/LIGHT MODE ============ */
    const saved = localStorage.getItem('cm_theme');
    if (saved === 'light') document.body.classList.add('light-mode');

    document.querySelectorAll('.theme-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            document.body.classList.toggle('light-mode');
            localStorage.setItem('cm_theme', document.body.classList.contains('light-mode') ? 'light' : 'dark');
        });
    });

    /* ============ 6. PROGRESS BARS — animate on scroll ============ */
    function animateBars() {
        document.querySelectorAll('.progress-fill').forEach(bar => {
            const target = bar.getAttribute('data-width') || '0';
            bar.style.width = target + '%';
        });
    }
    // Trigger after short delay
    setTimeout(animateBars, 300);

    /* ============ 12. BACK TO TOP BUTTON ============ */
    const btt = document.getElementById('back-to-top');
    if (btt) {
        window.addEventListener('scroll', () => {
            btt.classList.toggle('visible', window.scrollY > 300);
        });
        btt.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    /* ============ 14. LIVE FORM VALIDATION ============ */
    // Email fields
    document.querySelectorAll('input[type="email"]').forEach(input => {
        const msg = input.parentElement.querySelector('.field-msg');
        input.addEventListener('input', function() {
            const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value);
            this.classList.toggle('valid', valid && this.value.length > 0);
            this.classList.toggle('invalid', !valid && this.value.length > 0);
            if (msg) {
                msg.textContent = this.value.length === 0 ? '' : valid ? '✓ Valid email' : '✗ Enter a valid email';
                msg.className = 'field-msg ' + (valid ? 'ok' : 'err');
            }
        });
    });

    // Password fields
    document.querySelectorAll('input[type="password"]').forEach(input => {
        const msg = input.parentElement.querySelector('.field-msg');
        if (!msg) return;
        input.addEventListener('input', function() {
            const valid = this.value.length >= 6;
            this.classList.toggle('valid', valid && this.value.length > 0);
            this.classList.toggle('invalid', !valid && this.value.length > 0);
            msg.textContent = this.value.length === 0 ? '' : valid ? '✓ Strong enough' : '✗ At least 6 characters';
            msg.className = 'field-msg ' + (valid ? 'ok' : 'err');
        });
    });

    // Phone fields
    document.querySelectorAll('input[type="tel"]').forEach(input => {
        const msg = input.parentElement.querySelector('.field-msg');
        if (!msg) return;
        input.addEventListener('input', function() {
            const valid = /^\d{10}$/.test(this.value.replace(/\s/g,''));
            this.classList.toggle('valid', valid && this.value.length > 0);
            this.classList.toggle('invalid', !valid && this.value.length > 0);
            msg.textContent = this.value.length === 0 ? '' : valid ? '✓ Valid phone' : '✗ Enter 10-digit number';
            msg.className = 'field-msg ' + (valid ? 'ok' : 'err');
        });
    });

    /* ============ 15. ANIMATED COUNTERS ============ */
    function animateCounter(el) {
        const target = parseFloat(el.getAttribute('data-target') || el.textContent.replace(/[^0-9.]/g,''));
        const suffix = el.getAttribute('data-suffix') || '';
        const duration = 1600;
        const start = performance.now();
        function step(now) {
            const progress = Math.min((now - start) / duration, 1);
            const ease = 1 - Math.pow(1 - progress, 3);
            const current = Math.round(ease * target);
            el.textContent = current + suffix;
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    // Observe stat numbers
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('.stat-num, .counter').forEach(el => {
        el.setAttribute('data-target', el.textContent.replace(/[^0-9.]/g,''));
        el.setAttribute('data-suffix', el.textContent.includes('%') ? '%' : '');
        observer.observe(el);
    });

});

/* ============ 11. CONFETTI ============ */
function launchConfetti() {
    const canvas = document.createElement('canvas');
    canvas.id = 'confetti-canvas';
    canvas.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:9998;width:100%;height:100%;';
    document.body.appendChild(canvas);
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const pieces = Array.from({length: 120}, () => ({
        x: Math.random() * canvas.width,
        y: -10 - Math.random() * 200,
        r: 4 + Math.random() * 6,
        d: 1.5 + Math.random() * 2.5,
        color: ['#f0a500','#ffd166','#00c853','#64b5f6','#ce93d8','#ff6b6b'][Math.floor(Math.random()*6)],
        tilt: Math.random() * 360,
        tiltSpeed: 1 + Math.random() * 3,
    }));

    let frame = 0;
    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pieces.forEach(p => {
            ctx.beginPath();
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.tilt * Math.PI / 180);
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.r/2, -p.r/2, p.r, p.r * 1.6);
            ctx.restore();
            p.y += p.d;
            p.tilt += p.tiltSpeed;
            p.x += Math.sin(frame * 0.02 + p.tilt) * 0.8;
        });
        frame++;
        if (frame < 220) requestAnimationFrame(draw);
        else canvas.remove();
    }
    draw();
}

// Auto-launch confetti if page has .confetti-trigger element
window.addEventListener('load', () => {
    if (document.querySelector('.confetti-trigger')) launchConfetti();
});