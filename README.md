# Manzoor Portfolio Website

An Astro portfolio for graphic designer and illustrator Manzoor. The work library covers branding, social media, packaging and layout, UI/UX, and event design. Each project has a static detail page with artwork from the supplied portfolio.

## Local development

Use Node.js 22.12 or later.

```sh
npm ci
npm run dev
```

Run `npm run build` to generate the static site in `dist/`. Run `npm run preview` to serve the production build locally.

Project titles, categories, descriptions and image references live in `src/projects.ts`. Portfolio images live in `public/art/`. GSAP powers the homepage entrance, scroll reveals and project filter transitions. The page respects reduced-motion preferences.

For hosting under a URL subdirectory, build with `PORTFOLIO_BASE_PATH` set to that path. The GitHub Pages preview uses `/manzoor` and serves the generated files from the `gh-pages` branch.
