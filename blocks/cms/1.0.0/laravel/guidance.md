# CMS

Work in `apps/web`. Copy the reference files and timestamp create_cms_tables.php after the Admin migrations. Use the existing panel's resource discovery. Extend User::canAccessPanel to allow the admin and editor roles; keep existing non-content resources and actions restricted to admins. Use the same role check for panel navigation. Page and Post resources grant content access to both roles.

Require routes/cms.php at the end of routes/web.php, after the site's own routes, authentication, admin and shop routes. Register specific routes first; reserve their slugs, and exclude existing single-segment dynamic routes when they overlap. Preserve the site's fallback and existing URLs. Keep the published scope on every public read, and sanitize rich text before rendering it. Use the public disk for uploads and make its storage link available.

Adapt the Inertia/Vue views to the site's layout, typography, navigation and language. Extend fields together in a new migration, the model, resource form and public view. Keep upload limits visible per the Admin guidance. Run migrations, the normal frontend build and `project_check block-check cms` before reporting done.
