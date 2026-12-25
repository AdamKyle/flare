---
name: plan-commits
description: Read-only. Turns a Notion entry's investigation (a bug, feature, change, refactor or chore) into an exact plan of small commits (at most 350 added lines each, tests included), lists proposed clean-ups for the user to approve, and has one fresh plan-reviewer check the investigation and the plan together. Writes the approved plan to the entry. Never changes code.
argument-hint: <Notion entry URL, or several, or "everything that is left">
---

# Plan Commits

Follow `.claude/CONTRACT.md`. This skill adds the steps below.

## Goal

An exact, ordered list of commits that delivers every item on the entry, so the build never has to plan, guess or add a commit. Proposed clean-ups are listed separately for the user to approve. One `plan-reviewer` checks the investigation and the plan in one pass. Output: the plan in chat, then, after approval, the plan on the entry.

## Hard rules

- Read-only. No edits to repository files. The draft plan lives in the working folder (`~/.claude/harness/<work-branch>/plan-draft.md`).
- Read-only git only. No commands that run application code, tests, migrations, the database or Redis, except read-only tinker as CLAUDE.md allows.
- One agent only: the single `plan-reviewer`.
- No Notion writes until the user approves.

## Step 0: Start

1. Clean the working folder (CONTRACT section 3).
2. Fetch the entry. Take the work type, target branch, items, rulings, proposals, tests, unknowns and clean-up candidates from it. No target branch on the entry: it is `master` unless the user said 2.0.
3. Branches: **Base** is the target branch. **Work** is the checked-out branch unless the user names another. Never create or switch on your own.
4. Load skills from the reading list (CONTRACT section 5a) for every kind of work the commits do. A plan that adds or changes any test reads every test skill on that list, even when the change looks small. Write the Skills applied list.
5. If you set the entry's Work branch, also correct the branch line in the page body.

## Step 1: Gaps

List what the plan still needs: call sites not read, behavior not verified, tests not read, components not found. Check each against the code first.

- Answerable by reading: run `investigate-and-report` in questions mode, then check once more.
- Needs the user (data, server, decision): goes to Open unknowns.

## Step 2: Write the plan

Keep the plan light: it goes on Notion in full, the same text as the working-folder copy (the user: "Then they should not be that heavy"). One line per field, no nested lists, no restated rules, no "not applicable" lines.

**Header:** work type, base and work branch, Start commit (current `HEAD` hash), Skills applied (names only), Rulings (quoted word for word) with each deletion's authorization, the real `.env` values and gates the work depends on.

**Item table:** each item, the commits that deliver it, or "not delivered" with the reason.

**Commits**, in build order. Per commit:

- Id, marker (`red`, `green`, `pin`, `refactor`, `remove`, `command`, `ui`; CONTRACT section 6), items served. A `green` names its `red`.
- Files and what changes, in words.
- Tests: for `red` and `pin`, each test in words and, for `red`, the exact failure it gives today and the production path it runs through. For `green`, the `red` tests it turns green and the existing tests that stay green. For `ui`, the front-end checks.
- Estimated added lines (target 300, cap 350).
- Subject (CONTRACT section 6).

**Commit rules:**

- Back end is `red` then `green`, pair by pair. A `red` touches only tests; a `green` touches no tests.
- Bug: the first `red` replicates every symptom through the production path.
- Refactor with no behavior change: a `pin` first (or name the existing tests that pin it).
- A method with no direct test whose logic a commit rewrites gets a `pin` first. Before planning a pin, check the code can run: search for every dispatch of the event, call of the method or route to it. Code nothing reaches is a removal candidate, not a pin.
- Before calling a broadcast, query or method a duplicate, compare what each sends or returns (the transformer keys, the columns). Different payloads are not duplicates.
- Before changing a method's visibility, check it is not the protected random-number seam a test needs (`phpunit-mocking` exception 2).
- Before calling a line uncoverable, check whether a fixed-state fixture (a max-level skill, a full inventory, a set flag) reaches it.
- When a handler is added beside an existing one for the same state (for example a delete next to an add that sets a flag), plan what the new one does to that state.
- An existing test the change will break is retargeted first in a test-only `pin` or `refactor`.
- Throwaway commands: one production commit that also registers the command. A `DevelopmentCommands` commit carries a run check: the throwaway character, the exact call, the expected output, the database change (table, column, before and after), and the refusal case (a non-`@test.com` character).
- Front end: `ui` commits proven by `yarn lint`, `yarn type-check`, `yarn unused-files-check`, `yarn build`. A guest page names its bootstrap import and the logged-out render proof.
- Mockup: each `ui` commit names the contract statements it delivers and the components it uses; shell first, then the parts. Proof: screenshots at 375, 768, 1024 and 1440 px against the mockup.
- Removals name the repo-wide search that proves nothing else uses the code.
- The repository works after every commit except a `red`, which is followed by its `green`.

**Test strength**, planned now, not found in review. For every `red` or `pin`, list only the cases that apply, one line each: an ordering test with three or more fixtures created out of order; a threshold at the exact boundary and one unit either side, at the finest precision; the negative case of every filter; every default value; every key in a whole-payload assertion; a configurable rule tested with two configured values on opposite sides, with the config pinned; every guard has a test that fails if the guard is removed.

**Visual siblings:** a `ui` commit that adds a visual variant names the nearest sibling variants with their light and dark values.

**QA steps:** one block per item a player can see, for `play-test` QA mode to run as written. One line per field:

- **Setup:** the exact development commands (`play-test`'s allowed list, starting from a fresh `create:character`) and the state they leave, for example "level 10, alchemy 4 points short of level 5".
- **Steps:** real browser actions in order (screens, buttons, fields by their visible text).
- **Expect:** what the screen shows after each step, without a reload (text, counts, what disappears).
- **Also check:** each existing path a player can see that the commits change or call into, one action each, taken from the callers the plan already found.
- **Watch for:** only the edge cases that apply: empty and full states, the exact threshold, a second tab, a new panel at 375 wide, a value that changes elsewhere at the same time.
- **Accessibility:** the controls that must have names, what must be announced, where focus goes after a close.

Back-end work with nothing a player can see has no QA steps; say "No QA steps: nothing visible".

**Open unknowns:** what it is, why reading cannot close it, the check and who runs it, the commits it affects, the plan's assumption, and how the plan changes under each answer.

## Step 3: Skill fixes and refactorings

Separate from the commits (CONTRACT section 8a). From the entry's clean-up candidates and the sweep of every file the plan touches, list two groups, each item with what and where (`file:line`), why, estimated lines +X / -Y, and the tests that cover it today:

- **Skill fixes:** each break of a skill rule, quoting the rule with skill and line. These are always built, first, with no approval. Run the mechanical checks with `rg` so the reviewer does not have to find them: docblocks, `while (true)`, `protected` without reason, blanket `Event::fake()` or `Queue::fake()`, mocks of internal classes, dead assertions; for every public method of a swept class, `rg -n -- "->name\(|::name\("` to find methods nothing calls; near-duplicate methods (same body shape under different names); string literals that match an existing enum's values; and when a claim rests on an enum or constant, open its cases.
- **Refactorings:** everything else, grouped so the user can say yes or no per group. A large group may become its own entry.

A forced-failure test is deleted as a skill fix (CONTRACT section 8a), not kept. A skill fix's own added lines do not widen the sweep of its file.

Lay out the skill fixes and refactoring groups as commits, like the main ones: id, marker, files, tests to run, estimated lines, subject.

Nothing else is cleaned up during the build.

## Step 4: Review (one pass)

Write the draft to the working folder. Send one fresh `plan-reviewer`:

- The draft path, the entry URL, the work type, base and work branch.
- The items, rulings (quoted) and acceptance criteria.
- The investigation's claims with citations and the searches it ran.
- Every check and search you ran while planning, with results (the sweep, the removal searches, the line estimates), so the reviewer verifies them instead of redoing them.
- The Skills applied list.
- For a mockup: its path in the working folder, the contract, legend and component map.

Then, once: check each finding against the code. Fix what holds, answer what does not with the line that proves it. A conflict between you and the reviewer goes to the user. Mark changes made after the review "not re-reviewed".

## Step 5: Present and save

Show (CONTRACT section 12): the branches, the commit list (one line each, with marker and lines), the total, the skill fixes and the refactoring groups with +X / -Y, open unknowns, and what the review changed. Ask one question: approve the plan, and which refactoring groups?

After the user's own yes:

1. Add a "Refactor step" section to the plan: the skill fixes first, then the approved refactoring groups.
2. Write the full plan to the entry in a collapsed "Agent plan" section at the bottom, replacing an older one: a `<details>` block with `<summary>Agent plan</summary>` (Notion turns it into a toggle). Touch nothing else on the page. No condensed copy.
3. Copy the same plan to `~/.claude/harness/<work-branch>/plan.md` and delete the draft.

## Several entries

When the user names several entries or "everything that is left", plan them in one pass: every commit of every entry in build order, ordered by dependency (an entry whose files an earlier one changes comes after it), shared files named. One review covers the set. The full plan goes in the first entry's "Agent plan" section; every other entry's "Agent plan" holds only its own commits and a link to the first entry.

A lint-rule entry (fixing a rule's violations): the violation list is the linter's JSON output (CONTRACT section 7), per rule and file. The plan's commits cover every line in it, and the sweep of those files is the mechanical checks only (CONTRACT section 5, Lint-only work).
