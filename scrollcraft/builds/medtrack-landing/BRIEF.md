# MedTrack Public Landing

Self-authored under explicit creative delegation.

## Evidence and authority

- The user asked for a premium MedTrack dashboard, a cinematic landing page with scroll animation, and a code audit that simplifies without breaking behavior.
- The user's established visual direction is “Clinical Calm & High-Clarity” for an enterprise healthcare SaaS. Existing product direction uses clinical teal and Indonesian UI copy.
- MedTrack has Admin, Doctor, and Patient roles. Patients view schedules, record confirmations, and review history. Doctors manage assigned patients' therapies and review reports. Admins manage accounts, access assignments, and audit activity.
- Preserve the existing login route, real interface behavior, role boundaries, and the disclaimer that MedTrack does not replace professional consultation. Do not invent medical claims, customer outcomes, or real adherence statistics.
- The existing homepage already contains the sign-in action, role descriptions, feature explanations, and disclaimer. Those facts are evidence for the journey, not new claims.
- The repository contains the MedTrack mark and product interface code, but no supplied photography or video. The image-generation API key is unavailable. Use real HTML interface elements and hand-authored SVG as the visual material; keep any demo data visibly labeled as simulated.

## The eight creative questions

1. **Vibe and references:** User-provided words: “Clinical Calm & High-Clarity.” No external visual references were supplied. The existing MedTrack interface and its clinical-teal direction are the visual reference.
2. **Visitor journey:** Authored from the existing homepage: recognize a familiar daily schedule, see how a doctor-set plan becomes a patient-recorded event, understand the three roles, then sign in.
3. **Energy curve:** Begin with calm orientation, introduce a small open schedule state, resolve it through clear role boundaries, build toward one interactive sample confirmation, then settle into a quiet sign-in close.
4. **Feelings and peak:** Recognition, mild uncertainty, clarity, trust, agency, resolve. Peak: one simulated dose changes from scheduled to recorded inside a single-day timeline after the visitor chooses the action.
5. **Signature move:** A single-day timeline travels through three generic timepoints. At the peak, “Simulasikan konfirmasi” records one sample event in browser-local presentation state and the timeline visibly settles around it. It does not submit data or represent real treatment.
6. **Visual range:** Authored under delegation: premium-minimal clinical calm with controlled cinematic depth, precise interface typography, no hospital stock-photo mood, and no generic SaaS decoration.
7. **Structure:** Authored under delegation: a six-act filmic one-shot with a shared clinical-teal visual language. The hero establishes the day schedule; the role rail and confirmation scene revisit that interface language without implying that a sample record persists between sections.
8. **Available assets:** The repo has a simple MedTrack mark and working UI components. No owned photo/video assets or KIE image-generation key were found. Use code-native interface scenes and SVG only.

## Visitor and outcome

- **What this is:** MedTrack is an Indonesian web application for recording medication schedules and confirmations, with separate access for Admin, Doctor, and Patient.
- **Who it is for:** Patients using a phone, plus Doctors and Admins using the web workspace.
- **What the visitor should believe:** MedTrack helps people see and record the schedule information their care team entered, while keeping role access distinct. It does not replace consultation, diagnosis, or professional direction.
- **Next action:** Sign in through the existing `/login` route.
- **Creative authority:** The user explicitly delegated landing-page creative choices. The decisions above are authored for this request and may not change application behavior or product truth.

## Journey

1. **Recognition:** A patient sees one day's schedule in a clear, legible interface.
2. **Uncertainty:** One generic scheduled item has not yet been recorded; no risk or consequence is implied.
3. **Clarity:** The schedule, instructions, and current state are separated and readable.
4. **Trust:** The Doctor, Patient, and Admin surfaces reveal distinct responsibilities and access.
5. **Agency:** The visitor changes one clearly labeled sample event and watches the timeline settle around that confirmation.
6. **Resolve:** The sample scene returns to a calm overview and offers the existing sign-in action beside the existing consultation disclaimer.

## Feeling curve

1. **Recognition:** A familiar day view makes the product understandable before explanation.
2. **Mild uncertainty:** One simulated schedule state remains open, creating a reason to continue without alarm.
3. **Clarity:** Information aligns along the timeline and the interface labels each state.
4. **Trust:** Role boundaries become visible through the actual responsibilities each workspace supports.
5. **Agency:** The visitor records one simulated event and sees the timeline respond. This is the single peak.
6. **Resolve:** The scene stops in a quiet overview with a clear sign-in action and the consultation disclaimer.

## Peak and tell-someone sentence

- **Peak:** “I marked a sample dose and watched it settle into the day's timeline.”
- **It's the site where:** a visitor records one simulated dose and watches the day's schedule resolve around that moment.

## Direction contract

- **THESIS:** One clear day makes the product understandable. The page introduces a sample schedule, clarifies its fields and role boundaries, then lets visitors try a separate simulated confirmation.
- **OWN-WORLD:** Clinical teal, soft green-gray surfaces, precise borders, readable Indonesian labels, and real MedTrack interface elements. The interface remains the visual subject, with no stock medical imagery or invented metrics.
- **STORY:** A patient recognizes a schedule, sees how the three roles support it, records a simulated event, then signs in to use the real application.
- **FIRST VIEWPORT:** A light clinical canvas with the MedTrack mark and a compact sign-in action, a left-aligned Indonesian headline, and a right-side day schedule shown as labeled sample UI. The timeline is the visual anchor; the first viewport reads without scrolling.
- **FORM:** Filmic one-shot, selected because the user explicitly requested a cinematic scroll journey and the page makes one linear argument from schedule to sign-in. The other seven grammars lose because the visitor is not comparing a catalog, operating a full dashboard, reading a long editorial, choosing between opposing sides, or moving through a physical place. `seed: none (unavailable)`.
- **FINISH:** Reviewed at 1440×900, 390×844, and 360×640, including reduced motion. Desktop and tall-phone layouts use pinned/pan acts; short-phone layouts switch those acts to normal flow so the content is not trapped behind a sticky stage. No images or video are shipped; the interface mockups are real HTML and inline SVG. See `DESIGN.md`, `evidence/desktop-shipped/sheet.png`, `evidence/mobile-shipped/sheet.png`, and `evidence/compact-opaque/sheet.png`.

## Structure, uniqueness, and score

- **Grammar:** Filmic one-shot. The user explicitly asked for a cinematic scroll journey, and MedTrack's existing content already forms one linear path from a daily schedule to sign-in. The visitor should be carried through that path without a chapter index.
- **Why the other seven do not fit:** Chaptered editorial would make this short product explanation read like a long article. Live surface would turn the public landing into a working dashboard. Continuous world is for geographic travel. Typographic poster would hide the interface proof. Gallery/catalog treats the roles as items to browse. Split stage needs two legitimate opposing sides. Rhythmic cutlist is too abrupt for calm, high-clarity healthcare software.
- **Signature move:** A generic one-day schedule remains the central object. At the peak, the visitor can change one labeled simulated event; the status and timeline update locally and announce the change without sending data to the server.
- **Fingerprint gate:** `scrollcraft/FINGERPRINTS.md` has no prior build rows, so there is no existing row to collide with. The gate passes against an empty registry.

| Beat | Feeling | Device | Visual change |
|---|---|---|---|
| Recognition | Recognition | `pin` with dimensional interface layers | A readable day schedule is already present on arrival. |
| Uncertainty | Mild uncertainty | `flow` + `reveal` | One generic event becomes legible as scheduled, due, or recorded. |
| Roles | Trust | `pan` | The same schedule stays in view while responsibility shifts across the three role workspaces. |
| Peak | Agency | `pin` + the bespoke local confirmation | One sample event changes state and the timeline settles around it. This receives the longest span. |
| Boundary | Reassurance | `flow` | The page states the product boundary and consultation disclaimer. |
| Resolve | Resolve | `pin` | A held, quiet sign-in close ends the page with the existing login action. |

Related soft surfaces, teal accents, and schedule-card components carry the visual language across the acts. The schedule does not remain fixed between sections; the peak uses a separately labeled local simulation. There is no scrub video because no owned footage or generation key is available. The confirmation act has the longest pinned span; no two adjacent acts repeat a device family, and the desktop score uses four device families (`pin`, `flow`, `reveal`, `pan`).
