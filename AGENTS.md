## Agent skills

### Issue tracker

GitHub Issues on tr3mulant/inventory via `gh`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default five labels: needs-triage, needs-info, ready-for-agent, ready-for-human, wontfix. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: root `GLOSSARY.md` + `docs/adr/`. See `docs/agents/domain.md`.

### Branching

Branches are `feat/`, `fix/`, `docs/`, `research/` or `chore/`, with the issue number when there is one; worktrees live in `.agents/worktrees/`, created with plain `git worktree add`, never a tool's built-in worktree isolation (including for subagents). See `docs/agents/branching.md`.

### Checks before you push

Run `composer lint`, `composer analyse` and `composer test`. CI runs the same tools from `vendor/bin`. `composer lint:fix` applies the Pint fixes.
