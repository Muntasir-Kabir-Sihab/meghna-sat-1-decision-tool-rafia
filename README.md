# Meghna-Sat 1 Collision Advisor

A web tool that helps a junior satellite operator read a close-approach alert and decide what to do next.

- **Team:** Chhayapath 15
- **Name:** Nosiba Binte Rafia
- **Event:** 3rd BSCF National Astronomy Camp-26, Secondary Group (Track A, working prototype)
- **Live version:** https://muntasir.adveriumlab.com
- **GitHub repo:** https://github.com/Muntasir-Kabir-Sihab/meghna-sat-1-decision-tool-rafia

## The problem

Meghna-Sat 1 receives alert CDM-2026-884. A rocket fragment may pass about 420 m away in 26 hours, but the position is uncertain by ±650 m. Moving the satellite costs fuel and about 2 months of mission life. Fresh radar data arrives in 5 hours, and a burn command must be uploaded within 14 hours. Should the operator watch, wait or move?

## What it does

The operator enters seven numbers: miss distance, uncertainty, collision probability (Pc), time to closest approach (TCA), time until fresh radar, fuel, and time until flood mapping. The tool shows:

- a risk gauge and a countdown to the burn upload deadline
- four logic checks
- one recommendation with the next three checks
- why it matters, including what a burn would cost

| Situation | Recommendation |
|---|---|
| Pc is below 10⁻⁴ | Monitor Only |
| Pc is at or above 10⁻⁴, and fresh radar arrives early enough before the upload deadline | Prep & Wait for Fresh Radar |
| Pc is at or above 10⁻⁴, and waiting will not help | Immediate Avoidance Burn |
| Pc is at or above 10⁻⁴, but the upload deadline has passed or there is no fuel | No burn possible: tell a senior operator now |

The upload deadline is 12 hours before TCA. "Early enough" means at least 2 hours are left to decide after the radar data arrives.

For the real alert, Pc is 8.5 × 10⁻⁴ (8.5 times the threshold), and radar leaves 9 hours to decide. The tool recommends **Prep & Wait for Fresh Radar**.

## How to run it

Easiest: open the live version above.

On your own computer, with [Python](https://www.python.org/downloads/) installed:

1. Download this repository (Code, then Download ZIP) and extract it.
2. Open a terminal in the folder that contains `index.html`.
3. Run `python -m http.server 8000`
4. Open http://localhost:8000 in Chrome, Edge or Firefox.

Opening `index.html` by double-clicking does not load the 3D files, because browsers block them.

## How to use it

1. Press **Open the tool** on the first page.
2. Choose one of the five situations, or type your own numbers.
3. Read the recommendation and the next three checks.

The other scenes (Problem, Uncertainty, Pc, Time, Limits) explain the reasoning. Use the **←** and **→** keys to move between them, or move the mouse to the small line at the bottom to show the controls.

## Limits and assumptions

- The tool does not calculate Pc. It uses the value given in the alert.
- The 10⁻⁴ threshold is not the same for every agency.
- The 2-hour minimum after the radar update is our own assumption.
- Flood mapping gives a warning but never changes the recommendation, because a lost satellite cannot map at all.
- The tool cannot see other debris on the new path after a burn.
- It advises. A person makes the final decision.

## Main files

| File | Purpose |
|---|---|
| `index.html` | The page and the decision logic (see the `decide` function) |
| `v9/space7.js` | The 3D scenes |
| `v9/` | Three.js and the Earth, Moon and star data |

## AI and tool disclosure

The code and design were made with Claude (Anthropic), an AI assistant. The team chose the project, reviewed the results and asked for the changes.

- 3D library: [Three.js](https://threejs.org)
- Earth, Moon and Milky Way images: NASA
- Star positions: HYG Database
