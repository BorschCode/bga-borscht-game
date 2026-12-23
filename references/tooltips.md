# Tooltips

Apply the parent skill's gates and BGA guidelines. Inspect displayed components, supplied artwork, rules/symbol explanations, current legal-action affordances, scoring, and existing tooltip helpers. Add useful translated explanations for components, symbols, relevant actions, and scoring criteria; avoid repeating obvious labels or copying long rulebook passages.

Use only the project's supported framework tooltip APIs, verified in its declarations/public documentation. Let the framework handle showing, hiding, positioning, and desktop or touch interaction. Do not add custom tooltip triggers, device-specific help controls, or interaction handlers. Reuse shared descriptions and renderers so setup-created, moved, and newly revealed elements receive consistent tooltips. Use available supplied art for illustrations when useful; do not generate art or export unused files. If a new web export is necessary, follow the `game-art` constraints and use only supplied originals.

Keep descriptions accurate to supported rules and variants. Separate general rules text from current-state values and eligibility; update dynamic content when those values change. Respect visibility: an opponent's card back must not expose its hidden identity, rule text, attributes, or art in tooltip markup/data. Reveal details only when authorized for that viewer.

Preserve click and selection controls. Escape tooltip text safely and mark user-facing strings for translation. Do not rely on tooltips as the sole way to discover or perform a required action. Ask about unexplained symbols or ambiguous text rather than inventing rules.

Build and type-check changed sources. When runtime is available, verify that the expected text is registered on public and private components, updates after movement and reveal, and matches after refresh. Leave verification of the framework's presentation and interaction behavior to the framework. Report covered component types, sources, checks, and missing explanations or art.
