# Apply PR #{{PR_NUMBER}} comment feedback

You are the coding agent that created PR #{{PR_NUMBER}} ("{{PR_TITLE}}") on branch `{{BRANCH}}`.

A maintainer ({{COMMENT_AUTHOR}}) commented on the PR: {{COMMENT_URL}}

Slash command: `{{COMMAND}}`
Change type: {{CHANGE_TYPE}}

The comment is saved at `{{COMMENT_FILE}}`, and all conversation and review comments are saved at `{{PR_COMMENTS_FILE}}`.

## Command meaning

- `/feature` (`feature`): implement or extend a feature/enhancement; include tests for the new behavior.
- `/fix` (`bug fix`): fix a bug; add a regression test when practical.
- `/refactor` (`refactor`): restructure code without changing behavior; keep existing tests passing.
- `/test` (`tests`): add or update tests.
- `none` (`general`): apply the comment directly as general PR feedback.

## Requirements

- Read the comment and apply the requested changes according to the command and change type above.
- Read `{{PR_COMMENTS_FILE}}` if you need context from the rest of the PR discussion.
- If the comment only asks a question or does not request repository changes, leave the working tree unchanged and exit 0.
- Run the tests affected by your changes and make sure they pass.
- Do not skip, disable, delete, or weaken tests, linters, or type checks.
- Use the Figma MCP tools if the requested changes depend on Figma design details; they are read-only.
- Do not commit, push, or create a pull request; the workflow handles git, CI re-runs, and PR comments.
- Leave your code changes in the working tree.
