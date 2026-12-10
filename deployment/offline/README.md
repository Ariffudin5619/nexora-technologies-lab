# Offline delivery

On a connected staging machine, prepare a source archive from a reviewed Git commit. This includes the local Bootstrap and Chart.js assets. Use a matching Ubuntu 24.04 VM with the same CPU architecture to prepare the complete Debian package set for Apache, PHP, php-mysql and MySQL. Match the isolated VM's installed package state where possible, and include packages already installed on the staging machine if the target lacks them. Check package signatures with the distribution package manager before transfer.

```powershell
git archive --format=zip --output=../nexora-source.zip HEAD
Get-FileHash ../nexora-source.zip -Algorithm SHA256
```

Transfer the archive, package set and expected hashes using the approved VM transfer path. Verify the archive with `sha256sum nexora-source.zip` on Ubuntu. Extract and install the staged packages with `sudo apt install /absolute/path/to/debs/*.deb`. Install the site and import the database using the [Ubuntu setup](../../docs/INSTALLATION-UBUNTU.md). View a page in a browser with network access restricted to the lab and check that CSS, illustrations and charts load. The seed generator creates sample documents locally.

For an offline Compose host with Docker already installed, stage with `docker compose build web` and `docker compose pull db`, then use `docker save -o nexora-images.tar nexora-web:local mysql:8.4`. Transfer the image archive and source together, verify their SHA-256 hashes and run `docker load -i nexora-images.tar` followed by `docker compose up -d --no-build --pull never --wait` after creating the local configuration. Seed with `docker compose exec -T --user www-data web php scripts/seed-database.php`.
