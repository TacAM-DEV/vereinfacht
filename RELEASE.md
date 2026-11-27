# Creating a new Release

The **Prepare Release** workflow first runs the CI (API tests, type check, frontend build). Only if CI passes, it creates a `release/<version>` branch and a pull request into `main`. Merging that pull request publishes the release.

CI does not run on regular pushes. To run it manually, e.g. before a big merge: `gh workflow run ci.yml --ref <branch>`

You can trigger the release workflow in two ways:

### 1. GitHub Web UI

1. Go to your repository on GitHub
2. Click the **Actions** tab
3. Select **"Prepare Release"** from the workflow list on the left
4. Click the **"Run workflow"** button (top right)
5. Select the branch (e.g., `main`)
6. Click **"Run workflow"**

### 2. GitHub CLI (`gh`)

From your terminal:

```bash
gh workflow run "Prepare Release" --ref main
```

You can check the status with:

```bash
gh run list --workflow=release.yml
```
