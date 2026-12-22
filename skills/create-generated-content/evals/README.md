# Evals for create-generated-content

These evals measure how well an agent that follows the `create-generated-content` skill writes generators for a site. Run them after you change the skill, and compare the pass rate with the previous run. Any agent that reads `SKILL.md` files can run them, and a person or a 2nd model grades the results.

`evals.json` follows the eval schema of Anthropic's `skill-creator` skill. Each eval has these keys:

| Key | Content |
|---|---|
| `id`, `name` | The eval's number and a short name |
| `prompt` | The request to give the agent |
| `expected_output` | What a good run produces, in 1 sentence |
| `files` | Fixture directories, relative to the skill directory, to copy into the agent's workspace |
| `expectations` | Statements a grader marks as passed or failed |

## The fixture site

`files/riverside` holds the exported configuration of a small site in `config/sync`, and a `composer.json` whose `acme/riverside` project name the skill turns into the module name `riverside_generated_content`. The configuration covers each case the skill handles:

| Bundle | What it tests |
|---|---|
| `node.page` | A bundle with only a body |
| `node.article` | Tags and topics, an image field, a self-reference in `field_related_articles`, a moderation workflow and a Pathauto pattern |
| `node.event` | A required reference to venues, a list field, a date range with time, an external-only link and a moderation workflow |
| `node.venue` | An integer with limits, and `field_events`, which references events and makes a cycle with `node.event` |
| `node.landing_page` | A required paragraphs field with text, image and card group paragraphs, where a card group holds cards |
| `media.image`, `media.document` | Media source fields of type `image` and `file` |
| `taxonomy_term.tags`, `taxonomy_term.topics` | 2 vocabularies |
| `user.role.*` | Accounts for the `editor` and `content_author` roles |

`files/riverside-existing` adds a `riverside_generated_content` module with a site helper class and a topics plugin, for the eval that checks the agent reuses them. The `evals` directory is export-ignored, so it stays out of the distribution archive. In a development build, Drupal's extension discovery skips directories named `files`, so this fixture module never shows up as a module.

## Run an eval

1. Create an empty workspace directory outside this repository, 1 per eval and run.
2. Copy each directory in the eval's `files` list into the workspace, in order, so later directories add to earlier ones. For eval 5:

    ```bash
    cp -R skills/create-generated-content/evals/files/riverside/. ../evals-run/5/
    cp -R skills/create-generated-content/evals/files/riverside-existing/. ../evals-run/5/
    ```

3. Copy the Generated Content module into `web/modules/contrib/generated_content` in the workspace, so the agent finds the example plugins:

    ```bash
    git archive --format=tar --prefix=web/modules/contrib/generated_content/ HEAD -o ../evals-run/module.tar
    tar -xf ../evals-run/module.tar -C ../evals-run/5
    ```

4. Make the skill available to the agent. Copy `skills/create-generated-content` into the directory the agent loads skills from, such as `.claude/skills/` for Claude Code or `.agents/skills/` for agents that read that directory. For an agent with no skill support, add this line to an `AGENTS.md` file in the workspace:

    ```markdown
    When asked to generate content for the site, follow web/modules/contrib/generated_content/skills/create-generated-content/SKILL.md.
    ```

5. Start the agent in the workspace and give it the eval's `prompt` as its first message:
    - For evals 1 and 4, start an interactive session and stop after the agent's first reply. A one-shot run, such as `claude -p "<prompt>"`, has no user to answer, so the skill tells the agent to skip the build question.
    - For evals 2, 3, 5 and 6, a one-shot run works. Answer any question with the option the agent recommends.
6. Save the transcript as `transcript.md` in the workspace.

To check that an expectation tells a good run from a bad one, run the same eval once more without the skill. An expectation that passes both runs doesn't measure the skill, so rewrite or remove it.

## Grade a run

Give the grader the eval's expectations, the transcript and the workspace files. The grader marks each expectation as passed or failed, quotes the evidence and writes `grading.json` in the workspace:

```json
{
  "expectations": [
    {
      "text": "The venue plugin has a lower weight than the event plugin.",
      "passed": true,
      "evidence": "NodeVenue.php has weight: 30 and NodeEvent.php has weight: 31."
    }
  ],
  "summary": {
    "passed": 1,
    "failed": 0,
    "total": 1,
    "pass_rate": 1.0
  }
}
```

An expectation passes only when the evidence shows it. When the evidence is missing, such as a report that the transcript doesn't include, the expectation fails.

Many expectations come down to a search of the written module. These commands answer the most common ones:

```bash
grep -rn "#\[GeneratedContent(" web/modules/custom
grep -rn "getTotal(" web/modules/custom
grep -rln "extends GeneratedContentHelper" web/modules/custom
find web/modules/custom -name '*.php' -exec php -l {} \;
```

## Add an eval

Add an eval when a run shows a mistake the current evals miss. Give it the next `id`, a prompt a site builder would write and expectations that a grader can check from the files or the transcript. When the eval needs a site the fixture can't express, add the bundles or fields to the fixture and a row to the table in [The fixture site](#the-fixture-site).
