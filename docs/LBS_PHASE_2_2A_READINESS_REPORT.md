# SIGAP BENCANA — Phase 2.2A
## Database Reconciliation & National GIS Data Readiness

**Audit date:** 16 November 2026 (Asia/Jakarta)  
**Scope:** read-only repository, schema, migration, and national GIS data audit. No code, database, migration, or environment configuration was changed. No migration or application test was run.

## 1. Executive summary

**Overall status: NEEDS REVIEW. Database migration simulation is BLOCKED.** The repository contains six pending migrations and the live local MySQL ledger has 18 applied rows, including a historical profile migration whose source file is not present in the available refs or repository. The current `users` table lacks the profile fields that historical migration supposedly applied. A prior reconciliation note records MySQL 8.4 error 3958 during DDL, so migration behavior must be assessed on an isolated, restorable clone before any application to the user's database.

The national IRBI 2025 GeoJSON is structurally promising for administrative context: 514 features, valid coordinate ranges, and no obvious empty/open rings. This audit did not establish topological validity, official boundary-code equivalence, or point-in-polygon correctness. IRBI remains an administrative index and must not be presented as a hazard score at a GPS point. InaRISK raster services remain a separate source.

Warnings currently have text-described affected areas and no coordinates; the seven database warning records were all expired at audit time. Evacuation database records are empty. Twelve Padang planning candidates exist in CSV files but are explicitly unverified and are not operational shelters or national coverage. No route provider is integrated. Therefore, location-specific alert matching, nearest verified shelter, and safe routing are not ready for production.

## 2. Repository changes summary

| Item | Status | Evidence |
|---|---|---|
| Application code, schema, migrations, environment | NOT CHANGED | This task was read-only. |
| Database writes or migration execution | NOT PERFORMED | Only read-only schema/query and migration-status inspection. |
| New deliverable | This report only | `docs/LBS_PHASE_2_2A_READINESS_REPORT.md`. |
| Pre-existing working-tree item | Preserved | `docs/LBS_PHASE_2_1_IMPLEMENTATION_PLAN.md` was already untracked before this task and was not edited. |

## 3. Migration and schema status

Read-only `php artisan migrate:status --no-interaction` showed **17 available migrations Ran and 6 Pending**. The database migration ledger has **18 Ran rows**: one applied migration is absent from the checked-out migration files, explaining why the file-based status lists 17. The missing row is `2026_10_24_000000_add_additional_profile_fields_to_users_table` (batch 2).

### Current relevant schema/data snapshot

| Resource | Current read-only finding | LBS significance |
|---|---|---|
| `users` | 5 rows. Core/role/phone/active fields exist; eight profile columns are absent: `domicile_address`, `province`, `regency_city`, `district`, `village`, `postal_code`, `date_of_birth`, `gender`. | Profile API can report unavailable for those fields; do not infer a user's location from incomplete profile fields. |
| `risk_zones` | 0 rows; table contains only `id` and timestamps. | No local risk-zone polygon data is available. Phase 1 GIS reads InaRISK/IRBI sources instead. |
| `early_warnings` | 7 rows, all published and expired at audit time; 0 paired coordinates; all have nonempty affected-area text. | Not enough structured geometry/admin codes for reliable nationwide matching. |
| `early_warning_sources` | 7 rows; schema has unique `early_warning_id` and `source_identifier`, source URL/publication time, urgency, timestamps. | Provenance exists, but it does not supply affected-area geometry. |
| `evacuation_posts` | 0 rows. Schema requires name, address, latitude, longitude; capacity is nullable; occupancy defaults to 0; facilities/contact/status exist. | No operational shelter is currently stored. A spatial B-tree index is not a nearest-neighbor spatial index. |
| `news` | 0 rows; `is_simulation` is absent. | Pending migration adds classification metadata. A read-only probe for this missing column returned an unknown-column error; no data was changed. |
| `sos_requests` | 0 rows; `sos_request_idempotency_keys` 0 rows. | Different feature; pending counter/idempotency migrations need preserve their active contract. |

An older `DATABASE_RECONCILIATION.md` snapshot (26 October) recorded users=2, SOS=4, idempotency keys=1, while the current snapshot (16 November) has users=5, SOS=0, keys=0. This audit cannot determine why counts differ and made no changes. Do not interpret this difference as a migration side effect.

## 4. Search for the missing historical migration

**Status: NEEDS REVIEW — source not recovered.** Searched the checked-out tree, local and remote-tracking refs with full-history/rename-aware path history, the all-ref object listing, and available repository archives. No migration source or matching historical version was found. Unreachable Git objects were present, but the search did not identify a trustworthy source for this migration. No source archive (`.zip`, `.rar`, `.7z`, `.sql`, `.bak`, `.dump`) was found in the repository scan. `DATABASE_RECONCILIATION.md` mentions historical imported database artifacts, but those are not the PHP migration source.

The ledger row says the migration ran, but the profile columns it was expected to add are absent. Do not recreate a guessed migration under the same name or delete/rewrite its ledger row. Recover the exact file from a trusted teammate/backup/repository first, then compare its `up()` and `down()` effects against the present schema and application usage.

## 5. Impact of each pending migration

All six files exist in the checkout. Effects below are inferred from source and current schema; they have **not** been simulated.

| Pending migration | Expected effect / current state | Risk and dependencies |
|---|---|---|
| `2026_10_24_070712_restore_missing_columns_on_risk_zones_table` | Adds absent risk-zone fields/indexes; table is empty and currently has only primary/timestamp fields. `down()` is a no-op. | Inspect nullability/defaults and generated SQL on clone. No current active map data consumer found; InaRISK/IRBI are separate. |
| `2026_10_24_190235_create_early_warning_sources_table` | Creates table conditionally; live table already matches expected shape and has 7 rows. Updates matching BMKG warning-classified news records; `news` is empty. `down()` is a no-op. | Active sync, API/resource consumers rely on source metadata. Verify DDL is truly a no-op and source row relationships remain intact. |
| `2026_10_25_084741_create_sos_request_idempotency_keys_table` | Creates table conditionally; current table has expected unique keys/FKs and is empty. `down()` is a no-op. | Active SOS API uses the table. Check duplicate/foreign-key behavior on clone. |
| `2026_10_25_171313_repair_missing_profile_fields_on_users_table` | Adds eight nullable profile fields, all absent. `down()` is a no-op. | Web and API profile controllers use these fields; API returns unavailable when required schema is missing. Historical migration source is missing; **blocked pending recovery and schema reconciliation**. |
| `2026_10_25_181318_repair_sos_auto_increment_counters` | Raises auto-increment counters when below `MAX(id)+1`; current SOS and idempotency tables are empty, so no increase is expected. `down()` is a no-op. | Verify computed counters and engine/table state on clone; do not reset counters downward. |
| `2026_10_27_075433_add_is_simulation_to_news_table` | Adds `is_simulation` default false; current `news` is empty. Backfills rows with simulation title/source patterns. `down()` drops the column. | API/model/resource conditionally use the field. Rollback would destroy future classification values; treat as irreversible after data is written. |

Other migration `down()` methods were reviewed for operational risk: base/create migrations drop whole tables and their data; `2026_10_21_091940_add_profile_fields_to_users_table` drops role, phone, and active fields; role normalization rewrites values and is not cleanly reversible; report assignment history is deliberately preserved by a no-op rollback. The unavailable historical profile migration's rollback cannot be assessed. Avoid `migrate:rollback`/`migrate:reset` as a recovery strategy.

## 6. Staging and backup readiness

**Status: BLOCKED / NOT VERIFIED.** The Laravel connection currently resolves to MySQL and Boost read-only inspection reached local database `sigap_bencana` on `127.0.0.1:3306`. The database name alone does not establish whether this is development, staging, or production. Repository config and `.env.example` show standard `DB_*` keys, but no isolated staging alias, clone procedure, backup evidence, or restore evidence. `.env` values were not printed or changed.

`DATABASE_RECONCILIATION.md` documents a prior MySQL 8.4.3 error 3958 (“Failed to delete sdi due to missing record”) during DDL involving `risk_zones` and `users`, with schema reported unchanged after failure. This is historical evidence, not a failure reproduced in this audit.

**Before any migration simulation:** provision a disposable clone; verify `SELECT DATABASE(), @@hostname` identifies that clone; block application traffic/integrations; take a consistent backup and prove it restores to a separate disposable instance; capture schema and migration ledger; then run a reviewed simulation only after explicit authorization. Never point the simulation at the current user database.

## 7. National GeoJSON audit

File: `resources/data/irbi/irbi_2025_districts.geojson`.

| Check | Result |
|---|---|
| Feature count | 514 |
| Geometry | 400 Polygon, 114 MultiPolygon |
| Coordinate positions | 92,839; finite and within longitude/latitude ranges |
| Extent | longitude 95.04123–141.0194; latitude -10.92649–5.86762 |
| CRS | No explicit `crs` member; coordinates appear as GeoJSON longitude/latitude (WGS84 assumption must be confirmed from provenance). |
| Ring/empty checks | No empty geometry/ring and no open linear ring detected by structural scan. |
| Property checks | No duplicate district code/name or empty top-level property values detected. |
| Boundary topology | **NOT VERIFIED**: self-intersections, overlaps, gaps, validity, and official code equivalence were not checked with a topology engine. |

Properties include `district_code`, `district_name`, `province_name`, and nested `irbi_2025` containing year/source/source URL and `scores`. Score data is under `properties.irbi_2025.scores`, not a flat property. A separate multi-hazard ranking file has 514 names; normalized-name comparison matched all 514 GeoJSON names. This is name concordance, not proof of official code alignment or correctness of every boundary.

Per-hazard null counts among 514 features: Multi-hazard 0; flood 4; earthquake 0; tsunami 240; volcanic eruption 382; flash flood 94; extreme wave/abrasion 192; forest/land fire 47; landslide 59; drought 0; liquefaction 133; extreme weather 0. **Null means unavailable; never convert it to zero or a low score.** The existing Phase 1 reports describe 522 source boundary records, eight skipped, and 514 exported records; this audit did not regenerate the dataset.

The Phase 1 audit records a correction to the Belitung Timur province label. This task did not edit geometry or values. The current artifact should still be checked against an authoritative, versioned administrative-code source before relying on point-in-polygon joins. Candidate references: [Permendagri 58/2021](https://ditjenbinaadwil.kemendagri.go.id/download/file/PMDN_Nomor_58_tahun_20211.pdf), [BPS/SIRUSA regional-code metadata](https://sirusa.web.bps.go.id/metadata/variabel/305d43f3-7737-4919-87bc-410737b545b6), and [BIG regency/city administrative layer](https://geoservices.big.go.id/rbi/rest/services/Hosted/Wilayah_Administrasi_Kabupaten__Kota/FeatureServer/layers). These are candidates for validation, not evidence that the current artifact is already aligned or that all data may be redistributed without conditions.

**Point-in-polygon readiness: NEEDS REVIEW.** Structural checks are insufficient for production spatial matching. Validate topology, code coverage/changes, border points, islands/multipolygons, coordinate order, and boundary release before implementation. An IRBI polygon lookup gives the administrative index of an area, not the hazard risk at a coordinate. InaRISK ImageServer raster identify/query support was not verified here; do not substitute IRBI for raster hazard analysis.

## 8. Warning and affected-area readiness

Current warning records have affected-area descriptions as text, not verified national geometry or stable administrative codes. At audit time all seven warning rows were published but expired; none had paired coordinates. `early_warning_sources` holds provenance/source IDs and publication metadata, not the geographic footprint.

The API filters published and non-expired warnings. Flutter has a text-based matching path; text similarity is not a reliable national geofence. For location matching, preserve issuing source, publication/fetch time, valid-from/valid-until, severity/urgency as supplied, and structured affected area mapped to versioned administrative codes or authoritative geometry. If only prose exists, show the warning and its stated region without asserting that a user's point is inside it. Do not infer warnings from old news or turn forecast text into a confirmed event.

## 9. Evacuation data and national coverage

`evacuation_posts` has **0 records**, so there are no operational posts to return. Schema includes coordinates, address, optional capacity, occupancy, facilities, contact and status, but lacks a clearly enforced source/verification workflow, administrative code, freshness timestamp, and operational validity window. The latitude/longitude indexes are ordinary B-tree indexes; they do not by themselves implement spatial containment or nearest-neighbor search.

Two CSV files contain 12 Padang planning candidates: `docs/EVACUATION_PADANG_PDF_DRAFT.csv` records `historical_planning_data_unverified`; `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv` records `digitized_unverified`. The service labels these `planning_candidate` and `has_verified_coordinates=false`. Capacities are planning recommendations, not confirmed current capacity. These must not be represented as operating shelters and do not establish national coverage.

Before nearest-shelter LBS, obtain authorized records across Indonesia and define a verification steward, source/license, stable admin code, coordinate provenance/precision, verified timestamp, operating state and validity, accessibility/facilities, contact, safe capacity/occupancy and update cadence. Exclude unverified candidates from operational results or label them plainly as candidates.

## 10. Routing readiness

**Status: NOT AVAILABLE.** No routing provider integration was found and no route request was made. OSM road extracts are possible inputs but do not guarantee completeness, access, road condition, bridge/ferry availability, or disaster safety. Routing distance/ETA must not be represented as a verified safe evacuation route.

Potential evaluation options, not selected providers:

| Option | Assessment |
|---|---|
| OSRM | Open-source and self-hostable; documented route API and profiles. A public demo is not a production SLA. Verify national extract coverage, ferry/foot/car profiles, update/hosting burden. [API](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/http.md), [profiles](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/profiles.md). |
| openrouteservice | Hosted API or self-hosted option. Confirm current host, usage limits, license, routing profile coverage, privacy and cost before a proof of concept. [Restrictions](https://giscience.github.io/openrouteservice/hosted-api-restrictions), [self-hosting](https://giscience.github.io/openrouteservice/run-instance/index). |
| GraphHopper | Hosted and open-source options; evaluate cost/quotas and national coverage for an approved use case. Pricing changes and must be checked at procurement time. [API docs](https://docs.graphhopper.com/openapi), [pricing](https://www.graphhopper.com/pricing/), [source](https://github.com/graphhopper/graphhopper). |

[Geofabrik Indonesia OSM extract](https://download.geofabrik.de/asia/indonesia.html) is a possible data input, not proof of completeness or service quality. Preserve [OSM attribution requirements](https://osmfoundation.org/wiki/Licence/Attribution_Guidelines). A later evaluation should include major islands, rural roads, ferry transitions, route closures, stale data, and failure handling. On failure return route unavailable and null road-distance/ETA; if straight-line distance is shown, label it explicitly as straight-line.

## 11. API and platform implications

Existing APIs/data support published content and some user/device features, but this audit did not find a trustworthy shared backend operation that evaluates hazard, active warning inclusion, or nearest verified evacuation post for a supplied coordinate. Keep any future business matching in Laravel so web and Flutter share the same rules; clients should request permission, collect a coordinate only when needed, and render backend results with freshness/provenance. Do not duplicate matching rules in Flutter and Blade.

For later design, separate: (a) administrative IRBI lookup, (b) InaRISK raster query if service capability is verified, (c) warning-region intersection, and (d) nearest verified operational shelter. Each response needs source/version/time and explicit unavailable/null semantics. Validate latitude [-90,90], longitude [-180,180], authorization, rate limits, retention, and user consent before accepting or storing coordinates. No new endpoint is proposed or implemented in this audit.

## 12. Risks and blockers

1. **BLOCKED:** no isolated staging clone or tested restore evidence; historical MySQL 3958 adds DDL risk.
2. **NEEDS REVIEW:** missing historical migration source conflicts with current profile schema and applied ledger.
3. **NEEDS REVIEW:** six pending migrations affect live application paths; migration status alone is not proof that they are safe.
4. **NOT VERIFIED:** polygon topology, official national boundary-code alignment, and point-in-polygon behavior.
5. **NOT READY:** warnings lack structured national footprints and are currently all expired.
6. **NOT READY:** no operational evacuation records; local candidate data is unverified and limited to Padang.
7. **NOT AVAILABLE:** routing provider/route-safety validation.
8. **Data discrepancy:** old reconciliation row counts differ from current read-only counts; cause unknown.
9. **Semantic risk:** confusing IRBI administrative index with point hazard or active event could mislead users.

## 13. Recommendations

1. Recover the exact missing migration file from a trusted source; compare against ledger and current columns. Do not fabricate it or edit ledger.
2. Provision and prove restore of a disposable MySQL clone before migration simulation. Capture before/after schema and row counts.
3. Review each pending migration SQL and rollback manually; prioritize profile/source/idempotency consumer compatibility. Keep destructive rollback out of production runbooks.
4. Validate GeoJSON against versioned official administrative codes and run topology checks using a suitable GIS engine; preserve all unavailable IRBI scores as null.
5. Define structured warning-region mapping and expiry/freshness semantics; text-only area stays advisory, not a point match.
6. Obtain a verified national shelter dataset and operational update owner before nearest-shelter feature work.
7. Select routing only after a national coverage, safety, privacy, quota, cost, and attribution proof of concept. Never claim the route is safe during a disaster without authoritative road-closure/operational data.
8. Once architecture and privacy policy are approved, keep coordinate-based matching and source semantics in Laravel and make both clients consume the same API.

## 14. Checklist before migration simulation

- [ ] Recover and review exact missing migration source; establish why its ledger row exists while columns are absent.
- [ ] Identify clone host/database explicitly; confirm with `SELECT DATABASE(), @@hostname` after connection setup.
- [ ] Verify consistent backup and a successful restore to a second disposable instance.
- [ ] Confirm clone contains no production traffic, user data exposure, external callbacks, scheduled syncs, or outbound writes.
- [ ] Capture all six pending migration files, current DDL, row counts, indexes, constraints, and migration ledger.
- [ ] Review SQL effects and every `down()` path; flag table drops/column drops as destructive.
- [ ] Simulate only against the clone after review/authorization; inspect logs and compare schema/data afterward.
- [ ] Do not run `migrate`, rollback, reset, fresh, or schema-altering commands against the user's current database during readiness work.

## 15. Checklist before LBS implementation

- [ ] Decide coordinate consent, purpose, storage/retention, access controls, and disclosure.
- [ ] Verify GeoJSON coordinate reference, official district/province codes, topology, and boundary vintage.
- [ ] Decide whether a result is administrative IRBI context or a point-level raster query; keep the labels distinct.
- [ ] Verify InaRISK REST metadata, legend, spatial reference, query/identify capability, coverage, and failure semantics for each layer.
- [ ] Define structured warning affected regions, validity interval, source timestamp, and stale-data behavior.
- [ ] Source and verify national evacuation sites, operations status, accessibility, capacity and update ownership.
- [ ] Select a routing data/provider strategy after national test cases and licensing/privacy/cost review.
- [ ] Define shared Laravel response/resource contract and tests for invalid coordinates, null scores, unavailable services, expired alerts, and no nearby shelter.
- [ ] Add client permission-denied, GPS-unavailable, network-failure, and offline states without implying a successful location analysis.

## 16. Files and sources examined

### Repository files

- `AGENTS.md` instructions and available project rules (`.ai/rules` directory was absent).
- `DATABASE_RECONCILIATION.md`.
- `docs/LBS_PHASE_2_1_IMPLEMENTATION_PLAN.md` (read; pre-existing, unchanged).
- `docs/GIS_PHASE_1_REAUDIT_REPORT.md`, `docs/GIS_PHASE_1_REMEDIATION_REPORT.md`, `docs/GIS_PHASE_1_FINAL_QA_REPORT.md`, and `docs/GIS_MANUAL_SMOKE_TEST_GUIDE.md` where present.
- Relevant migrations for users, risk zones, warnings, SOS/idempotency, news, and evacuation posts; migration status via read-only Artisan command.
- Relevant models/controllers/services/resources for User, RiskZone, EarlyWarning, EarlyWarningSource, EvacuationPost, profile, warning sync/content, SOS, and GIS.
- `resources/data/irbi/irbi_2025_districts.geojson` and associated ranking/source artifacts.
- `docs/EVACUATION_PADANG_PDF_DRAFT.csv` and `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv`.
- `config/database.php`, `.env.example` (names only; no secret values), and relevant route definitions.

### External references

- Indonesian administrative codes: [Permendagri 58/2021](https://ditjenbinaadwil.kemendagri.go.id/download/file/PMDN_Nomor_58_tahun_20211.pdf), [BPS/SIRUSA](https://sirusa.web.bps.go.id/metadata/variabel/305d43f3-7737-4919-87bc-410737b545b6), [BIG administrative service](https://geoservices.big.go.id/rbi/rest/services/Hosted/Wilayah_Administrasi_Kabupaten__Kota/FeatureServer/layers).
- Routing and attribution: [OSRM API](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/http.md), [openrouteservice](https://giscience.github.io/openrouteservice/hosted-api-restrictions), [GraphHopper](https://docs.graphhopper.com/openapi), [Geofabrik Indonesia](https://download.geofabrik.de/asia/indonesia.html), [OSM attribution](https://osmfoundation.org/wiki/Licence/Attribution_Guidelines).

---

**Closure recommendation: Phase 2.2A readiness audit is documented, but migration simulation and LBS implementation should remain on hold** until missing migration provenance is reconciled, a disposable clone with tested restore exists, and national boundary/warning/shelter data quality requirements are met. No feature was implemented in this phase.
