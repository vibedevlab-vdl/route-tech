# PC and equipment catalog expansion

User asks for more equipment and several PCs with many ports. Existing user delegation covers implementation choices and Agy cooperation. Keep native PHP/XAMPP, existing projects/catalog edits and the complete image coverage.

Add 18 generic planning profiles: six PCs with 12, 14, 22, 24, 26 and 28 explicitly declared connectors, plus 12 AV/IT devices with up to 51 connectors. All records and ports remain unverified planning configurations, not manufacturer-certified products. Repeated ports have stable unique IDs, appropriate signal/direction and USB host/device roles. Counts include power connectors. Every new record has a local image.

Agy owns only app/catalog_expansion.php (definitions). Codex owns images, initial-seed aggregation, versioned additive migration and tests. New installations receive all records through the seed. Existing MySQL/SQLite installations get only the new IDs once, under a transaction/lock and a migration marker. Never overwrite an existing ID, resurrect earlier deletions, or re-add new records after their migration has completed.

Validation: inspect definitions/counts, validate schema and connection examples, verify fresh/upgraded/repeated/concurrent migration behavior in isolated SQLite and MySQL, and exercise adding a PC plus a device with many ports, connecting ports, saving/reloading and displaying all catalog images. Before applying the authorized additions locally, record hashes of existing public definitions and compare after migration.
