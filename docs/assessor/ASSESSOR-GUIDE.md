# Assessor guide

Confirm guest ownership, scope, account issuance and evidence storage. Record deployment inputs and fixture counts before test sessions. Review role navigation and server-side ownership controls using assigned fictional users. Compare unexpected responses with application, Apache and optional firewall evidence. Use the project report template for verified observations and document tooling and visibility limitations.

## Execution boundary worksheet

| Observation | Component and process | Effective identity | Allowed resources | Evidence ID | Confirmed impact |
| --- | --- | --- | --- | --- | --- |
| Application account access | | | | | |
| Database account reach | | | | | |
| Runtime process permissions | | | | | |
| Container filesystem and network | | | | | |
| Guest operating system access | | | | | |
| Adjacent network reachability | | | | | |

Application, database, process, container and guest permissions are separate boundaries. Record an observed capability at each boundary before drawing conclusions about its impact.
