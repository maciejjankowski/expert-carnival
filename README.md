# recursive-capitalism.com

A register of systems applied to themselves until the output is the input. Each entry is written as its operator would describe it.

Jekyll, no theme. Every string lives in `_data/*.yml`; HTML is structure only. One shared footer in `_includes/footer.html`.

Publish: copy `configs/deploy.conf.example` to `configs/deploy.conf.local`, then `./scripts/deploy.sh`. The script builds, checks the build against `configs/blocklist.local` (terms that must not appear, one per line, untracked) and rsyncs without `--delete`.

New entry: a data file in `_data/`, a page folder with an `index.html` that renders it, and a row in `_data/site.yml`.
