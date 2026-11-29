# BoardMap Security

This is the IT 107 Information Assurance and Security 1 Final Laboratory Project (Caraga State University). It is a secure registration, authentication and monitoring system for BoardMap accounts, built with PHP, MySQL, HTML, CSS and JavaScript. On top of it runs a simple boarding house listing and approval system: renters browse approved boarding houses, owners submit and manage their own listings, and administrators approve or reject them.

- Application: [`Web/`](Web/README.md). The web root is `Web/public`.
- Documentation:
  - [Design Decisions](docs/DESIGN_DECISIONS.md)
  - [Threat Model](docs/THREAT_MODEL.md)
  - [Error Message Mapping](docs/ERROR_MESSAGE_MAPPING.md)
  - [Privacy Note](docs/PRIVACY_NOTE.md)
  - [Test Report](docs/TEST_REPORT.md)
  - [Development Journal](docs/DEVELOPMENT_JOURNAL.md)
  - [System Proposal (Appendix A) — draft for signature](docs/SYSTEM_PROPOSAL.md)
- SQL dump (all tables, test data only): [`Web/database/boardmap_security_dump.sql`](Web/database/boardmap_security_dump.sql)
- Older documents written for the Flutter/FastAPI copy are in `docs/legacy/`.

Never commit `Web/config.php` or `Web/config.test.php`. They hold the database, SMTP and encryption secrets, and both are listed in `Web/.gitignore`.
