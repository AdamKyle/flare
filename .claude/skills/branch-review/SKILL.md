---
name: branch-review
description: Read-only review of what the checked-out branch changed against its base (master unless the user or the entry says 2.0-phoniex). Checks the work was built as planned and follows the skills and conventions, and reports where code is too complex, tests are weak, a real player action would break, or code can be cut. Hands its risks to play-test. Facts from the code only. Never changes anything.
argument-hint: <optional: an area to review first, or the entry URL>
---

# Branch Review

Follow `.claude/CONTRACT.md`. This skill adds the steps below.

## Goal

Say, from the code, whether the branch did what was planned, where it breaks a skill or convention, what is too complex, and what would break for a player. Output: a report in chat (CONTRACT section 12) and a **risk list** for `play-test`. This skill writes nothing to Notion; `implement-commits` records its result.

Fixes start only when the user approves them, and then go through `plan-commits` and `implement-commits`.

## Scope

- Baseline `<base>`: the entry's target branch, otherwise `master` unless the user said 2.0 (then `2.0-phoniex`). Changed lines are `git diff <base>...HEAD`; use `git diff -U0` to see exactly which lines changed.
- Start by cleaning the working folder (CONTRACT section 3).
- Only code the branch added or changed is reviewed. A problem in a line the branch did not touch is not a finding.
- `.claude/**` (skills, agents, harness files) is not reviewed.
- The branch is large. Review one area at a time, in the order the user names, otherwise in the order of Phase 1. An area is an explicit list of changed files fixed in Phase 1. A file outside the list is never reviewed; it is only opened as a caller in the change ledger.
- Each area is reviewed in two halves, back end first (passes A, B, C, D, G, H on PHP and tests), then front end (passes B, C, D, E, F on `resources/js` and CSS). Run a half per invocation when asked for one. Passes only look at changed files of their own type.
- Registry: `~/.claude/harness/<work-branch>/branch-review.md` holds a findings registry. Before a pass adds a finding it searches the registry. A repeat is not added; the pass writes "see <id>". The final report is built from the registry, so each finding appears once.
- After each pass, append its candidates table and findings to the registry file so a pause or limit loses nothing.
- Cost: do not read a file twice. Enumerate candidates with commands first, then judge only those candidates. Never shrink the thinking on a candidate to save effort; shrink the reading around it.

## Post-implement mode

When `implement-commits` calls this skill after its last commit, the review is small on purpose:

- **Scope:** only the commits the implement run made (`git log <start>..HEAD`) and the files they changed, from `git diff <start>..HEAD`. There is one area, no Phase 1 area split, and the baseline for every diff is the start commit, not `<base>`. Other branch areas are never reviewed.
- **Callers:** the change ledger runs over what those commits changed or removed, one level deep, and reports only breaking callers.
- **Ruled out:** the call carries a "ruled out" list (findings the user ruled to keep or dropped). Never raise an item on it again.
- **Reuse the implement reviews.** The call carries the build and refactor review results. Do not repeat what they checked; this pass looks at the whole run together and at callers.
- **Removal runs.** When the run only deletes, diff only files that still exist (`git diff --diff-filter=d <start>..HEAD`), skip passes with no changed files of their type (for example no front-end pass when no `resources/js` file changed), and for deleted symbols run only the change ledger (no caller left).
- **Did we build it right (first).** For each item and each planned commit, from the plan copy in the working folder: the commit that delivers it (`git log`), whether its diff does what the plan says, and whether each test named in the plan exists and asserts what the plan says. Report each gap as "Plan gap": the item or commit, what is missing or different, `file:line`. Check the approved clean-ups were done and nothing else was cleaned up.
- **Do we follow the rules (second).** Run only the passes that match the changed files (back-end half, front-end half), each with its commands-first candidates. Read each fix commit's hunk and its enclosing function. Lint warnings from the new rules in touched files are findings.
- **Report:** the findings as in Output, then the risk list (below).
- **Stop:** after the report, hand back to `implement-commits` with no question. It records the result and runs `play-test`. The user decides later what the findings become.

## Risk list for play-test

Every report ends with a numbered risk list of only what the plan's QA steps do not already cover: each Player break, Plan gap and Decision check a player could see. Each line names the QA steps block it belongs to and is written in the same fields (Steps, Expect, or a Watch for line), with the finding id. `implement-commits` adds these lines to the QA steps on the entry, and `play-test` runs the QA steps in QA mode. When nothing can be seen in the game, say so.

## Whole-branch mode

Used when the user asks for the entire branch. It is a special case for a branch this large; the normal case stays one area.

- **Every area, every half.** Review every area from Phase 1 except the harness, back-end half then front-end half, in the order of Phase 1. Nothing is skipped silently: the final report lists each area and half with "reviewed" or "not reviewed" and why.
- **Area size cap.** In Phase 1, an area over 60 changed files is split into coherent features (by folder and commit subjects), so each run stays small. A catch-all "everything else" area is always split.
- **Excluded files.** Lock files (`yarn.lock`, `composer.lock`, `package-lock.json`), built assets, generated files and `.claude/**` are not reviewed and not counted in an area.
- **Progress line.** Phase 1 writes to the registry file the area and half list, the `HEAD` hash it was made at, and a `Resume:` line naming the next area and half. After every half, mark it done and update the `Resume:` line. A new run reads the registry file first: if the `Resume:` line exists, it continues from there and appends; it never starts the file again. If `HEAD` has moved, list files changed since the recorded hash (`git diff --name-only <hash>..HEAD`) and mark the halves that own them to re-run.
- **All halves, start to finish.** When the user asks for the entire branch, run every remaining half in order in one invocation, without stopping between halves and without asking to continue. After each half, write its candidates and findings to the registry file, update the `Resume:` line, and post that half's short report in chat, then start the next half. Stop early only when the user sends a stop message (usage limit); then finish the current half's write-up and update `Resume:`. The final message is the whole-branch report. Reading the skills for a half in full is required and is never skipped for cost.
- **Exclusive file lists.** Every file appears in exactly one area, and the registry file lists every file of every area, one per line, so the area totals add up to the branch total. A file that matches no area path goes to the nearest area and is noted.
- **Registry across the branch.** Read the findings registry at the start of every run. A finding already there is not added again; it gets "see <id>" and the extra area listed on it.
- **Cross-area pass (last run).** After the last half, a light pass over the registry and the change ledgers: the same problem found in two areas becomes one finding listing both; a shared file or component changed in one area whose callers sit in another is checked as a caller (broken callers only).
- **Deploy readiness (last run).** From commands only, list: new migrations (`git diff --name-only --diff-filter=A <base>...HEAD -- database/migrations`) with the tables and columns each adds, new `.env` or config keys (`git diff -U0 <base>...HEAD -- config .env.example`), new scheduled and after-deploy commands (`app/Console/AfterDeployment`, `routes/console.php`, `app/Console/Kernel.php`), package changes (`composer.json`, `package.json`), and the gap between `.husky/pre-push` and `.github/workflows`. Tag each Verified with the command. No judgment about whether to merge: list the facts and what a person would check before deploying.
- **Hand-off in batches.** At the end, ask about investigate-and-report one area at a time (that area's finding ids), never all findings at once.

## Hard rules

- Read-only. No Edit or Write except the registry in the working folder.
- Git, read-only only. Allowed: `status`, `diff`, `log` (including `-S` and `-G`), `show`, `blame`, `grep`, `ls-files`, `rev-list`, `rev-parse`, `merge-base`, `branch` listing. Use git to trace when and why code changed. Never `pull`, `push`, `fetch`, `switch`, `checkout`, `reset`, `merge`, `rebase`, `stash`, `commit`, `add` or anything else that writes.
- Notion, read-only: search and fetch only. No page, comment or property writes. A fetch that says its output was saved to a file is not read; narrow the request instead.
- Follow the project command rules in `CLAUDE.md`: one plain command per call, relative paths, no `cd` chains, no `$(...)`, no heredocs. Stay inside `/home/adam/Documents/flare`, except the working folder.
- In ripgrep `-h` prints help, not "no filename". Use `--no-filename`.
- No commands that run application code, tests, migrations, the database or Redis. No agents, no background tasks, no waiting loops.
- No browser. Player scenarios are traced by reading code.
- Reports follow CONTRACT section 12. Each finding is at most three lines in chat; the full evidence goes to the registry.
- A finding exists only with evidence: a `file:line` the reviewer read, plus the command that proves it (`rg`, `sed -n`, `git diff`). A line number never read is not cited. A search that errors or prints a shell warning is not evidence; fix it and run it again.
- Every count in the report (commits, files, tests, occurrences) comes from a command whose output was seen. Never write "about" for a number that a command can give.
- Every statement is tagged Verified (read in the code or vendor code, with `file:line`), Inferred (a conclusion with the reasoning shown) or Unknown. Framework behavior is Verified only with the vendor file and line.
- A rule is quoted in its own words with the skill or convention file and line named. Never paraphrase a rule from memory. A "Rule broken" label needs such a quote from a repo skill, `CLAUDE.md` or a repo convention. An expectation that is only a good test or code practice is labeled "Weak test" or "Simplify", not "Rule broken".

## What is never a finding

These are excluded completely. Do not mention them, not even as a note or an Unknown:

- A server, database, Redis, queue, Reverb or network outage, a dropped connection, a slow or flaky connection, a timeout, a retry, or "what if this call fails".
- Whether a broadcast or notification is delivered, or tests of delivery. We send it the Laravel way and the front end either shows it or does not.
- Rate limits, per-IP limits, request or traffic volume, how many events fire per minute, and how long a query takes on production-size data. The framework handles these.
- Tests of rate limits. Do not mention them at all, not even as weak or framework tests; the user plans to remove them later.
- Delays, jitter and debounce that spread load or batch refreshes.
- A condition that no player action can produce, or one that needs unrealistic play (the same player with several tabs open at once, a player holding two sessions of the same screen).
- Defensive code requests: extra try/catch, fallbacks, guards for states the code cannot reach.
- Framework defaults for broadcasts, queues, caches and rate limiting. Flag only a custom layer that rebuilds a Laravel feature, citing the vendor file and line.
- Questions about the owner's intent ("was this meant to be live?"). If a screen's behavior is unclear, trace the code and report what it does.
- A style opinion with no rule behind it.

If a finding cannot be written as "if the player does X, Y goes wrong, because `file:line`", or as "this breaks the rule '<quote>' in `<file>` at `line`", or as "this can be simpler: <specific change>", or as "this sends the front end data it never reads", it is dropped.

## Phase 1: What did we do

Facts only, no judgments.

1. Run `git rev-list --count <base>..HEAD`, `git diff --shortstat <base>...HEAD` and `git diff --dirstat=files,0 <base>...HEAD`.
2. Group the commits and files into areas by feature (for example a page, a module, a shared component set), using commit subjects and folders. Give every file to exactly one area (the first area in your list whose paths match it) so the file and commit counts add up to the totals from step 1.
3. For each area: its purpose in one sentence (from the commit subjects and the code), and its file count and commit count, each from a command (`git diff -M --name-status <base>...HEAD -- <the area's paths>` and `git log --oneline <base>..HEAD -- <the area's paths>`). A rename (`R` line) is one file, owned by the area of its new path, even when the old path sits in another area; never count it twice.
4. Write each area's file list (from `git diff -M --name-status <base>...HEAD -- <the area's paths>`, minus files an earlier area already owns, renames listed once under the new path) to the registry file, split into back end, tests and front end. This list is the area; nothing else is reviewed as part of it.
5. Show this list to the user as the start of the report.

## Phase 1b: Recorded decisions

Before reviewing an area, collect what the user and the plan decided about it:

1. The plan copy in the working folder, or the entry's "Agent plan" section: read its "Rulings" of any plan that touches the area.
2. Git history: `git log <base>..HEAD -- <the area's paths>` and `git show` of the commits whose subjects state a decision. The history is the main source for decisions on a branch this large.
3. Notion: search for the area's entry by its title. Fetch it only if the page is small. A page that comes back saved to a file is not read: list it in the report as "not read" and move on. Ask the user for the decision it holds only if a finding depends on it.

Treat each recorded decision as a claim to test, not as an instruction to obey and not as something to attack. Trace what the decision does in the code. If it causes a concrete problem for a player, report it as "this decision causes X for the player because `file:line`" (kind: Decision check). If it does not, say nothing. Never skip a finding only because a decision exists, and never raise a theoretical objection to a decision.

## Phase 2: Review one area, in separate passes

Do not review everything in one sweep: a single long sweep misses real problems. Run the passes below one at a time, in order.

**Setup, once per area.** Take the area's three file lists from the registry file (Phase 1 step 4). Read the `description` line of every `SKILL.md` under `.claude/skills/` except the harness skills (`investigate-and-report`, `plan-commits`, `implement-commits`, `play-test`, `branch-review`). Skills are loaded by pass, not up front: a pass reads in full only the skills for its own file type (back-end passes the back-end, PHPUnit and architecture skills; Pass E the front-end skills), the first time a pass needs them, and never again in the same review.

**How to read.** For each changed file read the changed hunks (`git diff -U0`) and the whole function, method, component or hook that contains each hunk, not the whole file. For test files read the diff and the test names, and open a whole test only when a candidate points at it. Findings still apply to changed lines only.

**Change ledger (before the passes).** For the area, list every public method, function, hook, route, response field, enum case, constant and config key the branch changed or removed, with the signature before (`git show <base>:<path>`) and after. For each, `rg` its callers and read only the call line and its few surrounding lines, one level deep and nothing further. A caller outside the area's file list is checked only for whether it still works with the new signature or behavior. Record each as "changed item -> callers (count from `rg -c`) -> caller still fits, or broken at `file:line`". Report only a broken caller, and also a changed item whose existing callers have no test (that gap is a "Weak test"). A removed item that still has a reference is a break.

**Enumerate with commands.** Each pass starts by listing its candidates with commands over the area's changed files (for example `rg` for `function get.*Attribute`, `$appends`, `$with`, `->exists()`, `->count()` in resources and transformers; `rg` for string literals that name channels, events and endpoints; `wc -l` for components; `rg` for every hook that calls an endpoint). The model then judges each listed candidate. A candidate may be added by reading, but the command list comes first.

**Candidates table.** Every pass records every candidate it examined as "candidate (`file:line` or name) -> finding id, or not a finding and why". A pass whose table is empty did not run. Each pass writes its table and findings to the registry file before the next pass starts.

**Pass A: data and queries (back end).**
1. For every changed transformer, resource, controller response and service result, list each field. Trace each field to its source. If the source is a model attribute or accessor, find its definition with `rg` (`function get<Name>Attribute`, `$appends`, `$with`) and read it. A source that runs a query (`exists()`, `count()`, `first()`, `get()`, `pluck()`, a relation called as a method) is an N+1 when it is read for every row of a list, unless the query feeding the list eager loads that relation: show the `with()` call and that it lacks it.
2. Over-fetching: queries that load whole tables or unused columns, a count done by loading rows, a query inside a loop, a `with()` whose relation is never read, a `whereHas` repeated where a join already exists.
3. Data sent: for each response field, search the front-end components and hooks that consume it. A field no consumer reads is a finding. A whole collection returned where every consumer reads one item (for example counts for every map when each consumer reads one map) is a finding.

**Pass B: meaning.**
1. For every API key, enum case, label, pill, badge, tab name, chart title and test name in the changed code, read the source it is fed from and list every value that source can have. If the name says less than the source includes (for example a key named for exploring that is fed by any automation, delve and faction loyalty too), it is a finding written as the player's click sequence and the wrong thing they see.
2. For every date range, period or boundary built in changed code, work out the first and last date for a concrete day (including month and year ends) and check against what the label says.
3. For every value shown next to other values on one screen, check how each is produced. A value computed once at fetch time shown beside values that tick on the page is a finding.

**Pass C: simplicity (back end and front end).**
1. List every new class, interface, event, listener, job, provider, value object, config key, cache key, enum, hook and component the area added, with a one-line reason for each. For each, name the Laravel feature or existing class that could do the job and say whether this one is needed. Cite vendor files and lines for Laravel features (for example a paginator's `through()` or automatic provider discovery). Answer "is this over-built?" by this list, with counts.
2. Duplicates: search for every string literal of a channel, event name or endpoint, every enum, constant, function and exported hook name the area added, and for fragments of copied logic (for example `scrollHeight`). The same definition twice, or logic copied where a shared hook or util already exists, is a finding.
3. Nested `if`/`foreach`/`try` deeper than two levels in a changed method, added `try/catch`, duplicated blocks, constructor dependencies never used.
4. Component and hook size: run `wc -l` and count render helpers and hooks, and compare with the rule quoted from `front-end-components-and-rendering`. A component the rule says to split is a finding.

**Pass D: rules and conventions.** Compare each changed hunk, back end and front end, with the loaded skills (docblocks, naming, folder placement against the project structure, casts, `resolve()` in production code, and so on). Report a violation as the quoted rule, the skill file and `file:line`.

**Pass E: front end.** Read every front-end skill in full. For every changed line check:
- our `ui` components and `reusable-components` are used instead of hand-built look-alikes (search by what the element is for);
- every color utility resolves to a `--color-*` token in `resources/css/tailwind.css` and has its `dark:` pair; every breakpoint is one of the project's, written mobile first;
- screen reader support: every control has an accessible name, icon-only buttons have `aria-label`, decorative icons `aria-hidden`, headings in order, dialogs and side peeks have dialog semantics, focus handling, live updates announced politely, color is not the only signal;
- imports across source roots use the aliases in `vite.config.js` (`configuration`, `event-system`, `api-handler`, `game-data`, `game-utils`, `components`, `ui`, `service-container`, `service-container-provider`, `screen-manager`, `websockets`). A relative path that reaches one of those roots is a violation: quote `front-end-conventions`. A root with no alias (for example `utils` or `game/reusable-components`) is reported once as a Skill gap, never once per file;
- types in `types` files, hook definitions in `definitions`, API calls only in feature API hooks with the endpoint enum, pagination through the paginated handler, no `any`, no forced casts, no `console.*`, no hard-coded URLs.
There are no front-end tests; do not ask for any.

**Pass F: real player scenarios.** List every player action and request the area added or changed (a click, a page open, a request, an event listener). For each, trace the code and check only these cases:
- the player double-clicks or sends the same request twice;
- two players act on the same row or the same limited thing at the same time;
- many players do the same thing at once (for example ten players exploring): shared rows, locks, unique jobs, queries that load far more than the action needs;
- the screen after the action: does it update without a reload, does it show the right state for a new character, a character mid-exploration, mid-delve or mid-batch-craft;
- a live event arriving while the player reads an open screen: does a list reset or jump, does a value go stale or tick differently from its neighbors, is the same endpoint fetched twice by two hooks (search every hook that calls the same endpoint);
- sibling consistency: for every hook that fetches a refreshable resource, compare it with the other hooks on the same page: the same refresh key, the same cancellation, the same parameters. A sibling that differs is a candidate;
- another player's data: every changed route and request checks that the character is the player's own (kingdoms, gear, quests, fights, data);
- phone, tablet and desktop widths from `tailwind.css`, and keyboard use.
A "Player break" is written as the exact sequence of clicks or page actions the player takes, then what goes wrong, then the `file:line` that proves it. If it cannot be written as clicks or page actions, it is dropped. A contention or double-submit finding must name the shared row, table or key and the exact line that reads and then writes it with no lock, unique job, unique constraint or guard; without that line it is not a finding. Reading code cannot prove timing, so these are tagged Inferred, never Verified.

**Pass G: tests.** From git history, check tests came first: a commit that only adds failing tests, then the code. For each changed test: does it fail without the change, does it cover both sides of a rule, is there a negative case, does it test one behavior. A test that only asserts a constant or an empty value is a Weak test. Report tests that only test the framework, a constructor, delivery of a message, or an outage. A test-strength gap is labeled "Weak test", names the wrong implementation that would still pass it, and is a "Rule broken" only if a repo skill rule is quoted. A repeated test is a "Weak test (redundant)", not a "Cut": before calling it redundant, check `git log -S` for a fix commit that shows each method broke on its own, and keep it if one exists. For every date range, boundary or period the area added, check there is a test for each period value.
Apply the testing rules in `phpunit-mocking`, `phpunit-testing` and `phpunit-fixture-construction` to every changed test, quoting them:
- nothing is mocked or faked except third-party services, the protected random-number method (with a happy-path and a negative-path test), automation and batch jobs (exploration, delve, faction loyalty, batch crafting) and map/tile image validation; a mock or fake of anything else is a finding, with the real path that should replace it;
- `Event::fake` with `assertDispatched` is the Laravel way to assert an event was dispatched and is not a finding; asserting delivery, retries or receipt is;
- the subject comes from `resolve()`; reflection is a finding; `resolve()` of the character factory or a `tests/Setup` class is a finding;
- a class under `tests/Setup` that hand-builds a service or other subject is a finding.
Count every occurrence with a command (for example `rg -c "new TheService" <file>`) and quote the count.

**Pass H: cut code and skill gaps.**
1. Dead code, unused code, duplicates, one-use abstractions, speculative options. Prove each with an `rg` that returns nothing or only the definition. The goal is less code because we did too much, not a smaller diff.
2. Where the changed code had no rule to follow, or two skills disagree, quote both with file and line. Never decide the conflict.

**Must appear in the candidates tables.** These kinds of real problems have been found on this branch before, so each pass must show it looked for them: an accessor or attribute that runs a query per row; a key or label that says less than its source includes; a response that sends more than the consumer reads; the same endpoint fetched by two hooks; a sibling hook missing a refresh key its neighbors read; a live event that resets or shrinks a list; a fetch-time value shown beside ticking values; the same constant, enum or string defined twice; logic copied where a shared hook or util exists; a date range that is off at a month or year boundary; a class, provider or value object that a Laravel feature already covers; an oversized component; a test that only asserts a constant, or that has no test for one of the periods or boundaries it covers.

## Phase 3: Fact check

Before showing anything:

1. Re-run the evidence command of every finding. Drop any finding whose evidence does not reproduce.
2. Re-read every quoted rule line with `sed -n` and fix or drop any quote that does not match.
3. Re-run every count in the report and correct it.
4. For each Player break, re-read the click sequence and ask: can a player do exactly this in the browser? If not, drop it.
5. Check each "Checked and clean" line against the candidates table: a pass may say "no N+1" only if its table lists every transformer field with its source.
6. Mark the survivors Verified, Inferred or Unknown. An Unknown is allowed only when a player action depends on it and reading code cannot settle it; say the check that would settle it. Drop all others.

## Output

Show in chat, one area at a time:

1. **What this area did** (Phase 1 facts, with the commands' counts).
2. **Recorded decisions** checked (Phase 1b), and the result of each check.
3. **Skills applied**, and any area skills not read with the reason.
4. **Findings**, worst first, in this order of kinds: Player break, Plan gap, Decision check, Rule broken, Data sent, Simplify, Weak test, Cut, Skill gap. Each has an id, `file:line`, the plain sentence, the evidence command and its result, the tag, and the simpler or corrected approach in one or two lines. The evidence command must list every consumer or occurrence, found by meaning and not only by the name first seen (for "only consumer" and "duplicate" claims especially), and a test finding about added code is scoped with `git diff --diff-filter=A --name-only <base>...HEAD -- tests` so new files and `tests/Setup` are covered. A command that lists only one hit when the claim is "many" or "one" is too narrow.
5. **Checked and clean:** one line per pass that found nothing, with the number of candidates examined, so silence is not mistaken for skipped work.
6. **Unknown:** only those that pass the Phase 3 rule.
7. **Risk list** for `play-test`.

Build the findings from the registry: one entry per finding, with the passes that also hit it listed on that entry. End the whole review with one list of every finding id, then ask: "Ready for investigate-and-report on these? Name the ids, or say all." Nothing is fixed and nothing is written to Notion by this skill. On a yes, invoke `investigate-and-report` in this same session in its review findings mode; the findings in this conversation are the hand-off, and nothing is saved to a file for it.

## Self-check before showing

- Does every finding have a `file:line` I read and a command that proves it?
- Is every number from a command output I saw?
- Does any finding mention an outage, a delivery failure, a retry, a rate limit, traffic, query timing, or a state no player can reach? Remove it.
- Is every Player break a click sequence a player can take in the browser?
- Does every "Rule broken" quote a repo rule with file and line?
- Did every pass write a non-empty candidates table, including the "must appear" kinds?
- Did I review only lines the branch changed, in files on the area's list, and open outside files only as callers?
- Does any finding appear twice? Merge it to one registry entry.
- Did the change ledger list every changed or removed public item with its caller count?
- Did I stay inside the allowed git commands and the project command rules?
