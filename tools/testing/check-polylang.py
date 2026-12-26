#!/usr/bin/env python3
"""Compare query timing and native menu output on a fresh, private Polylang site."""

import argparse
import json
import os
from pathlib import Path
import runpy
import subprocess
import sys
import tempfile

SETUP = Path(__file__).with_name("setup-site.py").resolve()
ROOT = SETUP.parents[2]
RUNTIME = ROOT / ".git" / "runtime"
PLUGIN = "polylang.3.9.3.zip"
SHA256 = "7174182164b6a1cbedf19f961af733c11342b252c5d9de82b19245c92e8554f6"


def main():
    """Give each arm its own PHP process and include the cost of warming the cache."""
    setup = runpy.run_path(str(SETUP))
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--wordpress-version", choices=tuple(setup["WORDPRESS"]), default=setup["DEFAULT_WORDPRESS"])
    args = parser.parse_args()
    php = os.environ.get("SKYE_PHP_BINARY", "php")
    if not RUNTIME.parent.is_dir() or RUNTIME.parent.is_symlink() or RUNTIME.is_symlink():
        raise RuntimeError("Run from a checkout with a real, private .git directory.")
    RUNTIME.mkdir(exist_ok=True)
    with tempfile.TemporaryDirectory(prefix="polylang-", dir=RUNTIME) as folder:
        root = Path(folder)
        site = root / "wordpress"
        subprocess.run(
            [sys.executable, str(SETUP), "--root", folder, "--fixture-output", str(root / "site.json"),
             "--wordpress-version", args.wordpress_version, "--php-binary", php],
            cwd=ROOT, check=True, stdout=subprocess.DEVNULL,
        )
        archive = setup["original_archive"](RUNTIME / "downloads", PLUGIN, f"https://downloads.wordpress.org/plugin/{PLUGIN}", SHA256)
        setup["unpack_original"](archive, root, "polylang", site / "wp-content/plugins/polylang")
        (root / ".polylang-test").touch(exist_ok=False)
        script = ROOT / "tests/fixtures/polylang.php"

        def run(*params):
            """Reject silent plugin exits, PHP warnings and malformed results."""
            output = setup["run_php"](php, script, site, ROOT, *params)
            log = root / "debug.log"
            if log.exists() and log.stat().st_size:
                raise RuntimeError(f"Polylang fixture diagnostics: {log.read_text()}")
            return json.loads(output)

        if run("activate") != "3.9.3" or run("languages") != ["en", "fr"]:
            raise RuntimeError("The pinned plugin and both languages are required.")
        seed = json.dumps(run("seed"))
        for language in ("en", "fr"):
            for case in ("query", "menu", "ids"):
                modes = ["native", "early"]
                if case == "query":
                    modes.append("late")
                results = {mode: run(case, language, mode, seed) for mode in modes}
                print(args.wordpress_version, language, case, json.dumps(results), flush=True)
                if any(result["output"] != results["native"]["output"] for result in results.values()):
                    raise RuntimeError("Warming changed the ordered selection or the rendered menu.")
                if case == "query" and results["late"]["sql"] != results["native"]["sql"]:
                    raise RuntimeError("Recheck the effect of priming in pre_get_posts.")
                if case != "ids" and results["early"]["sql"] >= results["native"]["sql"]:
                    raise RuntimeError("Recheck the benefit for this exact cold-cache fixture.")
                if case == "ids" and results["early"]["sql"] <= results["native"]["sql"]:
                    raise RuntimeError("Recheck the cost of priming unused relationships.")


if __name__ == "__main__":
    main()
