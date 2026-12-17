# Authorisation

Work in `apps/web`. Extend the existing Fortify provider, sign-in and password reset pages. Add `Features::emailVerification()` in config/fortify.php and register `Fortify::verifyEmailView(fn () => Inertia::render('auth/VerifyEmail', ['status' => session('status')]));` in configureViews(). Add the reference verification page in the existing auth layout. Retain login, forgot-password and resend links, the web guard, throttling and verified middleware on protected routes.

Make User implement `Illuminate\Contracts\Auth\MustVerifyEmail` and use `Spatie\Permission\Traits\HasRoles`. Copy the reference test and timestamp the role migration immediately after the published permission tables migration. Run migrations. The role migration carries existing is_admin grants forward. Update existing gate checks to use those roles. Keep public account inputs free of roles. Existing users whose email is unverified must follow the verification link sent by mail to access verified routes. The Admin bootstrap handles verification only for ADMIN_EMAIL. Preserve existing users and their content.

On adoption run the same HTTP and feature checks against the existing implementation. Run `project_check block-check authorisation` before reporting done.
