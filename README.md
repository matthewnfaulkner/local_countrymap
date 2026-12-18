# Country map (local_countrymap)

Choropleth maps of countries across Asia-Pacific, drawn with Leaflet and placed with the
`[countrymap id="N"]` shortcode (requires `filter_shortcodes` to be enabled). The original
`[chaptermap …]` shortcode is kept as an alias. Replaces the earlier `local_chaptermap` plugin; its data is
copied across on install (see `db/install.php`).

## Managing maps

Site administration → Plugins → Local plugins → Country map → **Manage maps**
(capability `local/countrymap:manage`, managers by default).

- **Maps**: name, height, centre, zoom/pan on or off, legend and country list on or off.
- **Categories** (per map): name, colour and legend order. They colour the countries and make up the legend.
- **Countries** (per map): country, category, display name (empty = standard country name), click
  behaviour (popup / go to link / nothing), link, and optional popup text and logo.

The Countries tab shows a live preview of the map.

Global settings: colour of countries not on a map, sea colour, default click behaviour.

Bulk-add countries to a map from a course category, e.g. national chapters (dry run first):

    php public/local/countrymap/cli/import_category.php --map=1 --coursecategory=205
    php public/local/countrymap/cli/import_category.php --map=1 --coursecategory=205 --execute

## Shortcode

    [countrymap id="1"]
    [countrymap]                             the first map (lowest id)

Optional overrides of the map's settings:

    height="500"        zoom="0|1"          center="5,105"
    list="0|1"          legend="0|1"
    highlight="JP"      outline one or more countries
    click="navigate"    override every country's click behaviour

## Map data

`data/asiapac.json` is Natural Earth 1:50m admin-0 countries for Asia and Oceania, simplified with
`cli/simplify_geodata.py` (Douglas-Peucker, tolerance 0.04°). Negative longitudes are shifted by +360 so
Pacific nations sit beside Australia/NZ rather than at the far edge. Features carry `code` (ISO alpha-2)
and `name`.

`amd/build/map.min.js` is a copy of `amd/src/map.js` (AMD source, no build step needed); running grunt
will regenerate it.
