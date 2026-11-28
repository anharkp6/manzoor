# Manzoor Portfolio Website

Astro and GSAP power the public portfolio. WordPress is the editing dashboard for the profile, projects, and media.

## Local development

Use Node.js 22.12 or later.

```sh
npm ci
npm run dev
```

Run `npm run build` to generate the static site in `dist/`. Without `WORDPRESS_URL`, Astro uses the original portfolio data and artwork. With `WORDPRESS_URL` set to the HTTPS WordPress site URL, the build fetches the published portfolio and fails if the CMS is unavailable or its data is invalid. `PORTFOLIO_BASE_PATH` is optional and only needed when serving from a subdirectory, such as `/manzoor` on GitHub Pages.

## Set up WordPress

1. Install WordPress on the dedicated CMS subdomain in Hostinger and enable HTTPS. Keep the public portfolio and WordPress in separate document roots.
2. Run `bash scripts/package-wordpress.sh`. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the resulting `manzoor-portfolio.zip`, and activate it.
3. In **Portfolio Projects → Profile & Publish**, click **Import starter portfolio**. This imports 16 editable project records and preserves their existing public URLs and artwork. The starter artwork is served from Astro. New images and replacements are uploaded through the WordPress media picker.
4. Confirm that `https://cms.example.com/?rest_route=/manzoor/v1/portfolio` returns the expected public profile and 16 projects. The endpoint exposes published project and public profile content. Keep drafts and private information out of published fields.

Use **Portfolio Projects** to add or update a project. Add its description in **Excerpt** and choose the category, sort order, cover, and gallery in **Project Details**. Leave an existing slug in place to preserve links. Use **Profile & Publish** to edit the site introduction, portrait, bio, experience, and contact links. Saving a profile or publishing, editing, or unpublishing a project requests a rebuild when GitHub is configured. After replacing an existing image directly in the Media Library, use **Request site rebuild**. WordPress reports whether GitHub accepted the request. Check the GitHub Actions run for the actual build and deployment result.

## Deploy the public site to Hostinger

The manual **Publish portfolio to Hostinger** workflow must be available on the repository’s default branch. Create a GitHub Actions environment named `hostinger` and add these environment variables:

| Variable | Value |
| --- | --- |
| `WORDPRESS_URL` | HTTPS URL of the CMS |
| `HOSTINGER_HOST` | SSH hostname from hPanel |
| `HOSTINGER_PORT` | SSH port from hPanel |
| `HOSTINGER_USER` | SSH user from hPanel |
| `HOSTINGER_WEB_ROOT` | Absolute physical path to the empty public site’s `public_html` |

Add two environment secrets:

- `HOSTINGER_SSH_KEY` — dedicated SSH private key whose public key is installed in hPanel.
- `HOSTINGER_KNOWN_HOSTS` — pinned SSH host key entry verified with Hostinger. Include the port in brackets for a nondefault port, for example `[host.example.com]:65002`.

The Hostinger plan must provide SSH and remote `rsync`. The first upload requires an empty public directory. The deployment verifies the directory and marks it as managed, then syncs the built files and removes stale project pages on subsequent uploads. It preserves `.well-known`. Keep the WordPress installation in its own document root.

Run the workflow manually once and verify the public site. Then set the following in the CMS’s `wp-config.php` to enable rebuilds from WordPress:

```php
define('MANZOOR_GITHUB_REF', 'main');
define('MANZOOR_GITHUB_TOKEN', 'replace-with-fine-grained-token');
```

Use a fine-grained GitHub token restricted to `anharkp6/manzoor` with **Actions: write**, and keep it out of source control. Publish a test change in WordPress and confirm the Actions run succeeds and the public website shows the update.
