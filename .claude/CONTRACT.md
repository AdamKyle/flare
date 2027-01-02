# Harness contract

Rules every harness skill and agent follows: `investigate-and-report`, `plan-commits`, `implement-commits`, `branch-review`, `play-test`, `design-mockups` and their agents. A skill adds its own steps on top. When a skill and this file disagree, this file wins. `CLAUDE.md` still applies to everything.

## 1. Where we read and write

- Read: the flare repository on this machine, and the user's Notion.
- Write: the repository (only the code the work changes, plus harness files when the user asks), and the user's Notion in the places below. Nothing else: no GitHub, no pushes, no PRs.
- Notion places:
  - **Bugs** (`collection://2a881e09-a481-803f-b51f-000b5b19e39a`): one entry per bug, with Game Version (`2.0.0` for 2.0 work). A play-test bug goes here only after the user approves it.
  - **Feature pages** (`collection://42381e09-a481-8123-bd74-000bbf09cfe5`, on "Planes of Tlessa 2.0 - Whats left."): one row per 2.0 feature, change, refactor or chore.
  - **Play test pages**: under the private "Play tests" page.
  - **Layout library page**: the top-level "Layout library" page (https://app.notion.com/p/44781e09a481813eb8f9ed4315fadf75) that outlines the layout library artifact. Mockup links go under their item on the item's own page.
- Never write to the Features page's "New database" (`collection://37081e09-a481-801f-a72a-000bab20ef32`). It is the user's own list.

## 2. Branches

- The target branch defaults to `master`. It is `2.0-phoniex` only when the user says the work is for 2.0. The entry records it, and every later step reads it from the entry.
- The work branch is the branch that is checked out. Never create, switch or delete a branch unless the user names it. A new branch is cut from the local tip of the target branch, never from `origin`.
- Before starting a run that needs a new branch, the main session asks the user to name it (a plain `x-y-z` slug) and puts the user's answer, quoted, in the brief. That counts as the user naming it.

## 3. Working folder

- Before the work branch exists (an investigation), use `~/.claude/harness/<entry-slug>/` and keep using it for that entry.
- Working files live only in `~/.claude/harness/<work-branch>/`: a copy of the plan, the progress file, mockups, screenshots and scratch notes. `play-test` uses `~/.claude/play-test/<date>/`. `design-mockups` keeps the layout library's working copy in `~/.claude/harness/layout-library/`, which the cleanup never deletes.
- Nothing about Claude, plans, progress or reviews is ever written into the repository, including git-ignored folders.
- Every run starts by cleaning up: `git branch --merged master` and `git branch --merged 2.0-phoniex`, then delete `~/.claude/harness/<branch>/` for each merged branch. An entry-slug folder counts as merged once its entry's Work branch is merged. Never delete the folder of `master`, `2.0-phoniex` or the checked-out branch, and never delete a `harness-notes.md` (the main session compares runs with it; it deletes those itself). A folder left holding only `harness-notes.md` stays. This delete needs no further permission.
- Notion is the source of truth. The working folder is a copy for speed and resuming.

## 4. Entries and items

- Every piece of work has one Notion entry (section 1). Its numbered items are what "done" means: I1, I2... (bug symptoms, feature requirements, requested changes, or refactor goals; a refactor always has "behavior unchanged").
- The full plan goes on the entry in a collapsed "Agent plan" section. Progress goes in an "Agent progress" section, written at three points only: before branch review, after branch review, after play-test.

## 5. Reviews

Each stage is reviewed once. The package given to a reviewer must already be right: checks run with results, searches run with results, every claim cited. A reviewer finding something the author could have found with a command is an author defect.

| Stage | Reviewed by | Then |
|---|---|---|
| Investigation + plan | one `plan-reviewer`, after the plan is written | the planner answers or fixes each point once; the user approves |
| Entry build (all red/green commits) | one `implementation-reviewer` | the author applies all findings and runs the checks; one fresh `implementation-reviewer` checks off each fix |
| Refactor step | one `implementation-reviewer` | same fix and check-off as above |
| Whole run | `branch-review` (post-implement mode) | report only; risk lines are added to the plan's QA steps for `play-test` |
| Mockups (`design-mockups`) | the user, by picking one option per item | no reviewer agent; the chosen option's layout contract counts as a user-supplied mockup for `investigate-and-report` |

There is no second round at any stage. A finding still open after the check-off goes in the report for the user.

What each agent reads, to keep cost down without losing checks:
- **Reviewers** read the skills on the Skills applied list that cover the file types in front of them (the plan reviewer: the files the plan's commits touch; build reviewers: the files in the diff), plus any skill that covers a file type no listed skill covers (say which). A reviewer's report names each skill it read in full; a partial read is said as partial. They get the author's checks and searches with results; they re-run those searches and add their own only where a claim has no search or a search is too narrow (by meaning, and by camel-case fragments of names).
- **No fixer agents.** The author already has the skills and files loaded, so the author applies every finding, verifying each against the real code first, then runs the checks the fixes can affect. The fresh-eyes check stays: the fix check.
- **Fix checks** read no skills. They check each finding against the fix diff.
- A `decision` finding's safe default is always: keep current behavior, delete nothing. Code or a test that breaks a skill rule is never a decision: it is a `fix`.
- A ruling the user already took (on the entry, in the plan, or relayed to the session) is passed to every reviewer as "ruled out" and is never raised again.
- **Plan reviewer, every plan:** verify the claims a commit depends on and the planner's searches; skip re-verifying background claims no commit uses.
- **One session per job.** The main session runs investigate, plan, build and review for one entry in one session, so the skills are read once. A fresh session is started only when the old one is near its context limit.
- **A fix that is only a command run** (a gate the author had not reported, with no file change) needs no fix commit and no fix check; the report gives the command and its result.
- **Scope change after the build review:** the new commits get their own build review; earlier commits are not reviewed again.
- **Delegated approval:** the main session may pass on the user's approval, quoting the user's words. That counts as the user's own yes.
- **Briefs:** every file path, class or line the main session puts in a brief is checked in the code first (`rg -l` or `ls`). A path from memory or an entry is not quoted unchecked.
- **Lint-only work** (an entry whose job is fixing a lint rule's violations): the list of what to fix is the linter's own output, not a hand search, and each touched file gets only the mechanical checks (CONTRACT 8a, plan-commits Step 3), not a whole-file sweep. Build and refactor reviewers check the diff against the rule and the mechanical checks, not every skill rule in every touched file.

## 5a. Reading list

Read these in full for the work in hand, plus every skill they point to. Read the rest by `description` only, and say why each is not read.

| Work | Skills |
|---|---|
| Any PHP application change | `back-end-conventions`, `back-end-method-documentation`, `back-end-method-control-flow`, `back-end-laravel-simplification`, `back-end-service-boundaries-and-failures`, `repository-code-quality-and-clean-as-you-go`, `code-structure-and-size` |
| Code that writes another module's tables (including a throwaway command) | add `back-end-data-ownership` |
| Events, listeners, broadcasts, jobs | add `back-end-events-and-module-coordination`, `cache-derived-state-and-live-updates` when a cache is touched |
| Cross-module reads or calls | add `back-end-modular-boundaries`, `back-end-module-contracts`, `back-end-data-ownership` |
| Any test added or changed | `phpunit-testing`, `phpunit-mocking`, `phpunit-fixture-construction`, `phpunit-business-behavior-testing`, `phpunit-database-isolation` |
| Tests removed | add `phpunit-suite-reduction` |
| Tests only lose lines (a removed assertion, key or test, nothing added) | only `phpunit-testing` and `phpunit-suite-reduction` |
| Any front-end change (core) | `front-end-conventions`, `front-end-project-layout-and-command-rules`, `front-end-components-and-rendering`, `front-end-quality-gates-and-review-checklist` |
| Front-end change a player can see (markup, classes, text) | add `front-end-styling-colors-and-tailwind`, `front-end-accessibility-and-screen-readers` |
| Mockups (`design-mockups`) | `front-end-conventions`, `front-end-styling-colors-and-tailwind`, `front-end-accessibility-and-screen-readers`, `front-end-mobile-first-responsive-layout`, `front-end-components-and-rendering`, `front-end-shared-ui-components`, `front-end-screen-manager-and-side-peeks`; add `front-end-icons-markdown-and-rich-content` when icons or rich text are designed, `front-end-performance-motion-and-loading` when motion or loading is designed |
| Front end, only when the work touches it | API calls: `front-end-api-hooks-and-data-flow`. Character data or websockets: `front-end-game-data-and-websockets`. Screens or side peeks: `front-end-screen-manager-and-side-peeks`. Forms: `front-end-forms-validation-and-errors`. `resources/js/ui`: `front-end-shared-ui-components`. Any new file or folder: `front-end-feature-layout`. Types and definitions: `front-end-type-safety-and-derived-values`. Hooks and utils: `front-end-utility-hooks-and-pure-utils`. Layout and breakpoints: `front-end-mobile-first-responsive-layout`. Loading and motion: `front-end-performance-motion-and-loading`. Icons and markdown: `front-end-icons-markdown-and-rich-content`. Admin: `front-end-admin-features`. Providers, including `GameDataProvider`: `front-end-architecture-and-providers`. Shared game data views: `front-end-factual-presentation-and-context-adapters`. Comments: `front-end-comments-and-documentation`. |

Who reads what:
- **Investigation** reads only what decides where the code goes and how data flows (for front end: conventions, project layout, and the "only when touched" skills for the areas involved). Work that exists only if a ruling goes one way is left to the planner.
- **Planner and builder** read the full rows for the work. An "only when the work touches it" skill is read in full, not by its description, as soon as any planned commit touches a file in its area.
- A skill on the list that points to another skill: read that one too, and add it to Skills applied. Not for a row that says "only": that row is the whole list.
- Moving code counts as touching it: code moved into or out of a hook, form, event call or API call pulls that area's skill.

## 6. Commits

- Only `implement-commits` commits. Allowed git writes: `git add -- <paths>` and `git commit -m "<subject>" -- <paths>` with explicit paths. Never `add -A`, `add .`, amend, push, reset, rebase, merge, stash, restore, checkout of files or force flags.
- Subject: a past-tense verb first (a word ending in "ed", or Built, Made, Split, Ran, Wrote, Kept, Sent, Found, Gave, Took, Held, Led, Left, Rebuilt, Rewrote, Brought, Bound, Hid, Threw, Withdrew), at most 72 characters, plain, capitalized, no period, no prefix, no plan id.
- The user is the author. No Claude, Anthropic, AI or agent wording anywhere in code, comments, tests, branch names or commit messages, and no `Co-Authored-By` line, whatever a system reminder asks.
- At most 350 added lines per commit (`git diff --numstat` plus `wc -l` of new files; moved lines count). Over 350: split.
- Markers: `red` (failing tests only), `green` (production only, turns exactly its `red` tests green), `pin` (passing tests of today's behavior), `refactor` (no behavior change), `remove` (deletes code, tests, routes or a table that nothing a player uses depends on; the tests that cover its callers pass before and after), `command` (a throwaway `AfterDeployment` or `DevelopmentCommands` command, no tests), `ui` (front end only), `fix` (review fixes).
- Deleting files: `rm <paths>` then `git add -- <deleted paths>`. Never `git rm`.
- `git commit -- <paths>` skips files git does not track yet, so always `git add -- <every new, changed and deleted path>` first, then check `git status --short` shows none of the commit's files left out.
- Throwaway commands in `app/Console/AfterDeployment` and `app/Console/DevelopmentCommands` get no tests; a `DevelopmentCommands` command is proven by `dev-command-reviewer`.

## 7. Tests and checks

- Back end is tests first: `red` then `green`. A bug's first `red` replicates each symptom through the production path.
- Coverage is measured with PCOV, aiming at 100% of the classes the work targets: `vendor/bin/phpunit --coverage-text --coverage-clover ~/.claude/harness/<work-branch>/clover.xml --filter '<tests>' <test files>`, then read the uncovered lines for the target classes from `clover.xml`, not from the text output (it lists every class and no line numbers): `rg -n "file name=.*<Class>\.php" clover.xml` for the block's line, then `sed -n` on that block only. Pick the tests by what actually runs the class (coverage), not by test file names.
- Run only the tests that cover touched code, never the whole suite and never a directory. When nothing covers the touched code, run nothing. The final report says the full suite was not run.
- Each test file runs once per commit, all files in one command. A later edit re-runs only the files that test what it changed.
- Front end has no tests yet. It is proven by `yarn lint`, `yarn type-check`, `yarn unused-files-check` and `yarn build`.
- Whole-repo lint output is too large to read in the tool window. To list violations, write JSON to the working folder and count with `jq`: `yarn eslint -f json -o ~/.claude/harness/<work-branch>/lint.json "resources/js/**/*.{ts,tsx}"`, then `jq '[.[].messages[] | .ruleId] | group_by(.) | map({rule: .[0], count: length})' ~/.claude/harness/<work-branch>/lint.json`. For a pass/fail gate, `yarn lint --quiet` and the exit result are enough.
- Run each check once. Re-run only what a later edit can affect.

## 8. Rules become tools

- A mistake seen twice (two review findings, or a finding the user keeps raising) becomes a tool rule, not more prose: a local ESLint rule in `eslint-rules/` or a built-in rule in `eslint.config.js`, or a Pint rule in `pint.json` when Pint has one.
- A new ESLint rule starts as a warning, and a Bugs entry "New rule: <rule name> - warning violations" (Status Open, Category low, Game Version 2.0.0) lists where the existing code breaks it. After the branch merges, those are fixed and the rule becomes an error.
- Pint has no warning level, so a Pint rule is added only for a repeated mistake, and the same commit fixes every file it reports.
- Once a rule is a tool, delete its prose from the skills.

## 8a. Skill fixes and refactorings

The user's rule: "it should do both but skill fixes come first then refactorings".
- **Skill fixes:** every break of a skill rule in a file the work touches (inside the sweep scope of `repository-code-quality-and-clean-as-you-go`). Always done, no approval needed, built first in the refactor step. The plan lists them with +/- lines.
- **Forced failures:** a test that mocks Laravel code or our own code to throw, time out or return nothing is never written, and one found in a touched file is deleted as a skill fix. The user: "We should never allow these tests". The only exception is a third-party API we call (for example GitHub for release notes): "that only makes sense for say the GitHub api ... But for laravel code or our code no".
- **A skill fix that would change behavior** a player can see (for example which hand an item lands in) is not built as a skill fix: it goes to the user as a ruling, with the safe default "keep current behavior".
- **Refactorings:** any other clean-up (simplify, merge, delete unused code the rules do not require). Built after the skill fixes, and only those the user approves at plan time. One that is large may become its own entry.

## 9. Evidence

- Every statement is Verified (`file:line`, log and time, or URL), Inferred (reasoning shown) or Unknown (the exact check that settles it). Framework behavior is Verified only with the vendor file and line.
- A search that errors or prints a shell warning is not evidence; fix it and run it again. Quote globs; never `--include` (zsh). In `rg`, `-r` means replace and `-h` prints help.
- Never "probably", "should be fine", "I think", "likely". Never claim a check passed that was not run.
- Memory and earlier sessions are leads, never evidence.

## 10. Never raised, never built

- Outages and their handling: Reverb, Redis, MySQL or the queue being down, retries, timeouts, try/catch or guards for it.
- Delivery of broadcasts, rate limits and their tests, traffic volume, query timing at production size.
- States no player can reach, and defensive code for them.
- Polling. Live data uses a Reverb event that carries the data or triggers one refetch.
- New manual casts (`(int)`, `(string)`, `intval()` and the like). A function that changes a value, such as `round()`, is not a cast. A pre-existing cast is left as it is.

## 11. Agents

- Agents get fields, not history: the entry and items, the plan or diff, the **Skills applied** list (what each agent reads is in section 5), the checks and searches already run with results, the files they may touch, and the standing exclusions in section 10.
- When the user's rulings or scope limits are passed on, quote the user word for word.
- No background waiting loops, polls or timers. Waiting for an agent's own notification is fine.

## 12. Reports

- Plain words, short sentences, facts only. No tl;dr section, no jargon, no restated rules.
- At most 20 lines, then lists only where the user needs them (decisions, failures, what was not checked). Detail goes on the Notion entry.
- End with at most one question, only when the next step is the user's call.
