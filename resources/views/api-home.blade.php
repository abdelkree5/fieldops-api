<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FieldOps API</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #17202a; background: #f6f7f9; line-height: 1.55; }
        main { max-width: 900px; margin: 0 auto; padding: 40px 20px 64px; }
        h1 { font-size: 28px; margin: 0 0 6px; }
        p.lead { margin: 0 0 28px; color: #4a5563; }
        .card { background: #fff; border: 1px solid #e2e5e9; border-radius: 10px; padding: 20px 22px; margin-bottom: 18px; }
        h2 { font-size: 15px; text-transform: uppercase; letter-spacing: .06em; color: #6b7480; margin: 0 0 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 7px 0; border-bottom: 1px solid #f0f2f4; vertical-align: top; }
        tr:last-child td { border-bottom: 0; }
        td.m { width: 78px; font-weight: 600; color: #0b6b3a; }
        code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; background: #f3f5f7; padding: 2px 5px; border-radius: 4px; }
        pre { background: #17202a; color: #e8edf2; padding: 14px 16px; border-radius: 8px; overflow-x: auto; font-size: 13px; }
        .muted { color: #6b7480; font-size: 13px; }
    </style>
</head>
<body>
<main>
    <h1>FieldOps API</h1>
    <p class="lead">A small REST API for a field-service company: customers, jobs, technicians and a job status history. Laravel {{ Illuminate\Foundation\Application::VERSION }}, token authentication with Sanctum, MySQL, PHPUnit feature tests.</p>

    <div class="card">
        <h2>Try it</h2>
        <pre>curl -s {{ url('/api/health') }}

curl -s -X POST {{ url('/api/login') }} \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@fieldops.test","password":"password"}'

curl -s {{ url('/api/jobs') }} -H "Authorization: Bearer TOKEN_FROM_LOGIN"</pre>
        <p class="muted">Demo accounts are seeded for this preview only: admin@fieldops.test (admin), manager@fieldops.test (manager), hassan@fieldops.test (technician). Password for all three: <code>password</code>.</p>
    </div>

    <div class="card">
        <h2>Endpoints</h2>
        <table>
            <tr><td class="m">POST</td><td><code>/api/login</code> issue a token &middot; <code>/api/logout</code> revoke it &middot; <code>GET /api/me</code></td></tr>
            <tr><td class="m">GET</td><td><code>/api/customers</code> list and search &middot; <code>/api/customers/{id}</code></td></tr>
            <tr><td class="m">POST</td><td><code>/api/customers</code> create (manager, admin)</td></tr>
            <tr><td class="m">PUT</td><td><code>/api/customers/{id}</code> update (manager, admin)</td></tr>
            <tr><td class="m">DELETE</td><td><code>/api/customers/{id}</code> delete (admin only)</td></tr>
            <tr><td class="m">GET</td><td><code>/api/jobs?status=&amp;priority=&amp;assigned_to=&amp;q=&amp;per_page=</code></td></tr>
            <tr><td class="m">POST</td><td><code>/api/jobs</code> create a job (manager, admin)</td></tr>
            <tr><td class="m">PATCH</td><td><code>/api/jobs/{id}/status</code> move a job along its lifecycle</td></tr>
            <tr><td class="m">POST</td><td><code>/api/jobs/{id}/assign</code> give the job to a technician</td></tr>
            <tr><td class="m">GET</td><td><code>/api/jobs/{id}/history</code> who changed what, and when</td></tr>
            <tr><td class="m">GET</td><td><code>/api/stats/summary</code> dispatch counts (manager, admin)</td></tr>
        </table>
    </div>

    <p class="muted">Code, setup steps and the endpoint list live in the repository README.</p>
</main>
</body>
</html>
