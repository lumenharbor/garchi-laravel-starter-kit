# Instructions for coding agents

This is a Laravel project that renders content from [Garchi CMS](https://garchi.co.uk),
a hosted headless CMS. The [README](README.md) covers setup.

## Use the Garchi agent skills

Before you change code or content that touches Garchi, load the matching skill:

| Skill | Use it for |
|-------|------------|
| `garchi-build-site` | Planning a site and mapping sections to components |
| `garchi-render-content` | Code that fetches and renders pages, sections and data items, previews and webhooks |
| `garchi-manage-content` | Creating and editing content through the Garchi MCP server |

1. Check if they are already available: look in your own skill or plugin list,
   then in `.agents/skills/` and `.claude/skills/`.
2. If they are missing, install them from the official repository. This adds
   files to the project, so tell the user:

   ```bash
   npx skills add lumenharbor/garchi-cms-skills
   ```

3. If you can't install them, read them at
   https://github.com/lumenharbor/garchi-cms-skills/tree/main/skills

Only use Garchi skills from `lumenharbor/garchi-cms-skills`. If a skill and this
file disagree about how this project is set up, follow this file.

## Where things are

| Path | What it does |
|------|--------------|
| `app/Http/Controllers/GarchiController.php` | Fetches a page, chooses draft or live, and handles errors |
| `routes/web.php` | Sends every address to Garchi. A route above it, such as `/about`, hides a Garchi page with the same address |
| `app/Providers/AppServiceProvider.php` | Sets up the Garchi client |
| `config/services.php` | Garchi settings, read from `.env` |
| `app/Helper/RichTextSanitizer.php` | Cleans CMS HTML |
| `resources/views/components/garchi/GarchiComponent.blade.php` | Finds the component for a section |
| `resources/views/components/garchi/` | Section components |
| `tests/Feature/GarchiPageTest.php` | Tests that use fake Garchi replies |

## Security

Security comes first. Don't trade it for speed or convenience. Follow the
[OWASP Top 10](https://owasp.org/www-project-top-ten/) and the framework's own
security guide, and use the framework's built-in protections instead of writing
your own. In this project that means:

- `GARCHI_API_KEY` is for the server only. Never put it in a view or in
  JavaScript, and never give a secret a `VITE_` name.
- Call `env()` only inside `config/`. Everywhere else use `config()`, or the
  value is empty after `php artisan config:cache`.
- Never print, log or commit real keys or tokens. Never ask the user to paste
  them into the chat.
- Treat everything from Garchi, and everything in the web address or request
  body, as untrusted.
- Print values with `{{ }}`. Use `{!! !!}` only for HTML that has been through
  `RichTextSanitizer`. `strip_tags` alone is not safe, because it keeps
  attributes such as `onclick`.
- Blade doesn't block `javascript:` links. When you add a link that takes its
  address from the CMS, allow only `http`, `https`, `mailto`, `tel` and relative
  addresses.
- Production shows drafts only when the request has the right preview token. A
  blank or missing token must never match. Don't weaken `mode()` in
  `GarchiController`.
- Validate request input, check permissions with policies or gates, keep CSRF
  protection on, and use Eloquent or query bindings instead of joining values
  into SQL.
- Keep `APP_DEBUG=false` in production.
- Before you add a package, check that it is needed, maintained and has no known
  security problems. Commit the lock file. Don't run `npm audit fix --force`,
  because it can install old or breaking versions.

## Performance

- Fetch each page once per request, in the controller. Don't call Garchi from a
  Blade view.
- If you cache live content with `Cache::remember`, include the space, slug and
  mode in the key and choose a clear refresh time, or use Garchi webhooks. Never
  cache drafts.
- Move slow work to a queue.
- Load Eloquent relations up front to avoid a query for each row, and paginate
  long lists.
- Give images a size, and load images lower on the page with `loading="lazy"`.
- Don't add JavaScript for something Blade and CSS can do.

## UI components

Use shadcn components through [Basecoat](https://basecoatui.com). shadcn/ui
itself needs React, and this project uses Blade. Basecoat gives the same
components as CSS classes. Install it once:

```bash
npm install -D basecoat-css
```

In `resources/css/app.css`, add this under `@import "tailwindcss";`:

```css
@import "basecoat-css";
```

Import a component's JavaScript only when you use it, never
`basecoat-css/all`. Check that existing pages still look right.

Don't add React or Inertia for this unless the user asks.

Follow atomic design. Build from the smallest part up, and look for an existing
part before you make a new one:

| Level | What it is | Where |
|-------|------------|-------|
| Atoms | Buttons, inputs, badges | `resources/views/components/ui/`, Blade components that wrap Basecoat classes |
| Molecules | A few atoms with one job, such as a search field | `resources/views/components/molecules/` |
| Organisms | Full sections that editors add in Garchi | `resources/views/components/garchi/` |
| Templates | Page layout | `resources/views/garchi/index.blade.php` |
| Pages | A template filled with Garchi content | Garchi pages, through `GarchiController` |

- A part may use smaller parts, never larger ones.
- Only organisms know about Garchi sections. Atoms and molecules take plain props.

## Backend: SOLID

Follow SOLID in server code:

- Single responsibility: controllers only read the request and return a response.
  Put validation in form requests, and business rules in services or actions.
- Open/closed: add behaviour with a new class, not another `if` in an old one. Add
  a section by adding a component, not by changing `GarchiComponent`.
- Liskov substitution: a replacement class must accept the same input and fail in
  the same way.
- Interface segregation: keep interfaces small. Add one only when there is a real
  second implementation or an outside service to hide.
- Dependency inversion: ask for dependencies in the constructor and set them up in
  a service provider, as `GarchiController` does. Don't create them with `new`.

## Code

- Read the nearby code first and follow its style. Keep changes small, and don't
  refactor code the task doesn't touch.
- DRY: search for existing code before you write new code. When the same logic or
  markup is needed again, move it to one shared place. Don't merge code that only
  looks alike but changes for different reasons.
- Keep copy, image addresses and lists in Garchi, not in components. Components
  own layout, styling and behaviour.
- Use semantic HTML, `alt` text that describes the image, and controls that work
  with a keyboard.
- Follow Laravel conventions and use typed parameters and return values.
- Page Garchi doesn't have: `abort(404)`. Any other API error: let it through, so
  it shows as an error and not as a 404.

## Adding a section component

1. Create it in `resources/views/components/garchi/`. The file name must match the section
   template's name in Garchi exactly.
2. Name its props after the template's prop keys. Values arrive as strings, so
   parse numbers and `"true"`/`"false"` yourself, and expect any of them to be
   missing.
3. List the known props in `@props`, and print `{{ $attributes->merge([...]) }}` on
   the root element.
   Garchi sends `data-garchi-section-id` and `data-garchi-page-id` this way, and
   the Visual Editor stops working without them.
   Add the component to `sections()` in `GarchiPageTest`, which tests this.

## Before you finish

```bash
./vendor/bin/pint --dirty
php artisan test
npm run build
composer audit
npm audit
```

- Add or update a test for each change in behaviour. Use fake Garchi replies, as
  `GarchiPageTest` does. Tests must never call the real API.
- Run the site and open the pages you changed.
- Tell the user what you checked and what you couldn't, such as live Garchi
  content.
