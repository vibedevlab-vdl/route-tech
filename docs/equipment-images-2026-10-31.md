# Equipment images — 31 October 2026

All 68 default catalog records now have an equipment picture. The 52 records that previously used line icons resolve to 50 new locally stored product illustrations. HDMI/SDI converter directions share one illustrative enclosure; HDBaseT transmitter/receiver endpoints share one enclosure. The remaining 16 records retain the existing six-tile artwork, including its aspect-ratio correction.

The new pictures were generated with imagegen as generic, unbranded product illustrations. They are not manufacturer photographs and do not verify model appearance, port counts or specifications. The existing detail-view description and accessible labels retain that distinction. Every supported equipment kind also has a default picture for future custom items.

`assets/js/equipment-art.js` maps catalog IDs and default kinds to local assets under `assets/images/equipment/`. `deviceArt()` in `assets/js/ui.js` prioritizes an uploaded image or explicitly assigned safe local image, followed by the illustration mapping and the legacy sprite. All raster pictures use `object-fit: contain`; sprite tiles scale uniformly inside a clipped SVG viewport. No catalog database records, credentials or specification values were overwritten.

The 50 WebP assets total approximately 3 MB and preserve transparency. They were encoded from generated PNG originals with cwebp; the originals remain in the local generation directory, and only WebP is required by the application. Images are served directly by XAMPP, with no external image service or Node build/runtime requirement.

Actual Agy CLI collaboration: Agy implemented the shared image-resolution integration and drafted its browser test. Codex generated and visually reviewed all images, built the ID/kind mapping, optimized the assets and expanded the browser check to require complete catalog coverage and successful image decoding.

Verification: run `PLAYWRIGHT_PATH=/path/to/playwright/index.mjs node tests/equipment_art.mjs`. The check uses local Apache as a guest, verifies the full catalog at desktop/mobile widths, Equipment drawer and detail views, preserved image proportions, uploads taking precedence, safe local-image handling, and defaults for all supported kinds. It performs no production account creation, uploads or database writes. Screenshots/contact sheets and the JSON result are in the Apache-blocked `tests/artifacts/equipment-art/` directory.

Final result: 38 browser checks passed; all 68 catalog cards have a picture, all 21 supported kinds have a default picture, every requested raster decoded successfully, and no image HTTP failures or browser runtime errors were recorded. Desktop and phone screenshots were inspected, along with five contact sheets covering all 50 newly generated illustrations.
