---
name: "PocketThrift Acubi Streetech"
description: "A minimal, crisp, editorial Korean streetwear design system for curated preloved fashion with 1-of-1 stock mechanics."
---

## Overview

PocketThrift is a curated preloved thrift fashion marketplace built on the principle of extreme scarcity: every single piece is unique (1 item = 1 stock, first pay first get). The aesthetic translates the 'Acubi clean aesthetic' and 'Streetech' lookbook reference into a responsive web experience: crisp hairlines, wide uppercase editorial typography, minimal monochrome backgrounds, photo-first framing, and an electric Sky Blue accent.

The experience feels like browsing a high-end avant-garde streetwear showroom or an archival lookbook, balanced with utilitarian clarity and playful Indonesian-English thrift culture touchpoints.

## Colors

The palette is strictly controlled: 90% monochrome neutrals (#141414, #F4F4F6, #8E8E93, #FFFFFF) and 10% electric Sky Blue (#89CFF0) reserved strictly for calls-to-action, category pills, active filter toggles, stock status badges, and the footer brand mark.

- **Charcoal Black (#141414):** Deep structural base for typography, primary action surfaces, dark control panels, and the statement footer.
- **Light Gray (#F4F4F6):** Calibrated neutral canvas for pages, card containers, and gallery framing.
- **Medium Gray (#8E8E93):** Precision hairlines, secondary meta-text, timestamps, and booked/disabled states.
- **Pure White (#FFFFFF):** Crisp card backgrounds, floating top navigation, search input fields, and pristine photo backdrops.
- **Sky Blue (#89CFF0):** High-energy electric accent for badges, hover states, active indicators, and checkout triggers.

```yaml
colors:
  accent: "#89CFF0"
  on-accent: "#141414"
  charcoal: "#141414"
  light-gray: "#F4F4F6"
  medium-gray: "#8E8E93"
  pure-white: "#FFFFFF"
  light:
    primary: "#141414"
    on-primary: "#FFFFFF"
    secondary: "#8E8E93"
    on-secondary: "#282828"
    surface: "#F4F4F6"
    on-surface: "#141414"
    surface-variant: "#FFFFFF"
    on-surface-variant: "#141414"
    outline: "#8E8E93"
```

## Typography

The typographic system pairs the wide, futuristic display presence of **Syne** with the crisp geometric utility of **Sora**, alongside **Space Mono** for archival codes, item SKU identifiers, and pricing.

```yaml
typography:
  display-lg:
    fontFamily: "Syne"
    fontSize: 48px
    fontWeight: 800
    lineHeight: 52px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Syne"
    fontSize: 32px
    fontWeight: 800
    lineHeight: 38px
    letterSpacing: -0.25px
  display-md:
    fontFamily: "Syne"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 42px
    letterSpacing: -0.25px
  display-md-mobile:
    fontFamily: "Syne"
    fontSize: 26px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: 0px
  headline-lg:
    fontFamily: "Syne"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: 0.5px
  headline-md:
    fontFamily: "Syne"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: 0.5px
  headline-sm:
    fontFamily: "Syne"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0.25px
  body-lg:
    fontFamily: "Sora"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Sora"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Sora"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Sora"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0.5px
  label-md:
    fontFamily: "Sora"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.5px
  label-sm:
    fontFamily: "Sora"
    fontSize: 10px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 1px
  mono-md:
    fontFamily: "Space Mono"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: -0.25px
  mono-sm:
    fontFamily: "Space Mono"
    fontSize: 11px
    fontWeight: 400
    lineHeight: 14px
    letterSpacing: 0px
```

## Layout & Spacing

A modular 12-column grid for desktop viewports scaling down to fluid 2-column and 1-column layouts on mobile. Generous 48px to 64px section spacing creates a gallery lookbook breathing room.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section-sm: 40px
  section-md: 64px
  section-lg: 96px
  page-margin: 24px
```

## Elevation & Depth

No traditional diffuse blur drop shadows. Depth and visual structure are achieved exclusively through razor-sharp 1px border lines (#8E8E93 and #141414), subtle contrast between Light Gray (#F4F4F6) and Pure White (#FFFFFF) surfaces, and solid high-contrast dark panels.

## Shapes

Sharp, industrial, geometric lines with precise micro-corners. Standard interactive elements and cards use 0px or subtle 4px to 6px radii to echo technical streetwear garment labels. Badges and filter pills utilize pill capsules (full radius).

```yaml
rounded:
  none: 0px
  xs: 2px
  sm: 4px
  DEFAULT: 6px
  md: 8px
  lg: 12px
  full: 9999px
```

## Motion & Micro-interaction

Micro-interactions are snappy and editorial. Hovering over a product card reveals the alternate fit/look photo with a seamless 200ms opacity crossfade. CTAs feature crisp scale and background transitions without heavy bouncing.

```yaml
motion:
  hover-fade:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.16, 1, 0.3, 1)
  panel-slide:
    duration: 250ms
    delay: 0ms
    timingFunction: cubic-bezier(0.16, 1, 0.3, 1)
```

## Voice & Content Strategy

- **Tone:** Minimalist, editorial, effortless streetwear culture with friendly Indonesian-English thrift vernacular ("Drop 04", "1 of 1 Only", "Siapa Cepat Dia Dapat", "Adopted / Sold", "Curated Preloved Vault").
- **Pricing:** Explicit Indonesian Rupiah formatted with clean separators (e.g. Rp 185.000, Rp 240.000).
- **Stock Rule:** High urgency without gimmicks. "1 item = 1 stock. Once it's gone, it's gone."

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html`: `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html`: `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html`: `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Searchbar** → `@components/searchbar.html`: `searchbar-standard`, `searchbar-with-suggestions`
