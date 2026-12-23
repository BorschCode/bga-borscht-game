# Testing

Apply the parent skill's gates. Inspect existing test/build tooling, supported rules/options, prior review findings, and available local/Studio runtime. Plan checks around observable game behavior, using the existing harness where possible. Do not require private framework sources or create brittle tests that merely mirror implementation details.

Run applicable existing checks and add focused regression tests for meaningful rule logic, action authorization/legality, state resolution, scoring, visibility, and complex client updates. Derive expected outcomes independently from the rules. Keep fixtures and temporary previews isolated from production data. Make randomness reproducible through the supported test mechanism without changing production randomness.

Cover representative supported player counts/options and complete games from setup to final ranking, including illegal/stale actions, no-move/empty-supply cases, automatic chains, simultaneous/private completion, and zombies. Verify hidden data for each affected player and spectators. Check that rejected actions have no partial effects and that read callbacks/refreshes do not mutate gameplay or statistics.

Check live display updates against refresh reconstruction, animation-disabled behavior, and current-state controls after reconnect/refresh. Use actual runtime playthroughs when available; simulations or mocked tests must be labelled as such. Do not start/stop a user's existing table, modify shared databases, or deploy just to obtain runtime coverage without authorization for that environment/action.

For an authorized Studio playthrough, drive the game by its observed state and acting seat. Choose the next action from the controls available to that seat, wait for the action and any automatic transitions to settle, then reread the state, eligible seats, and relevant progress before acting again. An action can advance play within the same state name. Stop on game end or the scenario's intended checkpoint. Give automated runs a bounded wait or retry limit. If progress stalls, record the last action, table state, active seats, available buttons or board controls, and relevant browser or server errors.

The workflow may create/update test files and necessary test fixtures; it does not authorize silently changing game rules to make assertions pass. Report failures with reproduction details and expected/actual behavior. Fixes to gameplay or ambiguous rules require a scoped request; do not alter expected outcomes merely to accept current code.

Report executed commands/scenarios, results, new tests, and remaining gaps. Distinguish passed automated tests, actual full-game playthroughs, mock/fixture checks, and unavailable runtime coverage. Do not call testing complete when a required check failed or a known blocker remains.
