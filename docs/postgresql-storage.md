# PostgreSQL storage and optional SQL/PGQ graph queries

Proposal recorded 2026-09-22. No storage adapter, migration or PostgreSQL upgrade
is implemented by this document. Read alongside [the shared contract](ecosystem.md).

## Purpose

Represent historical FtM exports durably in PostgreSQL, preserving their evidence,
then expose useful graph traversals for archive reports. The primary use case is
newspaper history: people, families, organizations, places and article mentions.
This does not depend on sanctions datasets or replace identity review.

PostgreSQL's development documentation describes SQL/PGQ as a graph view over
relational tables. CREATE PROPERTY GRAPH describes vertices and edges; GRAPH_TABLE
returns relational results that can be joined with ordinary SQL. We can build the
underlying storage on an already supported PostgreSQL version and introduce graph
DDL separately. Graph syntax is not evidence of a performance improvement.

## Package boundaries

- Keep survos/followthemoney database-independent: model, schema metadata,
  validation, entity references, TextEvidence and interchange.
- Put persistence/import/query implementation in an optional adapter package;
  `survos/ftm-postgres` is a proposed name, not a published package. Doctrine DBAL
  is a reasonable implementation choice without requiring a Symfony kernel.
- Let followthemoney-bundle configure the adapter, expose commands and protect
  review/report endpoints. Ink supplies article routes and archive presentation.
- Keep Yente as the search and candidate-matching provider. PostgreSQL graph
  queries do not supply multilingual name normalization or identity scoring.
- Keep storage and ResolutionProvider interfaces separate. Implementing a new
  matching provider requires behavioral tests, not merely compatible JSON shapes.
- Reuse the existing review store and append-only decisions. Do not silently
  create a second authoritative store when introducing the adapter.

## Proposed relational representation

These are conceptual tables, not final migration names or an ORM entity design.

| Relation | Purpose and identity |
| --- | --- |
| Dataset generation | Dataset key, immutable version, file digests, schema snapshot, import status and active-generation pointer. |
| Entity | Internal key plus unique (dataset, generation, original FtM ID), schema name and complete JSONB entity payload. Preserve multivalued properties. |
| Property value | Optional typed/indexed projection keyed by entity, property and value ordinal. Build only projections justified by queries. |
| Entity reference | Source entity, FtM property, ordinal and original target ID; optional resolved target key. Derived using the model's entity-reference metadata, not string guessing. |
| Evidence | Original annotation/wrapper, source locator, exact quote, offsets, source hash and extractor provenance; link to the source entity and to a specific claim only when supplied. |
| Review decision | Existing immutable review history, including source/target snapshots, generation, reviewer, reason and revision. Keep extraction distinct from adjudication. |

JSONB preserves the entity's structured content, not byte-identical input. Keep
original export files and checksums for exact archival reproduction. Preserve
unknown fields and incomplete fragments according to the existing import contract;
report validation errors rather than silently repair source claims.

Target IDs need explicit scope. Resolve within the source generation by default;
external references require an explicit namespace/authority mapping. Retain
unresolved references with diagnostics and exclude them from resolved graph edges.
Do not invent target people to satisfy a foreign key. Evidence pointing to an
absent source entity still fails import under the existing evidence contract.

## Preserve relationship entities

Family, Membership and other relationship entities remain first-class entities
with their own IDs, properties and evidence. A lossless generic graph can represent
all entities as vertices and their entity-valued properties as reference edges.

For convenient reporting, derive semantic edges such as person-to-organization
membership from the relationship schemas and their endpoint metadata. Every such
edge retains the originating relationship entity key. Verify endpoint cardinality;
multivalued endpoints must not produce unexplained Cartesian combinations. Keep
roles, dates and claim provenance available, and preserve incomplete relationship
entities even when no semantic edge can be projected.

Article-to-person mention links are an archive projection from evidence/source
locators. They are not proof that two printed names designate the same person.
Two people in the same article are not automatically relatives or acquaintances.
Evidence for an entity must not be relabeled as evidence for every property.

## Graph and query behavior

Maintain separate, explicit query scopes for extracted references, candidate
matches and reviewed identity links. No automatic same-person closure: negative
judgements and conflicting review triangles must remain meaningful. A future
canonical identity layer requires its own reviewed policy and ID mappings.

Start with fixed-depth reports:

1. Articles mentioning a person through explicitly reviewed name links.
2. Articles mentioning people connected by a recorded Family relationship.
3. People linked to an organization through Membership claims in a chosen period.
4. Source passages supporting each relationship in a report.

Preserve partial dates and uncertainty; normalize into query bounds only with a
documented policy. Never turn an unknown historical date into a precise date.
Every report should expose dataset/generation and evidence, distinguish extracted
claims from reviewed identity, and honor the caller's permitted dataset scope.

Prototype the same reports with ordinary indexed SQL joins first. The optional
PostgreSQL 19 graph definitions should query the same generation-scoped data and
produce equivalent results. Verify final-release SQL/PGQ feature coverage; do not
assume Cypher compatibility, arbitrary-length paths or shortest-path algorithms.
Graph reads must not accidentally combine incompatible generations.

## Import and lifecycle

Import into a new immutable generation using the existing JSONL reader and FtM
model. Validate IDs, evidence references and digests; derive reference projections;
then atomically activate the generation. Failed imports cannot replace the active
one. Re-importing the same content is idempotent; changing content under an
existing version is rejected. Retain generations needed by review snapshots.

PostgreSQL and Yente are separate systems, so publication is not a distributed
transaction. Retain the existing source/index version check that disables reviews
until both agree. Add explicit publication status and retry handling when jobs are
introduced. Store evidence and decisions durably; search indexes and derived graph
projections must be rebuildable. Define backup/restore and retention before rollout.

## Evaluation and rollout

1. Specify adapter operations and round-trip tests; settle source ID scope,
   unresolved-reference policy and ownership of existing review tables.
2. Test synthetic fixtures covering multivalued names, incomplete relationships,
   duplicate IDs across datasets, generation changes and contradictory reviews.
3. Load the existing RappNews export and Highland sample into an isolated database.
   Compare counts, payloads, references and evidence with the original exports.
4. Benchmark SQL joins and optional SQL/PGQ on identical data and indexes. Measure
   correctness, import time, disk use and representative query latency with plans.
   Include a larger corpus before making a production scaling claim.
5. On the final PostgreSQL 19 release, verify DDL, access controls, dump/restore and
   upgrade behavior. Keep the ordinary SQL implementation available as fallback.

No production database upgrade is required to start steps 1–3. Introducing this
adapter must not change the portable FtM JSONL contract or automatically replace
the existing Yente/Elasticsearch deployment.

## Release timing and sources

Checked 2026-09-22: the PostgreSQL release team's open-items schedule lists Beta 4
for September 24, 2026; RC1 and general availability are TBD. The beta announcement
states September/October 2026 as the target window, while the general roadmap still
says September. Treat the exact release day as unannounced and recheck before work.

- [PostgreSQL 19 release schedule/open items](https://wiki.postgresql.org/wiki/PostgreSQL_19_Open_Items)
- [Beta announcement and target window](https://www.postgresql.org/about/news/postgresql-19-beta-1-released-3313/)
- [General roadmap](https://www.postgresql.org/developer/roadmap/)
- [Property graph model](https://www.postgresql.org/docs/19/ddl-property-graphs.html)
- [Graph queries](https://www.postgresql.org/docs/19/queries-graph.html)
- [CREATE PROPERTY GRAPH](https://www.postgresql.org/docs/19/sql-create-property-graph.html)

The user-shared [Postgres/Neo4j article](https://medium.com/@ArkProtocol1/postgres-19-adds-graph-queries-i-ran-our-neo4j-workload-against-it-41aab1bc82c5)
prompted this proposal. Its workload claims have not been reproduced here; official
PostgreSQL documentation is the basis for the feature description above.
