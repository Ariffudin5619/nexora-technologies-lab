# Local verification

Run PHP syntax checks, `php scripts/smoke-test.php`, then the PowerShell integration tests against a local seeded instance. The integration test creates fictional business transactions. Run it before collecting a clean assessment baseline, or reset the disposable database afterward. Use a private credential file with one `email password` pair per line as printed by the initial seed.

```powershell
powershell -ExecutionPolicy Bypass -File tests/local-smoke.ps1 -CredentialsFile C:\private\nexora-demo.txt
```

See TEST-RESULTS.md for the verification run performed during implementation.
