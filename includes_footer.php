
  </main> <!-- /main-content -->
</div> <!-- /app-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Active nav link highlighting
(function () {
  const path = window.location.pathname;
  document.querySelectorAll('.sidebar-nav a').forEach(link => {
    const href = link.getAttribute('href');
    if (href && path === href) {
      link.classList.add('active');
      link.style.background = 'rgba(13, 148, 136, 0.25)';
      link.style.color = '#fff';
      link.style.boxShadow = '0 0 20px rgba(13, 148, 136, 0.3)';
    }
  });
})();

// Smooth stat number counter animation
function animateCounter(el) {
  const target = parseFloat(el.textContent.replace(/[^0-9.-]/g, ''));
  if (isNaN(target) || target === 0) return;
  const prefix = el.textContent.match(/^[^\d-]*/)?.[0] || '';
  const suffix = el.textContent.match(/[^\d.]+$/)?.[0] || '';
  const duration = 1200;
  const start = performance.now();
  const startVal = 0;

  function update(now) {
    const elapsed = now - start;
    const progress = Math.min(elapsed / duration, 1);
    // Ease out cubic
    const ease = 1 - Math.pow(1 - progress, 3);
    const current = startVal + (target - startVal) * ease;
    el.textContent = prefix + (Number.isInteger(target) ? Math.round(current) : current.toFixed(1)) + suffix;
    if (progress < 1) requestAnimationFrame(update);
  }
  requestAnimationFrame(update);
}

// Trigger counters when visible
const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.querySelectorAll('.stat-number').forEach(animateCounter);
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.3 });

document.querySelectorAll('.simple-stat-card, .stat-card').forEach(card => observer.observe(card));

// Ripple effect on all buttons
document.querySelectorAll('.btn').forEach(btn => {
  btn.addEventListener('click', function(e) {
    const rect = this.getBoundingClientRect();
    const ripple = document.createElement('span');
    ripple.style.cssText = `
      position:absolute; border-radius:50%;
      width:${Math.max(rect.width, rect.height) * 2}px;
      height:${Math.max(rect.width, rect.height) * 2}px;
      left:${e.clientX - rect.left - Math.max(rect.width, rect.height)}px;
      top:${e.clientY - rect.top - Math.max(rect.width, rect.height)}px;
      background:rgba(255,255,255,0.25);
      transform:scale(0); animation:rippleAnim 0.6s ease-out;
      pointer-events:none; z-index:10;
    `;
    this.style.position = 'relative';
    this.style.overflow = 'hidden';
    this.appendChild(ripple);
    ripple.addEventListener('animationend', () => ripple.remove());
  });
});

// Add ripple keyframes
const style = document.createElement('style');
style.textContent = `
  @keyframes rippleAnim {
    to { transform: scale(1); opacity: 0; }
  }
`;
document.head.appendChild(style);
</script>
</body>
</html>
