# Rentora — Design Reference Analysis & Specifications

## 1. Design Direction & Overview
The reference design represents a high-end luxury editorial real estate landing page for Rentora in Tangier, Morocco. The composition balances architectural elegance with warm Mediterranean tones: linen beige / cream surfaces, deep maritime navy blocks, muted champagne gold accents, and slate gray transitional sections.

---

## 2. Color Palette (Sampled Hex Values)
- **Primary Page Background (Cream / Linen)**: `#F3EFE6` / `#F0EBE1` (Soft warm beige)
- **Deep Navy (Brand, Cards, Footer)**: `#112847` / `#162C4C`
  - Footer Background: `#112643`
  - "What's Next" Navy Cards: `#112847`
  - Logo Mark & Text: `#1F2F46`
- **Champagne Gold / Tan (Accents, Buttons, Badges)**:
  - Gold Primary: `#C2A980`
  - Gold Light / Hover: `#D4BC94`
  - Gold Muted / Borders: `#D9CBB3`
  - Gold Serif Heading ("What's Next for Rentora"): `#C2A980`
- **Slate Gray (Dark Block & Gradient Midsection)**:
  - About Block Dark Slate: `#6E757C` $\rightarrow$ `#555C63`
  - "What's Next" Slate Gradient: `#72787E` $\rightarrow$ `#5C6268`
  - Explore Properties section background: `#F0EBE1` (clean contrast)
- **Service & Card Surfaces**:
  - Service Beige Tile: `#EBE4D8` / `#E5DDD1`
  - Property Card Background: `#FFFFFF`
  - Input & Outlined Tile Background: `rgba(255, 255, 255, 0.08)` / `rgba(255, 255, 255, 0.12)`
- **Typography Colors**:
  - Headline Dark: `#1B2533`
  - Body Text: `#4A525D`
  - Muted Text / Caption: `#7D8692`
  - Inverted White: `#FFFFFF`
  - Gold Accent Text: `#C2A980`

---

## 3. Typography Hierarchy
- **Heading Font**: `'Playfair Display', Georgia, 'Times New Roman', serif`
  - Hero Title: `3.5rem` / `56px`, `line-height: 1.15`, `font-weight: 500`
  - Section Headings (About, Services, What's Next, Explore): `2.25rem` / `36px`, `font-weight: 500`
  - Card Titles (Property cards, Service cards): `1.15rem` / `18px`, `font-weight: 600`
- **Body & Interface Font**: `'Inter', -apple-system, BlinkMacSystemFont, sans-serif`
  - Body Text: `0.9375rem` / `15px`, `line-height: 1.6`, `font-weight: 400`
  - Small / Subtext / Specs: `0.8125rem` / `13px`, `line-height: 1.5`, `font-weight: 400`
  - Navigation / Button Labels: `0.875rem` / `14px`, `font-weight: 500`
  - Eyebrows / Captions: `0.75rem` / `12px`, `font-weight: 600`, `letter-spacing: 0.05em`

---

## 4. Spacing Scale & Layout Grid
- **Container Max Width**: `1240px` (with `clamp(1rem, 4vw, 2rem)` side padding)
- **Vertical Section Spacing**: `clamp(4.5rem, 8vw, 7.5rem)`
- **Grid Layouts**:
  - **Hero**: Asymmetric split (Editorial text 48% | Photographic collage 52%)
  - **About Rentora**:
    - Top: 2-column text editorial
    - Middle: Asymmetric 4-photo collage with captions
    - Bottom: Full-bleed Dark Slate container with narrative + 2 side-by-side framed photos
  - **Our Services**: 2x2 balanced grid (`repeat(2, 1fr)`) with 2 photographic cards and 2 beige icon cards
  - **What's Next for Rentora**:
    - Top row: 5 outlined pill-tiles (`Maps`, `Saved`, `Smart Rec`, `Direct Msg`, `Advanced Search`)
    - Bottom row: 3 prominent dark navy cards with gold illustrations
  - **Explore Properties**: 3-column property cards grid (`repeat(3, 1fr)`) with centered "Properties page" CTA button
  - **Footer**: 4-column layout (Brand / Bio | Home | Services | Contact) + bottom legal bar

---

## 5. Border Radii & Elevation / Shadows
- **Border Radii**:
  - Buttons & Badges: `4px` to `6px` (Refined, crisp architectural aesthetic, not bubbly)
  - Photo Frames & Cards: `8px` to `12px`
  - Outlined Tiles: `8px`
- **Shadows**:
  - Soft ambient elevation: `0 10px 30px -5px rgba(27, 37, 51, 0.08)`
  - Card hover elevation: `0 20px 40px -10px rgba(27, 37, 51, 0.15)`
  - Subtle inset/outset border: `1px solid rgba(27, 37, 51, 0.08)`

---

## 6. Photo & Icon Inventory

### 6.1 Photos (Extracted to `assets/images/landing/`)
1. `hero-facade.jpg`: Tall wood-facade architectural building corner (hero bleed right)
2. `hero-kitchen.jpg`: Modern kitchen interior with leather chair and minimalist cabinetry
3. `hero-building.jpg`: Contemporary white residential building with cantilevered balconies
4. `about-woman-window.jpg`: Woman standing thoughtfully by a large sunlit window
5. `about-livingroom.jpg`: Open-plan minimalist living room with panoramic glass wall
6. `about-building-tall.jpg`: Upward perspective of timber architectural facade
7. `about-couple.jpg`: Couple sitting at a dining table reviewing plans ("Curated in Tangier")
8. `about-dining.jpg`: Warm residential lounge with armchair and coffee table
9. `about-team.jpg`: Rentora team of five professionals smiling ("Learn About Listings")
10. `services-map.jpg`: Interactive street map graphic with gold geo-pin
11. `services-interior.jpg`: Warm kitchen & living interior representing property details
12. `property-1.jpg`: Modern building exterior for Malabata property listing
13. `property-2.jpg`: Panoramic living room interior for Iberia listing 1
14. `property-3.jpg`: Contemporary residential facade for Iberia listing 2

### 6.2 Icons (Rebuilt as Crisp Inline SVG & Vector Glyphs)
1. **Header Logo Mark**: Minimalist house silhouette icon
2. **Hero Bullets**:
   - Key value points (Compass / Navigation icon)
   - Curated & verified properties (Shield-check / Building icon)
   - Accountable profiles (User / Verification icon)
3. **Services Cards**:
   - Publish Rental Properties (Document with edit pencil icon)
   - Connect Property Owners & Tenants (Handshake collaboration icon)
4. **What's Next Tiles & Cards**:
   - Maps / Interactive Property Maps (Map with location pin)
   - Saved / Saved Properties (Heart over folder / bookmark)
   - Smart Rec / Smart Recommendations (Profile card with gear wheels)
   - Direct Msg (Chat speech bubble)
   - Advanced Search (Magnifier with sliders)
5. **Property Cards**:
   - Surface area (Ruler / Square meter indicator)
   - Rooms & Baths (Bed & Bath glyphs)
6. **Footer Social Icons**:
   - LinkedIn, Instagram, YouTube, X / Twitter

