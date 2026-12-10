# Simulated enterprise network

The addresses describe private Hyper-V networks. The simulated external segment is independent of Internet hosting. All diagram changes are proposals for the lab supervisor.

## External assessment baseline

```mermaid
flowchart LR
    K["Kali · 172.16.50.10 · ATTACK-NET"] --> F["OPNsense WAN · 172.16.50.1"]
    F -->|"Proposed TCP 8080 → 80"| W["Ubuntu · 10.10.10.30 · SERVER-NET"]
    W --> D["MySQL · loopback"]
    F -->|"LAN · 10.10.10.1"| E["Windows employee test VM · 10.10.10.20"]
```

The simulated address is http://172.16.50.1:8080. For the named Apache vhost, map `www.nexora.test` to the entry point in the approved test client and include port 8080 in the external URL. The internal site uses http://10.10.10.30 or the matching named vhost.

## Internal assessment

```mermaid
flowchart LR
    K["Kali · approved SERVER-NET address"] --- S["SERVER-NET"]
    S --- W["Ubuntu · 10.10.10.30"]
    S --- E["Windows employee test VM · 10.10.10.20"]
    S --- F["OPNsense LAN · 10.10.10.1"]
    W --- D["MySQL · loopback"]
```

Same-subnet traffic between guests can travel directly through the virtual switch and may be absent from OPNsense and Suricata captures.

## Segmented design

```mermaid
flowchart LR
    T["Simulated external clients"] --> F["OPNsense · policy and Suricata IDS/IPS"]
    F --> W["DMZ · corporate web server"]
    F --> E["Internal segment · employee endpoint"]
    W -->|"Dedicated database flow if approved"| D["Optional database segment"]
```

Record the exact sensor placement and permitted flows before comparing baseline and post-change observations.
