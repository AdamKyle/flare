---
name: design-mockups
description: Builds interactive mockups for UI items on a Notion page, grounded in the real screens, data and components. Checks the layout library (an artifact plus its Notion outline page) against the code first and creates or updates it, then runs one session per item. Each mockup has 3 options at 1920, 1376, 768 and 375 wide, light and dark, with fake data, published as its own artifact and linked on its Notion item. Never changes code.
argument-hint: <Notion page URL, or the page and the item ids to mock up>
---

# Design Mockups

Follow `.claude/CONTRACT.md`. This skill adds the steps below.

## Goal

For each UI item the user names, show three real options for how it could look and work, built only from the game's own colors, fonts, sizes and components, with data shaped like the real data. Output: one artifact per item, linked on the item's Notion page, and a short report in chat.

## Hard rules

- Read-only on the repository. No edits to repository files, no git writes. Working files go in the working folder (CONTRACT section 3).
- No commands that run application code, tests, migrations, the database or Redis, except read-only tinker as CLAUDE.md allows.
- No agents. Item work runs in sessions (Step 4).
- Mockups use only what the layout library holds. Anything the design needs that the library does not have is marked on the mockup "needs a new token/component", never quietly invented.
- Load the `artifact-design` skill before writing any artifact page, and follow the Artifact tool's rules for scripts, versions and phone width.
- Fake data uses the real field names and realistic lengths and values (Step 3). Never present fake data as real.
- No preview servers and no files in the repository for viewing a mockup (no `.claude/launch.json`, no dev server). Mockups are viewed only as published artifacts.
- No browser is needed. Build, publish and link the mockups; the user reviews them. Never stop or wait because a browser is not available.

## Fixed mockup rules

Every mockup, every option:

- **Sizes:** 1920, 1376, 768 (tablet) and 375 (phone), picked with a size switcher that renders the design in a frame of that exact width.
- **Modes:** light and dark, picked with a switch. Dark uses the theme's `dark` class variant (`resources/css/tailwind.css:6`).
- **Options:** 3, picked with an option switcher, each with a one-line name and a one-line "what changes".
- **Interactive:** the controls the item is about work (open, close, switch, select, hand in), on fake data.
- **Start point:** the mockup starts where the player would be, for example a plain game shell where clicking the bell opens the Activities side peek. Where an option removes something (for example Activities is gone), the start point shows what replaces it.
- **Accessibility:** real buttons and links, names on icon-only buttons, visible focus, and color never the only signal (`front-end-accessibility-and-screen-readers`).
- **The user's instructions win:** read the whole source page, not only the item. Every instruction there that touches anything on the mockup's screen is applied (for example, requirement icons and colors from another item show on every mockup that has a requirement list). The notes panel lists each instruction applied, quoted, with its item id. Never leave one out as "another item".
- **Every size looks right:** at each size nothing is cut off, squeezed or scrolls sideways. Where a real layout rule causes the problem (for example the side peek at `lg:w-1/4`, or the floating card column at `clamp(26rem,38vw,40rem)`), the mockup fixes it, states the new numbers in the notes panel, and the report lists it as a bug for the user to approve.
- **Show the moment:** when the item is about something that happens (a quest becoming complete, a hand-in, an item selling), the mockup has a button that makes it happen, then shows every place the player would see it, including inside nested screens.

## Step 0: Start

1. Clean the working folder (CONTRACT section 3). This skill's folders: `~/.claude/harness/layout-library/` for the library, and `~/.claude/harness/<entry-slug>/mockups/` for the items. The cleanup never deletes `layout-library/`.
2. Target branch: `master` unless the user said 2.0. If it is not checked out, read files with `git show <branch>:<path>` and say so.
3. Load skills from the reading list (CONTRACT section 5a, "Mockups" row). Write the Skills applied list.
4. Fetch the Notion page and list the items to mock up: id, the user's words quoted, and the page URL.
5. Dependencies and picks: for each item, list the items whose screen it builds on (for example the training mockup builds on the skill layout) and any option the user already picked, read from the "Picked:" lines on the Notion page. An item that depends on an unpicked item waits for the next round.
6. Rounds: round 1 is every item with nothing to wait for. After the user picks, the next round builds the items that depended on those picks, starting from the picked option.

## Step 1: Layout library check

Done once per run, by the main session, before any mockup.

1. Fetch the library's Notion page (CONTRACT section 1) and read its artifact with the Artifact tool. If neither exists, go to Step 2.
2. The Notion page records the commit the library was built from and every source file it copies. Run `git diff --stat <commit> HEAD -- <source files>`, `git status --short -- <source files>`, and `git ls-files resources/js/ui resources/js/game/reusable-components` compared with the library's list, to find new components.
3. Nothing changed and nothing new: say so with the command output and go to Step 3.
4. Anything changed or new: update the affected library entries (Step 2), republish the artifact to the same URL, update the Notion page, and record the new commit.

## Step 2: Build or update the library

The library is one artifact page plus its Notion outline page.

**Artifact:**

- Theme: the `@theme` block and the `dark` variant from `resources/css/tailwind.css`, copied as they are, and the Lato font from its first line. Tailwind runs in the page through the `@tailwindcss/browser` build, pinned to the `tailwindcss` version in `package.json`, or the nearest published 4.x version if that exact one is not published (say which).
- Entries: each component the game uses on screen, copied from its source (markup and classes as they render): the game shell (top bar, game card, chat, floating cards), the stacked screen with its slide (`resources/js/screen-manager/variants/animation-variants.ts`), the side peek shell, and the shared UI under `resources/js/ui` (buttons, alerts, action boxes, tabs, badges, cards, inputs, loaders, progress). Each entry shows its variants and states, in light and dark, with a copy button for its markup.
- The page itself works at 1920, 1376, 768 and 375.

**Notion outline page:** the artifact link; "Built from commit `<hash>` on `<branch>`"; a table of every entry with its source file; the color tokens, font and sizes; the fixed mockup rules above. Confirm by fetching the page.

## Step 3: Look at what we have (per item)

1. Read the real screen today: the components, hooks and side peeks on its path, as `file:line`. Name what the player sees now and in which states.
2. Read the real data shape: the API definitions in `resources/js/**/api/definitions` and, when field lengths or values matter, the transformer or data that fills them. Fake data uses those field names, and lengths and values within the real range (for example, how long guide quest text really is). Say where each range came from.
3. List the states that apply: empty, one, many, full, long text, error, disabled, and the player's situation (exploring, in a fight, dead).
4. Write these into the mockup's notes panel so the user can see what the design is grounded in.

## Step 4: Run the items in parallel

The main session starts one session per item in the current round (the user asked for this, so `initiation` is `user_asked`), each sharing this checkout (`use_worktree: false`), because they only read the repository. If the app refuses to start sessions, stop and tell the user; do not run the items another way. Each brief has: the item id and the user's words quoted, every instruction from the source page that touches the item's screen (quoted), the picked options it builds on (artifact link and option name), the Notion page URL, the library artifact URL, the working folder path, the target branch, and the line "Follow `.claude/skills/design-mockups/SKILL.md` Steps 3, 5 and 6 for this one item. The library check is done; do not change the library."

**Reworking a picked option:** when the user picks an option but asks for changes, the rework keeps that option's layout and applies only the changes asked for. It republishes to the same artifact URL and keeps the other two options visible but marked "not picked".

A session that needs a component the library lacks marks it on the mockup "needs a new token/component" and says so in its report. It does not add it to the library.

## Step 5: Design and publish (per item)

1. Build the mockup file in `~/.claude/harness/<entry-slug>/mockups/<item-id>.html`, starting from the library's entries.
2. For each option, write a short layout contract in the mockup's notes panel: numbered statements per size (what sits where, order, stacking, widths, scrolling), so `investigate-and-report` can use the chosen option as a user-supplied mockup.
3. Publish it as its own artifact with an `icon` and a one-sentence description.
4. Width check from the markup, before publishing: for each option at 1920, 1376, 768 and 375, work out the widths from the classes (viewport, card, columns, side peek, floating card) and confirm nothing is narrower than its content needs or wider than the frame. Write the numbers into the notes panel. Say in the report that the mockup was not viewed rendered.
5. On the item's Notion page, insert a line under the item's heading: `Mockup: <artifact link> (3 options)`. Touch nothing else on the page. Confirm by fetching the page.

## Step 6: Report

Per item (CONTRACT section 12): the artifact link, the three options in one line each, the width check numbers, the instructions applied from the source page, any layout-rule bug found, anything marked "needs a new token/component", and what was not checked. The main session reports the library check result and each item as its session finishes. End with at most one question: which option for each item.

When the user picks, the main session writes a line under the item's Mockup line: `Picked: option <n>, "<name>" (<date>)`, plus any rework the user asked for, in the user's words. Bugs found (layout rules, or items the user says are bugs, not mockups) go to Bugs only after the user approves them (CONTRACT section 1).
