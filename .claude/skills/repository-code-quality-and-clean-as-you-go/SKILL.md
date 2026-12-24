---
name: repository-code-quality-and-clean-as-you-go
description: Use for every implementation, refactor, review, or test change to enforce factual inspection, touched-area cleanup, prohibited patterns, dependency restrictions, and mandatory quality gates.
---

# Repository Code Quality and Clean-As-You-Go


## Skill execution

Before implementation, read the `description` line of every repository `SKILL.md` under the configured skill roots, including nested skill files, and read in full every skill whose scope covers the change. For harness work (`investigate-and-report`, `plan-commits`, `implement-commits`) those skills set the exact loading procedure and win. Do not skip required skills because of token, context, or output limits.

All applicable skills are cumulative. A nearby code pattern never overrides an explicit skill rule.

If two explicit skill rules genuinely conflict and the repository/task does not resolve the conflict factually, report the exact conflict instead of choosing one by assumption.

## Skill files are immutable during implementation

Repository skills are governing inputs, not application implementation output.

During an application implementation, refactor, bug fix, test-writing task, or code-review remediation task, never create, edit, delete, move, rename, reformat, or auto-fix files under the configured repository skill roots.

If implementation work exposes a missing or unclear rule, keep the skill files unchanged and report the rule gap separately. Do not modify the governing rules to make the current implementation easier to complete or to make existing code appear compliant.

Skill files may be changed only when the user explicitly requests a dedicated skill-maintenance deliverable. Skill maintenance must remain separate from application-code implementation.

## Source of truth

The current repository is the source of truth for architecture, behavior, naming, placement, APIs, models, frontend structure, tests, and conventions.

Reference code may explain an old capability, but reference code does not override the current repository's architecture or rules.

Before changing behavior, inspect the exact current code path. Do not infer a class, relation, cast, route, payload field, hook, component, color, service, or test abstraction from a name alone.

If required context cannot be proven from the repository, stop and report the exact missing context instead of inventing it.

## No guessing

Never:

- invent a class, method, route, field, relationship, enum case, event, payload shape, color, dependency, or configuration value;
- assume a model value needs conversion without inspecting the model and input contract;
- assume a shared component can support a new use case without inspecting its callers;
- claim a command, test, build, lint check, or coverage result ran when it did not;
- copy a nearby pattern merely because it exists if that pattern violates a repository skill.

Inspect first. Change second.

## Clean as you go

Existing violations are technical debt, not precedent.

When a task touches a file, method, component, hook, controller, service, test, or directly related code path that violates an applicable skill, bring the touched area into compliance as part of the task.

Examples include:

- prohibited class modifiers;
- manual scalar casts;
- deep relative imports into an aliased source root;
- invalid hook ordering or render-time side effects;
- oversized methods mixing multiple responsibilities;
- business logic in controllers;
- test helpers, direct model factories, reflection, or invalid mocks;
- duplicate or dead code exposed by the change;
- lint, type, formatting, or unused-file violations in the touched area.

Do not preserve a violation because it predates the task.

### Touched-file sweep

The cleanup boundary for a touched PHP class or TypeScript module is the whole file, except a file touched only by deleting lines (a removed call, import, registration or assertion): there only the method or test that lost lines is checked. Every one of these is checked on every method, component or hook in the file, and every violation is fixed (or planned as the next `refactor` commit when it does not fit the 350-line cap), never left. The sweep applies when planning and building. `branch-review` stays limited to the lines the branch changed (user ruling, December 2026): whole-file leftovers in a touched file are not review findings:

- PHP docblock on every method of application code and of test support classes (`tests/Setup/**`, `tests/Traits/**`), including constructors, but never on PHPUnit test methods or `setUp()`; exactly one true summary sentence; single-space `@param` and `@return` on every method; no generics or shapes;
- no single-letter variables;
- no nested control flow where a guard clause or an extracted method removes it, and no `while (true)`;
- no duplicated blocks (the same query or branch repeated per case becomes one `match` or one method);
- no unused return values, parameters, imports, properties or constructor dependencies, and no methods nothing calls (prove with a repo-wide search);
- constructor dependencies promoted as `private readonly`;
- no `protected` member without a documented reason; no subclass means `private`;
- no binding in a touched provider that the container resolves on its own;
- TypeScript: derived values instead of inline ternaries or nested `??` in props; import order; files in the module's existing folder names;
- tests: no repeated fixture baseline across tests of one class (move it to `setUp()`), build the subject with `resolve()`, never with reflection, and never `resolve()` the character factory or a `tests/Setup` class.

A sweep that finds nothing is stated in the review as "sweep clean" with the methods checked; a sweep never skipped because the commit is small.

Do not expand a local cleanup into an unrelated repository-wide rewrite. The cleanup boundary is the code being changed plus directly related code that must change to make that path compliant and coherent.

## Prohibited designs

- **No polling.** Live data uses a Reverb event that carries the data or triggers one refetch. No timer that makes a request. A local display clock that only re-renders from held timestamps is allowed.
- **No outage engineering.** Reverb, Redis, MySQL or the queue being down takes the whole game down, and that is investigated, not coded around. No try/catch, fallback, guard, retry, timeout or reordering for it, and no test for it.
- **No speculative abstractions** and no new manual scalar casts. A pre-existing cast is left as it is unless the user says otherwise.
- **Empty folders.** When you delete files, check the parent with `find <folder> -empty` and remove an empty folder with `rmdir` when the user has authorized the deletion. Report every empty folder at the end of a run.
- **Throwaway commands** in `app/Console/AfterDeployment` and `app/Console/DevelopmentCommands` get no tests.

## Prohibited PHP patterns

Never declare a class as `final`.

When touching an existing `final` class, remove `final` as part of the touched-area cleanup.

Do not add `declare(strict_types=1);`. Remove it when encountered in a touched file.

Do not use PHP scalar cast operators without explicit user permission:

- `(int)`
- `(float)`
- `(bool)`
- `(string)`
- `(array)`
- `(object)`

This prohibition applies especially to Eloquent model values. Inspect the model's `casts()` definition, accessor/mutator, request validation, DTO/value object, database type, or upstream contract and use the already-defined type instead of re-casting it.

Laravel/Eloquent model casts are not prohibited. They are the model-level typing mechanism that often makes manual scalar casting unnecessary.

If an existing manual cast is encountered in touched code, do not blindly delete it. Trace the source type and replace the cast with the correct typed/validated/model-cast contract so behavior is preserved. If that cannot be proven safely, report the exact blocker instead of guessing.

## No Temporary Diagnostics

Never add temporary debug/output code to production or tests. This includes `fwrite`, `echo`, `print`, `print_r`, `var_dump`, `dump`, `dd`, `ray`, STDOUT/STDERR writes, `DEBUG_*` environment branches, and frontend `console.*` debugging calls.

If such code exists in a touched path, remove it. Do not leave it behind disabled, environment-gated, test-gated, or commented out.

## Closed Domain Values

A repeated finite set of domain strings is a type-definition problem, not a convenience-array problem.

Use an owning-domain enum for closed statuses, modes, types, results, dispositions, end reasons, and similar concepts. Do not duplicate literal arrays, loop through possible string statuses to infer behavior, or encode a discriminator into dynamic associative-array keys.

Keep internal data explicit and typed. Adapt to legacy payload shapes only at compatibility boundaries.

## Dependencies

Do not install, add, remove, upgrade, downgrade, or replace a Composer, Yarn, npm, or other library dependency without explicit user instruction.

Do not work around the restriction by copying package code into the repository.

Before proposing a dependency, inspect the packages already installed and the existing repository abstractions.

## Mandatory quality gates

After code changes are complete, the following repository quality gates must always be run and must succeed:

```bash
yarn lint && yarn type-check && yarn cleanup && yarn unused-files-check && ./vendor/bin/pint
```

All ESLint rules must be respected. Treat warnings in changed code as violations even if the lint process exits with status zero.

Do not suppress a lint or TypeScript rule with `eslint-disable`, `@ts-ignore`, `@ts-expect-error`, or an equivalent bypass unless explicit permission was given for that exact suppression.

If `yarn cleanup` changes frontend files, run `yarn lint` and `yarn type-check` again against the final state.

Run additional task-specific tests, coverage, or builds required by the applicable skills and task.

A task is not complete while a required quality gate is failing. Fix the cause; do not document a known failure as success.

## Mandatory Prohibited-Pattern Audit

Before completing backend/test work, search the entire touched path and directly affected tests. Every match must be removed or identified as a factual, explicitly permitted framework boundary:

- reflection or another non-public visibility bypass in tests;
- non-lifecycle helper methods declared on test classes;
- `assertTrue(true)`/`assertFalse(false)` or equivalent assertion padding;
- direct model factories in `*Test.php` files;
- manual queued-job execution;
- provider/container/framework-plumbing tests;
- prohibited raw-GD/map fixture construction;
- production `resolve()`/`app()` service location;
- new coverage-ignore annotations;
- manual scalar casts, `final` classes, `strict_types`, debug output, and undocumented protected members.

Test passage and coverage percentages do not prove this audit passed. Record the commands and any explicitly permitted matches when proof of work is requested.

If a required command cannot run because dependencies are unavailable, state that exact factual blocker. Do not install dependencies without permission.

## Autonomous repository safety

During autonomous implementation, refactor, test-writing, or review-remediation work, do not run any `git` command unless the user explicitly asks for a git operation in that task. Read the repository with ordinary filesystem tools such as `rg`, `grep`, `find`, `sed`, `cat`, and `diff` instead. Two exceptions: read-only git (`status`, `diff`, `log`, `show`, `blame`, `grep`, `ls-files`, `rev-parse`) is always allowed, and the git writes that `plan-commits` and `implement-commits` allow are allowed once the user has started a harness run.

Do not create or modify editor, IDE, assistant, or workspace metadata unless the task explicitly targets that metadata. Examples include `.idea/**`, `.vscode/**`, generated task-lock files, assistant state files, and unrelated repository-local tool metadata.

Do not create planning READMEs, scratch files, temporary scripts, debug files, generated reports, or other repository artifacts unless the task explicitly requires them. `proof_of_work.md` is allowed only when the task requires it.

## Migration and replacement discipline

When a task replaces a legacy feature or responsibility, replacement means removal, not duplication or namespace movement.

Do not move a giant legacy service, processor, controller, hook, or test class into a new module and call that a refactor. Extract only the behavior that still belongs, express it through the new architecture, then delete the superseded implementation and its implementation-detail tests when the task scope says the legacy path is replaced.

Do not keep compatibility adapters, fallback branches, duplicated implementations, legacy result serializers, or transitional code after the task's target architecture no longer needs them.

Do not add convenience methods to an unrelated existing domain service merely to make a new feature easier to implement. Reuse the service's current public contract. Extend the owning domain only when a concrete missing domain capability is proven, belongs there, and is required by the task. Keep that addition minimal and test it in the owning domain.

## Contract-completion audit

Before completion, compare the final code to the user's explicit implementation contract item-by-item.

A green test suite does not permit omission or substitution of requested behavior.

Do not describe any requirement as optional, future work, another session, a later browser-QA item, or out of scope unless the user explicitly excluded it.

For every requested UI surface, verify the exact requested topology exists: tab vs SidePeek vs ScreenManager vs local StackedCard vs inline card. Equivalent information in a different surface is not compliance.

## Mandatory touched-code readability audit

Before completion, inspect every created/modified production PHP method for avoidable nested control flow.

Search touched PHP for:

- nested `if`/`elseif` blocks;
- `if`/`elseif` inside loops;
- loops inside branch-heavy blocks;
- multiple unrelated loops/branches in one method;
- long imperative methods that mix calculation, persistence, dispatch, and response construction.

Refactor avoidable matches into guard-first, first-class methods with semantic names. Do not mechanically extract one line merely to satisfy a scanner; the result must be more readable.

Also search touched PHPDoc for generic/shape syntax including `<`, `array{`, `@template`, `@phpstan`, and `@psalm` and remove every repository-rule violation.

## Regression gate

When a task changes an existing public behavior or guard condition, existing positive-path tests are part of the contract. A newly correct rejection path does not excuse breaking the established valid path.

If the required/full suite exposes a regression caused by the task, fix the production/fixture/test-contract cause before completion. Do not defer it to browser QA.
