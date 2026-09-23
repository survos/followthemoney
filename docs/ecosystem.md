# Historical entity resolution — shared contract

Local workflow verified 2026-09-22; production integration tracked in Ink docs/ftm-review.md. This file is the shared contract for Harvest,
Ink, the PHP packages and people-services. Application notes should link here.
The use case is historical archives, not sanctions screening. Success is an
evidence-backed identity decision, not a sanctions hit.

## Ownership

- `survos/followthemoney`: standalone model, validation and TextEvidence. It does
  not resolve identity or require Python, HTTP, Symfony, or a database.
- `survos/ftm-resolver`: typed provider interface and Yente HTTP adapter. Symfony
  HttpClient/Serializer components, without a kernel dependency. Provider schema
  snapshot and digest live in its resources directory.
- `survos/followthemoney-bundle`: source/evidence generations, append-only pair
  decisions, commands, protected review/history/report endpoints and Twig views.
- Harvest: extraction and source truth. Its existing obituary and name extraction
  are reused, including imperfect results. The second-paper sample is explicitly
  an extraction trial, not validated people.
- Ink: archive presentation, authenticated reviewers and source-block links.
- people-services: the upstream Yente container, manifest and indexing lifecycle.
  Its local publication command joins export import and index refresh.
- zm: folio catalog/storage; the separate folio-catalog task owns that integration.

## Contracts and invariants

1. An FtM entity represents extracted material; an ID is not proof of a unique
   real-world person. Original IDs, names, titles, aliases and claims are preserved.
2. Source entities are scoped by dataset and immutable export version. A version
   cannot be reused for different entity/evidence files. Review storage retains
   earlier generations. Duplicate entity IDs fail the import transaction.
3. Evidence is a TextEvidence envelope (or Harvest's `{name, evidence}` wrapper):
   W3C annotation body `urn:ftm:<encoded entity id>`, source reference, exact quote,
   code-point offsets and SHA-256/extractor provenance. An evidence reference to
   an absent entity fails import. Incomplete FtM fragments are retained and their
   validation errors displayed. This is not full claim verification.
4. Import changes the active dataset pointer only after successful completion.
   Yente and review storage must report the same current version to enable a
   decision. Publish new source files before replacing the manifest.
5. Matching returns proposals. Scores, raw provider payloads and provider catalog
   are retained in a review snapshot; Yente's `match` flag is never a user decision.
6. A decision is `same`, `different` or `unresolved` for an unordered pair within
   one dataset. It records actor, time, reason, revision, original entities,
   evidence and provider output. Reconsideration appends a revision. Stale forms
   conflict. It never edits the extraction, deletes history, or performs a merge.
7. Reviewed links are an explicit pairwise overlay. There is no automatic
   transitive clustering, canonical-ID assignment or Nomenklatura resolver-state
   import yet. A future clustering adapter must respect negative judgements and
   contradictory triangles; a connected component alone is not sufficient.
8. Provider transport can be replaced through `ResolutionProvider`; original
   source IDs and review history do not depend on its URL or index IDs. A new
   reference authority requires explicit ID mapping, not an endpoint swap that
   quietly reuses unrelated IDs.
9. Each paper has a dataset. Cross-paper scope is opt-in, not an automatic national
   person database. Current review UI compares locally imported entries inside
   one configured dataset. External political datasets are future opt-in sources.

## Current local deployment

Yente at http://127.0.0.1:8100: `/catalog`, `/search/{dataset}`, `/match/{dataset}`,
`/entities/{id}`, `/entities/{id}/adjacent`, `/reconcile/{dataset}` and `/readyz`.
API reference `/`, exact contract `/openapi.json`. Adjacency is an upstream beta
API with independently paginated property groups. Client search currently targets
Person; other schemas can be represented but generalized search is future work.

- Yente 5.5.0, Nomenklatura 4.10.0, Rigour 2.1.2, Python FtM 4.9.2.
- `rappnews_1952_1954` version 2: 28,394 exported entities imported into review
  storage. Source export checksum matches the Yente input file.
- `highland_recorder_sample` version 1: 82 entities from an isolated 1,000-block
  sample. Extraction returned false positives including Compound Oxygen and
  Indian Territory. No assertion of accuracy or sanctions coverage is made.
- `survos_people_demo`: synthetic-only UI and mutation smoke tests.

Ink `/ftm/review` requires ROLE_ADMIN. Its reviewed links report, per-pair JSON
history and CLI history export all read our durable store, not Yente. Source
links open Ink's article pages; the displayed annotation retains the source hash
but this release does not verify that today's article text still has that hash.
Reviewers should use the recorded quote/provenance when the source changes.

## Boundaries and next releases

The client and bundle were released as 2.31.14. Ink uses tagged dependencies
through GitHub VCS repositories pending Packagist registration. Yente is deployed
privately on fsn1; all three datasets are indexed. Production Ink review tables
and both historical source/evidence generations were installed on 2026-09-22.
Ink uses the private Yente URL and admin-protected documentation routes; see
ink/docs/ftm-review.md and people-services/DEPLOYED.md for deployment verification.
No raw-name parsing endpoint, spaCy service, political reference feed, automatic
merge policy, or full archive accuracy benchmark is included.

The local publisher is an explicit command, not a new global Harvest workflow
transition. Automatic publication should be attached only to a completed,
validated export and should call the same command/job boundary. Do not add
request-time extraction or indexing to Ink.

Before broader adoption: decide authoritative decision
hosting for multiple Ink installations, implement the chosen Nomenklatura bridge
if canonical clusters are needed, assess extraction/classification accuracy, and
review provider/data licensing and production access for the selected datasets.

## Proposed PostgreSQL representation

See [PostgreSQL storage and optional SQL/PGQ graph queries](postgresql-storage.md)
(2026-09-22) for the proposed optional persistence adapter, lossless relationship
representation, evidence/generation boundaries and evaluation plan. This is a
future design, not an implemented backend or a replacement for Yente matching.
