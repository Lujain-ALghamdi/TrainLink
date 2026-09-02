<?php http_response_code(404); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Page not found — TrainLink</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<style>
  :root{--p:#1C4A64;--a:#60A7D3;--ink:#10212c;--muted:#647885;--bg:#f4f8fb}
  *{box-sizing:border-box}
  body{margin:0;font-family:'Inter',-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;
       color:var(--ink);background:
         radial-gradient(42rem 42rem at 8% -10%, rgba(96,167,211,.18), transparent 60%),
         radial-gradient(38rem 38rem at 108% 12%, rgba(28,74,100,.14), transparent 60%), var(--bg);
       min-height:100vh;display:grid;place-items:center;text-align:center;padding:2rem}
  .code{font-size:clamp(4.5rem,3rem+10vw,9rem);font-weight:800;line-height:1;letter-spacing:-.04em;
        background:linear-gradient(135deg,#1C4A64,#3d87b5);-webkit-background-clip:text;background-clip:text;color:transparent}
  h1{font-size:clamp(1.4rem,1rem+2vw,2rem);margin:.5rem 0 0;letter-spacing:-.02em}
  p{color:var(--muted);max-width:44ch;margin:1rem auto 2rem;line-height:1.7}
  .actions{display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap}
  a.btn{display:inline-flex;align-items:center;gap:.5rem;font-weight:600;text-decoration:none;
        padding:.85rem 1.5rem;border-radius:999px;border:1.5px solid var(--p);transition:transform .2s ease}
  a.btn:hover{transform:translateY(-2px)}
  a.primary{background:var(--p);color:#fff}
  a.outline{background:transparent;color:var(--p)}
  .brand{margin-top:2.5rem;font-weight:700;color:var(--p);letter-spacing:.05em;text-transform:uppercase;font-size:.8rem}
</style>
</head>
<body>
  <div>
    <div class="code">404</div>
    <h1>This page took a different placement</h1>
    <p>The page you’re looking for isn’t here — it may have moved, or the link was mistyped.</p>
    <div class="actions">
      <a class="btn primary" href="/index.php">Back to home</a>
      <a class="btn outline" href="/opportunities.php">Browse opportunities</a>
    </div>
    <div class="brand">TrainLink</div>
  </div>
</body>
</html>
