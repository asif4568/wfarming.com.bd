# W Farming - Sustainable Agriculture Portfolio Website

A beautiful, single-page portfolio website for a farming business showcasing ethical, halal, and sustainable agricultural practices. Inspired by the clean, editorial design philosophy of freshie.farm.

## 🌾 Overview

**W Farming** is a static HTML/CSS/JavaScript website that tells the story of a sustainable farming business. It emphasizes storytelling, trust, and community connection rather than acting as a shopping platform. Orders are handled through Google Forms, keeping the experience simple and direct.

### Key Features

- ✅ **Single-page design** with smooth scrolling navigation
- ✅ **Responsive and mobile-first** layout
- ✅ **Fast and lightweight** (vanilla JavaScript, no frameworks)
- ✅ **Accessibility compliant** with semantic HTML
- ✅ **Scroll animations** using Intersection Observer API
- ✅ **Interactive gallery** with lightbox functionality
- ✅ **OOP JavaScript architecture** with modular classes
- ✅ **Farm-to-table aesthetic** with earthy color palette
- ✅ **Trust indicators** (certifications and badges)
- ✅ **Mobile menu** with smooth interactions

## 📁 Project Structure

```
d:/W Farming/
├── index.html          # Main HTML file with all sections
├── styles.css          # Complete CSS stylesheet (modular design system)
├── script.js           # Object-oriented JavaScript implementation
└── README.md           # This file
```

## 🎨 Design System

### Color Palette

| Name | Value | Usage |
|------|-------|-------|
| Primary Green | `#2d5016` | Headers, buttons, accents |
| Secondary Brown | `#8b7355` | Subtle text, secondary elements |
| Harvest Gold | `#d4a574` | CTA buttons, highlights |
| Off-White | `#f5f3f0` | Section backgrounds |
| Dark Text | `#3d3d3d` | Body text |
| Light Text | `#666666` | Secondary text |

### Typography

- **Headers**: Georgia, Garamond (serif) - Premium, editorial feel
- **Body**: System fonts (sans-serif) - Clean, readable
- **Font Sizes**: Responsive, from `0.75rem` to `3.5rem`
- **Letter Spacing**: Generous spacing for premium feel

### Spacing System

```
xs: 0.5rem    sm: 1rem    md: 1.5rem    lg: 2rem
xl: 3rem      2xl: 4rem   3xl: 6rem
```

## 📄 HTML Structure

### 1. Navigation Bar (Fixed)
- Logo with farm name
- Smooth scroll links to all sections
- Mobile hamburger menu
- Sticky on scroll

### 2. Hero Section
- Full-width, inspiring imagery
- Brand statement: "From Our Land to Your Table"
- Subtitle about values
- Two CTA buttons (Our Story, Order Now)

### 3. About Section
- Editorial-style storytelling
- Three content blocks:
  - A Family Legacy
  - Our Philosophy (Halal, Sustainable, Chemical-Free)
  - Our Community

### 4. Produce Section
- Three product cards (Fish, Chicken, Meat)
- Each includes:
  - Beautiful product image
  - Short narrative description
  - Farming methods
  - Order CTA button
  - Halal certification badge

### 5. Agrotourism Section
- Four experience cards:
  - Educational Farm Tour
  - Seasonal Harvest Experience
  - Family Farm Day
  - Wellness Retreat
- Each includes activities, duration, and booking CTA

### 6. Gallery Section
- Masonry-style image grid
- 8 farm lifestyle images
- Clickable lightbox viewer
- Keyboard navigation support

### 7. Order Section
- Explanation of ordering process
- Four CTA buttons for different product types
- Links to Google Forms

### 8. Contact Section
- Contact card grid (Phone, WhatsApp, Email, Visit)
- Trust indicators (4 badges)
- Social media links

### 9. Footer
- Quick links
- Social media
- Copyright and legal links

## 🎯 CSS Architecture

### Reset & Variables
- Complete CSS reset
- CSS custom properties for colors, spacing, typography
- Transition and animation defaults

### Component Classes
- `.hero`, `.hero-title`, `.hero-subtitle`
- `.produce-card`, `.produce-image`, `.produce-overlay`
- `.experience-card`, `.experience-image`
- `.gallery-item`, `.lightbox`
- `.contact-card`, `.trust-badge`

### Animations
- `slideUpFade` - Elements slide up with fade-in
- `fadeIn` - Pure fade-in effect
- `slideInFromLeft/Right` - Directional slides
- Staggered delays for card animations

### Responsive Breakpoints
- **Desktop**: Full layout
- **Tablet (768px)**: Adjusted spacing, responsive grid
- **Mobile (480px)**: Single-column layout, hidden elements

## 💻 JavaScript Architecture

### OOP Classes

#### Utility Classes
1. **DOMUtils** - DOM manipulation helpers
   - `addClass()`, `removeClass()`, `toggleClass()`
   - `query()`, `queryAll()` for element selection
   - `on()`, `onAll()` for event binding

2. **AnimationUtils** - Animation utilities
   - `slideUp()` - Animate elements with slide-up effect
   - `fadeIn()` - Fade animation
   - `isInViewport()` - Check if element is visible

#### Functional Classes
1. **Navigation** - Sticky navbar and mobile menu
   - Handles scroll events
   - Mobile menu toggle
   - Closes menu on link click

2. **Gallery** - Image lightbox functionality
   - Opens lightbox on image click
   - Previous/next navigation
   - Keyboard support (Arrow keys, Escape)

3. **ScrollAnimations** - Intersection Observer based animations
   - Triggers fade-in/slide-up on scroll
   - Fallback for older browsers

4. **SmoothScroll** - Smooth scrolling to anchors
   - Handles all `href="#id"` links
   - Smooth behavior with offset for navbar

5. **SectionObserver** - Section-level animations
   - Observes sections entering viewport
   - Staggers card animations

6. **HeaderReveal** - Reveals section headers
   - Animates headers on scroll
   - Smooth fade and slide effects

7. **ProduceCards** - Produce card animations
   - Staggered animation on page load
   - Slide-up with fade effect

8. **ExperienceCards** - Experience card animations
   - Similar to produce cards
   - Staggered timing

9. **ContactCards** - Contact information animations
   - Triggers on scroll
   - Delayed animation sequence

10. **TrustBadges** - Trust indicator animations
    - Animates certification badges
    - Grouped animation on scroll

#### Main App Class
**HeritageApp** - Initializes all modules
- Creates instances of all classes
- Logs initialization status
- Tracks page performance metrics

### Performance Optimizations

1. **Debouncing** - Resize events
2. **Throttling** - Scroll events (in utility)
3. **Intersection Observer** - Lazy trigger animations
4. **Efficient event delegation** - Batched event listeners

## 🔧 Customization Guide

### Change Farm Name
Edit the logo text in HTML and CSS:
```html
<span class="logo-text">Your Farm Name</span>
```

### Update Contact Information
Replace placeholder info in the Contact section:
```html
<a href="tel:+1234567890">Your Phone</a>
<a href="https://wa.me/your-number">WhatsApp</a>
<a href="mailto:your-email@farm.com">Email</a>
```

### Create Google Forms
1. Go to [Google Forms](https://forms.google.com)
2. Create forms for: Fish Orders, Chicken Orders, Meat Orders, Farm Visits
3. Replace the placeholder URLs in HTML:
```html
<a href="https://your-google-form-url" target="_blank">Order Fish</a>
```

### Change Colors
Edit CSS variables in `:root`:
```css
--color-primary: #2d5016;      /* Change to your green */
--color-accent: #d4a574;       /* Change to your gold */
```

### Replace Images
Update image URLs in HTML. Currently uses Unsplash URLs:
```html
<img src="your-image-url.jpg" alt="Description">
```

### Customize Sections
Each section is self-contained and can be:
- Reordered in HTML
- Hidden by removing the section
- Styled differently with custom CSS classes

## 📱 Responsive Features

### Mobile Menu
- Hamburger toggle on screens < 768px
- Smooth slide-down animation
- Auto-closes on link click

### Layout Changes
- **Tablet**: 2-column grids become single column
- **Mobile**: All grids stack vertically
- **Small screens**: Reduced spacing and font sizes

### Touch Optimizations
- Large tap targets for buttons (min 44px)
- Proper spacing between interactive elements
- No hover-dependent features

## ♿ Accessibility

### Semantic HTML
- `<nav>`, `<main>`, `<section>`, `<article>`, `<footer>`
- Proper heading hierarchy (h1, h2, h3)
- `<img>` elements with alt text

### Color Contrast
- WCAG AA compliant contrast ratios
- Green + White: 7.8:1
- Text on light backgrounds: 6.5:1+

### Keyboard Navigation
- All links and buttons keyboard accessible
- Gallery navigation with arrow keys
- Escape key closes lightbox

### Screen Readers
- Semantic structure aids navigation
- Alt text for all images
- Proper ARIA labels where needed

## 🚀 Deployment

### Simple HTTP Server (Local Testing)
```bash
# Using Python 3
python -m http.server 8000

# Using Node.js (http-server)
npx http-server

# Using VS Code Live Server extension
# Right-click index.html → "Open with Live Server"
```

### Static Hosting Options
- **Netlify**: Drag and drop folder
- **Vercel**: Connect Git or upload
- **GitHub Pages**: Push to repo, enable Pages
- **Cloudflare Pages**: Simple deployment
- **Firebase Hosting**: Google hosting with CLI

### Performance Checklist
- ✅ Images optimized (Unsplash provides optimized versions)
- ✅ CSS minified in production
- ✅ JavaScript minified in production
- ✅ No external dependencies (pure vanilla)
- ✅ Lazy loading ready
- ✅ Mobile-responsive

## 🎬 Usage Instructions

1. **Open in Browser**
   - Simply open `index.html` in any modern browser
   - No build process or server required

2. **Customize Content**
   - Edit text in HTML file
   - Replace images with your own
   - Update contact details and links

3. **Deploy**
   - Upload all three files to your hosting
   - Files must be in same directory
   - Works with any static hosting

## 📊 Browser Support

- ✅ Chrome/Edge 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)

### Feature Detection
- **Intersection Observer**: All modern browsers, fallback included
- **CSS Grid/Flexbox**: All modern browsers
- **CSS Variables**: IE not supported (acceptable for 2025)

## 🔐 Privacy & Security

- No data collection (static website)
- No cookies or trackers
- Form submissions via Google Forms (their security)
- Links to external sites open in new tabs

## 📝 Content Tips

### Storytelling
- Lead with emotional connection (heritage, values)
- Use second person ("your table", "your farm visit")
- Include farm history and family story
- Emphasize benefits: health, sustainability, ethics

### Product Descriptions
- Focus on farming method, not specifications
- Use sensory language (fresh, natural, pure)
- Highlight certifications (Halal, Organic)
- Keep descriptions 2-3 sentences

### Calls to Action
- Use action verbs: Order, Book, Discover, Join
- Create urgency when appropriate (seasonal)
- Multiple CTA options (different products)
- Make it easy to take next step

## 🐛 Troubleshooting

### Smooth scroll not working
- Ensure `scroll-behavior: smooth` supported
- Check for conflicting CSS
- JavaScript smooth scroll as fallback (enabled)

### Mobile menu not closing
- Check if `display` CSS overriding flexbox
- Verify JavaScript is loaded
- Check browser console for errors

### Gallery lightbox not opening
- Verify gallery item HTML has proper structure
- Check image src attributes
- Ensure `#lightbox` element exists

### Animations not showing
- Check browser supports Intersection Observer
- Verify CSS animation properties loaded
- Inspect for conflicting z-index

## 📚 Resources

- [CSS Reference](https://developer.mozilla.org/en-US/docs/Web/CSS)
- [JavaScript Guide](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide)
- [Intersection Observer API](https://developer.mozilla.org/en-US/docs/Web/API/Intersection_Observer_API)
- [Google Forms](https://forms.google.com)
- [Unsplash Images](https://unsplash.com)

## 📄 License & Credits

This is a custom implementation inspired by freshie.farm's design philosophy.

- Design Philosophy: Editorial, clean, nature-centric
- Images: Unsplash (free, high-quality)
- Fonts: System fonts + Georgia serif
- No external libraries used

## 🤝 Support

For customization questions:
1. Review CSS variables for theming
2. Check JavaScript classes for behavior changes
3. Modify HTML structure as needed
4. Test responsive design on multiple devices

---

**Built with ❤️ for sustainable agriculture**

Created: January 2025
Last Updated: January 15, 2025
