# Releasing

Follow this guide to release a new version of this project. It's for maintainers with write access to the repository. To change the code, follow [`CONTRIBUTING.md`](CONTRIBUTING.md).

## What a release publishes

A release publishes a version tag and its release notes. It attaches no assets, and no workflow runs on the tag. Composer installs the library straight from the tagged commit.

A version tag is 3 numbers with an optional suffix, such as `1.2.3` or `1.2.3-rc.1`, with no `v`. Create it on a commit that's on `main`.

The `Draft release notes` workflow keeps a draft release on the **Releases** page. It runs on every push to `main` and adds a note for each merged pull request.

## Release a version

A release starts on the repository's **Releases** page. Publishing the draft creates its tag.

To release a version:

1. On the **Releases** page, click **Edit** on the draft release.
2. Confirm that the tag holds the new version and that the target is `main`.
3. Optional: Edit the release notes.
4. Click **Publish release**. GitHub creates the tag and the release shows as **Latest**.
5. Confirm that the release shows as immutable.

## Repository settings that protect a release

The Scaffold GitHub setup applies the settings that make a tag trustworthy:

- A `tags` ruleset lets only the maintain and admin roles create a tag.
- Release immutability stops a published release and its tag from changing afterward.

To apply them, run the following command from the project root with a GitHub token in `SCAFFOLD_GITHUB_TOKEN`. Run it with `--dry-run` first to preview the changes:

```bash
curl -fsSL https://getscaffold.dev/install.sh | bash -s -- github --no-github-ruleset
```

Keep `--no-github-ruleset`: the `main` ruleset requires the Codecov checks, and that section of the command keeps GitHub Actions checks only.

## Change the release process

When the release process changes, update this guide in the same pull request as the change. Keep where a release starts, what it publishes and the checks that confirm it worked current.
