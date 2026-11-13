# Ad Manager

Plugin de WordPress para administrar los anuncios de Google Ad Manager de la web y de la app. Requiere WordPress 6.3 y PHP 8.0 o superior, y no tiene dependencias externas.

## Instalación

```sh
npm run zip   # genera ad-manager-ads.zip
```

Sube el zip en **Plugins → Añadir nuevo → Subir plugin** y actívalo.

Si tenías anuncios en App Config 2.0, se copian aquí automáticamente la primera vez que entras en wp-admin, marcados como **App**. Actualiza App Config a la 2.1 después de comprobar que aparecen.

## Uso

En el menú **Ad Manager**:

- **Anuncios:** crea un anuncio con su adId, su slot, dónde se usa (web, app o ambas) y sus tamaños. Solo los publicados se muestran; los borradores no.
- **Configuración:** código de red, clave de segmentación por sección, carga diferida y modo depuración.

### Tamaños

Cada fila aplica desde un ancho de pantalla hacia arriba. Usa `0` para móviles y separa varios tamaños con comas:

| Desde (px) | Tamaños |
|---|---|
| 0 | 320x50, 300x250 |
| 768 | 728x90 |
| 1024 | 970x90, 728x90, fluid |

Deja los tamaños vacíos para no mostrar el anuncio en ese ancho.

## Web

```text
[ad_manager id="web_home_top"]
[ad_manager id="web_home_top" seccion="deportes"]
```

Funciona en entradas, páginas y en el widget de shortcode de Elementor. Google Publisher Tag solo se carga en las páginas que tienen algún anuncio. Si el anuncio no existe, no está publicado o es solo para la app, el shortcode no muestra nada; quien puede editar entradas ve el motivo en un comentario HTML.

La sección se envía con la clave configurada (`seccion` por defecto): `home` en la portada, la categoría en una entrada o un archivo de categoría, y el slug en una página. El atributo `seccion` la reemplaza. Crea la misma clave en Ad Manager para poder segmentar con ella.

## App

Los anuncios publicados y marcados como **App** o **Web y app** salen en el endpoint de App Config:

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

App Config guarda la respuesta 5 minutos y la renueva al guardar un anuncio o la configuración.

## Desarrollo

Requiere Docker en ejecución. El entorno carga también `../app-global-config`.

```sh
npm install
npm start     # http://localhost:8890 (admin / password)
npm run stop
```
