# ArenaBook Inertia React Implementation Plan

## Guiding Design

- Laravel 13 and Inertia remain the server-side source of truth.
- React TypeScript pages replace Blade presentation pages.
- Blade remains available for email and PDF templates.
- UI uses the ArenaBook green/neutral design tokens, shadcn-style primitives, Lucide icons, responsive layouts, visible focus, and reduced-motion support.
- Motion follows the frequency gate: subtle and fast for frequent booking actions; no decorative animation on destructive or keyboard-driven flows.

## Stage 1: Foundation and User Role

1. Install and configure Inertia Laravel, React, TypeScript, Ziggy, and Tailwind integration.
2. Add shared Inertia props for the authenticated user, flash feedback, and unread notifications.
3. Redesign the public venue search page and venue detail/calendar page.
4. Redesign authentication and player workspace.
5. Connect venue filters, slot selection, booking, payment, cancellation, review, and sparring actions to existing routes/Form Requests/Policies/Services.
6. Verify the server-side transaction and unique slot constraint remain unchanged.
7. Run PHP tests, TypeScript, Vite build, and targeted manual browser checks.

## Stage 2: Venue Owner Role

1. Redesign owner dashboard and venue management.
2. Add React pages for court, operating-hour, slot-block, and payment verification flows.
3. Verify owner Policies and owner-only route middleware.
4. Commit and validate owner module separately.

## Stage 3: Admin Role

1. Redesign admin dashboard.
2. Add React pages for user moderation, venue approval, and sparring moderation.
3. Verify admin Policies and route isolation.
4. Run final role, UI, build, and test validation.
