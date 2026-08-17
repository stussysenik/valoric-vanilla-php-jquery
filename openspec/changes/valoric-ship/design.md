# Design: Valoric Ship — Grilled Architecture

## Type Discipline

Every spec in this change set uses the following type notation:

```
type Name = shape           // a record type
type Name = A | B | C       // a union / enum
type Name<T> = ...          // a generic
value: Type                 // field declaration
value?: Type                // optional field
value: Type | null          // explicitly nullable
```

Types are truth. If a spec says `palette: PaletteId`, the implementation does not accept arbitrary strings. If a spec says `count: int & Positive`, zero and negative values are contract violations.

## Error Contract

Every operation that can fail returns one of:

```typescript
type Result<T> =
  | { ok: true; data: T }
  | { ok: false; error: ErrorCode; message: string; field?: string }
```

Error codes are strings, not integers. They are namespaced by domain:

- `RECIPE_NOT_FOUND`
- `RECIPE_VALIDATION_FAILED`
- `PATCH_INVALID_TARGET`
- `PATCH_REVERT_FAILED`
- `AUTH_CREDENTIALS_INVALID`
- `AUTH_SESSION_EXPIRED`
- `AUTH_CSRF_INVALID`
- `WORKSPACE_LIMIT_EXCEEDED`
- `BILLING_CHECKOUT_FAILED`
- `BILLING_WEBHOOK_INVALID`
- `PUBLISH_NOT_ENTITLED`
- `EXPORT_FAILED`

## Boundary Rules

1. **No raw HTML crosses the renderer boundary.** The renderer receives only validated `Document` structs. It outputs HTML strings. Nothing else.
2. **No AI output crosses the patch boundary unvalidated.** AI returns JSON. JSON is validated against the `Patch` schema. Only valid patches enter the document.
3. **No client-provided plan or tier reaches the entitlement service.** Entitlements are derived from server-side subscription state.
4. **No secret reaches a log, response, or client payload.** Secrets are redacted by the logging and error handling layers.

## Validation Pipeline

```
Input → Parse → Schema Check → Domain Rules → Sanitize → Accept
         ↓           ↓              ↓            ↓
      Malformed   Invalid       Violation     Unsafe
      → 400        → 422         → 409         → 422
```

- **400**: The input is not valid JSON, not the right shape, or missing required fields
- **422**: The input is structurally valid but violates domain constraints (string too long, invalid enum, etc.)
- **409**: The input is valid but conflicts with current state (duplicate, limit reached, stale version)
- **401/403**: Authentication/authorization failures

## Idempotency

Mutating operations that can be retried (webhooks, save, publish) use idempotency keys:

- The client generates a key (UUID v4)
- The server stores the key with the result
- Retries with the same key return the original result without re-executing
- Keys expire after 24 hours
