{{--
    Admin skin.

    Deliberately one self-contained file. The Cuba template is still a zip
    inside a 363 MB folder and wiring its SCSS needs a second Vite entry in
    vite.config.js, which belongs to the storefront session - so the panel
    ships with its own stylesheet today and renders with no build step.

    The markup it dresses is Cuba-shaped on purpose: a fixed sidebar, a page
    header, cards and a table. When the skin lands, this is the file that gets
    replaced by @vite('resources/scss/admin/style.scss') - not the views.
--}}
<style>
    :root {
        --ink: #1f2430; --muted: #6b7280; --line: #e5e7eb; --bg: #f7f7f9;
        --brand: #b4245c; --brand-soft: #fdf2f6; --ok: #0f7b3f; --bad: #b42318;
        --warn: #8a5a00; --sidebar: #22252c; --sidebar-ink: #c9cdd6;
        --sidebar-w: 232px;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--ink); background: var(--bg); }
    a { color: var(--brand); }

    /* Sidebar ------------------------------------------------------------ */
    .shell { display: flex; min-height: 100vh; }
    .side { width: var(--sidebar-w); flex: 0 0 var(--sidebar-w); background: var(--sidebar); color: var(--sidebar-ink); padding: 0 0 28px; }
    .side .brand { display: block; padding: 18px 20px; color: #fff; font-weight: 700; letter-spacing: .06em; text-decoration: none; }
    .side .brand small { display: block; font-weight: 400; font-size: 11px; letter-spacing: .02em; color: var(--sidebar-ink); }
    .side .sect { padding: 14px 20px 4px; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #767c8a; }
    .side a.nav { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 20px; color: var(--sidebar-ink); text-decoration: none; font-size: 14px; }
    .side a.nav:hover { background: #2b2f38; color: #fff; }
    .side a.nav[aria-current="page"] { background: var(--brand); color: #fff; font-weight: 600; }
    .side hr { border: 0; border-top: 1px solid #343843; margin: 10px 20px; }

    /* Topbar and page --------------------------------------------------- */
    .body { flex: 1 1 auto; min-width: 0; }
    .top { background: #fff; border-bottom: 1px solid var(--line); padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .top .who { color: var(--muted); font-size: 13px; }
    main { padding: 22px 24px 48px; max-width: 1180px; }
    h1 { font-size: 21px; margin: 0 0 4px; }
    h2 { font-size: 17px; margin: 26px 0 10px; }
    .sub { color: var(--muted); margin: 0 0 18px; }

    .badge { background: var(--brand); color: #fff; border-radius: 999px; padding: 1px 8px; font-size: 12px; }
    .side a.nav[aria-current="page"] .badge { background: #fff; color: var(--brand); }
    .pill { display: inline-block; border: 1px solid var(--line); border-radius: 999px; padding: 1px 9px; font-size: 12px; background: #fff; }
    .pill.on { border-color: var(--ok); color: var(--ok); }
    .pill.off { border-color: var(--muted); color: var(--muted); }
    .pill.wait { border-color: var(--warn); color: var(--warn); }

    /* Cards and tables -------------------------------------------------- */
    .card { background: #fff; border: 1px solid var(--line); padding: 16px 18px; margin-bottom: 18px; }
    .cards { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 22px; }
    .cards .card { flex: 1 1 200px; margin: 0; }
    .cards .n { font-size: 26px; font-weight: 700; display: block; }

    table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--line); }
    th { text-align: left; background: #eef0f4; border-bottom: 1px solid var(--line); padding: 10px 12px; font-size: 13px; }
    th a { color: var(--ink); text-decoration: none; }
    th a .dir { color: var(--brand); }
    td { border-bottom: 1px solid var(--line); padding: 10px 12px; vertical-align: top; }
    .scroll { overflow-x: auto; }
    .empty { background: #fff; border: 1px solid var(--line); padding: 28px 20px; text-align: center; }
    .empty p { color: var(--muted); max-width: 520px; margin: 6px auto 14px; }

    /* Messages ---------------------------------------------------------- */
    .flash { background: #e7f6ec; border: 1px solid var(--ok); color: var(--ok); padding: 10px 12px; margin-bottom: 16px; }
    .errors { background: #fdeceb; border: 1px solid var(--bad); color: var(--bad); padding: 10px 12px; margin-bottom: 16px; }
    .req { color: var(--bad); }
    .err { color: var(--bad); font-size: 13px; display: block; margin-top: 3px; }

    /* Forms and buttons ------------------------------------------------- */
    button, .btn { font: inherit; padding: 6px 12px; border: 1px solid var(--line); background: #fff; color: var(--ink); cursor: pointer; text-decoration: none; display: inline-block; }
    button.go, .btn.go { background: var(--ok); border-color: var(--ok); color: #fff; }
    button.no, .btn.no { background: #fff; border-color: var(--bad); color: var(--bad); }
    button.brand, .btn.brand { background: var(--brand); border-color: var(--brand); color: #fff; }
    input, textarea, select { font: inherit; padding: 7px 9px; border: 1px solid var(--line); width: 100%; background: #fff; }
    input[aria-invalid="true"], textarea[aria-invalid="true"], select[aria-invalid="true"] { border-color: var(--bad); background: #fffafa; outline: 2px solid #fdeceb; }
    /* The highlight the form-error script adds to the first invalid field. */
    .field.field-invalid { outline: 2px solid var(--bad); outline-offset: 3px; }
    input[type="checkbox"] { width: auto; }
    label { display: block; font-size: 13px; color: var(--muted); margin-bottom: 3px; }
    .field { margin-bottom: 12px; }
    .row { display: flex; flex-wrap: wrap; gap: 14px; }
    .row > .field { flex: 1 1 200px; }
    form.inline { display: inline; }
    .bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; justify-content: space-between; margin-bottom: 14px; }
    .bar .grow { flex: 1 1 240px; }
    .right { margin-left: auto; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; }
    .swatch { display: inline-block; width: 14px; height: 14px; border: 1px solid var(--line); vertical-align: -2px; margin-right: 5px; }
    .muted { color: var(--muted); }
    [wire\:loading] { opacity: .55; }
</style>
