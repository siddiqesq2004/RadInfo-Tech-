/* ============================================
   RAD INFOTECH - Main JavaScript
   ============================================ */

document.addEventListener('DOMContentLoaded', () => {
  // --- Page Loader ---
  const loader = document.querySelector('.page-loader');
  window.addEventListener('load', () => {
    setTimeout(() => {
      loader?.classList.add('hidden');
      document.body.classList.remove('loading');

      // Scroll to target section if URL contains a hash
      if (window.location.hash && window.location.hash.length > 1) {
        try {
          const hashTarget = document.querySelector(window.location.hash);
          if (hashTarget) {
            const offset = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--nav-height')) || 90;
            const top = hashTarget.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
          }
        } catch (err) {
          // Ignore invalid selector
        }
      }
    }, 800);
  });

  // --- Navbar Scroll Effect ---
  const navbar = document.querySelector('.navbar');
  const navLinks = document.querySelectorAll('.nav-link');
  const sections = document.querySelectorAll('section[id]');

  function handleScroll() {
    const scrollY = window.scrollY;

    // Story scroll progress bar
    const scrollProgress = document.getElementById('scrollProgress');
    if (scrollProgress) {
      const docHeight = document.documentElement.scrollHeight - window.innerHeight;
      const progress = docHeight > 0 ? (scrollY / docHeight) * 100 : 0;
      scrollProgress.style.width = `${progress}%`;
    }

    // Navbar background
    if (scrollY > 50) {
      navbar?.classList.add('scrolled');
    } else {
      navbar?.classList.remove('scrolled');
    }

    // Active nav link
    sections.forEach(section => {
      const top = section.offsetTop - 120;
      const height = section.offsetHeight;
      const id = section.getAttribute('id');

      if (scrollY >= top && scrollY < top + height) {
        navLinks.forEach(link => {
          link.classList.remove('active');
          if (link.getAttribute('href') === `#${id}`) {
            link.classList.add('active');
          }
        });
      }
    });

    // Back to top button
    const backToTop = document.querySelector('.back-to-top');
    if (scrollY > 600) {
      backToTop?.classList.add('visible');
    } else {
      backToTop?.classList.remove('visible');
    }
  }

  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();

  // --- Back to Top ---
  document.querySelector('.back-to-top')?.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // --- Mobile Navigation ---
  const navToggle = document.querySelector('.nav-toggle');
  const navLinksContainer = document.querySelector('.nav-links');
  const mobileOverlay = document.querySelector('.mobile-overlay');

  function toggleMobileMenu() {
    navToggle?.classList.toggle('active');
    navLinksContainer?.classList.toggle('open');
    mobileOverlay?.classList.toggle('active');
    document.body.classList.toggle('no-scroll');
  }

  navToggle?.addEventListener('click', toggleMobileMenu);
  mobileOverlay?.addEventListener('click', toggleMobileMenu);

  // Close mobile menu on link click
  document.querySelectorAll('.nav-link, .nav-cta').forEach(link => {
    link.addEventListener('click', () => {
      if (navLinksContainer?.classList.contains('open')) {
        toggleMobileMenu();
      }
    });
  });

  // --- Smooth Scrolling for Anchor Links ---
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', (e) => {
      const href = anchor.getAttribute('href');
      if (!href || href === '#' || href === '#!') return;
      try {
        const target = document.querySelector(href);
        if (target) {
          e.preventDefault();
          const offset = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--nav-height')) || 90;
          const top = target.getBoundingClientRect().top + window.scrollY - offset;
          window.scrollTo({ top, behavior: 'smooth' });
          if (history.pushState) {
            history.pushState(null, '', href);
          }
        }
      } catch (err) {
        // Ignore invalid selector
      }
    });
  });

  // --- Story Revealing Scroll Observer ---
  const storyElements = document.querySelectorAll('.story-reveal, .reveal');
  
  const storyObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        // If this element contains counter elements, animate them too
        const childCounters = entry.target.querySelectorAll('[data-target]');
        childCounters.forEach(c => animateCounter(c));
        storyObserver.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.12,
    rootMargin: '0px 0px -40px 0px'
  });

  storyElements.forEach(el => storyObserver.observe(el));

  // --- Dynamic Number Counter Animation Engine ---
  function animateCounter(el) {
    if (el.dataset.animated === 'true') return;
    el.dataset.animated = 'true';
    const target = parseFloat(el.getAttribute('data-target')) || 0;
    const suffix = el.getAttribute('data-suffix') || '';
    const prefix = el.getAttribute('data-prefix') || '';
    const decimals = parseInt(el.getAttribute('data-decimals')) || (target % 1 !== 0 ? 1 : 0);
    const duration = parseInt(el.getAttribute('data-duration')) || 1700;
    const startTime = performance.now();

    function update(now) {
      const elapsed = now - startTime;
      const progress = Math.min(elapsed / duration, 1);
      
      // Smooth ease-out exponential curve: fast launch, elegant deceleration
      const eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
      const val = target * eased;
      el.textContent = prefix + (decimals > 0 ? val.toFixed(decimals) : Math.round(val)) + suffix;

      if (progress < 1) {
        requestAnimationFrame(update);
      } else {
        el.textContent = prefix + (decimals > 0 ? target.toFixed(decimals) : target) + suffix;
      }
    }

    requestAnimationFrame(update);
  }

  const counterElements = document.querySelectorAll('[data-target]');
  const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCounter(entry.target);
        counterObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15 });

  counterElements.forEach(el => {
    if (el.closest('.hero-metrics-strip')) {
      // Defer to hero loader reveal
    } else {
      counterObserver.observe(el);
    }
  });

  // Trigger hero counters right as loader fades out
  setTimeout(() => {
    document.querySelectorAll('.hero-metrics-strip [data-target]').forEach(animateCounter);
  }, 950);

  // --- Hero Particles: Disabled for clean, unslopped aesthetic ---
  function createParticles() {
    // Kept clean & quiet
  }

  // --- Subtle card hover interaction ---
  const cards = document.querySelectorAll('.portfolio-card, .service-card');
  cards.forEach(card => {
    card.addEventListener('mouseenter', () => {
      card.style.transition = 'transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.25s ease';
    });
  });

  // --- Contact Form Handling ---
  const contactForm = document.getElementById('contact-form');
  const formFeedback = document.getElementById('form-feedback');
  
  contactForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const btn = contactForm.querySelector('.btn-submit');
    const originalText = btn.innerHTML;
    
    // Validate inputs
    const nameInput = contactForm.querySelector('[name="name"]');
    const emailInput = contactForm.querySelector('[name="email"]');
    const phoneInput = contactForm.querySelector('[name="phone"]');
    const countryCodeInput = contactForm.querySelector('[name="country_code"]');
    const interestInput = contactForm.querySelector('[name="interest"]');
    const messageInput = contactForm.querySelector('[name="message"]');

    const name = nameInput ? nameInput.value.trim() : '';
    const email = emailInput ? emailInput.value.trim() : '';
    const phone = phoneInput ? phoneInput.value.trim() : '';
    const countryCode = countryCodeInput ? countryCodeInput.value.trim() : '+91';
    const interest = interestInput ? interestInput.value : '';
    const message = messageInput ? messageInput.value.trim() : '';

    if (!name || !email || !phone || !interest || !message) {
      if (formFeedback) {
        formFeedback.className = 'form-feedback show-error';
        formFeedback.innerHTML = '<strong>All fields are mandatory.</strong> Please complete your name, email, phone number, service required, and message.';
      }
      return;
    }

    if (formFeedback) {
      formFeedback.className = 'form-feedback';
      formFeedback.textContent = '';
    }

    btn.innerHTML = '<span>Sending Message...</span>';
    btn.disabled = true;

    try {
      const formData = new FormData(contactForm);
      const response = await fetch('/send_mail.php', {
        method: 'POST',
        body: formData
      });
      
      const result = await response.json();
      
      if (result.status === 'success') {
        btn.innerHTML = '<span>✓ Message Sent!</span>';
        btn.style.background = '#10B981';
        if (formFeedback) {
          formFeedback.className = 'form-feedback show-success';
          formFeedback.innerHTML = `<strong>Inquiry Received Successfully!</strong> We have sent a confirmation email to <u>${email}</u>. Our team will contact you shortly via <u>${countryCode} ${phone}</u>.`;
        }
        contactForm.reset();
      } else {
        btn.innerHTML = '<span>✕ Please Check Fields</span>';
        btn.style.background = '#E4294B';
        if (formFeedback) {
          formFeedback.className = 'form-feedback show-error';
          formFeedback.innerHTML = `<strong>Submission note:</strong> ${result.message || 'Please check your information and try again.'}`;
        }
      }
    } catch (error) {
      btn.innerHTML = '<span>✕ Submission Error</span>';
      btn.style.background = '#E4294B';
      if (formFeedback) {
        formFeedback.className = 'form-feedback show-error';
        formFeedback.innerHTML = '<strong>Network error:</strong> Could not submit form. Please check your connection or email us directly at <a href="mailto:info@radinfotec.com" style="color:inherit; text-decoration:underline;">info@radinfotec.com</a>.';
      }
    }
    
    setTimeout(() => {
      btn.innerHTML = originalText;
      btn.style.background = '';
      btn.disabled = false;
    }, 4500);
  });

  // --- Magnetic button effect ---
  document.querySelectorAll('.btn-primary').forEach(btn => {
    btn.addEventListener('mousemove', (e) => {
      const rect = btn.getBoundingClientRect();
      const x = e.clientX - rect.left - rect.width / 2;
      const y = e.clientY - rect.top - rect.height / 2;
      btn.style.transform = `translate(${x * 0.15}px, ${y * 0.15}px) translateY(-3px)`;
    });

    btn.addEventListener('mouseleave', () => {
      btn.style.transform = '';
    });
  });

  // --- Current year in footer ---
  const yearEl = document.getElementById('current-year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  console.log('%c RAD INFOTECH ', 'background: #E4294B; color: white; font-size: 16px; font-weight: bold; padding: 8px 16px; border-radius: 4px;');
});
