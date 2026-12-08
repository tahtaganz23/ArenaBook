# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- Recreational sports players looking to book courts and find sparring partners without coordinating across separate chats.
- Venue owners managing courts, schedules, and payment verification.
- Administrators reviewing venues, accounts, and Open Sparring activity.

## Product Purpose

ArenaBook helps players find venues and available sports slots, make bookings, and organize Open Sparring. Success means making availability and booking status easier to understand while reducing scheduling conflicts and manual coordination.

## Positioning

ArenaBook brings venue discovery, court booking, payment verification, and Open Sparring together in one web application.

## Operating Context

The application supports Indonesian-language public pages and authenticated workflows for players, venue owners, and administrators.

## Capabilities and Constraints

- Public venue and Open Sparring discovery, with venue filters for sport, city, date, and name.
- Booking, payment proof submission and review, receipts, reviews, and booking lifecycle management.
- Open Sparring creation, discovery, and join requests.
- Role-specific tools for venue owners and administrators.
- Preserve existing application behavior, routes, user-facing copy, and role-based workflows during visual changes.

## Evidence on Hand

- Existing product description and workflows in `README.md`.
- Existing routes in `routes/web.php` and interface templates in `resources/views/`.
- Venue photography in `public/images/venues/`.

## Product Principles

- Make venue, schedule, and booking information easy to scan.
- Keep player, venue-owner, and administrator tasks distinct and understandable.
- Keep booking and Open Sparring flows in one product.
- Do not invent product claims or remove existing functionality.
