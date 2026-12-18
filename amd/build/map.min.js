// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Choropleth map of national chapters, drawn with Leaflet.
 *
 * Leaflet and the country shapes are only loaded once the map scrolls near the viewport.
 *
 * @module     local_countrymap/map
 * @copyright  2026 APOA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['require', 'core/log'], function(require, Log) {
    'use strict';

    /** Countries whose bounding box is smaller than this (square degrees) also get a tap-sized dot. */
    var SMALL_AREA = 6;

    var geoPromise = null;
    var leafletPromise = null;

    var loadLeaflet = function() {
        if (!leafletPromise) {
            leafletPromise = new Promise(function(resolve, reject) {
                require(['local_countrymap/leaflet'], resolve, reject);
            });
        }
        return leafletPromise;
    };

    var loadGeo = function(url) {
        if (!geoPromise) {
            geoPromise = fetch(url, {credentials: 'same-origin'}).then(function(response) {
                if (!response.ok) {
                    throw new Error('Chapter map data: HTTP ' + response.status);
                }
                return response.json();
            });
        }
        return geoPromise;
    };

    var escapeHtml = function(text) {
        var div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    };

    /**
     * Popup card HTML. Description is already formatted (and cleaned) server side.
     *
     * @param {Object} chapter
     * @param {Object} strings
     * @return {String}
     */
    var buildCard = function(chapter, strings) {
        var html = '<div class="local-countrymap-card">';
        if (chapter.logo) {
            html += '<img class="local-countrymap-logo" src="' + escapeHtml(chapter.logo) + '" alt="">';
        }
        html += '<h4 class="local-countrymap-title">' + escapeHtml(chapter.name) + '</h4>';
        if (chapter.description) {
            html += '<div class="local-countrymap-desc">' + chapter.description + '</div>';
        }
        if (chapter.url) {
            html += '<a class="btn btn-primary btn-sm" href="' + escapeHtml(chapter.url) + '">' +
                escapeHtml(strings.visit) + '</a>';
        }
        return html + '</div>';
    };

    var draw = function(root, config, L, geo) {
        var mapEl = root.querySelector('[data-region="map"]');
        var highlight = config.highlight || [];
        var byCode = {};
        config.chapters.forEach(function(chapter) {
            byCode[chapter.code] = chapter;
        });

        var touch = L.Browser.mobile;
        var canZoom = config.zoom !== false;
        var map = L.map(mapEl, {
            zoomSnap: 0.25,
            zoomDelta: 0.5,
            scrollWheelZoom: false,
            // One-finger drag would trap page scrolling on phones; enabled once the user zooms in.
            dragging: canZoom && !touch,
            zoomControl: canZoom,
            touchZoom: canZoom,
            doubleClickZoom: canZoom,
            boxZoom: canZoom,
            keyboard: canZoom,
            attributionControl: false,
            minZoom: 1,
            maxZoom: 8
        });
        mapEl.style.background = config.sea;

        var styleFor = function(feature) {
            var chapter = byCode[feature.properties.code];
            var isHighlight = chapter && highlight.indexOf(chapter.code) !== -1;
            return {
                fillColor: chapter ? chapter.colour : config.none,
                fillOpacity: 1,
                color: isHighlight ? '#222' : '#ffffff',
                weight: isHighlight ? 2.5 : 0.7,
                opacity: 1
            };
        };

        var attach = function(layer, chapter) {
            layer.bindTooltip(chapter.name, {sticky: !touch, direction: 'top', className: 'local-countrymap-tooltip'});
            if (chapter.action === 'popup') {
                layer.bindPopup(buildCard(chapter, config.strings), {maxWidth: 280, autoPanPadding: [16, 16]});
            } else if (chapter.action === 'navigate' && chapter.url) {
                layer.on('click', function() {
                    window.location.href = chapter.url;
                });
            }
        };

        var chapterLayers = [];
        var fitLayers = [];
        var dots = [];
        var geoLayer = L.geoJSON(geo, {
            style: styleFor,
            onEachFeature: function(feature, layer) {
                var chapter = byCode[feature.properties.code];
                if (!chapter) {
                    layer.options.interactive = false;
                    return;
                }
                chapterLayers.push(layer);
                fitLayers.push(layer);
                if (chapter.action === 'none') {
                    layer.options.interactive = false;
                    return;
                }
                attach(layer, chapter);
                layer.on('mouseover', function() {
                    layer.setStyle({weight: 2, color: '#222'});
                    layer.bringToFront();
                });
                layer.on('mouseout', function() {
                    geoLayer.resetStyle(layer);
                });

                var b = layer.getBounds();
                if ((b.getNorth() - b.getSouth()) * (b.getEast() - b.getWest()) < SMALL_AREA) {
                    var dot = L.circleMarker(b.getCenter(), {
                        radius: touch ? 9 : 6,
                        fillColor: chapter.colour,
                        fillOpacity: 1,
                        color: '#ffffff',
                        weight: 2
                    });
                    attach(dot, chapter);
                    dots.push(dot);
                }
            }
        });

        // The map needs a view before any layer is added, or Leaflet cannot project the shapes.
        var bounds = fitLayers.length ? L.featureGroup(fitLayers).getBounds() : geoLayer.getBounds();
        if (config.center) {
            // Grow the bounds evenly around the chosen centre, so it sits mid-map with every chapter still visible.
            var c = L.latLng(config.center[0], config.center[1]);
            var dLat = Math.max(Math.abs(bounds.getNorth() - c.lat), Math.abs(bounds.getSouth() - c.lat));
            var dLng = Math.max(Math.abs(bounds.getEast() - c.lng), Math.abs(bounds.getWest() - c.lng));
            bounds = L.latLngBounds([c.lat - dLat, c.lng - dLng], [c.lat + dLat, c.lng + dLng]);
        }
        map.fitBounds(bounds, {padding: [12, 12]});
        var homeZoom = map.getZoom();
        if (canZoom) {
            map.setMaxBounds(geoLayer.getBounds().pad(0.15));
        }
        geoLayer.addTo(map);

        chapterLayers.forEach(function(layer) {
            var code = layer.feature.properties.code;
            if (highlight.indexOf(code) !== -1) {
                layer.bringToFront();
            }
        });
        dots.forEach(function(dot) {
            dot.addTo(map);
        });

        if (canZoom && touch) {
            map.on('zoomend', function() {
                if (map.getZoom() > homeZoom + 0.1) {
                    map.dragging.enable();
                } else {
                    map.dragging.disable();
                }
            });
        }

        if (config.legend && config.legend.length) {
            var legend = L.control({position: 'bottomleft'});
            legend.onAdd = function() {
                var div = L.DomUtil.create('div', 'local-countrymap-legend');
                config.legend.forEach(function(item) {
                    div.innerHTML += '<span><i style="background:' + escapeHtml(item.colour) + '"></i>' +
                        escapeHtml(item.label) + '</span>';
                });
                return div;
            };
            legend.addTo(map);
        }

        // Re-measure when the container changes size (tabs, collapsed sections, rotation).
        if (window.ResizeObserver) {
            var lastWidth = mapEl.clientWidth;
            new ResizeObserver(function() {
                if (mapEl.clientWidth && mapEl.clientWidth !== lastWidth) {
                    lastWidth = mapEl.clientWidth;
                    map.invalidateSize();
                    map.fitBounds(bounds, {padding: [12, 12]});
                    homeZoom = map.getZoom();
                }
            }).observe(mapEl);
        }
    };

    var start = function(root, config) {
        Promise.all([loadLeaflet(), loadGeo(config.geojson)]).then(function(results) {
            draw(root, config, results[0], results[1]);
            root.classList.add('local-countrymap-ready');
            return null;
        }).catch(function(error) {
            // Leave the plain chapter list in place.
            Log.error('local_countrymap: ' + (error && error.message ? error.message : error));
            root.classList.add('local-countrymap-failed');
        });
    };

    return {
        /**
         * Initialise one map.
         *
         * @param {String} id Container element id.
         */
        init: function(id) {
            var root = document.getElementById(id);
            if (!root || root.dataset.initialised) {
                return;
            }
            root.dataset.initialised = '1';
            var config;
            try {
                config = JSON.parse(root.querySelector('[data-region="config"]').textContent);
            } catch (e) {
                root.classList.add('local-countrymap-failed');
                return;
            }

            // Draw now if the map is on (or near) the screen; otherwise wait until it scrolls close.
            var started = false;
            var observer = null;
            var isNear = function() {
                var rect = root.getBoundingClientRect();
                return rect.bottom > -300 && rect.top < (window.innerHeight || 0) + 300;
            };
            var go = function() {
                if (started) {
                    return;
                }
                started = true;
                window.removeEventListener('scroll', onScroll);
                window.removeEventListener('resize', onScroll);
                if (observer) {
                    observer.disconnect();
                }
                start(root, config);
            };
            var onScroll = function() {
                if (isNear()) {
                    go();
                }
            };

            if (isNear()) {
                go();
                return;
            }
            window.addEventListener('scroll', onScroll, {passive: true});
            window.addEventListener('resize', onScroll, {passive: true});
            if (window.IntersectionObserver) {
                observer = new IntersectionObserver(function(entries) {
                    if (entries.some(function(entry) {
                        return entry.isIntersecting;
                    })) {
                        go();
                    }
                }, {rootMargin: '300px'});
                observer.observe(root);
            }
        }
    };
});
