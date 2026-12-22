# Security Policy

## Project Status

**Spordha Diagnostics Ltd. PKI Portal** is a fictional **academic simulation** developed for CSE487 (Cyber Security, Ethics and Law). It is **not** a production medical laboratory, does **not** process real patient data, and must **not** be deployed for clinical care.

## Data & Credential Safeguards

- **No Tracked Databases:** `database/spordha.db` was audited row-by-row and confirmed to contain only synthetic academic sample data (`.spordha.test` accounts, placeholder phone numbers/IDs, no private keys). It has been removed from the repository and excluded via `.gitignore`.
- **No Hardcoded or Fallback Credentials:** All 1-click demo logins, pre-filled passwords, and universal fallback passwords have been removed from the codebase.
- **Public Login Disabled by Default:** Interactive sign-in (`login.php`) and registration (`register.php`) are disabled unless explicitly enabled via local environment variables (`SPORDHA_ENABLE_LOGIN=true` and `SPORDHA_ADMIN_PASSWORD`).
- **Authenticated Admin APIs:** Certificate revocation (`api/revoke_cert.php`) and incident logging (`api/incident_action.php`) enforce `POST`, `pki_admin` authentication, and CSRF/same-origin checks.

## Git History Remediation Note

If a remote Git repository previously tracked `database/spordha.db`, remove it from history on a clean mirror clone before making the repository public:

```bash
git filter-repo --path database/spordha.db --invert-paths
```

## Reporting a Vulnerability

If you discover a security issue or accidentally committed data in this repository, please open a private security advisory through the repository host's Security tab and avoid posting credentials or personal information in public issues.
