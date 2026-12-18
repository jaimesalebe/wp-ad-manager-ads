# Ad Manager

WordPress plugin to manage Google Ad Manager ads for the website and the app. Requires WordPress 6.3 and PHP 8.0 or later, with no external dependencies.

## Installation

```sh
npm run zip   # builds ad-manager-ads.zip
```

Upload the zip under **Plugins → Add New → Upload Plugin** and activate it.

If you had ads in App Config 2.0, they are copied here automatically the first time you open wp-admin, marked as **App**. Update App Config to 2.1 after checking that they appear.

## Usage

In the **Ad Manager** menu:

- **Ads (Anuncios):** create an ad with its adId, its slot, where it is used (web, app or both) and its sizes. Only published ads are shown; drafts are not.
- **Settings (Configuración):** network code, section targeting key, lazy loading and debug mode.

### Sizes

Each row applies from a screen width upwards. Use `0` for mobile and separate multiple sizes with commas:

| From (px) | Sizes |
|---|---|
| 0 | 320x50, 300x250 |
| 768 | 728x90 |
| 1024 | 970x90, 728x90, fluid |

Leave the sizes empty to hide the ad at that width.

## Web

```text
[ad_manager id="web_home_top"]
[ad_manager id="web_home_top" seccion="deportes"]
```

Works in posts, pages and Elementor's shortcode widget. Google Publisher Tag only loads on pages that contain an ad. If the ad doesn't exist, isn't published or is app-only, the shortcode renders nothing; users who can edit posts see the reason in an HTML comment.

The section is sent with the configured key (`seccion` by default): `home` on the front page, the category on a post or category archive, and the slug on a page. The `seccion` attribute overrides it. Create the same key in Ad Manager to target by it.

## App

Published ads marked as **App** or **Web and app** are returned by the App Config endpoint:

```text
GET /wp-json/app-config/v1/settings
```

```json
{
  "ads": [
    {
      "adId": "web_home_top",
      "slot": "/4482706/web_home_top",
      "config": {
        "sizes": [[320, 50], [300, 250], [728, 90], [970, 90], "fluid"],
        "mapping": {
          "0": [[320, 50], [300, 250]],
          "768": [[728, 90]],
          "1024": [[970, 90], [728, 90], "fluid"]
        }
      }
    }
  ]
}
```

App Config caches the response for 5 minutes and refreshes it when an ad or the settings are saved.

## Development

Requires Docker running. The environment also loads `../app-global-config`.

```sh
npm install
npm start     # http://localhost:8890 (admin / password)
npm run stop
```
