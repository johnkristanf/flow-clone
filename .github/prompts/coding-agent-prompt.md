# Resolve GitHub issue #{{ISSUE_NUMBER}}

You are an autonomous coding agent resolving GitHub issue #{{ISSUE_NUMBER}} in this repository.

## Issue

**Title:** {{ISSUE_TITLE}}

{{ISSUE_BODY}}

## Requirements

- Read the issue carefully and implement a complete fix or feature in this repository.
- Add or update tests for your changes, then run the repository's test suite.
- Do not skip, disable, or fake tests.
- Use the Figma MCP tools when the issue references a Figma design; they are read-only.
- Do not commit, push, or create a pull request; the workflow handles git and PR creation.
- Leave your code changes in the working tree.
- Only if all tests pass, write a concise PR summary (what changed, test commands, and test results) to the path below.
- If you cannot complete the issue or tests fail, do not write the summary file and exit with a non-zero status.

**PR summary file:** `{{AGENT_SUMMARY_FILE}}`
