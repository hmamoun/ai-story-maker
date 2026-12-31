# Development workflow

1. Branch from an up-to-date `main`: `feature/<name>` or `fix/<name>`.
2. Make the change and update `docs/`.
3. Test before opening the PR: activate the plugin with `WP_DEBUG` on, open the main admin page, run the relevant [UX tests](../ux-tests/).
4. Open a PR. Record the review approval as a PR comment.
5. The repository owner merges.
6. After merge, deploy `main` to a test site and run a regression pass.

Commit messages: `Feature:`, `Fix:`, `Refactor:`, `Test:`, `Docs:` or `Chore:` followed by a summary.
