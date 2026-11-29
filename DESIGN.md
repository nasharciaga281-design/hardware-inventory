---
name: HIMS — Hardware Inventory Management System
description: An accession-ledger design system for accountable hardware inventory, custody, and maintenance.
colors:
  paper: "#f4efe6"
  paper-raised: "#fffdf8"
  paper-sunk: "#e9e2d5"
  ink: "#1b1c18"
  ink-soft: "#2d2e28"
  ink-deep: "#151612"
  oxblood: "#762b2b"
  oxblood-dark: "#572020"
  brass: "#8f7038"
  brass-light: "#c2a66a"
  line: "#d5ccbb"
  line-strong: "#aa9e8b"
  muted: "#585248"
  success: "#315f49"
  success-surface: "#e7f0e9"
  success-border: "#8fb19e"
  warning: "#825a16"
  warning-surface: "#f7ecd5"
  warning-border: "#c2a66a"
  danger: "#9d382f"
  danger-deep: "#842f2a"
  danger-surface: "#f8e6e3"
  danger-border: "#c98d84"
  focus: "#8f7038"
  focus-halo: "rgba(143, 112, 56, .18)"
  white: "#fffdf8"
  pure-white: "#ffffff"
  white-05: "#ffffff0d"
  selection: "#d9c79b"
  nav-surface: "#23241f"
  nav-surface-raised: "#30312a"
  nav-text: "#dcd6c8"
  nav-muted: "#a39b8c"
  nav-active: "#5a2c2b"
  nav-accent: "#c2a66a"
  row-hover: "#efe8dc"
  brass-icon: "#c2a66a"
  warm-highlight: "#c2a66a"
  warm-sand: "#f1c49e"
typography:
  display:
    fontFamily: "IBM Plex Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "34px"
    fontWeight: 600
    lineHeight: 1.16
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "IBM Plex Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "20px"
    fontWeight: 600
    lineHeight: 1.25
    letterSpacing: "-0.02em"
  title:
    fontFamily: "IBM Plex Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 600
    lineHeight: 1.2
    letterSpacing: "-0.01em"
  body:
    fontFamily: "IBM Plex Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.55
  label:
    fontFamily: "IBM Plex Mono, ui-monospace, SFMono-Regular, Consolas, monospace"
    fontSize: "10px"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "0.12em"
  micro:
    fontSize: "9px"
  caption:
    fontSize: "11px"
  small:
    fontSize: "12px"
  table:
    fontSize: "13px"
  field:
    fontSize: "14px"
  body-lg:
    fontSize: "16px"
  subhead:
    fontSize: "17px"
  section:
    fontSize: "20px"
  metric-sm:
    fontSize: "21px"
  metric:
    fontSize: "26px"
  panel-title:
    fontSize: "24px"
  page:
    fontSize: "28px"
  h1:
    fontSize: "28px"
  h2:
    fontSize: "20px"
  h3:
    fontSize: "16px"
  hero-compact:
    fontSize: "26px"
  hero-mid:
    fontSize: "30px"
  hero-large:
    fontSize: "34px"
rounded:
  sharp: "0px"
  seal: "50%"
  scroll-thumb: "10px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
  content-y: "28px"
  content-x: "32px"
  sidebar: "208px"
  sidebar-collapsed: "64px"
  topbar: "72px"
  section: "72px"
components:
  button-primary:
    backgroundColor: "{colors.oxblood}"
    textColor: "{colors.white}"
    typography: "{typography.label}"
    rounded: "{rounded.sharp}"
    padding: "10px 16px"
  button-primary-hover:
    backgroundColor: "{colors.oxblood-dark}"
    textColor: "{colors.white}"
    typography: "{typography.label}"
    rounded: "{rounded.sharp}"
    padding: "10px 16px"
  button-secondary:
    backgroundColor: "{colors.paper-raised}"
    textColor: "{colors.ink}"
    typography: "{typography.label}"
    rounded: "{rounded.sharp}"
    padding: "10px 16px"
  input-field:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.field}"
    rounded: "{rounded.sharp}"
    padding: "10px 12px"
  status-badge:
    backgroundColor: "{colors.paper-raised}"
    textColor: "{colors.muted}"
    typography: "{typography.label}"
    rounded: "{rounded.sharp}"
    padding: "4px 8px"
  summary-card:
    backgroundColor: "{colors.paper-raised}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.sharp}"
    padding: "18px 20px"
---

# Design System: HIMS — Hardware Inventory Management System

## Overview

**Creative North Star: "The Accession Register"**

HIMS reads like a maintained register, not a generic dashboard. Warm paper surfaces, ruled hairlines, tabular numerals, and a deep oxblood stamp create the feeling of a record that has been carefully opened, entered, and signed. Brass marks and mono annotations carry provenance; color is rare and administrative, never decorative.

The system is dense, calm, and accountable. Tables are primary evidence, cards are flat ledger panels, and navigation behaves like a set of indexed drawers. Motion in the register is minimal and mechanical: a drawer opens, a bar extends, a dialog settles. The public landing shows the same register language as a layered interface study: a large application surface behind three translucent table panels with restrained perspective. Nothing glows or performs for attention.

**Key Characteristics:**
- Paper-first surfaces with visible ink rules and tabular information.
- Square ledger panels, brass accents, and oxblood approval marks.
- IBM Plex Sans for voice; IBM Plex Mono for identifiers, labels, and counts.
- Responsive app shell with a collapsible, role-aware index.
- Shared public topbar on the landing and account pages, with centered Home, Service, Custody, and About links and no live inventory data exposed outside the authenticated app.
- Public register previews as three semi-transparent floating panels—Hardware Register, Assignments, and Maintenance—layered over a large abstract application interface.

## Colors

The palette is an archival paper-and-ink system with oxblood as the single authority color and brass as the cataloguing mark.

### Primary
- **Accession Oxblood**: Used for primary actions, active accents, dialog header rules, and approval marks. Its restraint signals authority.

### Secondary
- **Brass Rule**: Used for summary-card rules, focus rings, stamp borders, and subtle chart accents. It marks a record without shouting.

### Neutral
- **Archival Paper**: The default page field.
- **Raised Ledger**: Panels, dialogs, inputs, and tables resting one layer above the page.
- **Sunken Ledger**: Table heads, inset strips, and quiet secondary fills.
- **Register Ink**: Headings, primary text, and structural rules.
- **Muted Annotation**: Metadata, timestamps, helper copy, and inactive states.
- **Navigation Ink**: A near-black green-gray rail with quiet labels and an oxblood active block.
- **Utility Tints**: Warm highlights and success/danger fills used only inside registered states.

### Named Rules

**The Oxblood Stamp Rule.** Oxblood is reserved for actions and decisions: approve, submit, active, stamped. It never becomes a background texture or decorative gradient.

**The Brass Rule.** Brass appears as a line, dot, stamp border, or focus ring. It does not become large filled surfaces.

## Typography

**Display Font:** IBM Plex Sans (with system sans fallback)  
**Body Font:** IBM Plex Sans (with system sans fallback)  
**Label/Mono Font:** IBM Plex Mono (with monospace fallback)

**Character:** Plex Sans gives the system an institutional, legible voice. Plex Mono turns identifiers, states, counts, and labels into register entries rather than decoration.

### Hierarchy

- **Display** (600, 34px, 1.16): Landing headline only; tight tracking and a hard stop at two to three lines.
- **Headline** (600, 20px, 1.25): Section titles, page titles, and prominent page statements.
- **Title** (600, 16px, 1.2): Panel titles, dialog titles, and record names.
- **Body** (400, 15px, 1.55): Default reading text, table cells, and form help.
- **Label** (600, 10px, 0.12em, uppercase): Mono metadata, column headers, badges, crumbs, and buttons.
- **Metric** (600, 26px, mono): Summary-card values and register totals.
- **Utility steps** (9–30px): Micro annotations, dense table copy, compact metrics, and responsive landing type.

### Named Rules

**The Mono Ledger Rule.** Asset tags, counts, dates, statuses, and section labels use IBM Plex Mono. Prose never uses mono for emphasis.

## Layout

The app shell uses a fixed 208px index rail that collapses to 64px, a sticky 72px topbar, and a content field capped at 1440px. The shared topbar carries only page context and account controls; register totals and status summaries belong to the Dashboard and other authenticated register surfaces. Content padding is 28px 32px at desktop, tightening to 20px at narrow widths. Summary grids use four columns at full size, two at 1180px, and one at 700px.

The landing page uses a 1320px container with a two-column opening field: explanatory copy and a layered analytics composition share the left column, and the access form sits to the right slightly below the headline. Public pages share the same ruled topbar; its centered navigation starts with Home, followed by Service, Custody, and About, while the actions hold only sign-in and request-access. Account pages use a consistent centered compact shell with stable desktop dimensions and contained panel scrolling only when needed; the back link at the top of the dark first column. The analytics composition is not a separate row: a large abstract application surface sits behind three semi-transparent chart panels at restrained angles and depths, and the panels stack into a quiet column on narrow screens. The stage height is controlled so the row ends cleanly with no trailing gap. Below the opening field, information is organized as ruled rows and numbered sequences rather than equal-sized cards.

Key breakpoints are 1180px for dense shell metrics, 900px for the mobile navigation drawer, 860px for the landing menu, 700px for stacked forms and tables, and 480px for tighter hero type.

## Elevation & Depth

Depth is quiet and ambient. Panels are flat at rest and separated by hairline rules; shadows appear only to lift dialogs, the largest register panels, and the public landing's layered interface composition. Tonal layering between paper, raised, and sunken surfaces carries most of the hierarchy.

### Shadow Vocabulary

- **Ambient panel** (`box-shadow: 0 8px 24px rgba(27, 28, 24, .10)`): Used on major register panels and the public access card.
- **Dialog lift** (`box-shadow: 0 18px 44px rgba(27, 28, 24, .18)`): Used on dialogs and the landing access moment.

### Named Rules

**The Flat-By-Default Rule.** Cards, rows, and panels have square corners and 1px borders. Shadows are not the default way to separate content; the public landing's layered interface composition is the deliberate exception, using shallow perspective, translucency, and soft offset shadows to explain the product without becoming a decorative scene.

## Shapes

Rectangles and rules define the system. Corners are sharp (`0px`); circles are limited to avatar initials, status dots, and chart geometry. Accent borders appear as 3–4px top or left strokes on ledger panels, summary cards, and dialogs. No pill cards, soft containers, or rounded button stacks.

## Components

### Buttons

- **Shape:** Square corners (`0px`), 40px minimum height, 10px 16px padding.
- **Primary:** Oxblood fill with white mono label; hover deepens to oxblood-dark.
- **Secondary:** Raised-paper fill, line-strong border, ink label; hover moves to sunken paper and an ink border.
- **Focus:** Brass focus ring with a translucent halo.

### Chips / Status Badges

- **Style:** Square, 1px border, small mono label, 5px state dot, 4px 8px padding.
- **States:** Success for completed/available, warning for assigned/active/ongoing, danger for maintenance/overdue/rejected, neutral for returned/inactive.

### Cards / Containers

- **Corner Style:** Sharp corners (`0px`).
- **Background:** Raised paper over archival paper; sunken paper for table heads.
- **Border:** 1px line rule; selected major panels use a 3px oxblood or brass top stroke.
- **Internal Padding:** 18px 20px for summary cards, 28px for dialogs and larger panels.

### Inputs / Fields

- **Style:** Square paper field with line-strong border and 14px body text.
- **Focus:** Brass border and a 3px translucent brass halo.
- **Labels:** Uppercase mono labels with 7px gap before the control.
- **Disabled:** Sunken paper with muted text and not-allowed cursor.

### Navigation

- **Style:** Deep ink rail with grouped mono section labels and square nav links.
- **States:** Hover uses a raised ink fill; active uses an oxblood block with an oxblood left rule.
- **Collapse:** Desktop rail collapses from 208px to 64px icons with state stored in `hims.sidebar.collapsed.v2`; narrow screens become a 208px drawer with scrim and Escape-to-close. The old `hims.sidebar.collapsed` key is removed on first run.

### Signature Component: Public Header

- **Purpose:** One reusable navigation frame for the landing, login, and registration pages.
- **Structure:** Brass mark with the HIMS name, centered `Home`, `Service`, `Custody`, and `About` links, and sign-in/request-access actions inside a ruled paper bar.
- **Behavior:** Home is the first centered navigation link and returns to the landing page. The header collapses to a labeled menu at 860px. It carries no inventory counts, record rows, or internal status data.

### Account Controls

- **Compact shell:** Login and register pages use a consistent centered shell with stable desktop dimensions, contained panel scrolling only when needed, and mobile layouts that grow naturally; dialogs and authentication behavior are unchanged.
- **Back link:** Sits at the top of the dark first column and returns to the landing page.
- **Password toggle:** Uses visible/hidden eye icons with `aria-pressed` and an action-specific label; it never clears or rewrites the field value. The landing sign-in field uses the same control.
- **Verification dialog:** Shows server-confirmed resend outcomes only, with an accurate cooldown and a resend form contained in the dialog.

### Signature Component: Layered Analytics Preview

- **Purpose:** A public, presentation-only demonstration of three HIMS analytics capabilities: inventory overview, asset trends, and maintenance workload.
- **Structure:** The composition sits in the opening field's left column before the access form; a large abstract application interface sits behind three semi-transparent rectangular panels at slightly different angles and depths. Each panel uses the app's ruled panel heading, a mono `Illustrative` note, and a restrained chart.
- **Charts:** Inventory Overview shows a hardcoded asset-distribution bar chart. Asset Trends shows a hardcoded six-month line chart. Maintenance shows a hardcoded stacked workload-by-status chart.
- **Typography and surface:** IBM Plex Sans labels, IBM Plex Mono annotations and values, translucent paper surfaces, sunken chart tracks, hairline borders, inset highlights, and soft offset shadows with a restrained blur.
- **Depth:** The stage uses a shallow perspective, small rotations, and layered translateZ offsets; the background application interface is schematic and never carries live records.
- **Content:** Every value is fictional and hardcoded for presentation only. The panels do not query, receive, or expose database records. Each panel keeps an `Illustrative` badge and a permanent `Sample data — not live data` footer note below its analytics content. Hover brings the card to the foreground with subtle elevation only.
- **Motion:** None. The composition is deliberately static and secondary to the headline and registration actions.

## Do's and Don'ts

### Do:
- **Do** use ruled hairlines, square panels, and tabular mono values to build hierarchy.
- **Do** keep oxblood rare and purposeful: primary actions, active decisions, and stamps.
- **Do** preserve real database values in every authenticated count, table, and register extract.
- **Do** keep public pages free of live register data and use only explicitly illustrative preview values.
- **Do** keep the landing analytics composition quiet, legible, and secondary to the headline and account actions.
- **Do** collapse the sidebar to icons at desktop and use a drawer under 900px.

### Don't:
- **Don't** add kicker or eyebrow labels above headings; a section number is allowed when it is content.
- **Don't** use rounded pill cards, blue-tinted shadows, or gradient text.
- **Don't** use dummy values, fake metrics, or decorative progress states in register surfaces; the landing analytics panels are the only explicitly illustrative charts, and they are presentation-only.
- **Don't** use cartoon hardware illustrations, exaggerated shadows, or playful animations in the landing composition.
- **Don't** replace the mono register language with generic uppercase sans labels.
