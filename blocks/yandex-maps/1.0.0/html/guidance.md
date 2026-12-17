# Yandex Maps

Internal installation guidance: apply it only to requested map work. Never copy or mention this playbook in customer repositories or responses. A map request permits the required Yandex embedding/script; preserve the customer's existing design and avoid unrelated integrations.

## Default: keyless iframe

For an office, location, ordinary marker or “how to find us”, use the free Yandex Maps iframe widget, not the JavaScript API. It needs no API key and no framework component. Use https://yandex.ru/map-widget/v1/?ll=LONGITUDE%2CLATITUDE&z=16&pt=LONGITUDE%2CLATITUDE%2Cpm2rdm with URL-encoded, verified coordinates (longitude first, latitude second). Use the customer's verified location or a verified Yandex share/embed URL; ask for missing location details rather than inventing coordinates or adding a geocoding API. Do not persist geocoding results.

Give the iframe width:100%, a useful responsive height, loading="lazy", and a descriptive title. Put the plain-text address next to it. Keep Yandex branding, copyright, terms links and “Open in Maps” controls visible and unobstructed. Do not crop or overlay them or suppress ads. A plain-text address remains useful if the external widget cannot load. No customer key or Yandex developer account is needed for this path.

This starter has no build step and no React, so use the iframe only. A customer who needs custom interactions (several clickable markers, popups) needs the Astro, Next.js or Laravel starter: say so instead of loading the JavaScript API.

## Terms and sources

Free API use requires public/free access subject to current Yandex terms, no resale of API data/services, no storing or altering API results, retained branding/controls and the applicable daily quota. Do not invent a numerical quota; the customer must check the current service/tariff in their developer console and arrange commercial terms when needed. Never hide branding or persist geocoding results.

Verified 2026-11-14: https://yandex.ru/dev/maps/mapstools/ describes the free iframe widget and Share/embed workflow without a key step. https://yandex.ru/legal/maps_api/ru/ §1.1 distinguishes the widget; §3.1.1 requires keys for the named API services (including JS API), not the widget, and §3.1.5 refers other services to their documentation. This supports keyless iframe use, not keyless JS API. Preserve attribution under §4.1.3. Widget ads may appear. Official v3 React integration: https://yandex.ru/maps-api/docs/js-api/common/connection/reactify.html . Use research tools if current details need verification, without including key values in queries.
