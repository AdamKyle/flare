---
name: play-test
description: Use to see a built feature working in the real game, in the browser, as a player: sets up test characters with the project's own development commands, logs in on the local site, plays only the quick parts, checks light and dark and phone width, and reports pass, fail or not checked. Never edits code.
argument-hint: <what to check: a Notion entry URL, a feature name, or a list of checks>
---

# Play Test

## Goal

Look at a finished feature the way a player does and report what was seen. It never replaces the PHPUnit tests and never edits code. It reports only what it saw: pass, fail, or not checked, each with one line of evidence.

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
| `max-out:character <name>` | max skills, factions, class ranks, currencies | read |
| `reincarnate:character <name>`, `complete:guide-quest-for-character <name>`, `assign:top-end-gear <name>`, `give:player-unique-item <name>`, `give-player:ancenstor-item <name>`, `give-player:delve-location-quest-items <name>`, `max:out-characters-passive-skills <name>` | one character's state | signature only: read the file first |

Never run: `update-users:development` (rewrites every non-admin user's email and password), `test:exploration` (starts exploration for many characters), `manage:events-for-development`, `manage:kingdom-resources`, `market-history:seed-for-type`, and `create:test-characters` without a class (creates one per class and takes a long time). A scenario that needs one of them is a question for the user first.

Act only on characters this skill created. Names and logins live in `storage/app/play-test/accounts.md` (git-ignored, inside the project). Never use the user's own login or any account the skill did not create, and never repeat a password in chat. There is no delete command, so created characters stay; the report lists them.

## What is never played

Anything slow or timed: exploration, faction loyalty, delve, crafting and automation timers, cooldown waits. Set the state with a command instead.

Play the start and the finish, skip the middle:

- **Start:** play the first real step (Start exploration, Train, Assist a faction, Start crafting) and check the screen shows it running. The first exploration round comes about one minute after Start; one wait for it is allowed.
- **Middle:** use a development command that leaves the character one step short of the goal (for example a few faction points or one skill level short). Prefer these over `max-out:character`, which jumps past the goal and so skips the moment being tested. When no such command exists yet, say so in the report and mark the finish "not checked: needs a set-up command".
- **Finish:** play the last real step (one fight, one hand-in) and check the screen updates without a reload: the toast, the hand-in button, the rewards.

Commands write straight to the database, so the game does not notice the change until the player does something. After a command, take one cheap real action that sends a request (move one tile) so the guide quest and progress checks run, then check the screen. `level:character` sends no level-up event, so the guide quest panel does not refresh live after it; that is expected, not a finding. No waiting loops, no polling, no repeated reloads to catch a change. Never level by repeated fights: use `level:character <id> <levels>`. The character id appears in the page's API calls (for example `/api/character/guide-quest/<id>`); read it with `read_network_requests`. A fight has a timer of about ten seconds, so a short fight check waits for the button to become active instead of using fixed waits.

## Two players

A feature that needs a second player uses two accounts in two separate browsers: the built-in browser and Claude in Chrome (separate cookies). Load the Chrome skill first. More than two players online at once is not possible this way, so a check that needs many players is reported as partly checked with the exact limit. Idle players cannot be produced, because idle comes from a session's last activity and no command writes that. Mark idle checks "not checked: covered by the PHPUnit tests".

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
6. **Report.** In plain words, short: one line per check (pass, fail, or not checked, with what was seen or why it could not be), then the characters and accounts created, then anything odd outside the checks. Write to Notion only when the caller names the entry, as one short paragraph.

## Hard rules

- No edits to repository files, except the accounts file under `storage/app/play-test/`. A defect found is reported, never fixed here.
- No git writes, no agents, no background tasks.
- Local site only, test accounts only. Never sign out an existing session that is not yours, and never change another account's credentials.
- No purchases or real-money flows; this is a local game, but a payment page is never completed.
- If a command or tool call is denied, stop and tell the user.
- Never claim a check passed that was not seen. A check behind something the skill cannot reach is "not checked", with the reason.
