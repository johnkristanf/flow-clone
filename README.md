# flow-clone

## Autonomous coding agent

Label an open issue `agent-ready` to have a coding agent implement it, run tests, and open a pull request.

### How it works

- The workflow is `.github/workflows/coding-agent.yml`. It runs only when `agent-ready` is added to an open issue, removes the label when it starts, and never runs two agents for the same issue at once.
- The agent runs OpenCode (`opencode/deepseek-v4.1-flash-free`) with the repository's `opencode.json`, which exposes Figma's remote MCP server for reading designs.
- The agent implements the change, adds/updates tests, and runs the test suite. The workflow has no GitHub token in the agent step.
- If the agent reports passing tests, the workflow commits to `agent/issue-<N>`, pushes it, and opens a pull request to `main` that closes the issue. If the agent fails or tests fail, it comments the failure on the issue and adds `agent-failed`; no PR is opened.
- A failed run does not retry automatically. Fix the issue or secrets, then remove and re-add `agent-ready` (or re-add it if needed) to retry. If an open PR already exists for the branch, the run is skipped.
- The `tests` workflow runs `composer ci:check` on every pull request. When it fails on an `agent/issue-*` PR, `.github/workflows/agent-fix-ci.yml` downloads the failed CI log, runs the same coding agent to fix the errors, verifies `composer ci:check`, pushes the fixes to the PR branch, and re-runs `tests`. Each run tries up to 5 agent fixes before reporting failure on the PR.
- `.github/workflows/agent-pr-comments.yml` listens for new conversation comments from maintainers (`OWNER`, `MEMBER`, or `COLLABORATOR`) on open `agent/issue-*` PRs. It gives the same coding agent the comment and the PR comment thread, commits any requested changes to the PR branch, and re-runs `tests`. Bot comments are ignored to prevent loops; inline review comments are included as context but do not trigger the workflow.
- PR comments can start with a slash command to tell the agent what kind of change is requested: `/feature` (aliases `/feat`, `/enhance`, `/enhancement`), `/fix` (aliases `/bug`, `/bugfix`), `/refactor`, or `/test`. Unknown slash commands are ignored; comments without a command are treated as general feedback.
- The agent never merges or force-pushes `main`.

### PR comment commands

```text
/feature Add an employees search filter with tests
/fix Prevent duplicate employee rows in the directory
/refactor Extract the employee query into an action
/test Cover the employee search on mobile
```

### Repository setup

1. Add repository secrets:
    - `OPENCODE_API_KEY` — OpenCode API key.
    - `FIGMA_MCP_TOKEN` — Figma remote MCP OAuth access token used as `Authorization: Bearer ...`.
2. Create labels `agent-ready` and `agent-failed` (the workflow also creates `agent-failed` on demand).
3. Ensure **Settings → Actions → General → Workflow permissions** has **Allow GitHub Actions to create and approve pull requests** enabled. The workflows request `contents: write`, `issues: write`, `pull-requests: write`, and `actions: write` (for re-running CI checks).

### Figma token

Figma's remote MCP server is OAuth-only and does not accept personal access tokens. Mint an OAuth access token with a Figma-supported MCP client (for example `npx figma-mcp-auth mint` or a Codex/Claude Code/VS Code Figma MCP login), then store it as `FIGMA_MCP_TOKEN`. The token is read-only for this workflow's purposes and is passed to the agent at runtime only. Tokens expire (roughly 90 days) and there is no refresh flow in CI, so re-mint and update the secret when it expires.

If `npx figma-mcp-auth mint` reports "no Figma token was found in the OS keyring" on Linux with a newer Codex CLI, the login may have succeeded but Codex stores the item with changed keyring attributes. With `libsecret-tools` installed, read it using `service='Codex MCP Credentials'` and `username='figma|<client_id>'` (`secret-tool search --all service 'Codex MCP Credentials'`) and use the document's `token_response.access_token` for `FIGMA_MCP_TOKEN`.

### Retry

Remove `agent-ready` from the issue and add it again once the problem is addressed. Do not add `agent-ready` to an issue that already has an open `agent/issue-<N>` PR; the workflow skips and comments that the PR exists.
