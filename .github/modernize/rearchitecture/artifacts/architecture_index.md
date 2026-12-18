# Architecture implementation index

This index is not the full contract. Do not implement from this file alone;
follow the listed artifact paths below.

## Implementation Guide

All paths below are relative to this artifact directory.

### Global artifacts

- `unit_graph.yaml` — all implementation workers. Use to identify their unit's
  source anchors, shared modules, and trigger.
- `migration_boundary.yaml` — all workers. Implementation scope is
  `must_rewrite`; use `copy_as_is` and `legacy_allowed_to_remain` to avoid
  unnecessary rewrites. Source anchors are not rewrite instructions.
- `wire_contracts.yaml` — API and persistence workers. Filter contracts by
  `unit`; preserve frozen HTTP and SQL contracts and review
  `semantic_divergence`.
- `shared_modules.yaml` — workers whose unit has matching `shared_refs`.
  Filter modules by `used_by_units`; use the listed fields and migration
  strategy as the shared-code boundary.
- `cross_unit_state.yaml` — workers whose unit is a flow's writer or reader.
  Preserve database handoffs between setup commands and API operations.
- `project-structure.md`, `tech-stack.md`, `data-model.md` — all workers.
  These capture the existing backend-only structure, PHP/MySQL stack, and
  persisted schema without selecting a target framework.
- No `seams.yaml` was produced: the current request describes a runtime
  migration, not a partial cut that leaves a PHP service running beside a
  Node.js service.

### Unit: `claimback-api`

- External trigger: HTTP requests through `/backend/api.php`.
- Must read:
  - `units/claimback-api/behavior.yaml` — registration, authorization,
    matching, upload, side effects, errors, and persistence behavior.
  - `units/claimback-api/bindings.yaml` — PHP front-controller routing, CORS,
    runtime configuration, and upload storage requirements.
  - `units/claimback-api/unit_decomposition.yaml` — optional route split
    candidates only; `commit: false` means no target module layout is decided.
- Relevant global rows:
  - `wire_contracts.yaml`: filter `unit == claimback-api`.
  - `shared_modules.yaml`: filter `used_by_units` containing `claimback-api`.
  - `cross_unit_state.yaml`: filter flows where `writer.unit` or `reader.unit`
    is `claimback-api`.
- Before DONE report: artifacts read, each preserved API operation and
  behavior, unresolved hosting/storage constraints, and parity-test/build
  evidence.

### Unit: `root-service-info`

- External trigger: `GET /`.
- Must read:
  - `units/root-service-info/behavior.yaml` — root JSON metadata and
    base-relative URL behavior.
  - `units/root-service-info/bindings.yaml` — root route/content type.
  - `units/root-service-info/unit_decomposition.yaml` — optional split
    candidates; no split is committed.
- Relevant global rows: `wire_contracts.yaml` where `unit == root-service-info`.
- Before DONE report: root response parity and tests from both web-root and
  subdirectory installation paths.

### Unit: `database-initializer`

- External trigger: `php backend/setup_database.php`.
- Must read:
  - `units/database-initializer/behavior.yaml` — SQL import and command failure
    behavior.
  - `units/database-initializer/bindings.yaml` — CLI setup and environment
    variables.
  - `units/database-initializer/unit_decomposition.yaml` — optional split
    candidates; no split is committed.
- Relevant global rows:
  - `cross_unit_state.yaml`: flows where this unit is the writer.
  - `wire_contracts.yaml`: the global MySQL schema contract.
- Before DONE report: initialization of an empty database, exit behavior, and
  schema verification.

### Unit: `administrator-initializer`

- External trigger: `php backend/setup_admin.php`.
- Must read:
  - `units/administrator-initializer/behavior.yaml` — idempotent account
    creation.
  - `units/administrator-initializer/bindings.yaml` — admin environment
    variables and defaults.
  - `units/administrator-initializer/unit_decomposition.yaml` — optional split
    candidates; no split is committed.
- Relevant global rows:
  - `shared_modules.yaml`: modules whose `used_by_units` includes this unit.
  - `cross_unit_state.yaml`: flows where this unit writes account state.
  - `wire_contracts.yaml`: global MySQL schema and password/login contract.
- Before DONE report: idempotency, hash compatibility, and successful login
  through the API.

### Unit: `test-data-cleanup`

- External trigger: `php backend/cleanup_test_data.php`.
- Must read:
  - `units/test-data-cleanup/behavior.yaml` — exact fixture deletions and
    cascade behavior.
  - `units/test-data-cleanup/bindings.yaml` — CLI wiring and test-database-only
    constraint.
  - `units/test-data-cleanup/unit_decomposition.yaml` — optional split
    candidates; no split is committed.
- Relevant global rows:
  - `shared_modules.yaml`: modules whose `used_by_units` includes this unit.
  - `cross_unit_state.yaml`: flows written by cleanup.
  - `wire_contracts.yaml`: global MySQL schema.
- Before DONE report: verify cleanup only against a disposable test database
  and preserve the existing fixture matching rules.
