# AGENTS — PHP views

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML (and fragments) are PHP templates under `app/views/`, rendered by Flight's native view engine.

## Nuances (easy to get wrong)

1. **Engine:** Bootstrap sets `flight.views.path` and `flight.views.extension` to `.php`. Controllers call `$app->render('name', $data)`; Flight resolves `app/views/name.php`.
2. **Template data:** Flight extracts the supplied data as local variables. Pass values from the controller; do not read globals or superglobals in views.
3. **Escaping:** PHP views do not auto-escape. Escape untrusted text with `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
4. **Layout:** use PHP includes for shared page structure:

   ```php
   <?php require __DIR__ . '/layout/header.php'; ?>
   <main>...</main>
   <?php require __DIR__ . '/layout/footer.php'; ?>
   ```

5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** pass `baseUrl` from `Config::baseUrl()` and concatenate paths consistently.
7. **CSP:** if you add inline `<script>` or `<style>`, pass the Engine's `csp_nonce` value to the view and add it as the element's `nonce` attribute. Keep `SecurityHeadersMiddleware` in mind.
8. **Partials:** use PHP `include`/`require` with paths rooted at `__DIR__`.
9. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Add Twig, Latte, or Blade as a second view system.
- Put secrets or env dumps in templates for “debugging” on shared environments.
- Output untrusted data without escaping it.
