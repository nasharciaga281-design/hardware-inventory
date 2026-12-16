---
name: HIMS — Hardware Inventory Management System
description: A two-voice design system: an accession-register workspace and a centered public opening for accountable hardware inventory and custody.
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
  public-display:
    fontFamily: "Space Grotesk, Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.5rem, 6vw, 4.75rem)"
    fontWeight: 500
    lineHeight: 1.04
    letterSpacing: "-0.03em"
  public-title:
    fontFamily: "Space Grotesk, Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.75rem, 3.4vw, 2.75rem)"
    fontWeight: 500
    lineHeight: 1.08
    letterSpacing: "-0.025em"
  public-lede:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1rem, 1.35vw, 1.125rem)"
    fontWeight: 400
    lineHeight: 1.6
  public-label:
    fontFamily: "JetBrains Mono, ui-monospace, SFMono-Regular, Consolas, monospace"
    fontSize: "10px"
    fontWeight: 500
    lineHeight: 1.3
    letterSpacing: "0.2em"
rounded:
  soft: "5px"
  panel: "8px"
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
    rounded: "{rounded.soft}"
    padding: "10px 16px"
  button-primary-hover:
    backgroundColor: "{colors.oxblood-dark}"
    textColor: "{colors.white}"
    typography: "{typography.label}"
    rounded: "{rounded.soft}"
    padding: "10px 16px"
  button-secondary:
    backgroundColor: "{colors.paper-raised}"
    textColor: "{colors.ink}"
    typography: "{typography.label}"
    rounded: "{rounded.soft}"
    padding: "10px 16px"
  input-field:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.field}"
    rounded: "{rounded.soft}"
    padding: "10px 12px"
  status-badge:
    backgroundColor: "{colors.paper-raised}"
    textColor: "{colors.muted}"
    typography: "{typography.label}"
    rounded: "{rounded.soft}"
    padding: "4px 8px"
  summary-card:
    backgroundColor: "{colors.paper-raised}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.soft}"
    padding: "18px 20px"
  public-button-primary:
    backgroundColor: "{colors.oxblood}"
    textColor: "{colors.paper-raised}"
    typography: "{typography.field}"
    rounded: "{rounded.soft}"
    padding: "14px 26px"
  public-button-primary-hover:
    backgroundColor: "{colors.oxblood-dark}"
    textColor: "{colors.paper-raised}"
    typography: "{typography.field}"
    rounded: "{rounded.soft}"
    padding: "14px 26px"
  public-button-secondary:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.field}"
    rounded: "{rounded.soft}"
    padding: "14px 26px"
  public-nav-link:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.public-label}"
    rounded: "{rounded.soft}"
    padding: "10px 2px"
---

# Design System: HIMS — Hardware Inventory Management System

## Overview

**Creative North Star: "The Accession Register"**

HIMS reads like a maintained register, not a generic dashboard. Warm paper surfaces, ruled hairlines, tabular numerals, and a deep oxblood stamp create the feeling of a record that has been carefully opened, entered, and signed. Brass marks and mono annotations carry provenance; color is rare and administrative, never decorative.

The product speaks in two voices of one family. Inside the app, the register is dense, calm, and accountable: tables are primary evidence, cards are flat ledger panels, and navigation behaves like a set of indexed drawers. Publicly, the same register is opened wide: a centered opening on archival paper with measured architectural grid lines, a soft brass glow, and exactly one floating custody card; the visitor reads one promise and enters through a single quiet Login action. The public opening swaps IBM Plex for Space Grotesk display, Inter body, and JetBrains Mono annotation, while keeping the paper, ink, oxblood and brass identity intact.

**Key Characteristics:**
- Paper-first surfaces with visible ink rules and tabular information.
- Square ledger panels, brass accents, and oxblood approval marks.
- IBM Plex Sans for the register's voice; IBM Plex Mono for identifiers, labels, and counts.
- Public pages: Space Grotesk display, Inter body, JetBrains Mono accents, on the same paper palette.
- Responsive app shell with a collapsible, role-aware index.
- Shared public topbar on the landing and account pages: brand mark left, one quiet action right, and no live inventory data exposed outside the authenticated app.
- The public opening floats a single register preview card that speaks the custody vocabulary; it replaces the earlier layered analytics collage.

## Colors

The palette is an archival paper-and-ink system with oxblood as the single authority color and brass as the cataloguing mark.

### Primary
- **Accession Oxblood**: Used for primary actions, active accents, dialog header rules, and approval marks. Its restraint signals authority.

### Secondary
- **Brass Rule**: Used for summary-card rules, focus rings, stamp borders, grid accents, and subtle chart accents. It marks a record without shouting.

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

**The Measured Field Rule.** The public opening's architectural grid is drawn in register ink at 7–10% alpha over paper at an 88px cell with a stronger 440px major rule, faded by a wide radial mask. It is measuring-tool ruling, never a dark blueprint fill, texture or noise.

**The Single Card Rule.** The public opening floats exactly one register card. It carries real product vocabulary (custody states, lifecycle steps), never invented metrics, and is rotated a few degrees at most.

## Typography

**Display Font (register):** IBM Plex Sans (with system sans fallback)
**Body Font (register):** IBM Plex Sans (with system sans fallback)
**Label/Mono Font (register):** IBM Plex Mono (with monospace fallback)
**Display Font (public):** Space Grotesk (with Inter and system sans fallback)
**Body Font (public):** Inter (with system sans fallback)
**Label/Mono Font (public):** JetBrains Mono (with monospace fallback)

**Character:** Plex Sans gives the working register an institutional, legible voice; Plex Mono turns identifiers, states, counts, and labels into register entries rather than decoration. The public opening is slicker and more geometric: Space Grotesk speaks in tight display lines, Inter explains at a comfortable measure, and JetBrains Mono annotates asset tags, statuses, section metadata, and the eyebrow.

### Hierarchy

- **Register Display** (Plex Sans 600, 34px, 1.16): Authenticated page statements.
- **Register Headline** (Plex Sans 600, 20px, 1.25): Section titles, page titles, panel titles.
- **Register Body** (Plex Sans 400, 15px, 1.55): Default reading text, table cells, form help.
- **Register Label** (Plex Mono 600, 10px, 0.12em, uppercase): Column headers, badges, crumbs, buttons.
- **Register Metric** (Plex Mono 600, 26px): Summary-card values and register totals.
- **Public Display** (Space Grotesk 500, clamp(2.5rem, 6vw, 4.75rem), 1.04, -0.03em): The landing headline only; balanced, two to three lines.
- **Public Title** (Space Grotesk 500, clamp(1.75rem, 3.4vw, 2.75rem), 1.08, -0.025em): Landing section headings.
- **Public Lede** (Inter 400, clamp(1rem, 1.35vw, 1.125rem), 1.6): The two-line value proposition, max ~54ch.
- **Public Label** (JetBrains Mono 500, 10px, 0.2em, uppercase): Eyebrow, statuses, tags, card annotations, nav action.

### Named Rules

**The Mono Ledger Rule.** Asset tags, counts, dates, statuses, and section labels use a mono face. Prose never uses mono for emphasis.

**The Three Voices Rule.** On public pages Space Grotesk speaks (display), Inter explains (body), and JetBrains Mono annotates (data, metadata, status). No face takes another's job.

**The Drawn Symbol Rule.** Public content marks use one authored 24px line-icon set (tag, grid, handoff, gear, shield, key, book, eye) at a single 1.6px stroke with square caps: brass at rest, oxblood on hover, and paper on an oxblood fill. No emoji or unicode glyph stands in for an icon.

## Layout

The app shell uses a fixed 208px index rail that collapses to 64px, a sticky 72px topbar, and a content field capped at 1440px. Content padding is 28px 32px at desktop, tightening to 20px at narrow widths. Summary grids use four columns at full size, two at 1180px, and one at 700px.

The public pages use a 1280px container and an 80px ruled header. The landing hero centers a single column (max 900px) within the viewport minus the header, with generous breathing room. Below the hero, sections run at a clamp(56px, 6.5vw, 84px) rhythm, separated by hairlines; the roles section sits on raised paper. Section heads are a single one-line display heading; the contents carry the explanation. The hardware rail floats at the left margin and the register card at the right margin from 1320px up; the card stacks centered beneath the hero copy below that. Account pages keep their centered compact auth shell under the same public header, on the same measured grid ground as the landing.

The landing page uses a small ink dot as its cursor, growing to an oxblood dot inside a brass ring over links and buttons; form fields keep the native text cursor.

Key breakpoints are 1180px for dense shell metrics, 900px for the mobile navigation drawer, 700px for stacked forms and tables, 640px for the wrapped public header, and 480px for tighter hero type.

## Elevation & Depth

Depth is quiet and ambient. Panels are flat at rest and separated by hairline rules; shadows appear only to lift dialogs, the largest register panels, the public register card, and the public login dialog. Tonal layering between paper, raised, and sunken surfaces carries most of the hierarchy.

### Shadow Vocabulary

- **Ambient panel** (`box-shadow: 0 8px 24px rgba(27, 28, 24, .10)`): Used on major register panels.
- **Dialog lift** (`box-shadow: 0 18px 44px rgba(27, 28, 24, .18)`): Used on dialogs and the public login dialog.
- **Floating specimen** (`box-shadow: 0 24px 48px rgba(27, 28, 24, .12), 0 2px 6px rgba(27, 28, 24, .06), inset 0 1px 0 rgba(255, 255, 255, .85)`): The single public register card.

### Named Rules

**The Flat-By-Default Rule.** Cards, rows, and panels carry 1px borders and a small corner radius (5px controls, 8px panels). Shadows are not the default way to separate content; the public opening's floating card and the login dialog are the deliberate exceptions.

## Shapes

Rectangles and rules define the system. Corners are softly rounded: 5px on buttons, inputs, badges, and stamps, 8px on panels, cards, dialogs, and the public/auth shells. Circles are limited to avatar initials, status dots, chart geometry, and the public accession stamp. Accent borders appear as 3–4px top or left strokes on ledger panels, summary cards, and dialogs. No pill cards or fully rounded containers. The roundness stays restrained on the public pages as well: small radii on buttons, the register card, the login dialog, and the auth shell; the stamp ring, status dots, and password-toggle hit area remain circles.

## Components

### Buttons

- **Shape:** Soft corners (`5px`), 40px minimum height, 10px 16px padding in the register; 48px height and 14px 26px in the public opening.
- **Primary:** Oxblood fill with white label; hover deepens to oxblood-dark. Register labels are mono uppercase; public labels are Inter 14px sentence case.
- **Secondary:** Raised-paper fill, line-strong border, ink label; hover moves to sunken paper and an ink border. Public secondary is transparent with a line-strong border.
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

- **App rail:** Deep ink rail with grouped mono section labels and square nav links; hover uses a raised ink fill; active uses an oxblood block with an oxblood left rule; collapses from 208px to 64px icons (state in `hims.sidebar.collapsed.v2`) and becomes a drawer with scrim and Escape-to-close under 900px.
- **Public header:** Paper bar, 1px line bottom rule, brand mark (32px brass-bordered square, oxblood "H", mono), HIMS wordmark in Space Grotesk with a mono subtitle, a centered `Home · Custody · About` link set (anchors into the landing sections, brass underline on hover), and two boxed actions at the right: `Request access` outlined and `Login` filled oxblood. No menu toggle.

### Signature Component: Public Header

- **Purpose:** One focused navigation frame for the landing, login, and registration pages.
- **Structure:** Brand left; centered `Home`, `Custody`, `About` anchors; two boxed actions right (`Request access` outlined, `Login` filled oxblood). On the landing `Login` opens the sign-in dialog (and falls back to `frontend/account/login.php` without JavaScript). The nav is identical on all three pages; from the account pages its links resolve to the landing sections. The current page is marked with a brass outline.
- **Behavior:** 80px tall, sticky at the top with a hairline rule. Under 640px the header wraps to two rows: brand and actions on the first, the centered nav on the second. It carries no inventory counts, record rows, or internal status data.

### Signature Component: Public Opening Hero

- **Purpose:** The landing's first viewport: one promise, then the door.
- **Structure:** Centered column: a mono eyebrow with a brass square, the display headline, a two-line lede, an oxblood primary CTA (`Request access`) with a secondary outlined CTA, and a mono note ("Verified email · Admin approval required"). The ground carries measured grid ruling and a soft radial brass glow with a faint oxblood undertone. Flanking the column are two floating register specimens: the hardware rail at the left and the custody card at the right.
- **Behavior:** Elements enter with a staggered rise (opacity plus translateY, ~900ms, cubic-bezier(.16,1,.3,1)) on load; below the fold, sections reveal on scroll via IntersectionObserver with a 2px oxblood scroll-progress bar; all motion is disabled under prefers-reduced-motion.

### Signature Component: Register Preview Card

- **Purpose:** A public, illustrative look at the custody chain without exposing live data.
- **Structure:** A rotated (2.5deg) raised-paper card with a mono head (`Custody chain` / `Lifecycle`), four hairline rows (step number, lifecycle step, status), and a foot with a brass "H" stamp and `HIMS · Accession register`.
- **Content:** Acquired → Available; Assigned → Custodian named; In repair → Under maintenance; Returned → Available. Real vocabulary only; no counts, tags, or fake records.
- **Placement:** Floats at the right of the hero from 1320px; stacks centered below the CTA group on narrower screens.

### Signature Component: Hardware Rail

- **Purpose:** Balances the hero's right-hand custody card with a left-hand view of the register's contents.
- **Structure:** A counter-rotated (-2.5deg) raised-paper frame with a mono head (`Hardware` / `Register`) and a masked window holding a continuous vertical list of hardware types and lifecycle states (Laptop · Custodian named, Monitor · Available, Printer · Under maintenance, and so on), duplicated for a seamless loop.
- **Content:** Device nouns plus the register's own state vocabulary only; no asset tags, counts, or invented metrics.
- **Behavior:** The list scrolls slowly by CSS animation and pauses on hover; the motion is removed under prefers-reduced-motion. Hidden below 1320px.

### Signature Component: Login Dialog

- **Purpose:** Sign-in without embedding a form card in the landing.
- **Structure:** A native `<dialog>` on raised paper with a hairline border and dialog-lift shadow: mono eyebrow, title, intro, email and password fields (with the shared show/hide password control), an oxblood submit, and an account-request note.
- **Behavior:** Opened from any `Login`/`Sign in` trigger on the landing; posts to `frontend/account/login.php` with CSRF; closes via the close button, Escape, or backdrop click, returning focus to the opener.

### Account Controls

- **Compact shell:** Login and register pages use a consistent centered shell with stable desktop dimensions, contained panel scrolling only when needed, and mobile layouts that grow naturally.
- **Back link:** Sits at the top of the dark first column and returns to the landing page.
- **Password toggle:** Uses visible/hidden eye icons with `aria-pressed` and an action-specific label; it never clears or rewrites the field value.
- **Verification dialog:** Shows server-confirmed resend outcomes only, with an accurate cooldown and a resend form contained in the dialog.

## Do's and Don'ts

### Do:
- **Do** use ruled hairlines, square panels, and tabular mono values to build hierarchy.
- **Do** keep oxblood rare and purposeful: primary actions, active decisions, and stamps.
- **Do** preserve real database values in every authenticated count, table, and register extract.
- **Do** keep public pages free of live register data and use only explicitly illustrative preview values.
- **Do** collapse the sidebar to icons at desktop and use a drawer under 900px.
- **Do** keep the public opening centered and quiet: one eyebrow, one headline, one lede, one CTA pair, one floating card.
- **Do** respect prefers-reduced-motion for every entrance, reveal, and progress effect.

### Don't:
- **Don't** use rounded pill cards, blue-tinted shadows, or gradient text.
- **Don't** use dummy values, fake metrics, or decorative progress states in register surfaces or on the public pages.
- **Don't** use cartoon hardware illustrations, exaggerated shadows, or playful animations.
- **Don't** replace the mono register language with generic uppercase sans labels.
- **Don't** stack more than one floating element in the public opening or let the grid become a dark blueprint.
- **Don't** add eyebrow labels above register headings; the public opening's single mono eyebrow above the hero headline is its one, user-directed exception.
