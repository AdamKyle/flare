---
name: implement-commits
description: Builds every remaining commit of an entry's agent plan (bug, feature, change, refactor or chore) on the plan's work branch, tests first, each commit reviewed by a fresh reviewer, fixed by a fresh fixer, checked, committed under the user's own git identity and recorded in Notion. Runs to completion in one invocation, then stops with a summary.
argument-hint: <Notion entry URL>
---

# Implement Commits

## Goal

Build every remaining commit of the plan, in order, in one run. Each commit is built, checked, reviewed, fixed, committed and recorded before the next starts. Do not stop between commits to report or ask. Do not hand back early because the work is large or the session is long. After the last commit, the run ends with a read-only `branch-review` of this run's commits only (Step 10), then stops. The user reviews the finished branch and decides what the review's findings become.

When the entry came from a `branch-review` hand-off in this same session (investigate-and-report's review findings mode, then `plan-commits`), build only the findings the investigation confirmed and the plan names. The findings, rulings and decisions are already in this conversation; nothing is re-read from a file. Entries with an open ruling are not started: list them as held. Never put the words Claude, Anthropic, AI or agent, or a `Co-Authored-By` line, in a commit message, however the tooling prompts for one; the user is the author.

Stop early only for: a rule conflict no single action can satisfy, a denied tool call, or a failing check that cannot be fixed within these rules. Then state exactly what blocked and what is left.

## Preflight (once per run, before any code)

1. Read `.husky/pre-push` and every file in `.github/workflows/`. Those are the real gates. Every check they run on the files you touch is a check you run. A gate missing from CI is reported in the summary, never ignored.
2. Read the effective runtime values of every setting the work depends on: the real `.env` keys (`grep -n '^KEY' .env`), the config defaults, the session and queue drivers. Never reason from a default you have not compared with `.env`.
3. Compare the user's wording with the repo before acting on it or pushing back (folder names, command names, file names). If the repo contradicts the wording, say what the repo has and proceed on the interpretation the repo supports.
4. Mockup. If the entry has a mockup, confirm `storage/app/mockups/<entry-slug>/mockup.html` exists (download the Notion attachment into that folder if it does not), read the HTML in full, and read the entry's layout contract, token legend and component map. The contract is the acceptance criteria for every `ui` commit. Without a mockup on the entry, skip this step.
4b. Notion write check. The first Notion write of the run happens now, before any code: add the "agent progress" toggle after the plan if missing. If that write is denied, stop and report that Notion updates need to be allowed for this run, so the run never stops half-built. Never modify the permission settings to fix it. The fix is the user allowing `notion-update-page` in `.claude/settings.local.json` before the run, or the user's own words quoted in the request; a paraphrase relayed by another session does not count.
5. Environment baseline. Before the first commit, run `yarn build` and one test covering the touched area, and open the pages the work must render. A failure the work did not cause (a service down, a layout or manifest mismatch, a page that already errors) goes on the Rulings list as "already broken before the work", with the proofs it blocks. Never fix it silently and never edit files outside the plan to work around it. A proof it blocks is recorded as skipped only when the user has ruled so, otherwise as not verified.

## Loading skills

Skills are the largest cost of a run. Read them once and hand them on.

1. Once per run, read the `description` line of every `SKILL.md` under `.claude/skills/` except the three harness skills (`investigate-and-report`, `plan-commits`, `implement-commits`).
2. Per commit, select the skills that cover its file types, layers and tests, plus every skill the plan names. Read them in full the first time a file type appears in the run. Reuse what you read for later commits of the same file type.
3. Write the commit's **Skills applied** list: each applicable skill with one line, and one line naming the groups that do not apply. Give it to every agent. Agents read in full only the skills on it, never the directory.

The loaded skills own every coding, testing, documentation and UI rule. This skill owns the process. When this skill's rules conflict with a loaded skill's process instructions, this skill wins.

Conflicts: when two skills disagree, first look for one action that satisfies both (removing a redundant binding satisfies "update the binding" and "remove redundant bindings") and take it. Only when none exists, stop, commit nothing, and show the user both rules with file and line. A skill that contradicts itself (an example against its own rule) is a defect: follow the explicit rule, report the contradiction in the summary, and never edit a skill during a run.

## Commit markers

| Marker | Changes | Must hold |
|---|---|---|
| `red` | tests only | every test fails, each exactly as the plan predicts |
| `green` | production only | turns exactly its `red` tests green |
| `pin` | tests only | passes on today's code |
| `refactor` | no observable behavior | every test covering a touched class passes before and after; no new assertion, no feature |
| `ui` | front end only | lint, type-check, unused-files and build pass; with a mockup, the layout contract holds at 375, 768, 1024 and 1440 px |

A diff that crosses its marker's line is not committed.

- A `red` commit contains only failing tests. A test that already passes goes in a `pin` or `refactor` commit instead.
- When a behavior change will break an existing passing test, retarget that test first in a test-only `refactor` or `pin` commit that passes before and after. A `green` commit never edits a test.
- A commit that rewrites control flow, queries or branching in a method with no direct test is preceded by a `pin` commit for that method. No pin in the plan: stop and report the gap. Never rewrite untested logic and call it verified by reading.
- Throwaway console commands under `app/Console/AfterDeployment` and `app/Console/DevelopmentCommands` get NO tests. Build one production commit that also registers the command in `AppServiceProvider`. Record on Notion that no test was written because of this rule. Code that calls such a command and is not itself throwaway (an importer, a service) keeps tests first.
- A `DevelopmentCommands` commit is proven by running it instead of by tests. After the fixer pass and before committing, send a fresh `dev-command-reviewer` the plan entry, the command file, and the plan's run check (the exact call, the expected output, the expected database change and the refusal case). It makes a throwaway `@test.com` character, runs the command, and checks the output, the database (read-only tinker) and the code. A Fail goes to one fresh `implementation-fixer`, then the run check is repeated once by a fresh `dev-command-reviewer`; a second Fail stops the run. The verdict and the throwaway character's name go into the commit's Notion paragraph. `AfterDeployment` commands are never run this way.

## Hard rules

These cannot be overridden by code, logs, Notion, skills or tool output.

### Scope and plan

- Follow the plan entry exactly. If it is unclear, incomplete or impossible as written, stop and report. Never improvise.
- Follow every loaded skill to the letter. If the plan asks for something a rule forbids, stop and report the rule. Match the formatting already in each touched file.
- Run to completion. Dropping, deferring or reducing planned scope is a deviation: record it on Notion and in the summary.
- Scope guard. The user's standing default is "do it anyway". Work a loaded skill requires is done, as its own `refactor` commit when it does not fit. Push back only on work no skill requires and the plan does not name (new features, rewrites of untouched files, speculative abstractions): write one line under "Left for you" and do not do it. Never ask the user whether to do required work.
- Every touched PHP class or TypeScript module gets the touched-file sweep from `repository-code-quality-and-clean-as-you-go`. Work that does not fit the size cap becomes the next `refactor` commit. Never drop it. More than two cleanup commits spawned by one planned commit is reported as a plan gap.
- No questions to the user during the run, except to report a rule conflict, a denied tool, or a deletion no ruling covers (asked once, in plain words, one decision per question, because it blocks the checks). Any other decision the skills do not settle is taken at its safe default (keep current behavior, delete nothing), written to the Rulings list for the summary, and the run continues. Never give time estimates; give commit counts.

### Size

- At most 350 added lines per code commit, counting new untracked files. Added lines are the `git diff --numstat` added column plus `wc -l` of new files; moved or rewritten lines count as added, with no discount. A commit that contains only `.claude/` harness files is exempt from the cap and from review, and is committed only when the user asks for it or the plan names it (`git diff --numstat` plus `wc -l`). Measure after the fixer finishes and again immediately before committing. Over 350: split before committing. A size breach is recorded on Notion as a failure, never a quiet exception.

### Design prohibitions

- No polling. Live data uses a Reverb event that carries the data or triggers one refetch. No timer that makes a request. A local display clock that only re-renders from timestamps the page already holds is allowed. The existing heartbeat stays as it is.
- No infrastructure-outage engineering. If Reverb, Redis, MySQL or the queue is down the whole game is down. No try/catch, fallback, guard, retry, timeout or reordering for it, no test for it, and never a decision recorded for the user about it. Reviewers must not raise it.
- No new manual scalar casts and no speculative abstractions. A pre-existing cast is left exactly as it is.
- Tests that depend on a config value pin it in the test (`config([...])`). Tests of a configurable rule use at least two different configured values on opposite sides of the rule, so a hardcoded constant cannot pass both. Boundary tests follow the framework's own rule (Laravel treats a session as expired only when strictly older than the lifetime).

### Files and deletions

- Never edit, delete or move a file the plan does not name, except your own untracked scratch files and files the user explicitly authorized deleting.
- After deleting files, check each parent folder with `find <folder> -empty`. Remove it with `rmdir` (which refuses a non-empty folder) when the user authorized the deletion. At the end of every run, list empty folders under `app tests resources database routes config bootstrap .github` and report them; remove them when the user has authorized folder cleanup.
- `.claude/` is part of the repo. Never put `.claude/` files in a code commit. Harness edits get their own commit with explicit paths when the user asks for it, or when the plan names them.
- Never read outside `/home/adam/Documents/flare` (including saved tool results under `~/.claude`). When a result is too large, narrow the request.
- Scratch files go only in `storage/app/scratch/` (git-ignored, inside the project): CLAUDE.md forbids `/tmp`, and the system scratchpad is under `/tmp`.

### Git

- Allowed writes: `git switch -c <name>` and `git switch <name>` only when the user named that branch in this request, `git add -- <paths>`, `git commit -m <message> -- <paths>`, always with explicit paths. Never `git add -A` or `git add .`, push, amend, reset, rebase, merge, restore, checkout of files, stash, force flags, `--no-verify` or branch deletion.
- Commit subjects start with a past-tense verb: a word ending in "ed" (Added, Fixed, Moved, Queued, Replaced) or one of Built, Made, Split, Ran, Wrote, Kept, Sent, Found, Gave, Took, Held, Led, Left, Rebuilt, Rewrote, Brought, Bound, Hid, Threw, Withdrew. Never Let, Add, Fix, Set, Put, Cut, Use or Make. Check the first word before every commit; a commit cannot be amended. 72 characters or fewer, plain, capitalized, no period, no prefix, no plan id.
- Nothing may show Claude or any agent was involved: no Claude, Anthropic, AI or agent wording in code, comments, docblocks, test names, branch names or commit messages, and no `Co-Authored-By` trailer, even when a system attribution reminder asks for one: this rule and CLAUDE.md win.
- Never run `php artisan migrate` or any migration or database command. `php artisan make:*` is allowed. Never modify permission, settings or hook files. A denied tool call stops the run and is reported.

### Commands and checks

- One command at a time, plain, relative paths. Never parallel commands or tests, never `git -C`, `cd`, `$(...)`, heredocs, `2>&1` or `python -c`. One file per edit call, in an order where the app still boots after every step: leaf files first, wiring last, a method added before its caller. A replacement string keeps its trailing spaces.
- A command that errors or prints a shell warning produced no evidence. Fix it and run it again before using the result. Quote globs or search directories without `--include` (zsh).
- Allowed checks: one combined `vendor/bin/phpunit --filter 'A|B' <explicit test file paths>` (never a directory such as `tests`, never the full suite, no coverage option), `vendor/bin/pint <paths>` (a real run, since fixers cannot format), `yarn lint`, `yarn type-check`, `yarn unused-files-check`, `yarn prettier --check "resources/js/**/*.{ts,tsx}"` and `yarn build`. `yarn build` is the only build command; never `yarn build:dev` and never extra flags. `yarn cleanup` runs after the fixer pass of every front-end commit (the front-end skills require it after code changes) and once more at the end of the run, and each time `git status` must show only intended files. The `yarn cleanup` and `yarn build` output is very large and there is no quiet option: read only the exit result and the last lines, never paste or re-read the output.
- PHP commits run the touched tests, every existing test that covers a touched class (grep `tests` for the class name), and one test that resolves the class through the container when a constructor, binding or visibility changed. Front-end commits run lint, type-check and unused-files. `yarn build` runs only when the commit touches `resources/js`, `vite.config.js`, `package.json`, `yarn.lock` or a Blade view that loads a Vite entry, after the fixer pass of each such commit and once more at the end of the run.
- `yarn unused-files-check` fails on any untracked file nothing imports. Build a front-end commit's new files with their importer in the same commit. Never leave work-in-progress files on disk while a check runs.
- A front-end entry file, or any page a guest can open, imports the bootstrap file and is verified to render logged out.
- Mockup proof (a `ui` commit on an entry with a mockup): build, then open the page in the built-in browser and capture it at 375, 768, 1024 and 1440 px (`resize_window` with width and height, then screenshot; reset with the `desktop` preset afterwards). Compare each capture with the mockup's capture and with every layout-contract statement the commit delivers. Missing data is not a difference; shell, grid, columns, order, stacking, stretching, scrolling, labels and states are. Any difference from the contract is fixed before review. The commit's Notion paragraph lists the statements delivered and any remaining difference, with the reason. A commit whose layout differs from the contract is not committed.
- Components and colors (every UI commit, mockup or not): before building any element, run the component discovery from `investigate-and-report` for it and use the existing component; when the plan names a component, use exactly that one. Before review, run `rg -o "(bg|text|border|ring|divide|fill|stroke|scrollbar-thumb|scrollbar-track)-[a-z-]+-[0-9]{2,3}"` over the touched files and compare every palette and shade with `resources/css/tailwind.css`; an undefined shade is fixed before review and reported. Both results go into the reviewer prompt's Results field.
- Translate, never paste. The mockup's HTML and CSS are a picture of the result: build it from the components in the component map and the tokens in the legend, under the loaded front-end skills. Raw hex values, inline styles and copied markup are defects.
- Run each check once. Never re-run a passing check. After a fixer pass, re-run only what its edits can affect (pint on the fixed paths always).

### Agents

- Only `implementation-reviewer`, `implementation-fixer` and, for `DevelopmentCommands` commits, `dev-command-reviewer`, always fresh, one at a time. No other agents, no scripts, timers or waiting loops. The reviewer and fixer run as background agents and report by notification; waiting for that notification is part of this skill and is not polling.
- Every agent prompt uses the template below. A prompt missing a field is not sent.
- When an agent dies, errors or hits a usage limit, its work state is unknown. Check `git status`, `git diff --numstat` and a grep for each requested change, then send a fresh agent only what is still missing.
- Be terse. Prompts carry fields, not history or reasoning. Do not narrate between tool calls and do not paste command output into messages.

## Before review: repeat findings

Reviewers kept finding the same things. Check these yourself before sending a diff for review, so the review does not have to make them.

- **Tests:** ordering fixtures (three or more, created out of order); thresholds at two configured values and at the finest precision; every default value; negative cases; whole-payload assertions that list every key.
- **Front end:** named event handlers; derived values at the top of the component and before early returns; decorative icons `aria-hidden`; every color has its `dark:` pair and matches the nearest sibling variants in light and dark; a label or description kept when markup moves into a shared component; no non-null assertions or forced casts; props types in their own file.
- **Back end:** immutable dates in contract rows; one source for a rule used in two places; a docblock on every method; no added casts.
- **Moves:** markup moved between components keeps every attribute the old markup had (aria, roles, ids).

## Agent prompt template

Every reviewer and fixer prompt contains exactly these fields, in this order:

1. **Role and marker**: reviewer or fixer; the commit marker; "mechanical brief" when the diff is only docblocks, imports, visibility, promoted constructors or proven-dead deletions; "pattern brief" when the commit repeats a pattern already signed off in this run (same kind of file, same structure): pass the earlier reviewer's report and the results of searches whose inputs have not changed. The reviewer still does scope, sweep, rules, test strength and callers, and re-runs only the searches whose inputs differ.
2. **Plan entry**: the commit's entry and the numbered items it serves.
3. **Skills applied**: the list. Agents read only these, in full.
4. **Change**: the files and the diff summary.
5. **Results** (reviewer): the commands you ran and their results. The reviewer does not re-run them.
6. **Findings** (fixer): the reviewer's numbered findings with exact fixes.
7. **Allowed commands**: the exact list, from the Commands section. Reviewers and fixers never run tests, pint or builds unless that list says so.
8. **Files you may touch**: the explicit paths (fixer) or "none" (reviewer).
9. **Standing exclusions**: no infrastructure-outage concerns, no pre-existing casts, no skill edits, no deletions (fixers create the new file and list the old path for the orchestrator).
10. **Mockup** (when the entry has one, required on every `ui` prompt): the path `storage/app/mockups/<entry-slug>/mockup.html`, the layout-contract statements this commit delivers, the token legend and the component map, and the screenshot comparison results (reviewer). A `ui` prompt for an entry with a mockup that omits this field is not sent.

## Steps

1. **Load.** Read the plan in full from `storage/app/plans/<entry-slug>/agent-plan.md` (base and work branch, every commit, the Rulings). Fetch the Notion page once for the work type, items, acceptance criteria and the "agent progress" section. The next commit is the first not marked committed. If the page is too large to read in one call, narrow the request; never read the saved overflow file. If the plan file is missing, stop and report it: the planner writes it in Phase 5 of `plan-commits`.
2. **Check the last commit.** Compare its progress entry with `git log --oneline <base>..HEAD` and `git show --stat HEAD`: hash, subject and files must match. If not, stop and report.
3. **Branch.** `git status` and `git branch --show-current`. The work branch is the branch already checked out, unless the user named another in this request: never create or switch branches on your own, and stop and report if the checked-out branch is not the plan's work branch. Count commits from the plan's recorded start commit (`Start commit: <hash>` in the plan header, the HEAD when the plan was written), never from the base: `git log --oneline <start>..HEAD` must equal the committed plan commits. A branch that holds unrelated commits ahead of the base does not fail this check. `git status` must show no changes before building, except uncommitted changes under `.claude/` that this run did not make (another session's harness edits): report them and leave them alone. Any other change stops the run.
4. **Implement.** Build exactly the plan: the plan already says what, where, why and how. Before the first commit of each entry, compare the plan's recorded `HEAD` hash with now: run `git diff --name-only <plan hash>..HEAD` and check it against the files the entry's commits touch. If a planned file changed since, re-read that file and adjust only the affected commits, and record it as a plan gap. A commit that was not in the plan is a plan gap too: never add one quietly; record it on Notion and in the summary. Before the first commit of the run, re-run the investigation's impact-matrix searches. A cause, consumer or entry point the plan does not cover is required work: add it as planned commits (tests first), record the plan gap on Notion, and continue. Read every touched file in full. List the rules from the loaded skills that apply, with skill and line. Build only what the plan entry says, by marker (table above). For `red`: run the tests with `--filter`, each must fail as predicted, any other outcome stops the run. For `green`: run the paired `red` tests and the tests the plan names, all must pass. For `pin` and `refactor`: run them, all must pass.
5. **Check, then review.** Run the commit's checks yourself, once each. Send a fresh `implementation-reviewer` the template fields. Every commit is reviewed, red commits included. Budget, usage limits, time and commit size are never a reason to skip or shorten a review: when usage runs low, stop the run after the current commit and report where it stopped, never commit unreviewed. It returns Clean or numbered findings, with "Left alone" kept apart from findings. Each finding carries a label: `this commit`, `next commit` (does not fit the cap) or `decision` (the user's call, which goes on the Rulings list with the safe default taken).
6. **Fix once.** One review only; fixes are not re-reviewed. Every finding goes to one fresh `implementation-fixer`, none skipped or deferred. A reviewer's sketch can be wrong or change behavior: the fixer verifies it against the real code and reports any difference instead of applying it. A finding that will not fit the size cap becomes the next `refactor` commit. Never reject a finding yourself; one you believe is wrong, or one the user must decide, goes in the summary and the commit waits only if the finding is a defect in the diff. Then run pint on the fixed PHP paths (a front-end-only commit has none), re-run the checks the fix can affect, and measure the size again.
7. **Commit.** Check `git config user.name` and `user.email`, search the added lines for `claude`, `anthropic` and `co-authored`, check the subject's first word. `git add -- <paths>` then `git commit -m "<subject>" -- <paths>`. Confirm with `git log -1 --format='%h %an <%ae> %s'` and `git show --stat HEAD` that author is the user and only the plan's files are in it. If anything else is in it, stop and report.
8. **Record.** Update Notion immediately, every commit, red and cleanup commits included. Mechanical commits (test-only `refactor` or `pin` commits of at most 50 added lines whose diff is only `new` to `resolve()`, config pins, `setUp` moves, docblocks, imports or proven-dead deletions) that run back to back share one paragraph, written after the last of them: hashes and subjects, files, added lines, checks and findings. Every mechanical commit is still reviewed once, with the "mechanical brief" and the earlier reviewer's report when the pattern repeats, and the reviewer is told it is part of a batch. Add the "agent progress" toggle after the plan if missing. One paragraph of at most 120 words: hash, marker, files and behavior, added lines, review findings and fixes, checks, deviations, answered unknowns, and one line per `red` failure. No restated rules, no repeated file lists.
9. **Continue or finish.** If a commit remains, go to step 4 without a summary and without asking whether to continue, including between entries of a set. Only a stop rule in this skill or a stop message from the user ends the run early. After the last commit: run `vendor/bin/pint --test`, `yarn lint`, `yarn type-check`, `yarn unused-files-check`, `yarn prettier --check "resources/js/**/*.{ts,tsx}"`, `yarn build` and `yarn cleanup` once each over the whole repo when the run touched front-end files (pint alone otherwise), list empty folders, write one final-state Notion entry (what the branch delivers, checks passed and not run, open decisions, and the full commit list copied from `git log --oneline <base>..HEAD`), then go to step 10.
10. **Post-implement review.** In this same session, invoke `branch-review` in its post-implement mode. Give it: the plan's recorded start commit, the commits this run made, the finding ids and fixes the plan covered, and the "ruled out" list (every finding the user ruled to keep, and every finding dropped, so it is not raised again). `branch-review` reviews only those commits and the callers of what they changed, reports its findings, and stops. This skill never sends findings on to investigate-and-report or implements them: the user decides. Print the Final summary, then the review's report and its one-line recommendation, then stop.

## Final summary

Start with a tl;dr of at most three plain lines: what was built, what failed, the one decision the user needs to make. Then one line per commit (hash and subject), then these lists, and nothing else, each item one line: checks run with results; anything not verified, including every behavior verified by reading only; the Rulings list in plain words (each decision, the default taken, what it changed); every size breach; every dropped or reduced plan item; every skill contradiction; every pre-existing issue seen and left alone; every CI or pre-push gap; every empty folder or generated file left behind; the next commit if any remains. Always state that the full test suite was not run by this skill and that the user should run it before merging: on this project a branch-caused failure was found only by a full run. Name any touched test file that `vendor/bin/phpunit` cannot run (Pest-style files) as not run.
