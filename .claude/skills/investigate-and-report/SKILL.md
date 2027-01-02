---
name: investigate-and-report
description: Read-only trace for any piece of work in this repository (a bug, a new feature, a change to an existing feature, a refactor or a chore). Loads every applicable skill, traces the system front to back, and drafts one Notion entry for the user's approval. Its work is reviewed once, together with the plan, by plan-commits. Never changes code.
argument-hint: <bug report, feature request, symptom, log location, mockup link, or Discord message>
---

# Investigate and Report

Follow `.claude/CONTRACT.md`. This skill adds the steps below.

## Goal

Find out how the system works today, what the work needs, what a change would touch, and which tests exist or are missing. Write it so the plan reviewer can check every claim with one command. Output: a short report in chat and, after the user says yes, one Notion entry.

There is no reviewer here. The `plan-reviewer` checks this investigation and the plan together, so every claim must carry its citation and the search that proves it.

## Hard rules

- Read-only. No edits to repository files. Working files go in the working folder (CONTRACT section 3).
- Read-only git only. No commands that run application code, tests, migrations, the database or Redis, except read-only tinker as CLAUDE.md allows (reads only, never a write). Any other query the user runs and pastes the result. Data files (for example a workbook in `resources/data-imports`) can be read with `unzip -p`.
- No agents.
- No Notion writes until the user approves the draft.
- No skill deviations. If no compliant proposal exists, stop and show the rule.

## Step 0: Start

1. Clean the working folder (CONTRACT section 3).
2. Classify the work and say it: **Bug** (items are symptoms), **Feature** (items are requirements), **Change** (items are requested changes), **Refactor or chore** (items are goals; "behavior unchanged" is always one). Ask only if it is unclear.
3. Target branch: `master` unless the user said 2.0. If it is not checked out, read files with `git show <branch>:<path>` and say so.
4. Load skills from the reading list (CONTRACT section 5a) for the kinds of work the change will need. Write the **Skills applied** list: each skill read with one line why, each skill not read with one line why not.

## Step 1: Items

Quote the user's items in their own words and number them I1, I2... For a feature, add what must be observably true when it is done. Map every name or id to data (user, character, log, page, route).

## Step 2: Trace

1. **Bug:** find the error or symptom in the logs and quote the lines. **Feature or change:** find what exists today (routes, controllers, services, events, components, styles) and the patterns the work must reuse. Measure, never estimate.
2. Trace front to back, from entry point to final effect. Read every function and component on the path in full. List each hop as `file:line`: routes, middleware, controllers, services, jobs, events, listeners, broadcasts, queues, providers, Vite entries, screen bindings.
3. Framework or package behavior: read the source in `vendor/` or `node_modules/` and cite it. Settle the shape of every payload a proposal depends on (for example whether a transformer wraps its output in `data`) with the vendor file now; never leave it Inferred.
4. Runtime values: for every setting the work depends on, the real `.env` value and the config default.
5. Real gates: what `.husky/pre-push` and `.github/workflows/*` run.

## Step 3: Impact matrix

Search by the effect's meaning, never only by the code already traced, and by camel-case fragments of names (a search for `tops` misses `GetRankTopRequest`; also search `Top`, `Rank`). For a removal, also find every type-hint of each removed class, since it decides commit order. Report each search and its result.

1. **Causes:** every player action, feature, job, listener, command, admin tool, import and event that can produce the changed state. Search every write form (`->update(`, `::create(`, `->save()`, `fill`, `DB::table`, `relation()->update`, imports, seeders, commands, jobs, listeners).
2. **Consumers:** every page, API, cache, broadcast, statistic, chart, dashboard, admin screen and command that reads it.
3. **Entry points:** every route, controller, listener, job and command that reaches the code to change.

Game areas to sweep: movement and maps; character create, reset and delete; quests and NPCs; battles and rewards; kingdoms; market; events; exploration, delve and crafting; auth, login, session and heartbeat; broadcasts and websockets; caches; statistics and admin dashboards; imports and commands.

Each item gets a verdict: covered by a named proposal, or not affected with the search that proves it. Keep asking "what else causes this?" and "who else reads this?" until a full search returns nothing new.

## Step 4: Growth map

Follow every connection outward and give each branch a verdict (in scope because an item needs it, a ruling for the user, or out of scope with the reason):

- **Siblings:** the nearest existing cards, rows, endpoints and jobs, and how each handles the same concern (light and dark values for UI).
- **Shared code:** every component, service, hook and style the work reuses or changes, and its other consumers.
- **Duplicates:** any second implementation of the same rule.
- **Already broken:** pages, routes or services the work depends on that already fail here.

## Step 5: UI work

Only when the work shows something on screen.

- **Component discovery:** for each element (title with action, card, badge, row, stat, table, tabs, alert, button, loader, chart), run `ls resources/js/ui resources/js/game/reusable-components resources/views/components/core` and `rg -il "<concern words>"` over `resources/js` and `resources/views/components`. Write the matches and the one chosen. When several fit, list them for the user. Never pick silently.
- **Colors:** run `rg -o "(bg|text|border|ring|divide|fill|stroke|scrollbar-thumb|scrollbar-track)-[a-z-]+-[0-9]{2,3}" <files>`; each palette and shade must be a `--color-*` token in `resources/css/tailwind.css`.
- **Mockup** (only when the user supplies one; never invent or ask for one). An option the user picked from a `design-mockups` artifact counts as user-supplied; its layout contract is in the artifact's notes panel:
  1. Save it in the working folder (`mockups/`). Read the markup, CSS and script, and screenshot it at 375, 768, 1024 and 1440 px.
  2. **Layout contract:** numbered, checkable statements per breakpoint (shell and width, grids and columns, which component sits where, order, stacking, stretching, scrolling, spacing).
  3. **Token legend:** every color, font, radius, shadow and spacing mapped to a token in `resources/css/tailwind.css` or a Tailwind utility. A value with no token is an Unknown.
  4. **Component map:** every element mapped to an existing component (or "new").
  5. Sample data is not a criterion; structure, order, labels, breakpoints and states are.
  6. For an existing page, every difference between the mockup and today at each breakpoint is a numbered finding.
  7. A mockup the agent draws uses the project's real tokens, components, breakpoints (360, 375, 640, 768, 1024, 1280, 1536, 1920) and the `dark` class, shows both modes and a phone width, and marks every deviation "needs a new token/component".

## Step 6: Tests and clean-ups

1. **Tests:** for each touched behavior, the tests that cover it, the tests that will break, and the behavior with no test. Read the tests.
   - Bug: for each symptom, the replication test through the production path and the failure it gives today. A bug with no replication test is not ready to plan.
   - Feature or change: the test that proves each back-end item and its failure before the item exists.
   - Refactor: the tests that pin today's behavior.
   - Every touched method with no direct test (grep `tests` for the class and method) needs a `pin` first.
   - Front end: name the lint and type checks instead.
2. **Clean-up candidates:** for each file the work touches, list what could be cleaned up, simplified or removed, with `file:line` and estimated lines added and removed (+X / -Y). These are proposals only; `plan-commits` puts them to the user.
3. **Throwaway commands:** a new `DevelopmentCommands` command states what running it must change (tables, columns, before and after) and what it prints.

## Step 7: Proposals

1. Name the Laravel, React or package mechanism and the repository's existing component, hook or service for each concern, and say whether the proposal reuses it.
2. Propose the smallest change that delivers each item, with the proof it rests on.
3. **Item coverage:** each item, its cause or base code, and its proposal. An item with no proposal says why.
4. **Rulings:** every decision the skills do not settle (deletions, files outside the items, keep-or-fix choices, growth). One plain question each, with the default and its cost.
5. **Unknowns:** each with the exact check that settles it.

## Step 8: Present and post

Show the report (CONTRACT section 12): work type, target branch, items and their coverage, the rulings, the unknowns, and the clean-up candidates. The trace, impact matrix, growth map, tests and Skills applied go on the entry, not in chat.

Where the entry goes (fetch the data source schema first, use only its properties):

- **Bug:** Bugs. Doc name, Category (High, medium or low), Status Open, Game Version (`2.0.0` for 2.0, otherwise the version the user names).
- **Feature, change, refactor or chore on 2.0:** a Feature pages row. Name, Status Planned, Type, Target branch, Work branch (the checked-out branch).
- **Anything else:** ask the user where it goes.

The page starts with the work type, target branch, items and Rulings, then the investigation sections. A mockup goes on the page as attached files (HTML and the four screenshots), with the contract, legend, component map and differences as sections. Confirm each attachment by fetching the page.

Ask one question: post this to Notion? Nothing is posted before the yes.

## Modes

- **Questions mode** (called by `plan-commits` with questions): investigate only those questions, then append the answers to the named entry after the user approves. No new entry.
- **Review findings mode** (after `branch-review`, or a small set of bugs the user names): the findings are the items. Re-run each finding's evidence command; drop one that does not reproduce, with the output. For each, one table row: what the fix touches, its callers and tests, the replication test, the order. Check pairs of fixes for overlap and conflicts. One search by meaning per finding for a second place with the same shape. Anything else seen goes in one "Also noticed" line, uninvestigated. Group the items into small entries by how they are fixed.
- **Re-verify mode** (redo an existing entry): treat every statement as unverified, re-run Steps 2 to 7, and after approval correct the entry in place with a short "Corrections" list.
