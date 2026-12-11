# Security Policy

## This project is intentionally vulnerable

VulnStore is an intentionally vulnerable web application for local education
and CTF-style practice. It contains SQL injection, XSS, CSRF, IDOR, LFI, SSRF,
XXE, RCE and default credentials. **Never deploy it on the public internet or
an untrusted network.**

Recommended isolation:

- Run the lab in a dedicated VM or an isolated Docker bridge network.
- Publish only the proxy port, and only to a lab/tailnet interface.
- Keep the app containers as `www-data`, read-only, with `cap_drop: ALL`.
- Never reuse the demo credentials or checker API key anywhere real.
- Reset the lab (`docker compose -f docker-compose.bridge.yml down -v`) between
  test runs.

## Reporting an accidental secret or isolation issue

If you find a real secret accidentally committed, or an isolation issue in the
deployment (as opposed to an intended app vulnerability), contact the
maintainer privately first. Do not open a public issue containing secrets or
live host details.

## Scope

Intended vulnerabilities are documented in `README.md` and `SOLUTIONS.md`; they
are not security bugs in this repository. Do not report them as such.
