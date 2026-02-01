/**
 * Heritage Farm Website - JavaScript
 * Object-Oriented Implementation
 * Handles navigation, animations, gallery, and interactions
 */

// ==================== UTILITY CLASSES ====================

/**
 * DOM utility class for common operations
 */
class DOMUtils {
    static addClass(element, className) {
        if (element) element.classList.add(className);
    }

    static removeClass(element, className) {
        if (element) element.classList.remove(className);
    }

    static toggleClass(element, className) {
        if (element) element.classList.toggle(className);
    }

    static hasClass(element, className) {
        return element ? element.classList.contains(className) : false;
    }

    static query(selector) {
        return document.querySelector(selector);
    }

    static queryAll(selector) {
        return document.querySelectorAll(selector);
    }

    static on(element, event, callback) {
        if (element) element.addEventListener(event, callback);
    }

    static onAll(elements, event, callback) {
        elements.forEach(el => this.on(el, event, callback));
    }
}

/**
 * Animation utility class
 */
class AnimationUtils {
    static slideUp(element, delay = 0) {
        element.style.opacity = '0';
        element.style.transform = 'translateY(30px)';
        setTimeout(() => {
            element.style.transition = 'opacity 800ms ease-out, transform 800ms ease-out';
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, delay);
    }

    static fadeIn(element, delay = 0) {
        element.style.opacity = '0';
        setTimeout(() => {
            element.style.transition = 'opacity 500ms ease-out';
            element.style.opacity = '1';
        }, delay);
    }

    static isInViewport(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.bottom >= 0
        );
    }
}

// ==================== NAVIGATION CLASS ====================

/**
 * Navigation bar manager
 * Handles sticky navbar, mobile menu, and smooth scrolling
 */
class Navigation {
    constructor() {
        this.navbar = DOMUtils.query('#navbar');
        this.navMenu = DOMUtils.query('#navMenu');
        this.mobileMenuToggle = DOMUtils.query('#mobileMenuToggle');
        this.navLinks = DOMUtils.queryAll('.nav-link');
        
        this.init();
    }

    init() {
        // Handle scroll event for sticky navbar
        window.addEventListener('scroll', () => this.handleScroll());
        
        // Mobile menu toggle
        if (this.mobileMenuToggle) {
            DOMUtils.on(this.mobileMenuToggle, 'click', () => this.toggleMobileMenu());
        }
        
        // Close mobile menu on link click
        this.navLinks.forEach(link => {
            DOMUtils.on(link, 'click', () => this.closeMobileMenu());
        });
    }

    handleScroll() {
        if (window.scrollY > 10) {
            DOMUtils.addClass(this.navbar, 'scrolled');
        } else {
            DOMUtils.removeClass(this.navbar, 'scrolled');
        }
    }

    toggleMobileMenu() {
        DOMUtils.toggleClass(this.navMenu, 'active');
    }

    closeMobileMenu() {
        DOMUtils.removeClass(this.navMenu, 'active');
    }
}

// ==================== GALLERY CLASS ====================

/**
 * Gallery manager with lightbox functionality
 * Handles image clicks, navigation, and closing
 */
class Gallery {
    constructor() {
        this.galleryItems = DOMUtils.queryAll('.gallery-item');
        this.lightbox = DOMUtils.query('#lightbox');
        this.lightboxImage = DOMUtils.query('#lightboxImage');
        this.lightboxClose = DOMUtils.query('#lightboxClose');
        this.lightboxPrev = DOMUtils.query('#lightboxPrev');
        this.lightboxNext = DOMUtils.query('#lightboxNext');
        this.currentImageIndex = 0;
        
        this.init();
    }

    init() {
        // Add click handlers to gallery items
        this.galleryItems.forEach((item, index) => {
            DOMUtils.on(item, 'click', () => this.openLightbox(index));
        });
        
        // Lightbox controls
        if (this.lightboxClose) {
            DOMUtils.on(this.lightboxClose, 'click', () => this.closeLightbox());
        }
        
        if (this.lightboxPrev) {
            DOMUtils.on(this.lightboxPrev, 'click', () => this.previousImage());
        }
        
        if (this.lightboxNext) {
            DOMUtils.on(this.lightboxNext, 'click', () => this.nextImage());
        }
        
        // Close on background click
        if (this.lightbox) {
            DOMUtils.on(this.lightbox, 'click', (e) => {
                if (e.target === this.lightbox) {
                    this.closeLightbox();
                }
            });
        }
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => this.handleKeyboard(e));
    }

    openLightbox(index) {
        this.currentImageIndex = index;
        const item = this.galleryItems[index];
        const img = item.querySelector('img');
        
        if (this.lightboxImage && img) {
            this.lightboxImage.src = img.src;
            DOMUtils.addClass(this.lightbox, 'active');
            document.body.style.overflow = 'hidden';
        }
    }

    closeLightbox() {
        DOMUtils.removeClass(this.lightbox, 'active');
        document.body.style.overflow = 'auto';
    }

    previousImage() {
        this.currentImageIndex = (this.currentImageIndex - 1 + this.galleryItems.length) % this.galleryItems.length;
        this.openLightbox(this.currentImageIndex);
    }

    nextImage() {
        this.currentImageIndex = (this.currentImageIndex + 1) % this.galleryItems.length;
        this.openLightbox(this.currentImageIndex);
    }

    handleKeyboard(e) {
        if (!DOMUtils.hasClass(this.lightbox, 'active')) return;
        
        if (e.key === 'ArrowLeft') this.previousImage();
        if (e.key === 'ArrowRight') this.nextImage();
        if (e.key === 'Escape') this.closeLightbox();
    }
}

// ==================== SCROLL ANIMATIONS CLASS ====================

/**
 * Manages scroll-based animations
 * Triggers fade-in and slide-up animations when elements enter viewport
 */
class ScrollAnimations {
    constructor() {
        this.elementsToAnimate = DOMUtils.queryAll('[class*="slide-up-on-scroll"], [class*="fade-in-on-scroll"]');
        this.observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };
        
        this.init();
    }

    init() {
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        DOMUtils.addClass(entry.target, 'visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, this.observerOptions);
            
            this.elementsToAnimate.forEach(el => observer.observe(el));
        } else {
            // Fallback for browsers without IntersectionObserver
            this.fallbackAnimation();
        }
    }

    fallbackAnimation() {
        window.addEventListener('scroll', () => {
            this.elementsToAnimate.forEach(el => {
                if (AnimationUtils.isInViewport(el)) {
                    DOMUtils.addClass(el, 'visible');
                }
            });
        });
    }
}

// ==================== SMOOTH SCROLL CLASS ====================

/**
 * Handles smooth scrolling to sections
 */
class SmoothScroll {
    constructor() {
        this.scrollLinks = DOMUtils.queryAll('a[href^="#"]');
        this.init();
    }

    init() {
        this.scrollLinks.forEach(link => {
            DOMUtils.on(link, 'click', (e) => this.handleScrollLink(e, link));
        });
    }

    handleScrollLink(e, link) {
        const href = link.getAttribute('href');
        
        // Only handle anchor links
        if (href === '#') {
            e.preventDefault();
            return;
        }
        
        const targetId = href.substring(1);
        const targetElement = DOMUtils.query(`#${targetId}`);
        
        if (targetElement) {
            e.preventDefault();
            const targetPosition = targetElement.offsetTop - 80; // Account for navbar
            
            window.scrollTo({
                top: targetPosition,
                behavior: 'smooth'
            });
        }
    }
}

// ==================== INTERSECTION OBSERVER FOR SECTIONS ====================

/**
 * Observes sections entering viewport for animations
 */
class SectionObserver {
    constructor() {
        this.sections = DOMUtils.queryAll('section');
        this.init();
    }

    init() {
        const observerOptions = {
            threshold: 0.05,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    this.animateSection(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        this.sections.forEach(section => {
            observer.observe(section);
        });
    }

    animateSection(section) {
        // Add staggered animations to cards and items within the section
        const cards = section.querySelectorAll('[data-produce], [class*="card"], [class*="item"]');
        cards.forEach((card, index) => {
            if (!DOMUtils.hasClass(card, 'visible')) {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            }
        });
    }
}

// ==================== LAZY LOADING CLASS ====================

/**
 * Handles lazy loading of images
 */
class LazyLoader {
    constructor() {
        this.images = DOMUtils.queryAll('img[data-src]');
        this.init();
    }

    init() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        imageObserver.unobserve(img);
                    }
                });
            });

            this.images.forEach(img => imageObserver.observe(img));
        }
    }
}

// ==================== HEADER REVEAL CLASS ====================

/**
 * Reveals section headers with staggered animations
 */
class HeaderReveal {
    constructor() {
        this.headers = DOMUtils.queryAll('.section-header');
        this.init();
    }

    init() {
        this.headers.forEach(header => {
            header.style.opacity = '0';
            header.style.transform = 'translateY(20px)';
            
            const observerOptions = {
                threshold: 0.3
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        setTimeout(() => {
                            entry.target.style.transition = 'opacity 600ms ease-out, transform 600ms ease-out';
                            entry.target.style.opacity = '1';
                            entry.target.style.transform = 'translateY(0)';
                        }, 100);
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            observer.observe(header);
        });
    }
}

// ==================== PRODUCE CARD INTERACTIONS ====================

/**
 * Handles produce card interactions and hover effects
 */
class ProduceCards {
    constructor() {
        this.cards = DOMUtils.queryAll('.produce-card');
        this.init();
    }

    init() {
        this.cards.forEach((card, index) => {
            // Initial state for animation
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            
            // Stagger the animation
            setTimeout(() => {
                card.style.transition = 'opacity 800ms ease-out, transform 800ms ease-out';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 150);
        });
    }
}

// ==================== EXPERIENCE CARDS ====================

/**
 * Handles experience card interactions
 */
class ExperienceCards {
    constructor() {
        this.cards = DOMUtils.queryAll('.experience-card');
        this.init();
    }

    init() {
        this.cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 800ms ease-out, transform 800ms ease-out';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 150);
        });
    }
}

// ==================== CONTACT CARDS ====================

/**
 * Handles contact card animations
 */
class ContactCards {
    constructor() {
        this.cards = DOMUtils.queryAll('.contact-card');
        this.init();
    }

    init() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    this.animateCards();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.2 });

        if (this.cards.length > 0) {
            observer.observe(this.cards[0]);
        }
    }

    animateCards() {
        this.cards.forEach((card, index) => {
            setTimeout(() => {
                card.style.transition = 'opacity 600ms ease-out, transform 600ms ease-out';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 150);
        });
    }
}

// ==================== CONTACT FORM HANDLER ====================

class ContactForm {
    constructor() {
        this.form = DOMUtils.query('#contactForm');
        if (!this.form) return;
        this.submitBtn = this.form.querySelector('button[type="submit"]');
        this.statusEl = document.createElement('div');
        this.statusEl.className = 'contact-status';
        this.form.appendChild(this.statusEl);
        this.init();
    }

    init() {
        DOMUtils.on(this.form, 'submit', (e) => this.handleSubmit(e));
    }

    async handleSubmit(e) {
        e.preventDefault();
        const form = this.form;
        const data = new FormData(form);
        const action = form.getAttribute('action');
        if (!action) {
            this.showStatus('No form action defined. Please configure a form handler.', 'error');
            return;
        }

        this.setSubmitting(true);
        try {
            const res = await fetch(action, {
                method: form.method || 'POST',
                headers: { 'Accept': 'application/json' },
                body: data
            });

            if (res.ok || res.status === 200 || res.status === 201) {
                this.showStatus('Message sent — thank you! We will reply within 24 hours.', 'success');
                form.reset();
            } else {
                const text = await res.text();
                this.showStatus('Sorry — submission failed. Please try emailing us directly.', 'error');
                console.error('Form submit error:', res.status, text);
            }
        } catch (err) {
            console.error(err);
            this.showStatus('Network error — please try again later.', 'error');
        } finally {
            this.setSubmitting(false);
        }
    }

    setSubmitting(isSubmitting) {
        if (this.submitBtn) {
            this.submitBtn.disabled = isSubmitting;
            this.submitBtn.textContent = isSubmitting ? 'Sending…' : 'Send Message';
        }
    }

    showStatus(message, type='info') {
        this.statusEl.textContent = message;
        this.statusEl.className = 'contact-status ' + type;
        setTimeout(() => {
            this.statusEl.textContent = '';
            this.statusEl.className = 'contact-status';
        }, 6000);
    }
}

// ==================== TRUST BADGES ====================

/**
 * Animates trust badges
 */
class TrustBadges {
    constructor() {
        this.badges = DOMUtils.queryAll('.trust-badge');
        this.init();
    }

    init() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    this.animateBadges();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.2 });

        if (this.badges.length > 0) {
            observer.observe(this.badges[0]);
        }
    }

    animateBadges() {
        this.badges.forEach((badge, index) => {
            setTimeout(() => {
                badge.style.transition = 'opacity 600ms ease-out, transform 600ms ease-out';
                badge.style.opacity = '1';
                badge.style.transform = 'translateY(0)';
            }, index * 150);
        });
    }
}

// ==================== PAGE PERFORMANCE ====================

/**
 * Performance optimization utilities
 */
class Performance {
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    static throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
}

// ==================== MAIN APP CLASS ====================

/**
 * Main application class that initializes all modules
 */
class HeritageApp {
    constructor() {
        this.init();
    }

    init() {
        // Initialize all modules
        this.navigation = new Navigation();
        this.gallery = new Gallery();
        this.scrollAnimations = new ScrollAnimations();
        this.smoothScroll = new SmoothScroll();
        this.sectionObserver = new SectionObserver();
        this.headerReveal = new HeaderReveal();
        this.produceCards = new ProduceCards();
        this.experienceCards = new ExperienceCards();
        this.contactCards = new ContactCards();
        this.trustBadges = new TrustBadges();
        // Contact form handler (client-side)
        this.contactForm = new ContactForm();
        
        // Log initialization (remove in production)
        console.log('Heritage Farm Website initialized successfully');
        
        // Track page performance
        this.logPageMetrics();
    }

    logPageMetrics() {
        if (window.performance && window.performance.timing) {
            const timing = window.performance.timing;
            const loadTime = timing.loadEventEnd - timing.navigationStart;
            console.log(`Page load time: ${loadTime}ms`);
        }
    }
}

// ==================== INITIALIZATION ====================

// Initialize the app when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        new HeritageApp();
    });
} else {
    new HeritageApp();
}

// Handle resize events efficiently
window.addEventListener('resize', Performance.debounce(() => {
    // Update navbar state on resize
    const navbar = DOMUtils.query('#navbar');
    const navMenu = DOMUtils.query('#navMenu');
    if (window.innerWidth > 768 && DOMUtils.hasClass(navMenu, 'active')) {
        DOMUtils.removeClass(navMenu, 'active');
    }
}, 250));

// Prevent layout shift on scroll
const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
document.documentElement.style.setProperty('--scrollbar-width', scrollbarWidth + 'px');
