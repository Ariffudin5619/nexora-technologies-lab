# Infrastructure hardening

Review OPNsense allow rules and test-segment NAT entries against the approved flow inventory. Consider a defined DMZ, loopback MySQL or a restricted database segment, dedicated worker permissions, host firewall policy, an application gateway if approved, and centralised log collection with controlled retention. Review any change before applying it through the lab change process.

| Outcome | Meaning |
| --- | --- |
| Fix a vulnerability | Change the component so the underlying flaw is removed. |
| Block an attack | A control stops a specific tested interaction. |
| Reduce exposure | Fewer clients or segments can reach a service. |
| Detect suspicious traffic | A control produces an observation for review. |
| Contain a compromise | A boundary restricts the effect on other assets. |
| Reduce business impact | Changes limit interruption, disclosure or recovery cost. |

Suricata coverage depends on sensor placement, enabled rules, protocol visibility and traffic direction. TLS can limit payload visibility. Same-subnet Hyper-V traffic can bypass an OPNsense interface. Record alert timestamp, SID, action and sensor interface. For an IPS observation, correlate the alert with the application or client outcome. Validate expected permitted requests as part of the comparison.

| Evidence ID | Boundary or service | Baseline | Change | After | Application state | Residual risk | Reviewer |
| --- | --- | --- | --- | --- | --- | --- | --- |
| | | | | | | | |

Application remediation status values are Not in scope, Recommended and Not implemented. Infrastructure mitigation values are Not assessed, Not mitigated, Partially mitigated and Mitigated. An infrastructure result records the control observation separately from the state of the underlying application finding.

In the findings tracker, use evidence references to link each observation to the baseline or retest capture. Assign CVSS only after choosing a version and recording the inputs supporting the score.
