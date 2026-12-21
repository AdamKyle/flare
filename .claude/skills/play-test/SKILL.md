---
name: play-test
description: Plays the real game in the browser as a player, two ways. QA mode checks specific points (a branch review's risk list, or what a branch built or fixed). Full play-through plays the whole game as a new player until a wall, when the user asks. Sets up test characters with the project's development commands, checks light, dark and phone width, writes a dated Notion page first, and files bugs in Bugs only after the user approves them. Never edits code.
argument-hint: <QA: an entry URL and risk list, or a list of checks; or "full play-through">
---

# Play Test

Follow `.claude/CONTRACT.md` (sections 1, 9, 10 and 12 apply; play-test makes no commits). This skill adds the steps below.

## Goal

Look at the game the way a player does and report only what was seen: pass, fail, or not checked, each with one line of evidence. It never replaces the PHPUnit tests and never edits code.

## Two ways it starts

- **QA mode:** after `branch-review` (called by `implement-commits` with the entry, the items and the risk list), or when the user names checks. Check each risk-list line and each item a player can see, and nothing else. Use "Steps" below.
- **Full play-through:** when the user asks, for example after several branches merged. Use "A new player's start" and "Full play-through" below.

## Pages and bugs

- Every run writes its own dated Notion page first: "Play test <date>" (add " - <entry name>" in QA mode) under the private "Play tests" page. In QA mode the page has one line per check (pass, fail, not checked, with evidence), then the bugs.
- Bugs stay on that page until the user has read it. Then, for each bug the user approves, create a Bugs entry (CONTRACT section 1: Status Open, a Category, Game Version `2.0.0` for 2.0) that links back to the play-test page. Never file a bug the user did not approve.

## Where it may run

Before anything else, read `.env` with `grep -n '^APP_ENV\|^APP_URL\|^DB_HOST' .env`. Continue only when `APP_ENV` is `local`, `APP_URL` is a local address (`127.0.0.1`, `localhost`, `*.localhost` or `*.test`) and `DB_HOST` is local. Otherwise stop and say what `.env` shows. The development commands do not check the environment themselves.

The site must already be running. Open `APP_URL` in the built-in browser. If it does not load, tell the user to start it and stop. Never start servers any other way. When the last commits touched `resources/js`, run `yarn build` once first so the pages are current.

## Database rule

The only things that write data are the allow-listed commands below and the game itself being played. Never run migrations, MySQL, raw queries or `php artisan db*`. Any command not listed is not run.

Tinker is read-only: `php artisan tinker --execute="<expression>"` with only reads (`where`, `first`, `find`, `get`, `value`, `pluck`, `count`, `toArray`), on this skill's own characters and reference tables. Never `create`, `update`, `save`, `delete`, `insert`, `increment`, `truncate`, `DB::statement` or anything else that writes. Use it to confirm a character's state before and after a check (faction points, skill level, logs), never to change it.

## Allowed commands

One command per call, plain, with every argument spelled out. Add `--no-interaction` to every command. Before the first use of a command in a session, read its file under `app/Console/DevelopmentCommands` and confirm it touches only the character named in the call.

New `DevelopmentCommands` commands that set a character's state are allowed once they exist: each acts only on one named `@test.com` character and refuses anything else (back-end-conventions, Commands), and each was proven by the `dev-command-reviewer` when it was built. Read the file before the first use, as above.

| Command | Does | Notes |
|---|---|---|
| `create:test-characters <password> <ClassName>` | one maxed-out character for that class (reincarnated, 4999 levels, top-end gear) with a random `@test.com` email | read. Always pass a class name. The class name is also the character name (`Test<Class>`), so a second run for the same class may collide. |
| `create:character <email> <characterName> <password>` | a fresh level-1 character on the default map | read. race and class are prompts. NEVER pass `--no-interaction` to this command: the prompts then come back empty and it fails after creating the user row, leaving a user with no character. Run it through `mcp__terminal__run_in_terminal` with the answers piped and `SHELL_INTERACTIVE=1` (without it a piped command is treated as non-interactive), for example `printf '0\n0\n' | SHELL_INTERACTIVE=1 php artisan create:character <email> <name> <password>`. `0` picks the first listed race and class. The prompts print their options, so read the tab (`read_terminal`) to see what was chosen. Tested: it works. Use a new email each run (a duplicate email fails). |
| `level:character <id> <levels>` | levels a character | read |
| `set:character-faction <name> <map> <level> <pointsShort>` | sets one faction's level and points | read. Faction loyalty time only. |
| `set:character-skill <name> <skill> <level> <xpShort>` | sets one skill's level and XP | read. Exploration time (combat skills) or batch-crafting-for-levels time (crafting skills) only. |
| `max-out:character <name>` | max skills, factions, class ranks, currencies | read |
| `reincarnate:character <name>`, `complete:guide-quest-for-character <name>`, `assign:top-end-gear <name>`, `give:player-unique-item <name>`, `give-player:ancenstor-item <name>`, `give-player:delve-location-quest-items <name>`, `max:out-characters-passive-skills <name>` | one character's state | signature only: read the file first |

Never run: `anonymise:development-database` (rewrites every user not on the keep-list; the user runs it), `test:exploration` (starts exploration for many characters), `manage:events-for-development`, `manage:kingdom-resources`, `market-history:seed-for-type`, and `create:test-characters` without a class (creates one per class and takes a long time). A scenario that needs one of them is a question for the user first.

Act only on characters this skill created. Names and logins live in `~/.claude/play-test/<date>/accounts.md`, outside the repository (CLAUDE.md exception). Never use the user's own login or any account the skill did not create, and never repeat a password in chat. There is no delete command, so created characters stay; the report lists them.

## Think like a player

Before setting up any goal, ask how a real player would reach it, and list every way the game allows. Read the requirement's code to find them. For example, "every stat at 50" can be reached by levelling up, by equipping gear with stat bonuses, or by both. A goal is a blocker only when every way is slow or unreachable.

- Pick the quickest real way first: equip an item, buy from a shop, use a quick quest, fight one monster. Use a command only for the slow part (many levels, many hours).
- When a command leaves the character short, close the gap the way a player would (equip a piece of gear, take one fight) before calling the goal blocked.
- Read the character's state with tinker to see how far off the goal it is, then pick the way that closes that gap.
- "Not checked" is the last answer, not the first. It needs the ways that were tried and why each one could not be done here. "Needs gear" or "needs a command" with no attempt is not a reason.

## A new player's start

When the check is the game itself, or the caller asks for a new player's run, play it the way a new player does:

- **Sign up** through the real sign-up page with a new `@test.com` email and a generated password, recorded in the accounts file. One sign-up per run, no retries: if it fails, that is the first finding.
- **Watch the intro** to the end. Do not skip it.
- **Take the first guide quest** the game offers, as offered. Always press "Show me" for every step and follow where it points, then do the step.
- **Follow the guide quests** to the end of what exists, one after another.
- Along the way, **explore** gear (equip, compare, unequip), crafting, enchanting, batch crafting and the inventory. Batch crafting is played for real, not set by a command.
- **Commands only** for exploration, faction loyalty, delve, and level or skill time (see "What is never played"). Everything else is played.

## Full play-through

When the caller asks for a full play-through, play the game as a normal player for as long as the character can progress. Start with "A new player's start", then keep going after the guide quests.

- **Goals after the guide quests,** chosen the way a player would: better gear (compare, equip, enchant, build a set), crafting and alchemy (train the skills, craft, batch craft, make potions), currencies (gold, gold dust, shards, copper coins), settling and building a kingdom, travelling between maps and unlocking other planes, and any quest the character can reach. Read the text on every screen.
- **Read the code** only to understand how something is meant to work or why something keeps failing. Never to find a way around a rule.
- **When stuck:** when the character keeps failing at the same thing or cannot move forward, find the cause from the screen, the battle messages and the code, list every way a player could get past it, and try them. Something missing or broken that does not stop progress is noted and play moves to another goal.
- **The wall:** stop only when every remaining way to progress the character needs something that is not built. Write the chain of reasons: what was wanted, what blocked it, each way tried and why it failed.
- **Never cheat.** Commands stand in for time only: exploration (levels, combat skill levels, and the gold and drops exploring gives: `level:character`, `set:character-skill` on combat skills), delve, faction loyalty (`set:character-faction`) and batch crafting done to level a crafting skill (`set:character-skill` on that skill). Batch crafting to make several items, making a set, or crafting one item is played on the screens. Never in a play-through: `max-out:character`, `assign:top-end-gear`, `create:test-characters`, `complete:guide-quest-for-character`, `reincarnate:character`, `max:out-characters-passive-skills`, or any command that gives items, gear or currency; tinker writes or any direct data change; calling the API outside the screens; changing requests, URLs or the page (JS tool) to skip a rule; working around rate limits, cooldowns, timers or checks. Being unable to pass something without these is a finding, not a reason to use them.
- **Show me:** for every guide quest step, press "Show me" at 1920x1080, 1376x768, 820x1180 and 375x667 and check it points at the right thing at each size, then do the step.
- **Screens:** check each new screen at the same four sizes. Anything broken gets a screenshot, the size and the page.

### Notes and files

- Working files (accounts, screenshots, the log zip) live only in `~/.claude/play-test/<date>/`. Nothing is written in the repository.
- Notes go on one Notion page, "Play test <date>", under a private "Play tests" parent page (create the parent the first time). Sections: Bugs (one per bug: where, steps, expected against actual, evidence, severity), Missing, Broken UI (screenshot, size, page), Text and wording, Show me (pass or fail per step per size), Where it hit the wall, Characters created (names only, no passwords), Attachments.
- Bugs stay on that page until the user approves them (see "Pages and bugs").
- Update the page as you go, at least after each guide quest and each goal, so nothing is lost if the run stops. When resumed, read the page first and carry on from it.
- At the end: zip only the log lines written during the run (from `storage/logs`), save the zip in the working folder, attach it to the page with the screenshots, then delete `~/.claude/play-test/<date>/` once the page is published. Report a short summary and the link.

## What is never played

Anything slow or timed: exploration, faction loyalty, delve, levelling and skill training time, cooldown waits. Set the state with a command instead. Crafting, enchanting and batch crafting are played.

Play the start and the finish, skip the middle:

- **Start:** play the first real step (Start exploration, Train, Assist a faction, Start crafting) and check the screen shows it running. The first exploration round comes about one minute after Start; one wait for it is allowed.
- **Middle:** use a development command that leaves the character one step short of the goal (for example a few faction points or one skill level short). Prefer these over `max-out:character`, which jumps past the goal and so skips the moment being tested. When no such command exists yet, say so in the report and mark the finish "not checked: needs a set-up command".
- **Finish:** play the last real step (one fight, one hand-in) and check the screen updates without a reload: the toast, the hand-in button, the rewards.

Commands write straight to the database, so the game does not notice the change until the player does something. After a command, take one cheap real action that sends a request (move one tile) so the guide quest and progress checks run, then check the screen. `level:character` sends no level-up event, so the guide quest panel does not refresh live after it; that is expected, not a finding. No waiting loops, no polling, no repeated reloads to catch a change. Never level by repeated fights: use `level:character <id> <levels>`. The character id appears in the page's API calls (for example `/api/character/guide-quest/<id>`); read it with `read_network_requests`. A fight has a timer of about ten seconds, so a short fight check waits for the button to become active instead of using fixed waits.

## One player

Play-test plays one player, in the built-in browser, the way a normal person does: clicks, forms and pages only. No scripts, no direct API calls, no second player.

Safety, always:

- Only the local site from `.env` (the "Where it may run" check). Never send a request to any other host.
- Only test accounts this skill created, with `@test.com` emails and generated passwords kept in the accounts file outside the repository. Never an admin account, never the user's own login, never a password in chat or a report.
- Never work around CSRF, rate limits or any middleware. A route that refuses is a finding or a limit to report, not something to get around. Each game area allows a player 100 requests a minute (chat 25); a normal player never reaches that, so a refusal at a normal pace is a finding.
- Each login posts a line to global chat and writes site statistics. That is expected.

## Mail

Mail must go to Mailpit (`MAIL_DRIVER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`). Check with `grep -n '^MAIL_DRIVER\|^MAIL_HOST\|^MAIL_PORT' .env` before any flow that sends mail. When it does, play-test may follow mail flows (ban, unban request, approval email, password reset) by reading the messages through Mailpit's API (`http://127.0.0.1:8025/api/v1/messages`). When mail does not point at Mailpit, never start a flow that sends mail; mark it "not checked: mail is not going to Mailpit".

An admin check needs an admin account. The commands cannot make one. Without an account the user supplies, it is not checked.

## Screen sizes

Always start at 1920 and work down. Sizes are the page's CSS width by height (`resize_window` with `width` and `height`); they are approximate device sizes and the project's own breakpoints (360, 375, 640, 768, 1024, 1280, 1536, 1920, from `resources/css/tailwind.css`) decide the layout. Never use the pane's default size or anything below 360.

- **Quick set** (default): 1920x1080, 1376x768, 1280x720, 1180x820 (iPad landscape), 820x1180 (iPad portrait), 744x1133 (iPad mini portrait), 412x915 (Pixel), 375x667 (iPhone SE), 360x640 (small Android).
- **Full set** (a visual redesign, or when asked): 1920x1080, 1536x864, 1376x768, 1280x720; tablets landscape 1366x1024, 1194x834, 1180x820, 1280x800; tablets portrait 1024x1366, 834x1194, 820x1180, 800x1280, 744x1133; phones 430x932, 412x915, 393x852, 390x844, 384x832, 375x812, 375x667, 360x800, 360x640.
- **Watch for:** 744 wide (below the 768 breakpoint, so the phone layout stretched wide), 384 to 430 (no breakpoint between 375 and 640), and 1376x768 (short, so tall panels and side peeks can clip).

Large sizes are scaled down to fit the pane. Reset with the `desktop` preset when finished.

## Steps

1. **Checks list.** From the entry or the request, write numbered, observable statements ("the link reads Players on this map: 2", "search for a name shows only that player"). Anything that cannot be seen is not a check. Before playing, read the feature's code (the component and the API it calls) so the expected behavior and the data it depends on are known. When a control the caller mentioned is missing, find the condition that shows it before calling it a defect (for example a button that only renders when a flag is set on the data).
2. **Preflight.** The environment rules above, plus: the site loads logged out.
3. **Setup.** Run the commands the checks need. Record account names and generated test passwords in the accounts file. Passwords are generated here, never the user's.
4. **Play.** Log in on the local site with the test account and run each check. Read pages with `get_page_text` and `read_page`. Take screenshots only where layout or colour is the point. The layout shifts while images and panels load, so take a fresh screenshot or read the page before every click, and prefer `find` and refs over screen positions. Say what you are about to do in one short line before every long batch of actions, so the user is never left waiting without word. After an action that should change the screen (a level up, a hand-in, an inventory change), check that the screen updates without a reload. Reloading only confirms the server did it; a screen that stays stale is a finding.
5. **Look and feel.** For every UI check: dark and light (use the site's theme toggle; if it cannot be found, toggling the `dark` class on the root element with the JS tool is a view-only fallback and is said in the report) at the sizes in "Screen sizes" below. Note anything unreadable, off-colour next to sibling cards, or clipped.
6. **Page.** Write the play-test page (see "Pages and bugs"): one line per check (pass, fail, or not checked, with what was seen or why it could not be), the bugs, the characters created (names only), and anything odd outside the checks.
7. **Bugs.** One per bug, never merged: the quest and step it happened on (when there is one), steps to reproduce, expected against actual, the evidence (page text, a screenshot, the network response) and a severity (high: blocks progress or loses data; medium: wrong result with a way round; low: cosmetic).
8. **Report** (CONTRACT section 12): the page link, the counts of pass, fail and not checked, and the bugs by one-line title. Ask which bugs to file in Bugs. Only on the user's yes for a bug, create its entry.

## Hard rules

- No edits or new files in the repository. Working files go only in `~/.claude/play-test/<date>/`. A defect found is reported, never fixed here.
- No git writes, no agents, no background tasks.
- Local site only, test accounts only. Never sign out an existing session that is not yours, and never change another account's credentials.
- No purchases or real-money flows; this is a local game, but a payment page is never completed.
- If a command or tool call is denied, stop and tell the user.
- Never claim a check passed that was not seen. A check behind something the skill cannot reach is "not checked", with the reason.
