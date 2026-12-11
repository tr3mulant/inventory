# Branching

## Branch names

Name every branch `<type>/<slug>`, or `<type>/<issue>-<slug>` when the work has a GitHub issue.

| Type       | For                                              |
| ---------- | ------------------------------------------------ |
| `feat`     | New behavior                                     |
| `fix`      | A bug                                            |
| `docs`     | Docs only: README, glossary, ADRs, `docs/agents` |
| `research` | Research write-ups                               |
| `chore`    | Tooling, CI, dependencies, config                |

The slug is 2–5 lowercase, hyphenated words summarizing the work or the issue title. Choosing the words is judgment; the issue number is the stable key.

| Work                              | Branch                      |
| --------------------------------- | --------------------------- |
| Issue #14, "Add per-repo config"  | `feat/14-per-repo-config`   |
| A bug with no issue               | `fix/retry-on-timeout`      |

## Worktrees

Create every worktree with plain `git worktree add` under `.agents/worktrees/`, named after its branch with `/` replaced by `-`, starting from the latest default branch:

```bash
git fetch origin && git worktree add .agents/worktrees/feat-14-per-repo-config -b feat/14-per-repo-config origin/HEAD
```

(If `origin/HEAD` is missing, run `git remote set-head origin --auto` once.) Use this path in place of any agent tool's built-in worktree location. When delegating to a subagent, don't use the tool's worktree isolation (it creates the worktree elsewhere before the subagent starts); spawn it normally and make this command its first step. `.agents/` is gitignored by the root `/.*` rule. Remove the worktree when done.
