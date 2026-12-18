# Agent skills

Project-scoped skills for Claude Code. They load automatically when you work in this repository. None of this ships in the plugin zip: `bin/build-wordpress-plugin.sh` copies only the plugin files.

| Skills | Source | Pinned commit | License |
|---|---|---|---|
| `wordpress-router`, `wp-project-triage`, `wp-plugin-development`, `wp-block-development`, `wp-interactivity-api`, `wp-rest-api`, `wp-performance`, `wp-phpstan`, `wp-plugin-directory-guidelines`, `wp-wpcli-and-ops`, `wp-playground`, `wp-env`, `blueprint`, `wpds` | [WordPress/agent-skills](https://github.com/WordPress/agent-skills) | `e6d9f2b` | GPL-2.0-or-later |
| `stop-slop` | [hardikpandya/stop-slop](https://github.com/hardikpandya/stop-slop) | `8da1f03` | MIT |
| `better-accessibility`, `better-layout`, `better-writing`, `better-typography`, `better-colors`, `better-ui`, `better-motion`, `better-interface`, `interface-review`, `viewport-audit` | [jakubkrehel/skills](https://github.com/jakubkrehel/skills) ([interfaces.dev](https://interfaces.dev/skills)) | `f8457b0` | MIT |

## Left out on purpose

- WordPress: `wp-block-themes` and `wp-patterns` (themes, not plugins), and the four Abilities API skills (`wp-abilities-api`, `wp-ability-development`, `wp-abilities-audit`, `wp-abilities-verify`), which only matter if the plugin starts registering abilities.
- interfaces.dev: `afk`, `upskill`, `variant`, `break`, `state-machine`, `build-design` and `explain-interface`. They are general workflow or design-exploration tools, not something this plugin's maintenance needs. `better-motion` and `better-colors` stay because `better-interface` and `interface-review` hand work to every `better-*` skill.

## Updating

WordPress skills, from a clone of `WordPress/agent-skills`:

```sh
node shared/scripts/skillpack-build.mjs --clean --targets=claude
node shared/scripts/skillpack-install.mjs --dest=/path/to/jot-library --targets=claude \
  --skills=wordpress-router,wp-project-triage,wp-plugin-development,wp-block-development,wp-interactivity-api,wp-rest-api,wp-performance,wp-phpstan,wp-plugin-directory-guidelines,wp-wpcli-and-ops,wp-playground,wp-env,blueprint,wpds
```

The other two: copy the skill folders from a fresh clone over the ones here (drop the Codex-only `agents/` folders), then update the commits above.
