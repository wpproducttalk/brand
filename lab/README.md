# Episode Cover Generator (brand kit lab)

Local section of the WP Product Talk brand kit. Lives at `/lab/` under the
kit shell (left nav → **Cover Generator**).

## Decision: Cover Generator as a kit section

Date: 2026-11-10  
Context: The generator shipped as its own Spacefast Space; brand kit is the
canonical public host we want (`brand.wpproducttalk.com/lab/`).  
Options considered: redirect stub; separate subdomain; mount under kit chrome.  
Choice: Mount under kit chrome as its own catalog section, because the tool
should read as part of the brand site, not a second product.  
Reversibility: Two-way door while still local.  
Revisit trigger: Spacefast host cutover for `brand.wpproducttalk.com`.

## Preview locally

From the brand kit root:

```bash
npx --yes serve .
```

Open `/lab/`.

## Sync from asset-lab

Working copy during build still lives in
`company-docs/03-Marketing/asset-lab/lab/wppt/`. When that SoR changes, copy
`cover/`, `lab.js`, `hosts.json`, and merge any `lab.css` chrome changes into
this folder. Do not vendor a second `css/` tree here — use `../css/cds.css`.
