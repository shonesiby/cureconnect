document.addEventListener('DOMContentLoaded', () => {
  // Mobile pill nav toggle
  const toggles = document.querySelectorAll('[data-nav-toggle]');
  toggles.forEach(btn => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-nav-toggle');
      const nav = document.getElementById(targetId);
      if (nav) {
        nav.classList.toggle('open');
        const expanded = nav.classList.contains('open');
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      }
    });
  });

  // Password visibility toggle
  document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.getAttribute('data-toggle-password'));
      if (!input) return;
      const isPwd = input.type === 'password';
      input.type = isPwd ? 'text' : 'password';
      btn.setAttribute('aria-label', isPwd ? 'Hide password' : 'Show password');
      const icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-eye', !isPwd);
        icon.classList.toggle('fa-eye-slash', isPwd);
      }
    });
  });

  // Smooth active pill highlight on landing scroll
  const landingLinks = document.querySelectorAll('.cc-landing-nav a[href^="#"]');
  if (landingLinks.length > 0) {
    const sections = Array.from(landingLinks)
      .map(link => document.querySelector(link.getAttribute('href')))
      .filter(Boolean);

    const onScroll = () => {
      const scrollY = window.scrollY + 140;
      let currentId = sections[0]?.id || 'home';
      for (const sec of sections) {
        if (sec.offsetTop <= scrollY) {
          currentId = sec.id;
        }
      }
      landingLinks.forEach(link => {
        const href = link.getAttribute('href').slice(1);
        link.classList.toggle('active', href === currentId);
      });
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    landingLinks.forEach(link => {
      link.addEventListener('click', () => {
        const pill = link.closest('.cc-nav-pill');
        if (pill) pill.classList.remove('open');
      });
    });
  }
});
