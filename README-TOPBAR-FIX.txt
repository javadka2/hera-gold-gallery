HERA — Topbar layout correction

This is an incremental update for the previously installed HERA topbar unification patch.

Files included:
- public/css/hera-workspace.css
- resources/views/components/app-layout.blade.php
- resources/views/components/super-admin-layout.blade.php
- resources/views/components/gold-layout.blade.php

What changed:
- Desktop search field is capped at 560px and centered with clear spacing from both side groups.
- The light/dark toggle remains inside its own actions group and cannot be covered by the search field.
- Page titles wrap onto additional lines instead of being shortened with an ellipsis.
- The responsive two-row layout now activates below 1280px.
- Stylesheet cache key is bumped from v=5 to v=6 so browsers fetch the corrected CSS.

Install:
1. Extract this ZIP into the Laravel project root and allow overwriting existing files.
2. Run: docker compose exec laravel.test php artisan optimize:clear
3. Hard-refresh the browser (Cmd+Shift+R on macOS).

No database migration or npm build is required for this CSS/layout-only correction.
