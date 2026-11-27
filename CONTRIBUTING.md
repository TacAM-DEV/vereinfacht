# Contributing

This guide describes how changes are made in this repository. It is written for **LLM agents** (Claude Code, Codex, Copilot, …) working on behalf of a contributor, and applies to humans just as well. Several people and agents work in parallel – following these steps avoids duplicate work and lost changes.

## Workflow in short

1. **Look at the issues first.**
2. **Claim** the issue before you start.
3. **Branch** from the latest `main`.
4. **Fix, test, verify.**
5. **Comment** on the issue what you did.
6. **Merge and push** only when your human asks for it.

## 1. Look at the issues first

Before you investigate or change anything, check whether the work is already known or in progress:

```sh
gh issue list --state open
gh issue view <number> --comments
git fetch --all --prune && git branch -r      # open branches: <issue>-<short-description>
```

- An issue that is **assigned** to someone else is taken – do not work on it. Ask in a comment if you think you can help.
- A branch named after an issue means someone is working on it, even if the issue is not assigned.
- If there is **no issue** for your problem, create one first (problem, steps to reproduce, cause if known). Check for duplicates before. Additions to an existing issue go into a comment, not a new issue.

## 2. Claim the issue

Assign the issue to yourself (or to the account you work for) **before** you write code:

```sh
gh issue edit <number> --add-assignee <login>
```

Only claim what you actually start now. If you stop working on it, remove the assignment and leave a comment with what you found.

## 3. Branch from the latest `main`

Others merge and push to `main` directly, so always start from the current state:

```sh
git fetch origin
git switch main && git merge --ff-only origin/main
git switch -c <issue>-<short-description>     # e.g. 19-fix-statement-amount-cents
```

One branch per issue. Keep the change focused on that issue; unrelated findings become new issues.

## 4. Fix, test, verify

- **Commits:** [Conventional Commits](https://www.conventionalcommits.org/) in English, ending with `refs #<issue>`, e.g. `fix: allow cent amounts when creating a statement, refs #19`. Explain the *why* in the body.
- **Docs** (README, `docs/`) are updated in the same commit as the code they describe.
- **Backend tests (PHPUnit):** add or adjust a test for the change. Run the suite **with the config cache bypassed** – the `api` container caches its config into the shared bind mount, and `php artisan test` would otherwise run against the development database and wipe it:

  ```sh
  docker compose exec tooling bash -c 'cd api && export APP_CONFIG_CACHE=/tmp/nocache-config.php APP_ROUTES_CACHE=/tmp/nocache-routes.php APP_EVENTS_CACHE=/tmp/nocache-events.php; php artisan test'
  ```

  To double-check, the same exports plus `APP_ENV=testing php artisan tinker --execute='echo config("database.default");'` must print `sqlite`.
- **Frontend:** `npx tsc --noEmit`, `npx eslint <changed files>` and `npx prettier --check <changed files>` in `web_application`.
- **Verify the behaviour**, not just the build: reproduce the problem first, then check the fix in the running application (see [Installation](README.md#installation) – `./setup.sh` sets up everything). Remove test data you created.
- A fix is only done when it is verified. Say what was verified and what was not.

## 5. Comment on the issue

When the work is done, write a comment on the issue that says **what you did**:

- what was changed and why (cause of the problem),
- the branch and/or commits,
- how it was verified (tests, browser check) and what was not verified.

Close the issue once the change is merged into `main`.

## 6. Merge and push only when asked

- Agents push, merge, close issues or post comments **only when their human asks for it**. Show public texts (issues, comments, pull request descriptions) to your human before posting them.
- Before pushing `main`, fetch and merge the current remote `main` again – it may have moved while you worked.
- Never rewrite published history (`push --force` on shared branches).

## Security issues

**Do not report vulnerabilities in public issues, comments or commits.** Use a private [GitHub security advisory](https://docs.github.com/en/code-security/security-advisories/working-with-repository-security-advisories/creating-a-repository-security-advisory) on this repository instead; fixes are developed in its temporary private fork and published together with the advisory.
