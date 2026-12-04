HERA — Remove topbar search and restore one-row header

This patch removes the global search field from the shared topbar in all three workspaces (management, accounting, and gold gallery). It keeps the logo, page title, sidebar hide/collapse controls, theme toggle, language selector, and user/logout menu in one consistent horizontal header row.

Included files:
- resources/views/components/header.blade.php
- public/css/hera-workspace.css
- resources/views/components/app-layout.blade.php
- resources/views/components/super-admin-layout.blade.php
- resources/views/components/gold-layout.blade.php

Install:
1. Extract this ZIP into the Laravel project root and overwrite the matching files.
2. Run: docker compose exec laravel.test php artisan optimize:clear
3. Hard-refresh the browser (Cmd+Shift+R on macOS).

No database migration, npm build, or database changes are required. The global-search backend files/routes are left untouched; only the visible topbar search field is removed.
