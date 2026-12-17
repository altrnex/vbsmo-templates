# Analytics

Copy the reference files into `apps/web`. Place the server-rendered `<x-analytics-head />` in the Inertia root document’s head, alongside `<x-inertia::head>`, so a verification crawler receives the meta tags in its initial HTML. Include `analytics.notice` before the closing body tag. Localise the notice for the site and have the owner approve the wording before release.

When preflight adopts an existing sitemap, keep it. Otherwise require `routes/analytics.php` from `routes/web.php` and adapt the public routes to the site. Keep private pages out of the sitemap. The Analytics integration manages all tag values and the notice switch.
