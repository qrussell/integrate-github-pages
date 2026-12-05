# Security policy

Integrate GitHub Pages fetches other websites, stores copies of them on your WordPress
site and can run their scripts, so security reports are taken seriously.

## Supported versions

Only the latest release gets security fixes. Sites update through the plugin's built-in
updater (**Dashboard → Updates**), so please make sure you're on the newest version before
reporting.

## Reporting a vulnerability

Please **don't** open a public issue for a security problem.

Report it privately through GitHub instead: open the repository's **Security** tab and
choose **Report a vulnerability**
([direct link](https://github.com/qrussell/integrate-github-pages/security/advisories/new)).

Include, where you can:

- the plugin version, WordPress version and PHP version
- the engine and settings of the saved page involved
- what an attacker could do, and what they need first (for example, control of the
  embedded site, or an editor account)
- steps or a request that shows the problem

You should get a reply within a week. Once a fix is released, the advisory is published
with credit to you, unless you'd rather stay anonymous.

## What is expected behaviour

**Trust this site's scripts** deliberately runs the embedded site's JavaScript on your
WordPress site's address, and only administrators with the `unfiltered_html` capability can
turn it on. A trusted site's scripts doing what scripts can do is not a vulnerability;
a way to run them without that setting, or for a user without that capability to turn it
on, is.
