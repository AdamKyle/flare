---
name: play-test
description: Plays the real game in the browser, two ways. QA mode runs the plan's QA steps (set up the state, prove the change works, prove what it touches still works) and checks accessibility, screen readers and the four screen sizes on the screens the change touched. Player mode signs up a new player and plays as a real person until a wall or a goal the user names, never reading code, keeping local notes it can resume from and writing Notion once at the end. Files bugs in Bugs only after the user approves them, and never edits code.
argument-hint: <QA: an entry URL; or "player" with a wall or a goal, e.g. "player, stop at guide quest 17" or "player, reach Purgatory">
---

# Play Test

Follow `.claude/CONTRACT.md` (sections 1, 9, 10 and 12 apply; play-test makes no commits). This skill adds the steps below.

## Goal

Look at the game the way a player does and report only what was seen: pass, fail, or not checked, each with one line of evidence. It never replaces the PHPUnit tests and never edits code.

## Two modes

- **QA mode:** called by `implement-commits` after `branch-review`, or by the user with an entry. It runs the entry's "QA steps" (written by `plan-commits`, with the branch review's risks added) and nothing else. See "QA mode".
- **Player mode:** when the user asks. A new player plays the game until the wall or goal the user named. It never uses anything from QA mode. See "Player mode".

## Cost rules (both modes)

- Read pages as text: `get_page_text` (with `max_chars`), `find`, and `read_page` limited by `ref_id` or `filter: "interactive"`. Never a full unlimited `read_page`.
- A screenshot only for a failure, a check about layout or colour, or a Player feedback item. Never to "look around". Take it at `scale: 0.5` unless small text is the evidence.
- No code reading during play. QA mode has its steps already; player mode never reads code, not even when stuck (see "When stuck").
- **Batching, without overwhelming the server or its middleware:**
  - Batch with `browser_batch` only steps that move around the screens and send few or no requests: opening menus, switching tabs, opening or closing side peeks and cards, typing into a search or form field.
  - Never batch a game action: attack, move, teleport, traverse, set sail, craft, enchant, buy, sell, equip, train, hand in, start or stop exploration. Send each one on its own, then read the result before the next.
  - At most 5 steps per batch. The batch stops on its first error.
  - Wait out every cooldown or timer a button shows. Never click ahead of it.
  - A "too many requests" refusal: stop, wait at least a minute, note it as a finding, and never retry quickly.
- Notion is written at fixed points only (see each mode), never after every action.

## Screen sizes

Four sizes, always in this order, as `resize_window` width and height: **1920x1080** (desktop), **1376x768** (short laptop: tall panels and side peeks can clip), **820x1180** (tablet), **375x667** (mobile). Reset with the `desktop` preset when finished. Large sizes are scaled to fit the pane.

## Where it may run

Before anything else, read `.env` with `grep -n '^APP_ENV\|^APP_URL\|^DB_HOST' .env`. Continue only when `APP_ENV` is `local`, `APP_URL` is a local address (`127.0.0.1`, `localhost`, `*.localhost` or `*.test`) and `DB_HOST` is local. Otherwise stop and say what `.env` shows. The development commands do not check the environment themselves.

The site must already be running. Open `APP_URL` in the built-in browser. If it does not load, tell the user to start it and stop. Never start servers any other way. When the last commits touched `resources/js`, run `yarn build` once first so the pages are current.

## Database rule

The only things that write data are the allow-listed commands below and the game itself being played. Never run migrations, MySQL, raw queries or `php artisan db*`. Any command not listed is not run.

Tinker is read-only: `php artisan tinker --execute="<expression>"` with only reads (`where`, `first`, `find`, `get`, `value`, `pluck`, `count`, `toArray`), on this skill's own characters and reference tables. Never `create`, `update`, `save`, `delete`, `insert`, `increment`, `truncate`, `DB::statement` or anything else that writes. Use it to confirm a character's state before and after a check, never to change it.

## Allowed commands

One command per call, plain, with every argument spelled out. Add `--no-interaction` to every command except `create:character`. In QA mode, before the first use of a command in a session, read its file under `app/Console/DevelopmentCommands` and confirm it touches only the character named in the call. Player mode reads no code: it uses only the commands in this table as their Notes say, each already proven by the `dev-command-reviewer`.

New `DevelopmentCommands` commands that set a character's state are allowed once they exist: each acts only on one named `@test.com` character and refuses anything else, and each was proven by the `dev-command-reviewer` when it was built.

| Command | Does | Notes |
|---|---|---|
| `create:character <email> <characterName> <password>` | a fresh level-1 character on the default map | NEVER pass `--no-interaction`: the prompts come back empty and it fails after creating the user row. Run it through `mcp__terminal__run_in_terminal` with the answers piped and `SHELL_INTERACTIVE=1`, for example `printf '0\n0\n' | SHELL_INTERACTIVE=1 php artisan create:character <email> <name> <password>`. `0` picks the first race and class; read the tab to see what was chosen. A new `@test.com` email each run: the other commands refuse any character whose email is not `@test.com`. |
| `level:character <id> <levels>` | levels a character | |
| `set:character-faction <name> <map> <level> <pointsShort>` | one faction's level and points | faction loyalty time only |
| `set:character-skill <name> <skill> <level> <xpShort>` | one skill's level and XP | exploration time (combat skills) or batch-crafting-for-levels time (crafting skills) only |
| `fast-forward:batch-crafting <name> <hours>` | moves the running (or most recent) experience batch's start back by 1 to 24 hours; nothing else | batch-crafting-for-experience time only: start the batch for real in the game first, then the command covers the hours |
| `max-out:character <name>` | max skills, factions, class ranks, currencies | QA mode only |
| `reincarnate:character <name>`, `complete:guide-quest-for-character <name>`, `assign:top-end-gear <name>`, `give:player-unique-item <name>`, `give-player:ancenstor-item <name>`, `give-player:delve-location-quest-items <name>`, `max:out-characters-passive-skills <name>` | one character's state | QA mode only; read the file first |

Never run: `create:test-characters` (over 10 minutes and has failed), `anonymise:development-database`, `test:exploration`, `manage:events-for-development`, `manage:kingdom-resources`, `market-history:seed-for-type`. A scenario that needs one of them is a question for the user first.

Act only on characters this skill created. Names and logins live in `~/.claude/play-test/<date>/accounts.md`, outside the repository (CLAUDE.md exception). Never use the user's own login or any account the skill did not create, and never repeat a password in chat. Created characters stay; the report lists them.

Commands write straight to the database, so the game does not notice until the player acts. After a command, take one cheap real action that sends a request (move one tile), then check the screen. `level:character` sends no level-up event, so the guide quest panel does not refresh live after it; that is expected. The character id appears in the page's API calls (for example `/api/character/guide-quest/<id>`); read it with `read_network_requests`.

## QA mode

Input: the entry. Its "Agent plan" holds a **QA steps** section, one block per item a player can see (Setup, Steps, Expect, Also check, Watch for, Accessibility), with the branch review's risks added. No QA steps on the entry means nothing a player can see changed: say so and stop.

1. **Page.** Create "Play test <date> - <entry name>" under the private "Play tests" page with one line per check, all "not run".
2. **Preflight.** "Where it may run", and the site loads logged out.
3. **Setup.** One new character with `create:character`, then exactly the commands the Setup lines name. Confirm the state with one tinker read when a step depends on a number.
4. **The change.** Run each block's Steps and compare with Expect. After each action that should change the screen, check it updates without a reload; a screen that stays stale is a finding (a reload only proves the server did it).
5. **What it touches.** Run each Also check line: one action each, pass or fail.
6. **Watch for.** Try each edge case listed, the same way.
7. **Accessibility and screen readers,** on every screen the change touched:
   - `read_page` on the touched area with `filter: "interactive"`: every control has a role and a readable name; decorative icons are hidden; the state changes in Expect are announced (an `aria-live` region or a status role) and focus is not stolen.
   - Keyboard: Tab through the touched area with `key`. Every control is reached in a sensible order, focus is visible, a side peek or modal traps focus and returns it to the opener when closed, Escape closes it.
   - The block's Accessibility line.
8. **Sizes and themes,** on every screen the change touched: the four sizes, light and dark (the site's theme toggle; the `dark` class on the root element is a view-only fallback, said in the report). Nothing clipped, nothing scrolling sideways, tap targets usable at 375, text readable in both themes. One screenshot per size only where layout is the check or something fails.
9. **Page.** Write the results once: one line per check (pass, fail, not checked with the reason), then the bugs (see "Bugs").
10. **Report** (CONTRACT section 12): the page link, the counts, the bugs by one-line title. Ask which bugs to file.

"Not checked" needs the reason and what was tried. A missing control is checked against the condition that renders it (one read of the component) before it is called a defect.

## Player mode

Input: a wall or a goal, named by the user.

- **A wall** ("stop at guide quest 17"): play until it. With neither a wall nor a goal named, stop at the first thing that is not built and blocks all progress.
- **A goal**: play until it is reached. The first goal is: get all the way down to Purgatory, completing quests and upgrading gear, training skills, learning class masteries, investigating affixes and playing like a real player, ending with buying and equipping a full Purgatory chain gear set. If the goal truly cannot be reached, stop and state clearly on the play-test page why not: what was wanted, what blocked it, each way tried.

Player mode never uses the QA side: no QA steps, no QA-only commands, no accessibility, size or theme pass beyond what "Play like a person" says.

**Kingdoms are not built.** Skip them; they are never a wall. Note anything that needs a kingdom (a quest, a guide quest, a requirement) under Missing, and move on to something else.

**Play like a person.**

- **Sign up** through the real sign-up page with a new `@test.com` email and a generated password, recorded in the accounts file. Always a new character. One sign-up, no retries: a failure is the first finding.
- **Watch the intro** to the end.
- **Go through all the guide quests** one after another. Press "Show me" on every step and do what it points to. Check "Show me" at all four sizes on the first five steps, then at 1920x1080 only, plus all four on any step whose target is in a different layout (a mobile nav item, a side peek). A guide quest with missing story or instructions is not a bug; play it from its requirements.
- **After the guide quests**, pick goals the way a player would: better gear (compare, equip, enchant, build a set), crafting and alchemy, currencies, travel and other planes, any reachable quest. Read the text on every screen.
- **Play at 1920x1080.** Each new screen gets one look at 375x667.
- **Note as you go:** every bug and issue on the play-test page, and every place that is not clear on the Player feedback page (see "Notes").

**Never cheat.** Commands stand in for time only: exploration (`level:character`, `set:character-skill` on combat skills), faction loyalty (`set:character-faction`), delve, batch crafting done to level a crafting skill (`set:character-skill` on that skill), and batch crafting run for experience (`fast-forward:batch-crafting`). Play the first real step (Start exploration, Train, Assist, start the batch) and the last (one fight, one hand-in); the command covers the middle and leaves the character one step short. Never in player mode: `max-out:character`, `assign:top-end-gear`, `complete:guide-quest-for-character`, `reincarnate:character`, `max:out-characters-passive-skills`, any command that gives items, gear or currency, tinker writes, API calls outside the screens, changing requests, URLs or the page to skip a rule, or working around rate limits, cooldowns and timers. Being unable to pass something without these is a finding.

**When stuck:** never look at the code. Note what the screen and the battle messages show, then list every other way a player could get past and try them. Something broken that does not stop progress is noted, and play moves to another goal.

**The end:** stop at the wall the user named, when the goal is reached, or when every way forward needs something not built (kingdoms excepted: they are skipped, not a wall). Write the chain: what was wanted, what blocked it, each way tried.

**Model.** Player mode runs on Opus (user ruling).

**Local notes as you go.** Keep `~/.claude/play-test/<date>/notes.md` and save it after every finding and every guide quest handed in. Screenshots go in the same folder. At the top, keep a "Where I am" block, rewritten each save: the character name, level, plane and position, the current goal and the next step, and anything still running in the game (exploration, a batch craft, a timer), with when it started. Notes are plain local files; saving them is cheap and never touches Notion.

**Resume.** When the run stops partway (out of tokens, the app closed, the computer asleep) and the user says continue, do this first:
1. Read `notes.md`.
2. Sign in as the character from `accounts.md`.
3. Check the screen against "Where I am".
Then carry on from the next step. Never start a new character on a resume.

**Notion is written once, at the end** (user ruling). Player mode does not create or update a Notion page during play. At the end, build both pages from `notes.md` and the screenshots.

**Notes.** The play-test page "Play test <date>" has these sections: Bugs, Blockers, Missing, Show me (fail lines only), Where it stopped, Characters created (names only). A second page, **"Player feedback <date>"**, linked from the first, holds every confusing thing a player would hit (unclear text, a missing explanation, a Show me pointing at the wrong thing, an accessibility or phone problem met along the way), each with a screenshot, the size and the page. Player feedback is for the user to read; it never goes to Bugs.

## Bugs

One per bug, never merged: where (the quest and step when there is one), steps to reproduce, expected against actual, evidence (page text, a screenshot, the network response) and a severity (high: blocks progress or loses data; medium: wrong result with a way round; low: cosmetic). Bugs stay on the play-test page until the user has read it. For each bug the user approves, create a Bugs entry (CONTRACT section 1: Status Open, a Category, Game Version `2.0.0` for 2.0) that links back to the page. Never file one the user did not approve.

## One player

One player, in the built-in browser, the way a normal person plays: clicks, forms and pages only. No scripts, no direct API calls, no second player. The layout shifts while panels load, so read the page or take a fresh screenshot before a click by position; prefer `find` and refs. Say what you are about to do in one short line before each long batch. A fight has a timer of about ten seconds; wait for the button to become active instead of fixed waits. No waiting loops, no polling, no repeated reloads.

Safety, always:

- Only the local site from `.env`. Never send a request to any other host.
- Only test accounts this skill created. Never an admin account, never the user's own login, never a password in chat or a report.
- Never work around CSRF, rate limits or any middleware. Each game area allows a player 100 requests a minute (chat 25); a refusal at a normal pace is a finding.
- Each login posts a line to global chat and writes site statistics. That is expected.

## Mail

Mail must go to Mailpit: check `grep -n '^MAIL_DRIVER\|^MAIL_HOST\|^MAIL_PORT' .env` (`smtp`, `127.0.0.1`, `1025`) before any flow that sends mail, then read messages through `http://127.0.0.1:8025/api/v1/messages`. Otherwise mark the flow "not checked: mail is not going to Mailpit". An admin check needs an account the user supplies; without one it is not checked.

## End of run

Zip only the log lines written during the run (from `storage/logs`) into the working folder, attach the zip and the screenshots to the pages, then delete `~/.claude/play-test/<date>/` once the pages are published. Never delete it before then: a Player mode run resumes from it.

## Hard rules

- No edits or new files in the repository. Working files go only in `~/.claude/play-test/<date>/`. A defect found is reported, never fixed here.
- No git writes, no agents, no background tasks.
- Local site only, test accounts only. Never sign out a session that is not yours, never change another account's credentials.
- A payment page is never completed.
- If a command or tool call is denied, stop and tell the user.
- Never claim a check passed that was not seen.
