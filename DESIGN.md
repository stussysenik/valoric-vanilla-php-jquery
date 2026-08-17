# Valoric Design Contract

## Vibe

Quietly confident, editorial, and operational. The studio should feel like a sharp instrument for shipping client work: content first, chrome second.

## Tokens

Use CSS custom properties as the source consumed by the vanilla UI. Keep the palette expressed as perceptual tokens so visual decisions are named and reviewable.

```css
:root {
  --color-brand: oklch(62% 0.16 255);
  --color-ink: oklch(28% 0.03 255);
  --color-muted: oklch(55% 0.03 255);
  --color-canvas: oklch(98% 0.01 255);
  --color-surface: oklch(95% 0.02 255);
  --color-success: oklch(68% 0.14 145);
  --color-danger: oklch(60% 0.16 25);
  --space-unit: 8px;
  --radius-control: 8px;
  --radius-pill: 9999px;
}
```

## Rules

- Use CSS variables for color and spacing; do not introduce one-off visual values.
- Prefer grid/flex layout and flow-based sizing.
- Make the primary action obvious, with a visible focus state.
- Design loading, empty, error, and success states as first-class screens.
- Review at a narrow viewport and a wide viewport before calling a UI slice done.

## Adaptation

The global design manifest mentions Token Studio, Figma Variables, and Storybook. For this vanilla PHP/jQuery product, the equivalent evidence is `DESIGN.md`, CSS variables, and deterministic HTML fixtures. Do not add those tools until the product needs them.
