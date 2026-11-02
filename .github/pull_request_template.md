## What changed

<!-- One or two sentences. What does this PR do? -->

## Why

<!--
The problem this solves. Link the issue if there is one: "Closes #123".
If the change touches the data model, the state machine or money handling,
explain the decision here.
-->

## How to test

<!--
Steps a reviewer can follow to verify this. Include seed data or fixtures if
the change needs specific records.
-->

1.
2.

## Checklist

- [ ] `composer ci:check` passes locally
- [ ] Behaviour changes have tests
- [ ] No floats introduced for money (`*_minor` integers only)
- [ ] New routes resolve the workspace and check a capability server-side
- [ ] UI shows a message when the server can reject the action
- [ ] Migrations are new files, not edits to applied ones
- [ ] No secrets, tokens or personal data in the diff

## Screenshots

<!-- For UI changes, before and after. Delete this section otherwise. -->

## Notes for reviewers

<!-- Anything you deliberately did not do, trade-offs, follow-up work. -->
