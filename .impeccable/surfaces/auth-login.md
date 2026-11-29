# MedTrack login surface

## Direction contract

- **Mode:** Operate.
- **Seed:** none (pinned). `Full-Viewport Edge-to-Edge Split-Screen`.
- **THESIS:** A calm, high-clarity sign-in for people managing therapy records.
- **OWN-WORLD:** Deep clinical teal trust panel paired with a readable frosted form card over the shared ambient mesh.
- **STORY:** Establish trust, explain role-based access, then help the user enter or recover an account.
- **FIRST VIEWPORT:** Two full-height panels at desktop widths; stacked panels on smaller screens. No detached global header, wrapper, or footer.
- **FORM:** Preserve `/login`, CSRF, field names, validation constraints, password visibility, and current authentication behavior. Reset guidance links to the real recovery route. Never imply persistent login when sessions do not support it.
- **FINISH:** Verify responsive widths, keyboard access, theme switching, recovery disclosures, and reduced motion. Keep the medical disclaimer visible within the trust panel.

unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
