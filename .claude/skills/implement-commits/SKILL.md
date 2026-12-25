---
name: implement-commits
description: Builds an entry's approved plan (bug, feature, change, refactor or chore) on the work branch: all red and green commits first, then one review and one fix pass with a check-off, then the approved clean-ups behind full test coverage, then branch-review and play-test. Commits under the user's own git identity and updates Notion at three points. Runs to the end in one invocation.
argument-hint: <Notion entry URL>
---

# Implement Commits

Follow `.claude/CONTRACT.md`. This skill adds the steps below.

## Goal

Build exactly the plan, in one run, without stopping to ask. Order:

1. Build every planned commit.
2. One review of the whole build, one fix pass, one check-off.
3. Refactor step: coverage, then the skill fixes, then the approved refactorings, then the same review, fix and check-off.
4. Notion update, `branch-review`, Notion update, screen check (front end only), `play-test`, Notion update.

Stop early only for: a rule conflict no single action satisfies, a denied tool call, a check that cannot be made to pass within the rules, or a usage limit. Then say what blocked and what is left.

## Hard rules

- Build only what the plan says. Something the plan missed is a plan gap: add it only when a loaded skill or an item requires it, as planned-style commits (tests first), and record it. Anything else seen goes on a "Noticed" list, unfixed.
- Never edit, delete or move a file the plan does not name. Your own working files live in the working folder.
- One command at a time, plain, relative paths (CLAUDE.md). One file per edit call, leaf files first, wiring last, so the app boots after every step.
- Lint per commit only the touched files (`yarn eslint <paths>`); the whole-repo `yarn lint --quiet` runs once in Step 4. Never use `git show --output=` (it is a diff option and empties the target file).
- Allowed checks: one combined `vendor/bin/phpunit --filter 'A|B' <explicit test files>` (never a directory, never the full suite); the coverage form in CONTRACT section 7; `vendor/bin/pint <paths>`; `yarn lint`, `yarn type-check`, `yarn unused-files-check`, `yarn prettier --check "resources/js/**/*.{ts,tsx}"`, `yarn build`, `yarn cleanup`. Read only the exit result and the last lines of `yarn build` and `yarn cleanup`.
- Agents: only `implementation-reviewer` and `dev-command-reviewer`, always fresh, one at a time, with the template below. There are no fixer agents (CONTRACT section 5).

## Step 0: Start

1. Clean the working folder (CONTRACT section 3).
2. Load the plan from `~/.claude/harness/<work-branch>/plan.md`. If it is missing, fetch it from the entry's "Agent plan" section and save the copy.
3. Read `~/.claude/harness/<work-branch>/progress.md` if it exists: it lists the commits already made. Check it against `git log --oneline <start>..HEAD`. A mismatch stops the run.
4. `git status` must be clean (changes under `.claude/` the run did not make are reported and left). The checked-out branch must be the plan's work branch.
5. Plan drift: `git diff --name-only <plan HEAD>..HEAD`. A planned file that changed since is re-read and the affected commits adjusted; record it.
6. Notion write check: add an empty "Agent progress" toggle after the "Agent plan" section now. If the write is denied, stop: the user must allow `notion-update-page`.
7. Baseline: run the touched area's tests once and `yarn build` once when the plan touches the front end. Anything already failing that the work did not cause is recorded as "already broken", never fixed here.
8. Load skills: the plan's Skills applied list and the reading list (CONTRACT section 5a), each read in full once, the first time its kind of work appears. Keep the **Skills applied** list.

## Step 1: Build every commit

For each planned commit, in order:

1. Read every file it touches in full.
2. Build exactly the plan entry, by marker. Before review-worthy work, check your own diff against the repeat findings below.
3. Run its checks once:
   - `red`: run its tests; each fails exactly as the plan predicts. Any other result stops the run.
   - `green`: its `red` tests and the tests the plan names pass, plus every existing test that covers a touched class (grep `tests` for the class name). All of them in one command (CONTRACT section 7).
   - `remove`: every existing test that covers a caller of the removed code passes, in one command.
   - `command`: no tests; pint, and the plan's run check or the user's local run proof.
   - `pin`, `refactor`: they pass.
   - PHP: `vendor/bin/pint <touched php paths>`.
   - Front end: lint, type-check, unused-files, and `yarn build` when it touches `resources/js`, `vite.config.js`, `package.json`, `yarn.lock` or a Blade view with a Vite entry.
   - `ui` with a mockup: after the build, open the page in the built-in browser at 375, 768, 1024 and 1440 px, compare with the mockup screenshots and the contract statements this commit delivers, and fix any difference in structure, order, stacking, scrolling, labels or states before committing. Reset the size with the `desktop` preset.
   - `DevelopmentCommands`: one fresh `dev-command-reviewer` with the plan's run check. On a Fail you apply its fixes, then one more `dev-command-reviewer`; a second Fail stops the run.
4. Measure added lines. Over 350: split.
5. Commit (CONTRACT section 6). Confirm with `git log -1 --format='%h %an <%ae> %s'` and `git show --stat HEAD` that the author is the user and only the planned files are in it.
6. Append the hash, subject and check results to `progress.md`.

No review between commits. Do not stop between commits or entries.

**Repeat findings: check your own diff before review.** Lint now catches dark pairs, icon `aria-hidden`, inline handlers, non-null assertions, forced casts and props types (as warnings: fix every warning in files you touched). Still by hand:

- Tests: three or more out-of-order fixtures for ordering; boundaries at the finest precision; negative cases; every default; every key in a whole payload.
- Front end: derived values at the top and before early returns; a moved label or description kept; markup moved into a shared component keeps every aria attribute, role and id.
- Back end: a docblock on every method in the skill's format; one source for a rule used twice; no added casts.
- Events: for every event a change starts or stops sending, `rg "assertNotDispatched\(<Event>|assertDispatched\(<Event>" tests` before claiming existing tests stay green.
- UI: the existing component found by discovery (`investigate-and-report` Step 5); every color a defined token.

## Step 2: Review, fix, check off

1. Send one fresh `implementation-reviewer` (mode: **build review**) the diff `git diff <start>..HEAD` with the template fields. It reports every finding at once.
2. Apply every finding yourself. Check each suggested fix against the real code first; a suggestion that is wrong or changes behavior is fixed the right way, and the difference is noted for the fix check. Then run pint on the fixed PHP paths and re-run the tests and front-end checks the fixes can affect, once, all together.
3. Commit the fixes as `fix` commits, split so each is at most 350 lines, each subject naming the behavior it fixes.
4. Send one fresh `implementation-reviewer` (mode: **fix check**) the findings list and `git diff <last build commit>..HEAD`. It reads no skills. It marks each finding fixed, not fixed, or fixed wrongly, and raises nothing new except a defect the fixes themselves introduced.
5. No findings: skip steps 2 to 4.
6. Anything not fixed goes in the report. There is no second round.

A finding labelled `decision` is the user's: take the safe default (keep current behavior, delete nothing), list it under Rulings, and go on.

## Step 3: Refactor step

Only what the plan's "Refactor step" section lists (CONTRACT section 8a): the skill fixes first, then the refactoring groups the user approved. Nothing listed: skip to Step 4.

1. **Coverage first.** For each class the clean-ups touch, run the coverage form (CONTRACT section 7) over its tests and read the uncovered lines from `clover.xml`. Below 100%: write `pin` tests for the uncovered lines first, commit them, and measure again. Report any line that cannot be covered and why. If the coverage command is refused by permissions, stop and say so; do not refactor without it.
2. **Clean up.** Skill fixes first, then approved refactorings. One `refactor` commit per clean-up or group, each at most 350 lines, each with the covering tests passing before and after. Front end: lint, type-check, unused-files and build instead of tests.
3. **Coverage again.** Re-run the coverage form after the clean-ups, before the review, and give the result to the reviewer.
4. **Review.** Same as Step 2 (one review, one fix pass, one check-off), on `git diff <first refactor commit>^..HEAD`.

## Step 4: Hand over

1. Run once over the whole repo when the run touched the front end: `vendor/bin/pint --test`, `yarn lint`, `yarn type-check`, `yarn unused-files-check`, `yarn prettier --check "resources/js/**/*.{ts,tsx}"`, `yarn build`, `yarn cleanup`, then `git status` must show nothing unexpected. Pint alone otherwise. List empty folders under `app tests resources database routes config bootstrap .github`.
2. **Notion update 1:** in "Agent progress": what was built, the commit list from `git log --oneline <start>..HEAD`, checks run and not run, review findings and their check-off, rulings taken, plan gaps, noticed items.
3. Run `branch-review` in post-implement mode with the start commit, the plan, the build and refactor review results, and the ruled-out list (findings the user ruled to keep or that were dropped).
4. **Notion update 2:** the branch review's result and its risk list.
4b. **Screen check** (only when the run changed `resources/js`, and never when the user has said no character creation or no play-test), its own step because `branch-review` reads code only. Follow `play-test`'s "Where it may run", "Database rule" and "One player" rules. Make a fresh level-1 character with `create:character` (never `create:test-characters`, which takes over 10 minutes) and the existing set-up commands for the state the screens need. Sign in on the local site, open every screen the run changed, and check it in light mode, dark mode and at 375 px wide. Report what was seen per screen; anything broken is a finding for the report. If the site is not running, say so and skip it.
5. Run `play-test` in QA mode with the entry, the plan's items and the branch review's risk list, unless the user said to skip it (then say so on the entry and in the report). If the site is not running, play-test says so and stops.
6. **Notion update 3:** the play-test result and its page link, or "skipped at the user's request".
7. Report (CONTRACT section 12): what was built, what failed or is not fixed, what was not checked (always: the full test suite was not run), decisions waiting for the user. Then delete `progress.md` only if every planned commit is made.

## Agent template

Every reviewer prompt has exactly these fields:

1. **Role and mode:** build review, fix check, or refactor review.
2. **Entry and items:** the entry URL, the items, the rulings quoted word for word, and the "ruled out" list (rulings the user already took, never raised again).
3. **Plan:** the commits this diff should contain.
4. **Skills applied:** the list. What each agent reads is in CONTRACT section 5 (fix checks read none).
5. **Diff:** the exact `git diff` range.
6. **Results:** every check and search you ran with its result; the reviewer does not re-run the checks, and re-runs a search only where CONTRACT section 5 says.
7. **Findings** (fix check): the numbered findings, and any fix you made differently from the suggestion, with the reason.
8. **Files you may touch:** "none".
9. **Exclusions:** CONTRACT section 10, no skill edits.
10. **Mockup** (UI work with a mockup): its path in the working folder, the contract statements, legend, component map and your screenshot comparison.

When an agent dies or hits a limit, check `git status` and `git diff --numstat`, then send a fresh agent only what is missing.
