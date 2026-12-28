# Fix failing CI checks for PR #{{PR_NUMBER}}

You are the coding agent that created PR #{{PR_NUMBER}} ("{{PR_TITLE}}") on branch `{{BRANCH}}`.

The repository CI checks are failing. The latest failure log is at `{{FAILURE_LOG_FILE}}` (from {{CI_RUN_URL}}). This is attempt {{ATTEMPT}} of {{MAX_ATTEMPTS}}.

## Requirements

- Read the failure log, identify every reported error, and fix the root causes in the repository.
- The full check that must pass is `composer ci:check`.
- Do not skip, disable, delete, or weaken tests, linters, or type checks to make the check pass.
- Keep the changes focused on the CI failures.
- Use the Figma MCP tools only if the failing change depends on Figma design details; they are read-only.
- Do not commit, push, or create a pull request; the workflow handles git, verification, and re-running CI.
- Leave your code changes in the working tree.
