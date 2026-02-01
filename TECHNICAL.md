# W Farming Website - Technical Documentation

## 📚 Complete Code Reference

This document provides detailed explanations of all code components.

---

## 🏗️ HTML STRUCTURE

### Document Head
```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="...">
    <title>W Farming - Sustainable Halal Agriculture</title>
    <link rel="icon" type="image/jpeg" href="logo.jpeg">
    <link rel="stylesheet" href="styles.css">
</head>
```

**Key Elements:**
- `viewport` meta tag enables responsive design
- Description tag for SEO and social sharing
- CSS link in head for progressive enhancement

### Semantic Sections

#### 1. Navigation Bar (`<nav class="navbar">`)
- **Purpose**: Fixed navigation with sticky behavior
- **Components**:
  - Logo with farm name
  - Nav menu with links
  - Mobile hamburger toggle
  - All wrapped in navbar-container

**HTML Pattern:**
```html
<nav class="navbar" id="navbar">
    <div class="navbar-container">
        <div class="logo">
            <span class="logo-text">W Farming</span>
        </div>
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <span></span> <!-- 3 lines for hamburger -->
        </button>
        <ul class="nav-menu" id="navMenu">
            <li><a href="#section-id" class="nav-link">Label</a></li>
        </ul>
    </div>
</nav>
```

#### 2. Hero Section (`<section class="hero">`)
- **Full-height hero** with background gradient
- **Overlay effect** using pseudo-element
- **Centered content** with flexbox
- **CTAs** (Call-to-Action buttons)

**Key Classes:**
- `.hero`: Container with gradient background
- `.hero-overlay`: Pseudo-element for dark overlay
- `.hero-content`: Centered text container
- `.hero-title`, `.hero-subtitle`: Text styling

#### 3. About Section (`<section class="about">`)
- **Three-column grid** of text blocks
- **Responsive** to single column on mobile
- **Editorial tone** with serif headers

**Structure Pattern:**
```html
<section class="about" id="about">
    <div class="container">
        <div class="section-header">
            <h2>Section Title</h2>
            <p class="section-subtitle">Subtitle</p>
        </div>
        <div class="about-content">
            <div class="about-text-block">
                <h3>Block Title</h3>
                <p>Content...</p>
            </div>
        </div>
    </div>
</section>
```

#### 4. Produce Section (`<section class="produce">`)
- **Product cards grid** (3 columns → 1 on mobile)
- **Image with overlay** for badge placement
- **CTA button** for each product

**Card Structure:**
```html
<article class="produce-card" data-produce="fish">
    <div class="produce-image-container">
        <img src="url" alt="description">
        <div class="produce-overlay">
            <span class="badge-halal">Halal Certified</span>
        </div>
    </div>
    <div class="produce-content">
        <h3 class="produce-title">Product Name</h3>
        <p class="produce-description">Description...</p>
        <ul class="produce-details">
            <li><strong>Detail:</strong> Value</li>
        </ul>
        <a href="google-form-url" class="produce-cta">Order</a>
    </div>
</article>
```

#### 5. Agrotourism Section (`<section class="agrotourism">`)
- **Experience cards** (4 items, responsive grid)
- **Image, description, features, CTA**
- **Duration information** on each card

**Experience Card Pattern:**
```html
<article class="experience-card">
    <div class="experience-image">
        <img src="url" alt="Experience image">
    </div>
    <div class="experience-content">
        <h3>Experience Name</h3>
        <p>Description...</p>
        <ul class="experience-highlights">
            <li>✓ Feature</li>
        </ul>
        <p class="experience-duration">
            <strong>Duration:</strong> Time
        </p>
        <a href="google-form-url" class="experience-cta">Book</a>
    </div>
</article>
```

#### 6. Gallery Section (`<section class="gallery">`)
- **Masonry grid** layout
- **Lightbox modal** for full-size viewing
- **Keyboard navigation** support (arrow keys, escape)

**Gallery Structure:**
```html
<div class="gallery-grid">
    <div class="gallery-item" data-image="1">
        <img src="url" alt="Gallery image">
        <div class="gallery-overlay">
            <span class="gallery-caption">Caption</span>
        </div>
    </div>
</div>

<!-- Lightbox Modal -->
<div class="lightbox" id="lightbox">
    <button class="lightbox-close" id="lightboxClose">&times;</button>
    <img class="lightbox-image" id="lightboxImage">
    <div class="lightbox-nav">
        <button class="lightbox-prev" id="lightboxPrev">❮</button>
        <button class="lightbox-next" id="lightboxNext">❯</button>
    </div>
</div>
```

#### 7. Order Section (`<section class="order">`)
- **Simple explanation** of ordering process
- **Four CTA buttons** (Fish, Chicken, Meat, Farm Visit)
- **Links to Google Forms**

**Order Buttons Pattern:**
```html
<a href="google-form-url" class="order-btn order-fish" target="_blank">
    <span class="order-icon">🐟</span>
    <span class="order-text">Order Fish</span>
</a>
```

#### 8. Contact Section (`<section class="contact">`)
- **Contact information cards** (phone, email, etc.)
- **Trust badges** (certifications)
- **Social media links**

#### 9. Footer (`<footer class="footer">`)
- **Links section**: Quick navigation
- **Social links**: Facebook, Instagram, YouTube, Twitter
- **Copyright and legal**

---

## 🎨 CSS ARCHITECTURE

### 1. CSS Variables (Custom Properties)

Located in `:root` selector, these define the entire design system:

```css
:root {
    /* Colors */
    --color-primary: #2d5016;        /* Brand green */
    --color-secondary: #8b7355;      /* Brown */
    --color-accent: #d4a574;         /* Gold/Tan */
    --color-light: #f5f3f0;          /* Off-white */
    
    /* Typography */
    --font-primary: 'Georgia', 'Garamond', serif;
    --font-secondary: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    --font-size-base: 1rem;
    --font-size-lg: 1.25rem;
    
    /* Spacing */
    --spacing-sm: 1rem;
    --spacing-md: 1.5rem;
    --spacing-lg: 2rem;
    --spacing-xl: 3rem;
    
    /* Transitions */
    --transition-base: 300ms ease-in-out;
}
```

**Usage Benefits:**
- Single point of change for theme
- Consistency across components
- Easy customization
- Reduced code duplication

### 2. Layout System

#### Container Pattern
```css
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 var(--spacing-lg);
}
```
- Centered max-width layout
- Responsive padding
- Used in all sections

#### Flexbox & Grid

**Flexbox Example** (Navigation):
```css
.navbar-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
```

**Grid Example** (Produce cards):
```css
.produce-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: var(--spacing-xl);
}
```

### 3. Component Styling

#### Card Component Pattern
```css
.produce-card {
    background-color: var(--color-white);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    transition: all var(--transition-base);
}

.produce-card:hover {
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    transform: translateY(-5px);
}
```

**Key Techniques:**
- Border for definition
- Border-radius for softness
- Overflow hidden for image containment
- Smooth transitions for interactivity
- Shadow and transform on hover

#### Image Scaling
```css
.produce-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform var(--transition-base);
}

.produce-card:hover .produce-image {
    transform: scale(1.05);
}
```

### 4. Animation Classes

#### Keyframe Animations
```css
@keyframes slideUpFade {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
```

**Applied to elements:**
```css
.produce-card {
    opacity: 0;
    animation: slideUpFade 0.8s ease-out forwards;
}

.produce-card:nth-child(2) {
    animation-delay: 0.2s;
}
```

### 5. Responsive Design

#### Mobile-First Approach
Base styles are mobile-optimized, then expanded for larger screens.

```css
/* Mobile first (default) */
.nav-menu {
    flex-direction: column;
}

/* Tablet and up */
@media (min-width: 768px) {
    .nav-menu {
        flex-direction: row;
    }
}
```

#### Breakpoints Used
- **480px**: Small mobile
- **768px**: Tablet
- **1200px**: Desktop (max-width for container)

#### Grid Responsiveness
```css
.produce-grid {
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
}

@media (max-width: 768px) {
    .produce-grid {
        grid-template-columns: 1fr;
    }
}
```

---

## 💻 JAVASCRIPT ARCHITECTURE

### 1. Utility Classes (Foundation)

#### DOMUtils Class
Provides reusable DOM manipulation methods:

```javascript
class DOMUtils {
    // Class management
    static addClass(element, className) {
        if (element) element.classList.add(className);
    }

    // Element selection (returns single or all)
    static query(selector) {
        return document.querySelector(selector);
    }

    // Event binding
    static on(element, event, callback) {
        if (element) element.addEventListener(event, callback);
    }
}
```

**Usage Example:**
```javascript
const navbar = DOMUtils.query('#navbar');
DOMUtils.on(navbar, 'click', () => { /* handle */ });
DOMUtils.addClass(navbar, 'active');
```

**Benefits:**
- Consistent DOM API
- Null-safety checks
- Single point for DOM access
- Easy testing and mocking

#### AnimationUtils Class
```javascript
class AnimationUtils {
    // Check if element is visible in viewport
    static isInViewport(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top <= (window.innerHeight || 
            document.documentElement.clientHeight) &&
            rect.bottom >= 0
        );
    }
}
```

### 2. Feature Classes

#### Navigation Class
Manages sticky navbar and mobile menu:

```javascript
class Navigation {
    constructor() {
        this.navbar = DOMUtils.query('#navbar');
        this.navMenu = DOMUtils.query('#navMenu');
        this.mobileMenuToggle = DOMUtils.query('#mobileMenuToggle');
        this.init();
    }

    init() {
        // Sticky on scroll
        window.addEventListener('scroll', () => this.handleScroll());
        
        // Mobile menu toggle
        DOMUtils.on(this.mobileMenuToggle, 'click', 
            () => this.toggleMobileMenu());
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
}
```

**Key Features:**
- Scroll event listener
- Class toggle for styling
- Mobile menu management
- Auto-close on link click

#### Gallery Class
Manages lightbox and image navigation:

```javascript
class Gallery {
    constructor() {
        this.galleryItems = DOMUtils.queryAll('.gallery-item');
        this.lightbox = DOMUtils.query('#lightbox');
        this.currentImageIndex = 0;
        this.init();
    }

    init() {
        // Click handlers
        this.galleryItems.forEach((item, index) => {
            DOMUtils.on(item, 'click', () => this.openLightbox(index));
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', 
            (e) => this.handleKeyboard(e));
    }

    openLightbox(index) {
        this.currentImageIndex = index;
        const img = this.galleryItems[index].querySelector('img');
        this.lightboxImage.src = img.src;
        DOMUtils.addClass(this.lightbox, 'active');
    }

    handleKeyboard(e) {
        if (e.key === 'ArrowRight') this.nextImage();
        if (e.key === 'Escape') this.closeLightbox();
    }
}
```

**Features:**
- Image click to open
- Arrow key navigation
- Escape to close
- Click outside to close

#### ScrollAnimations Class
Uses Intersection Observer for efficient animations:

```javascript
class ScrollAnimations {
    constructor() {
        this.elementsToAnimate = DOMUtils.queryAll(
            '[class*="slide-up-on-scroll"]'
        );
        this.observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };
        this.init();
    }

    init() {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        DOMUtils.addClass(entry.target, 'visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            this.observerOptions
        );

        this.elementsToAnimate.forEach(el => observer.observe(el));
    }
}
```

**Benefits:**
- Efficient (no scroll polling)
- Automatic unobserve
- Fallback for old browsers
- Maintains 60fps performance

#### SmoothScroll Class
Handles anchor link navigation:

```javascript
class SmoothScroll {
    constructor() {
        this.scrollLinks = DOMUtils.queryAll('a[href^="#"]');
        this.init();
    }

    init() {
        this.scrollLinks.forEach(link => {
            DOMUtils.on(link, 'click', (e) => {
                e.preventDefault();
                const targetId = link.getAttribute('href').substring(1);
                const target = DOMUtils.query(`#${targetId}`);
                
                window.scrollTo({
                    top: target.offsetTop - 80, // navbar offset
                    behavior: 'smooth'
                });
            });
        });
    }
}
```

**Features:**
- Prevents default link behavior
- Smooth scroll with offset
- Works with keyboard navigation

### 3. Main Application Class

#### HeritageApp Class
Bootstraps all modules:

```javascript
class HeritageApp {
    constructor() {
        this.init();
    }

    init() {
        // Initialize all feature classes
        this.navigation = new Navigation();
        this.gallery = new Gallery();
        this.scrollAnimations = new ScrollAnimations();
        this.smoothScroll = new SmoothScroll();
        // ... more modules
        
        console.log('W Farming Website initialized');
    }
}
```

### 4. Initialization Pattern

```javascript
// Wait for DOM to be ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        new HeritageApp();
    });
} else {
    // Already loaded (less common)
    new HeritageApp();
}
```

### 5. Performance Utilities

#### Debounce
Prevents function from running too frequently:

```javascript
class Performance {
    static debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func(...args), wait);
        };
    }
}

// Usage - resize events
window.addEventListener('resize', 
    Performance.debounce(() => { /* handle */ }, 250)
);
```

---

## 🔄 Data Flow Diagram

```
User Interaction
    ↓
Event Listener (in class)
    ↓
Handle Method (logic)
    ↓
DOMUtils API (manipulation)
    ↓
CSS Classes (styling)
    ↓
Visual Change
```

### Example: Gallery Lightbox Flow

1. User clicks `.gallery-item`
2. `Gallery.openLightbox()` called
3. Image src set with `lightboxImage.src =`
4. `DOMUtils.addClass(lightbox, 'active')`
5. CSS rule: `.lightbox.active { display: flex; }`
6. Lightbox appears on screen

---

## 🔍 CSS Selector Specificity

Used throughout codebase:

```css
/* Base element */
section { }

/* Class (most used) */
.produce-card { }

/* Pseudo-class */
.nav-link:hover { }

/* Pseudo-element */
.hero::before { }

/* Descendant combinator */
.footer-section h4 { }

/* Child combinator */
.contact-grid > .contact-card { }

/* Attribute selector */
a[href^="#"] { }

/* Multiple selectors */
.cta-primary, .cta-secondary { }
```

---

## 📊 Browser API Usage

### Modern APIs Used

1. **Intersection Observer API**
   - Efficient scroll-triggered animations
   - Better performance than scroll events
   - Automatic element unobserving

2. **Flexbox & Grid**
   - Layout system
   - Responsive design
   - No framework needed

3. **CSS Custom Properties**
   - Theme management
   - Dynamic value changes
   - Reduced repetition

4. **LocalStorage** (Not used)
   - Could store user preferences
   - Optional enhancement

### Fallbacks Provided

```javascript
// Intersection Observer fallback
if ('IntersectionObserver' in window) {
    // Modern approach
} else {
    // Fallback for old browsers
    this.fallbackAnimation();
}
```

---

## 🎯 Common Patterns

### Pattern 1: Event Delegation
```javascript
// Instead of:
elements.forEach(el => DOMUtils.on(el, 'click', callback));

// Consider (for many elements):
parent.addEventListener('click', (e) => {
    if (e.target.matches('.child-selector')) {
        // handle
    }
});
```

### Pattern 2: Method Chaining (Optional Enhancement)
```javascript
// Current pattern (works well)
DOMUtils.addClass(element, 'class1');
DOMUtils.addClass(element, 'class2');

// Could be extended to:
element.classList.add('class1', 'class2');
```

### Pattern 3: Staggered Animations
```javascript
items.forEach((item, index) => {
    item.style.animationDelay = `${index * 150}ms`;
});
```

---

## 🧪 Testing Considerations

### Unit Test Examples (if needed)

```javascript
// Test DOMUtils
test('addClass adds class to element', () => {
    const el = document.createElement('div');
    DOMUtils.addClass(el, 'test');
    expect(el.classList.contains('test')).toBe(true);
});

// Test Navigation
test('toggleMobileMenu toggles active class', () => {
    const nav = new Navigation();
    nav.toggleMobileMenu();
    expect(DOMUtils.hasClass(nav.navMenu, 'active')).toBe(true);
});
```

---

## 🚀 Performance Optimizations Already Implemented

1. **Event Debouncing** - Resize events
2. **Lazy Animation** - Intersection Observer
3. **CSS Animations** - GPU accelerated transforms
4. **No Frameworks** - Pure vanilla JS
5. **Efficient Selectors** - Cached querySelector results
6. **Class Toggling** - Minimal DOM manipulation
7. **Image Loading** - Can be lazy loaded
8. **CSS Variables** - Single repaint for theme changes

---

## 📝 Code Comments

Code includes JSDoc-style comments:

```javascript
/**
 * Gallery manager with lightbox functionality
 * Handles image clicks, navigation, and closing
 */
class Gallery {
    constructor() {
        // ...
    }
}
```

---

## 🎓 Learning Resources

To understand this code:

1. **CSS Concepts**
   - Flexbox: https://flexboxfroggy.com
   - Grid: https://cssgridgarden.com
   - Custom Properties: MDN CSS Variables

2. **JavaScript Concepts**
   - Classes: MDN Class Syntax
   - Intersection Observer: MDN IO API
   - Event Listeners: MDN addEventListener

3. **Architecture Patterns**
   - OOP Principles: MVC pattern
   - Module Pattern: Encapsulation
   - Composition: Classes working together

---

## 🔒 Security Considerations

- **No eval()** - No dynamic code execution
- **No innerHTML** - Using textContent and proper DOM methods
- **External Links** - All open in new tabs
- **Form Validation** - Handled by Google Forms
- **No sensitive data** - Static content only
- **HTTPS ready** - Works on any secure hosting

---

## ♿ Accessibility Implementation

1. **Semantic HTML** - `<nav>`, `<main>`, `<section>`
2. **Heading Hierarchy** - H1, H2, H3 properly nested
3. **Alt Text** - All images have descriptive alt
4. **Color Contrast** - WCAG AA compliant
5. **Keyboard Navigation** - Arrows, Tab, Escape work
6. **Focus Indicators** - Visible on link hover
7. **Skip Links** - Could be added

---

## 📦 File Structure Summary

```
Heritage Farm/
├── index.html (1000+ lines)
│   ├── Meta tags & head
│   ├── Navigation bar
│   ├── 8 main sections
│   └── Footer
│
├── styles.css (1200+ lines)
│   ├── Variables & reset
│   ├── Component styles
│   ├── Animations
│   └── Responsive queries
│
├── script.js (700+ lines)
│   ├── Utility classes
│   ├── Feature classes
│   ├── Event handlers
│   └── Initialization
│
└── Documentation
    ├── README.md (comprehensive)
    ├── QUICK_START.md (setup guide)
    └── TECHNICAL.md (this file)
```

---

**Total Code**: ~3000 lines of well-documented, organized code
**Bundle Size**: ~50KB (HTML + CSS + JS uncompressed)
**No Dependencies**: Pure vanilla implementation
**Browser Support**: IE11+ (with graceful degradation)

---

Created: January 2025
Last Updated: January 15, 2025
