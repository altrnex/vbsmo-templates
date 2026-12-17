# Analytics

Copy the reference files into `apps/web`. Include `analytics.head` in the head and `analytics.notice` before the closing body tag of the site's public layouts. For Inertia put the verification and tracking head in the server-rendered root so verification works before JavaScript starts. Localise the notice for the site and have the owner approve the wording before release.

When preflight adopts an existing sitemap, keep it. Otherwise require `routes/analytics.php` from `routes/web.php` and adapt the public routes to the site. Keep private pages out of the sitemap. The Analytics integration manages all tag values and the notice switch.
