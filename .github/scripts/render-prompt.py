#!/usr/bin/env python3
"""Render a markdown prompt template using {{ENV_VAR}} placeholders."""

import os
import pathlib
import re
import sys


def main() -> int:
    if len(sys.argv) != 3:
        print("usage: render-prompt.py TEMPLATE OUTPUT", file=sys.stderr)
        return 2

    template = pathlib.Path(sys.argv[1]).read_text()
    rendered = re.sub(
        r"\{\{(\w+)\}\}",
        lambda match: os.environ.get(match.group(1), match.group(0)),
        template,
    )
    pathlib.Path(sys.argv[2]).write_text(rendered)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
