# Hiwa Construction website

Static site (`index.html`, `admin.html`) with Supabase for the database, admin login and photo storage.

## Go live
1. Create a free project at supabase.com.
2. Authentication > Sign In / Providers: turn **off** "Allow new users to sign up".
3. Authentication > Users > Add user: the admin's email and a strong password (tick Auto confirm).
4. SQL Editor: paste `setup.sql`, change `CHANGE-ME@example.com` to that email, Run.
5. Put the Project URL and the **publishable / anon** key in `config.js`. Never the secret or service_role key.
6. GitHub: Settings > Pages > Deploy from a branch > `main`, `/ (root)`.

Log in from "Admin login" in the website menu. Project names, details, photos and order are all edited there.

## At final launch
Delete the `<meta name="robots" content="noindex">` line in `index.html` so search engines can list the site.

---
# hiwa-construction