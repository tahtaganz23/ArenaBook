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

- [x] Redesign owner dashboard and venue management.
- [x] Add React flows for court, operating-hour, slot-block, and payment verification.
- [x] Keep mutations on Laravel routes, Form Requests, services, and owner policies.
- [x] Add period-based metrics and a daily revenue chart without exposing payment file paths.
- [x] Verify owner-only route access and management flows with feature tests.
- [x] Validate with `php artisan test`, `npm run typecheck`, `npm run build`, and Pint.

**Checkpoint:** Stage 2 completed before the Admin phase began.

## Stage 3: Admin Role

- [x] Redesign the admin overview, venue approval, user management, and sparring moderation screens.
- [x] Connect search, pagination, status changes, and moderation to the existing Laravel routes.
- [x] Keep validation, notifications, and authorization in the existing Form Requests, service, and role-protected routes.
- [x] Send only selected data for the active tab; omit user credentials and fall back when a sparring team name is missing.
- [x] Validate responsive layouts and the moderation view in the browser without submitting destructive actions.
- [x] Verify owner/admin logos navigate from Inertia dashboards to the Blade homepage without an Inertia error.
- [x] Run the PHP suite, TypeScript check, production build, and Pint.

**Checkpoint:** Stage 3 implementation is ready for a separate commit.
