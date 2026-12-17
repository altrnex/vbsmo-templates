# Admin

Work in `apps/web`. Use the generated AdminPanelProvider and its web guard. In the provider, set primary to `Color::hex(config('admin.accent'))` when an accent is configured; keep the generated primary otherwise. Set `->brandLogo(config('admin.logo'))`. Copy reference/config/admin.php. Map the installation’s brand.accent and brand.logoUrl to PUBLIC_BRAND_ACCENT and PUBLIC_BRAND_LOGO_URL in the application environment.

Make User implement `Filament\Models\Contracts\FilamentUser` alongside MustVerifyEmail. Define `public function canAccessPanel(\Filament\Panel $panel): bool` returning `$this->hasRole('admin')`. Reuse this role for the dashboard link in the existing authenticated navigation. Keep every catch-all route from matching admin and its subpaths.

For an Inertia site, use a normal anchor for /admin to load the Filament document.

When replacing old content admin pages, move the existing content operations into Filament resources, retaining records and authorisation. Retire the old routes, token setup, controllers, forms and privileged navigation after the corresponding actions work in Filament. Keep historical migrations. For upload fields show the smallest positive limit from the field, Livewire temporary uploads, upload_max_filesize and post_max_size in the helper text.

Set ADMIN_EMAIL before migrations (including the test environment). Copy and timestamp the bootstrap migration after the authorisation migrations. Run migrations and retain the reference feature tests. New and unverified accounts receive a mailbox set-password link after credentials rotate and database sessions expire; verified accounts and existing admins retain their credentials. Publish the generated Filament assets under public/js, public/css and public/fonts with the change. Run the normal frontend build and `project_check block-check admin` before reporting done.
