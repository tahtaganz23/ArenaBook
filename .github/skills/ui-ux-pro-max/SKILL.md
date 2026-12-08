---
name: ui-ux-pro-max
description: UI/UX design intelligence for web and desktop interfaces. Use it for new pages, interface implementation, design-system decisions, UX reviews, accessibility fixes, responsive layouts, typography, color, charts, icons, and Laravel Blade UI work.
---

# UI/UX Pro Max

Use this skill for UI/UX design and implementation work in this Laravel project.

## Workflow

1. Inspect the project stack and existing conventions.
2. For a new page or system-wide visual direction, generate a design system.
3. For a focused component or UX issue, search the relevant domain.
4. For implementation details, use the Laravel stack guidance.
5. Preserve existing Blade structure and server-side behavior while changing presentation.
6. Verify responsive behavior, keyboard focus, contrast, text reflow, and reduced-motion support.

## Search Commands

Run all commands from the repository root:

```powershell
python .github/prompts/ui-ux-pro-max/scripts/search.py "<2-5 word query>" --design-system -p "SawitProMax"
python .github/prompts/ui-ux-pro-max/scripts/search.py "<query>" --domain ux
python .github/prompts/ui-ux-pro-max/scripts/search.py "<query>" --domain style
python .github/prompts/ui-ux-pro-max/scripts/search.py "<query>" --stack laravel
```

For a specific design-system output, use the detailed workflow in
[ui-ux-pro-max.prompt.md](../../prompts/ui-ux-pro-max.prompt.md).

## Laravel and Blade Constraints

- Prefer existing Blade, CSS, JavaScript, and asset conventions.
- Do not replace server-side business logic while restyling a page.
- Use semantic HTML and existing form conventions.
- Keep labels visible and associate form errors with their controls.
- Do not rely on color alone to communicate status or validation.
- Preserve keyboard access and visible focus states.
- Use SVG icons; do not introduce emoji as interface icons.
- Respect `prefers-reduced-motion`.
- Recheck layouts at 375px, 768px, 1024px, and 1440px.
