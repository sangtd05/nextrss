# Security Policy

## Supported versions

Security fixes are made for the latest release and the current default branch. Please update before reporting an issue.

## Reporting a vulnerability

Do not open a public issue with details. Report vulnerabilities privately through GitHub: open the **Security** tab of this repository and choose **Report a vulnerability**, or use [GitHub private vulnerability reporting](https://github.com/sangtd05/nextrss/security/advisories/new).

Include the app version, Nextcloud version, affected endpoint or feature, steps to reproduce, and impact if known. This is a personal fork maintained in spare time, so replies can take up to a week and there is no bounty. Please allow time for a fix before disclosing the issue publicly.

## Scope

This repository contains NextRSS, a fork of Nextcloud News. Vulnerabilities in the News app itself may also affect upstream; report them to the [upstream project](https://github.com/nextcloud/news/security) as well. Issues in Nextcloud server, the News mobile or desktop clients, feed servers, or third-party dependencies belong to their respective projects.

## Dependency updates

Dependency alerts are handled through package updates and npm overrides in `package.json`. If an advisory has no patched release available, it is tracked until an upstream fix is published.
