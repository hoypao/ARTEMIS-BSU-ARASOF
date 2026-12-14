# Updating ARTEMIS on Hostinger

Push or merge a reviewed change to `main` in `hoypao/ARTEMIS-BSU-ARASOF`. A local save or a push to another branch leaves the hosted code unchanged. The deployment runs on GitHub and Hostinger, so the developer's laptop can be offline. The [audition scoring worker](HOSTINGER_AUDITIONS.md) runs separately.

## Check a deployment

1. Open [Build ARTEMIS for Hostinger](https://github.com/hoypao/ARTEMIS-BSU-ARASOF/actions/workflows/hostinger.yml) and select the run for the commit. The build checks PHP syntax, runs the unit suite, compiles assets and tests the package against isolated files.
2. After the publish job succeeds, the rolling [hostinger-channel release](https://github.com/hoypao/ARTEMIS-BSU-ARASOF/releases/tag/hostinger-channel) holds the latest code. Read the commit from `release.json`. The tag itself stays on the first build. GitHub success confirms publication only.
3. Hostinger checks once per minute. After the installation, open the [deployed build identifier](https://artemis-portal.online/build/artemis-release.json) with site access. Match both the build number and commit to the GitHub release. Refresh the page without cache if an earlier build is still shown. The identifier confirms delivery of that asset. Check the changed pages separately.
4. In the private domain folder alongside `public_html`, the file `.artemis-deploy/current.json` records the last successful installation. In hPanel under **Advanced → Cron Jobs**, find **artemis-deploy.php** and check **View Output** for errors. An unchanged release is silent.

## What changes

The installer accepts application PHP, routes, configuration code, Blade views, the public entry point, bundled site assets and build files. It checks the GitHub Actions run, branch, workflow, manifest digest and archive digest before replacing changed files. An installation lock prevents concurrent updates. A failed replacement triggers an attempt to restore files from that run.

The installer leaves server credentials, directory protection, uploads, storage, vendor packages and databases alone. It runs no migrations, seeds or Artisan commands. Removing a file in Git leaves the old server copy in place. Review obsolete files separately. Keep personal data, credentials and uploaded content out of source control and build assets. Anyone who can change the production branch can change code running on the server.

## Maintenance

- A Composer file change stops the installation until dependencies are reviewed and updated separately. Review schema changes separately before deploying code that needs them.
- The private CLI script `artemis-deploy.php` lives next to `artemis/` and `public_html/`. Update it manually from `scripts/hostinger/artemis-deploy.php` when the installer changes. It needs PHP 8.3 or higher, cURL, ZIP and HTTPS access to GitHub and its release downloads. It uses no deployment password or public HTTP endpoint.
- To pause updates, disable the GitHub workflow and check for any already published build that is still pending on Hostinger. A server-side pause requires stopping the deployment cron. Leave unrelated jobs alone.
- To roll back a change, revert the affected commit, review the diff and push the revert to `main`. Check the new run and installed commit. If an incomplete rollback is reported, inspect the private recovery file and backups before retrying.
