---
name: phpunit-mocking
description: Use this skill whenever PHPUnit tests replace collaborators, control nondeterministic behavior, fake events or jobs, or decide how a test gets its subject (resolve, container, reflection).
---

# PHPUnit Mocking

## The rule

**Never mock anything. Let the real code fall through.**

A test enters through the public application path (a route, a controller, a service, a listener) and every real collaborator runs: services, handlers, transformers, models, events and listeners.

The only mocks and fakes that are allowed are the exceptions below. Nothing else is allowed because it is shorter, faster or easier. Convenience is never a reason.

## The only allowed exceptions

When the code path under test reaches one of these, mock or fake that one thing and let everything else run.

1. **Third-party services.** An external HTTP API, a payment provider, mail delivery, or a third-party package boundary such as the Excel import/export library. Mock or fake only the call that leaves the application.
2. **Random number generation.** Random values must come from a protected method on the class that uses them. The test partial-mocks only that method. Every random behavior is tested twice: a happy path and a negative path (the roll that fails, the drop that does not happen, the check that is not passed). Do not partial-mock any other method.
3. **Queued jobs, selectively.** Any job the path dispatches may be faked with a selective `Queue::fake([ThatJob::class, ...])` (or `Bus::fake([...])`), naming each job, and asserted with `Queue::assertPushed`. This covers exploration, delve, faction loyalty automation and batch crafting, and any job that re-dispatches itself, such as `CharacterBoonJob` (user ruling, December 2026: "Queue fake is allowed"). A blanket `Queue::fake()` with no job list is not allowed, and the job that is the subject of the test is never faked.
4. **Map and tile image validation.** `MapTileValue`, `CanTravelToMap` and the existing map color or tile collaborators, because tests must not generate map images.

If a collaborator is not in this list, it runs for real.

## Events

`Event::fake([TheEvent::class])` with `assertDispatched`, `assertDispatchedTimes` and `assertNotDispatched` is the Laravel way to assert that a subject produced an event. Use a selective fake for that one event and let every other event and listener run.

Asserting that an event was dispatched is allowed. Testing whether a broadcast is delivered, retried or received is not: do not write tests about delivery.

A test that changes game state must also assert the real persisted state, not only that an event was dispatched.

## Not allowed

Do not mock or fake:

- Services, handlers, managers, coordinators, transformers or controllers, including a collaborator "because it is covered elsewhere".
- The public contract of another module: the real implementation runs.
- Eloquent models, value objects, enums, Laravel factories, or anything in `tests/Setup` or `tests/Traits`.
- Loggers or error reporting. Logs fall through. Never read files under `storage/logs`.
- A failure: do not force an exception, timeout or missing result with a mock of Laravel code or our own code. A failure path is tested only when a real player action can produce it. A third-party API we call (exception 1, for example GitHub for release notes) may have its failure faked. A test that forces a failure any other way is deleted.
- The class whose public business behavior is the subject, except the protected random method in exception 2.
- A mock whose only job is to assert that a method was called or what argument it received, when the result can be observed directly.

## Getting the test subject

- Use `resolve(TheClass::class)` to get the subject, especially a class with several dependencies. Resolve the public contract when testing a module through its contract.
- **Never use reflection.** No `ReflectionClass`, `ReflectionMethod` or `ReflectionProperty`, and no visibility bypass.
- **Never `resolve()` the character factory or any class under `tests/Setup`.** Construct those directly (`new CharacterFactory`).
- `$this->app->instance()` is allowed only to replace one of the four exceptions before the real path runs.

## Jobs

Jobs execute through `JobName::dispatch($arguments);` and the synchronous test queue runs them. Never call a job's `handle()` directly, through the container, through a closure or through reflection. Do not fake the subject job. Constructing a job without running it is allowed only to check constructor-owned metadata such as its queue or connection.

## Mock audit

For every mock or fake in a test, name which exception (1 to 4, or the selective event fake) it belongs to. A mock that fits none is removed and the real path is used. Do not delete a meaningful test merely because it used a mock: rewrite it to fall through.

There is no target mock count.

## Acceptance standard

A completed mock audit reports:

- Starting and final `Mockery::mock`, `shouldReceive` and `partialMock` counts.
- Each retained mock or fake, with its exception number.
- Each removed mock and the real path that replaced it.
- Direct job `handle()` execution remaining (must be zero).
- Confirmation that no test reads physical Laravel log files, uses reflection, or calls `resolve()` for the character factory or a `tests/Setup` class.

Do not claim a mock was validated by execution when tests were not run.
