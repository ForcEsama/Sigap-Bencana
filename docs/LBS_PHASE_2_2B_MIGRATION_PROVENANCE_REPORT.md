# SIGAP BENCANA — Phase 2.2B
## Historical Migration Provenance Recovery Report

**Audit date:** 16 November 2026 (Asia/Jakarta)  
**Target:** `2026_10_24_000000_add_additional_profile_fields_to_users_table`  
**Mode:** READ-ONLY. No code, schema, database ledger, migration, or environment configuration was changed. No migration, rollback, or write query was run.

## 1. Executive summary

**Finding: VERIFIED CANDIDATE; original provenance NOT VERIFIED.** The exact-named migration file was found inside the user-provided local archive `Sigap-Bencana punya duta.rar`. Its contents match a dangling Git blob in the current repository object database byte-for-byte: Git blob SHA-1 `14bcb4295c30dea0f1c9259936a9808222825230`. The archive also contains a Git metadata directory and the same blob object.

The candidate adds eight nullable profile fields in `up()` and drops all eight in `down()`. It appears to be a plausible source for the migration ledger entry, but no available commit/tree references the file, no signature or trusted commit hash binds it to the database run, and its presence in an archive cannot prove that those exact bytes were executed. Therefore it is **not labeled VERIFIED ORIGINAL**.

The live migration ledger records the target name in batch 2, while the live `users` schema lacks all eight candidate columns. A separate idempotent repair migration is present in the checkout and is still pending. The observed mismatch is real; its cause is not established. **Recommended next step: defer all migration actions until a disposable staging clone and tested restore exist.** Do not edit the ledger or run the candidate against the current database.

## 2. Sources examined

| Source | Result |
|---|---|
| Current checkout and local/remote-tracking refs | Target path absent from reachable history. Branches present: `dirga-21/10`, `main`, `origin/main`, and `origin/dirga-21/10`. |
| Tags | No tags in current repository; archive refs also contain no tag refs. |
| Reflogs | 22 distinct reflog commits checked for the exact path; no tree contains it. |
| Git object database | 674 unreachable blobs, 1,059 unreachable trees, and no unreachable commits were reported. A candidate migration blob was found, but no unreachable tree links it to a filename/commit. |
| Configured remote | `origin` is configured. Only cached remote-tracking refs were inspected; no fetch/network request or external account access was performed. |
| User-provided project archive | `C:\Users\Acer Nitro\Downloads\progress 25-10\Sigap-Bencana punya duta.rar`; exact migration path and a Git object database are included. Archive SHA-256: `637ECDD472B702CEE38E2BD50A34A504EE08AAEB4D129CFB2523D2A7885E0D53`. |
| Other available archives | `Sigap-Bencana-punya dirga.zip`, `database punya dirga.zip`, and `database punya duta.zip` were searched by archive-entry listing. The missing target was not in those ZIPs. The Duta project ZIP includes the earlier role/phone migration, not this target. |
| Local database artifacts | `*.ibd` files were present in the same downloads folder, including `migrations.ibd`; they are physical database artifacts, not PHP migration source. Their contents were not extracted or altered. |
| Collaborator workspaces | No separate mounted collaborator working tree was available. The Duta project archive supplied locally is the only collaborator-labeled project source inspected. |

The local `origin` URL and the archive’s Git configuration identify a GitHub remote, but the remote was not contacted because the task prohibits accessing external systems without authorization.

## 3. Migration search results

The file exists at this archive path:

`Sigap-Bencana/database/migrations/2026_10_24_000000_add_additional_profile_fields_to_users_table.php`

The archive listing reports a file size of 1,164 bytes and timestamp **24 October 2026, 14:37**. The archive itself was last modified **25 October 2026, 11:03** according to local filesystem metadata. These timestamps are contextual evidence only; they do not prove who authored the file or which database ran it.

The archive Git metadata points `HEAD` and `refs/heads/main` to commit `06d450839f0a19ea40e851935c39ea17cc31c116`. The migration is absent from that commit’s tree and from the available path history. The archive’s cached remote branch refs also match refs already present in the current checkout. The candidate is therefore archive/working-tree evidence, not a commit-traceable change.

## 4. Candidate provenance

| Candidate | Status | Provenance evidence | Limitation |
|---|---|---|---|
| Archived migration at the exact target path | **VERIFIED CANDIDATE** | The archive stream hashes to Git blob `14bcb4295c30dea0f1c9259936a9808222825230`. The same blob exists in the current repository as an unreachable object and in the archive’s Git object store. The full file content is readable in the archive. | No containing commit/tree, signed tag, author signature, or migration-run artifact links the candidate to the batch-2 execution. Archive name/context is not cryptographic authentication. It is not safe to call this the exact original executed file. |
| Other profile-related unreachable blobs | **UNVERIFIED / NOT ORIGINAL CANDIDATES** | The object scan also found a historical `User` model and profile Blade/controller blobs with profile-field names. | They do not contain the target migration source or establish the migration’s commit provenance. |
| Current reachable Git history and cached remote refs | **NOT FOUND** | Full-history/rename-aware path searches and all available branch/ref tree scans found no target path. | A remote fetch was intentionally not performed. |

**Verification boundary:** the archive candidate’s content is verified against the Git blob ID; its authorship and execution provenance are not. No candidate is classified as **VERIFIED ORIGINAL**.

## 5. Candidate migration contents

The candidate’s complete `up()` creates these nullable columns on `users`:

| Column | Candidate definition |
|---|---|
| `domicile_address` | `string(255)`, nullable |
| `province` | `string(100)`, nullable |
| `regency_city` | `string(100)`, nullable |
| `district` | `string(100)`, nullable |
| `village` | `string(100)`, nullable |
| `postal_code` | `string(10)`, nullable |
| `date_of_birth` | `date`, nullable |
| `gender` | `string(20)`, nullable |

Its `down()` drops all eight columns unconditionally. There are no guards in `up()` for partially existing columns. If any of these fields contained data, rollback would delete that data.

The migration body is consistent with the name and current application profile fields, but schema/name consistency alone cannot authenticate historical execution.

## 6. Comparison: users schema and related migrations

| Item | Evidence and comparison |
|---|---|
| Current users schema | Read-only Laravel Boost schema inspection: fields `domicile_address`, `province`, `regency_city`, `district`, `village`, `postal_code`, `date_of_birth`, and `gender` are all absent. Existing role, phone, and active fields are present. |
| Migration ledger | Read-only query returns target migration in batch 2. `2026_10_21_091940_add_profile_fields_to_users_table` is recorded in batch 1. The later repair migration is not present in the ledger and remains pending. |
| `2026_10_21_091940_add_profile_fields_to_users_table` | Reachable source at commit `67a8bbaca4d5f94e083d6582611758a92bc39ea5` (21 October 2026, 18:13 +0700). It adds only `role`, `phone`, and `is_active`; it does not add any of the eight additional profile columns. Its `down()` drops those three role/contact/active fields. |
| `2026_10_25_171313_repair_missing_profile_fields_on_users_table` | Reachable source at commit `75eab646ecb1c8f283b0609fb5614f85a2eac485` (26 October 2026, 01:51 +0700). It adds the same eight nullable fields, checking each field with `Schema::hasColumn`. Its `down()` intentionally preserves profile data (no-op). It is pending and has not been simulated here. |
| Type differences | The candidate explicitly uses `string('domicile_address', 255)`; the repair uses Laravel’s default string length (255), so these are equivalent under the current Laravel/MySQL conventions. The other lengths and types match. |
| `User` model | `app/Models/User.php` includes all eight fields in its fillable list and casts `date_of_birth` to date. This shows application intent, not database availability. |
| Web profile controller | `app/Http/Controllers/Web/ProfileController.php` checks schema support before accepting nonempty additional profile fields and reports an error when required columns are missing. |
| API profile controller | `app/Http/Controllers/Api/ProfileController.php` checks the eight columns and returns HTTP 503 if a request asks to save additional profile fields while the schema is incomplete. |
| Profile tests | `tests/Feature/ProfilePageTest.php` and `tests/Feature/MobileProfileApiTest.php` expect profile fields to be saved when the test schema provides them. Tests do not prove that the current runtime database has those columns. |

## 7. Provable chronology

1. **21 October 2026:** the role/contact migration was committed as `67a8bb...`; its source adds `role`, `phone`, and `is_active`, not the eight profile fields.
2. **24 October 2026:** the Duta project archive contains the target candidate file, with an archive-entry timestamp of 14:37. The archived repository’s HEAD commit is `06d450...`, whose tree does not contain that file. The candidate blob is in the archive object database, but it is not linked to a reachable commit/tree in the inspected histories.
3. **Database ledger snapshot inspected in this audit:** the target migration name is recorded in batch 2. The migration table has no per-migration execution timestamp or source hash, so the ledger cannot establish the exact file contents or execution time.
4. **26 October 2026:** the idempotent repair migration was committed in `75eab...` to add the same eight columns when absent. The live schema inspected now still lacks those fields, and the repair migration remains pending.
5. Current model, controllers, and tests refer to the eight fields. They establish expected application behavior, not when or how the schema diverged.

Plausible explanations include a schema change applied to a different database, a later manual/DDL change, or migration/backup divergence. **None is proven by available evidence.**

## 8. Risks

- Treating the candidate as original would overstate provenance: no commit or trusted execution record binds its exact bytes to the batch-2 ledger row.
- Restoring the file alone will not apply it to a database where the ledger already marks it Ran; Laravel will treat it as applied.
- Running its `up()` manually or editing the ledger could create schema/ledger divergence and is prohibited in this phase.
- Running its `down()` can drop all eight profile columns and any data in them.
- The current repair migration is pending and overlaps all eight fields. Adding another forward migration without first reviewing this pending migration could duplicate or complicate the recovery path.
- Prior Phase 2.2A evidence records a MySQL 8.4 DDL error 3958. A migration simulation against the active database is not justified.
- No staging clone or successful backup-restore evidence has been established.

## 9. Recovery options and recommendation

### A. Restore the candidate from a trusted source

The local Duta archive provides exact bytes and a reproducible Git blob hash, so it is a concrete candidate for repository recovery. Before calling it the original, obtain confirmation from the collaborator/source owner that this archive is the authoritative project snapshot corresponding to the database run, or obtain the source commit/tag/backup that tracks the file. If the file were restored to the repository, it would reconcile the code tree but would **not** add columns to a database whose ledger already records it as Ran. Its destructive `down()` must also be documented. No restoration was performed.

### B. Create a new forward migration if the original cannot be authenticated

Do not make one now. The existing pending `repair_missing_profile_fields_on_users_table` already adds the same nullable fields idempotently and has a non-destructive no-op rollback. Review that migration as the likely forward correction on an isolated clone before deciding whether a separate migration is necessary. A new migration should be considered only after schema diff, duplicate-column behavior, MySQL error investigation, and staging simulation are complete. It must use a new filename and never rewrite the ledger or historical migration.

### C. Defer until staging and backup are available

**Recommended now.** Preserve the candidate as evidence, do not alter the active database, and first provision a disposable clone with a tested restore. Compare its migration ledger and full `users` DDL, then simulate only the already-pending repair path after review. This avoids turning an uncertain historical artifact into a destructive production change.

## 10. Files and sources examined

### Current repository

- `database/migrations/2026_10_21_091940_add_profile_fields_to_users_table.php`
- `database/migrations/2026_10_25_171313_repair_missing_profile_fields_on_users_table.php`
- `app/Models/User.php`
- `app/Http/Controllers/Api/ProfileController.php`
- `app/Http/Controllers/Web/ProfileController.php`
- `tests/Feature/ProfilePageTest.php`
- `tests/Feature/MobileProfileApiTest.php`
- Git refs, tags, path history, reflogs, reachable trees, unreachable objects, configured remote metadata.
- Read-only `users` schema and `migrations` ledger inspection.

### Local archives and notes

- `C:\Users\Acer Nitro\Downloads\progress 25-10\Sigap-Bencana punya duta.rar`, including its Git metadata and target migration entry.
- `C:\Users\Acer Nitro\Downloads\progress 25-10\Sigap-Bencana-punya dirga.zip`
- `C:\Users\Acer Nitro\Downloads\progress 25-10\database punya dirga.zip`
- `C:\Users\Acer Nitro\Downloads\progress 25-10\database punya duta.zip`
- Local `.ibd` archive file names (not extracted or modified).
- `docs/LBS_PHASE_2_2A_READINESS_REPORT.md` and `DATABASE_RECONCILIATION.md`.

---

**Completion status:** provenance recovery found a verified candidate, but did not prove it is the original migration that ran. No migration was restored, created, edited, or executed. No database or environment configuration was changed.
