# Database installation

Import schema.sql and seed.sql as a database administrator. Run `php scripts/seed-database.php` with the normal application credentials afterward. The generator verifies fixture counts as part of one data transaction and prints separately generated credentials for the seven demo roles. `php scripts/seed-database.php --counts` reads actual counts and displays the original fixture target. Source and run instructions are in [Windows setup](../docs/INSTALLATION-WINDOWS.md) and [Ubuntu setup](../docs/INSTALLATION-UBUNTU.md).

Schema creation is repeatable. The fixture generator requires an empty users table. Schema edits to an existing environment require a reviewed migration or a confirmed reset. Consult [the ERD](ERD.md) and [data dictionary](DATA-DICTIONARY.md).
