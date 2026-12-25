# Garchi CMS — Laravel Starter Kit

A Laravel starter kit for [Garchi CMS](https://garchi.co.uk), a cloud-based
headless CMS with a full-write MCP server. Clone it, add an API key, and you
have a Laravel app rendering content from Garchi — with the option of letting
an AI agent author that content for you.

Use it as the base for a new project, or as a reference for wiring Garchi into
an existing one.

## Requirements

- PHP 8.4+
- Composer
- Node.js 20.19+ or 22.12+ (builds the CSS)
- A free Garchi account — [sign up](https://garchi.co.uk)

## Quick start

```bash
git clone https://github.com/lumenharbor/garchi-laravel-starter-kit.git
cd garchi-laravel-starter-kit
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Add your Garchi credentials to `.env`:

```env
GARCHI_API_URL=https://garchi.co.uk/api/v2
GARCHI_API_KEY=your_api_key
GARCHI_SPACE_UID=your_space_uid
```

Your API key is in the Garchi dashboard under Settings → API Keys.

To preview drafts on a production site, also set `GARCHI_PREVIEW_TOKEN` (from
Space Settings) and add `?preview_token=YOUR_TOKEN` to the page address. With no
token set, production only shows published content. Other environments always show
drafts.

```bash
php artisan serve
```

Visit `http://localhost:8000` to see your home page from Garchi, or `/about` for
the example page in this kit.

Run `npm run build` again after you change styles or views, or keep `npm run dev`
running while you work.




## Let an agent build the content

Garchi CMS ships an MCP server, so an AI agent can create and edit content directly
— pages, section trees, structured data, images — while this starter kit
renders it.

Add the server to your MCP client (Claude Desktop, Claude Code, Cursor):

```json
{
  "mcpServers": {
    "GarchiCMS": {
      "url": "https://garchi.co.uk/mcp-oauth"
    }
  }
}
```

Then try: *"Run prerequisites for my Garchi space, then create a services
page with a hero and three feature sections."* Then open `/services` in your
Laravel app and it's there.

## Links

- [Documentation](https://garchi.co.uk/documentation)
- [Laravel usage guide](https://garchi.co.uk/documentation/1.0/usage/laravel)
- [API reference](https://garchi.co.uk/docs)
- Starter kits for [Next.js](https://github.com/lumenharbor/garchi-next-starter-kit) and [Nuxt](https://github.com/lumenharbor/garchi-nuxt-starter-kit)

## Licence

[MIT](LICENSE)