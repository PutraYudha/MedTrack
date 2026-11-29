# MedTrack interface system

## Design intent

MedTrack uses a calm, high-clarity clinical interface. It presents therapy schedules and records as readable product data without implying medical advice or verified medication intake. The public landing page is a compact five-section overview; authenticated pages prioritize clear navigation and scan-friendly work areas.

## Visual foundations

- **Primary:** Clinical teal `#0d746c`, hover `#095852`, and soft teal `#e6f4f1` in light mode.
- **Surfaces:** Canvas `#f5f8f7` with a quiet teal/mint ambient mesh. Frosted glass shell and cards use translucent fills, fine teal/white borders, a restrained inset highlight, and layered shadows; non-blur browsers use near-solid surfaces.
- **Feedback:** Separate success, warning, danger, and information tokens. Status labels include text and icons so color is not the only cue.
- **Dark mode:** The same semantic tokens switch under `data-theme="dark"`; system preference is supported until a user selects a theme.
- **Typography:** Inter with system sans-serif fallbacks. Headings use a compact scale; body copy remains readable at 16px on mobile.
- **Shape and elevation:** 11px, 16px, and 22px corner radii with restrained card and raised shadows. Glass is used where it separates navigation and workspace surfaces, not as a replacement for readable contrast.

Tokens are defined at the top of `public/assets/css/app.css`. The landing page inherits the same semantic colors and typography as the authenticated application.

## Page patterns

- **Public landing:** A full-width sticky frosted header has brand, centered anchor navigation, and actions. The ambient mesh continues behind a two-column hero with an explicitly labeled schedule preview, then glass feature, workflow, role, and sign-in sections. The compact glass footer includes quick links and the medical disclaimer. The preview is illustrative and is not submitted to the backend.
- **Authentication:** Login fills the viewport with an edge-to-edge 52/48 split: a deep teal trust panel and a centered glass form card with role context, inline recovery guidance, password visibility controls, and the existing reset route. The footer disclaimer sits inside the trust panel. No persistent-session control is shown unless the backend supports it.
- **Admin and doctor dashboards:** KPI cards summarize current server data; tables and progress indicators support quick scanning. Doctor patient rows remain inside the dashboard visual container.
- **Admin workspace:** a 256px frosted sidebar collapses to 76px on desktop and becomes a mobile drawer. The dashboard groups role totals with recent audit activity and operational links inside high-contrast glass panels. User and audit tables pair live filters with readable status/action badges; medication editing uses one shared inline form. Assignment, role, and profile pages use focused panels and preserve the server's existing form actions.
- **Patient dashboard:** Today's actionable schedule appears before summary metrics. The next eligible dose is visually prioritized; the adherence ring and recent confirmations remain secondary.
- **Shared workspace:** Authenticated pages use a role-specific collapsible sidebar, breadcrumb context, account status chip where space allows, and the existing action/confirmation flows. Admin navigation marks only the current route instead of highlighting the dashboard for every admin page.

## Motion and interaction

- Dashboard reveals, KPI count-up, toast dismissal, confirmation dialog, password controls, responsive navigation, and loading states use the existing Vanilla JavaScript in `public/assets/js/app.js`.
- Public navigation uses a responsive glass mobile drawer, Escape to close, scroll-aware active section links, and a scrolled header treatment. Landing content uses the shared reveal motion and respects reduced-motion preferences.
- The public landing does not load the legacy Scroll-Craft assets; those files remain available as project history.
- `prefers-reduced-motion: reduce` shortens or removes nonessential transitions and preserves readable content.

## Accessibility and responsive behavior

- The public layout uses a skip link, semantic headings and lists, visible focus rings, and descriptive labels for controls.
- Interactive controls have touch-friendly sizing, including 44px targets for the primary navigation and theme control.
- Statuses include text labels and distinct icons. Theme colors and status colors are semantic tokens for both light and dark appearance.
- Layouts adapt through CSS breakpoints; the landing is intended to support 360px mobile, 768px tablet, 1024px laptop, and 1440px desktop widths.

## Implementation map

- Shared shell, SVG sprite, sidebar, breadcrumb, toast, and dialog: `app/Views/layouts/app.php`.
- Public landing and login markup: `app/Views/public/home.php`, `app/Views/auth/login.php`.
- Role dashboard markup: `app/Views/admin/dashboard.php`, `app/Views/doctor/dashboard.php`, `app/Views/patient/dashboard.php`.
- Admin workspace pages: `app/Views/admin/users.php`, `user-form.php`, `medications.php`, `assignments.php`, `roles.php`, and `audit-logs.php`; shared profile: `app/Views/profile/show.php`.
- Tokens, components, responsive rules, and motion: `public/assets/css/app.css`.
- Shared UI interactions: `public/assets/js/app.js`.
- Landing narrative and uniqueness record: `scrollcraft/builds/medtrack-landing/BRIEF.md`, `scrollcraft/FINGERPRINTS.md`.
