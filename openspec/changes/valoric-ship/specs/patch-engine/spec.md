# Spec: Patch Engine — Deterministic, Reversible, Type-Safe Document Transformations

## Type Contracts

### PatchOp
```typescript
type PatchOp =
  | "set-theme"           // change palette and/or tone
  | "set-module-props"    // replace one or more props on a module
  | "add-module"          // insert a module at a position
  | "remove-module"       // remove a module by id
  | "move-module"         // reorder a module
  | "replace-module"      // swap variant or type of a module, keep id
```
Closed union. Unknown ops are rejected.

### PatchTarget
```typescript
type PatchTarget =
  | { type: "theme" }
  | { type: "module"; module_id: ModuleId }
```

### Patch
```typescript
type Patch = {
  op: PatchOp
  target: PatchTarget
  payload: PatchPayload      // shape depends on op
  reason: string & { maxLen: 120 }  // human-readable why (for undo log)
}
```

### PatchPayload (by op)

**set-theme:**
```typescript
type SetThemePayload = {
  palette?: PaletteId        // omit to keep current
  tone?: ToneId              // omit to keep current
}
```
At least one of `palette` or `tone` MUST be present.

**set-module-props:**
```typescript
type SetModulePropsPayload = {
  props: Partial<ModuleProps>  // only the props being changed
  merge: boolean               // true = merge with existing, false = replace all
}
```

**add-module:**
```typescript
type AddModulePayload = {
  module: Module              // the module to add (id is ignored, new one generated)
  after: ModuleId | null      // insert after this module, or null for "at start"
                                // null is only valid for hero-type additions
}
```

**remove-module:**
```typescript
type RemoveModulePayload = {
  module_id: ModuleId
  prevent_if_hero: boolean    // true → reject if target is the hero module
  prevent_if_only: boolean    // true → reject if this is the only module
}
```
Both `prevent_if_hero` and `prevent_if_only` default to `true`.

**move-module:**
```typescript
type MoveModulePayload = {
  module_id: ModuleId
  after: ModuleId | null      // move after this module, or null for "to start"
}
```

**replace-module:**
```typescript
type ReplaceModulePayload = {
  module_id: ModuleId
  new_type: ModuleType
  new_variant: ModuleVariant
  keep_props: boolean         // true → copy compatible props from old module
}
```

### PatchResult
```typescript
type PatchResult =
  | { ok: true; document: Document; patch_id: PatchId }
  | { ok: false; error: string; code: PatchErrorCode }
```

### PatchId
```typescript
type PatchId = string & { pattern: "^patch-[a-z0-9]{12}$" }
```
System-generated, unique per patch application.

### PatchErrorCode
```typescript
type PatchErrorCode =
  | "PATCH_INVALID_OP"           // unknown operation
  | "PATCH_TARGET_NOT_FOUND"     // module_id doesn't exist in document
  | "PATCH_THEME_INVALID"        // palette or tone value invalid
  | "PATCH_PROPS_TOO_MANY"       // resulting props would exceed 20 keys
  | "PATCH_PROP_VALUE_INVALID"   // prop value wrong type or too long
  | "PATCH_ADD_DUPLICATE_TYPE"   // would create second hero/footer
  | "PATCH_REMOVE_FORBIDDEN"     // trying to remove hero or only module
  | "PATCH_MOVE_INVALID"         // move would put non-hero at position 0
  | "PATCH_REPLACE_INCOMPATIBLE" // new type is incompatible with old
  | "PATCH_RESULT_INVALID"       // result fails document validation
  | "PATCH_VERSION_CONFLICT"     // document version changed since patch was proposed
```

### UndoEntry
```typescript
type UndoEntry = {
  patch_id: PatchId
  applied_at: ISO8601Timestamp
  reason: string
  reverse_patch: Patch         // the inverse operation
}
```

### UndoStack
```typescript
type UndoStack = {
  entries: UndoEntry[] & { maxLen: 50 }
  current_version: int & Positive
}
```
Max 50 undo entries. When the 51st is pushed, the oldest is discarded.

## Behavioral Contracts

### Apply Patch

1. **Validate the patch schema** — reject with `PATCH_INVALID_OP` or field-specific code
2. **Check version** — if the patch was generated against version N but document is now version N+1, reject with `PATCH_VERSION_CONFLICT`
3. **Execute the operation** — produce a new document (never mutate in place)
4. **Validate the result** — the new document MUST pass full document validation. If not, reject with `PATCH_RESULT_INVALID` and leave the original unchanged
5. **Increment version** — the new document's version is old_version + 1
6. **Generate patch_id** — unique for this application
7. **Compute reverse_patch** — the exact operation needed to undo this patch
8. **Push to undo stack** — add the undo entry

If any step fails, the document is unchanged. Patches are atomic.

### Reverse Patch (Undo)

1. Pop the latest entry from the undo stack
2. Apply the `reverse_patch` to the current document (using the same apply logic)
3. The reverse patch is also validated — if it fails (extremely unlikely but possible if document was manually edited), the operation aborts
4. The version is NOT decremented — undo creates a new version (version always increases)
5. The undone patch_id is pushed to a redo stack

### Redo

1. Pop the latest entry from the redo stack
2. Re-apply the original patch
3. Push back to the undo stack
4. Clear the redo stack when a NEW patch is applied (standard behavior)

### Key Invariants

- **A document can never become invalid through patch application.** The result is always validated.
- **Version always increases.** Even undo/redo produce new versions.
- **Hero is always first.** No patch can move a non-hero module to position 0.
- **At most one hero, one footer.** Patches that would violate this are rejected.
- **Module ids are stable across patches.** A module keeps its id through prop changes, moves, and replaces.

## Scenarios

### Scenario: Set theme palette succeeds
- **GIVEN** a document with palette `ocean`
- **WHEN** a `set-theme` patch with `palette: "sunset"` is applied
- **THEN** the result document has palette `sunset`
- **AND** the tone is unchanged
- **AND** the version is incremented by 1
- **AND** an undo entry is on the stack

### Scenario: Set theme with invalid palette is rejected
- **GIVEN** any document
- **WHEN** a `set-theme` patch with `palette: "neon"` is applied
- **THEN** the result is `{ ok: false, code: "PATCH_THEME_INVALID" }`
- **AND** the document is unchanged
- **AND** no undo entry is created

### Scenario: Set module props with merge succeeds
- **GIVEN** a module with props `{ headline: "Hello", subhead: "World" }`
- **WHEN** a `set-module-props` patch with `merge: true, props: { headline: "Hi" }` is applied
- **THEN** the module has props `{ headline: "Hi", subhead: "World" }`
- **AND** the version is incremented

### Scenario: Set module props replacing all succeeds
- **GIVEN** a module with props `{ headline: "Hello", subhead: "World" }`
- **WHEN** a `set-module-props` patch with `merge: false, props: { title: "New" }` is applied
- **THEN** the module has props `{ title: "New" }`
- **AND** `headline` and `subhead` no longer exist

### Scenario: Set module props on non-existent module is rejected
- **GIVEN** a document with modules `[mod-aaa11111]`
- **WHEN** a `set-module-props` patch targets `mod-zzz99999`
- **THEN** the result is `{ ok: false, code: "PATCH_TARGET_NOT_FOUND" }`

### Scenario: Add module after existing succeeds
- **GIVEN** a document with modules `[hero-1, footer-1]`
- **WHEN** an `add-module` patch inserts a `feature-grid` after `hero-1`
- **THEN** the result has modules `[hero-1, feature-grid, footer-1]`
- **AND** the new module has a fresh unique id

### Scenario: Add second hero is rejected
- **GIVEN** a document with a hero module
- **WHEN** an `add-module` patch tries to add another hero
- **THEN** the result is `{ ok: false, code: "PATCH_ADD_DUPLICATE_TYPE" }`

### Scenario: Add module after non-existent target is rejected
- **GIVEN** a document with modules `[hero-1]`
- **WHEN** an `add-module` patch targets after `mod-ghost99`
- **THEN** the result is `{ ok: false, code: "PATCH_TARGET_NOT_FOUND" }`

### Scenario: Remove non-hero module succeeds
- **GIVEN** a document with modules `[hero-1, about-1, footer-1]`
- **WHEN** a `remove-module` patch removes `about-1`
- **THEN** the result has modules `[hero-1, footer-1]`

### Scenario: Remove hero module is rejected
- **GIVEN** a document with modules `[hero-1, footer-1]`
- **WHEN** a `remove-module` patch targets `hero-1` (with default `prevent_if_hero: true`)
- **THEN** the result is `{ ok: false, code: "PATCH_REMOVE_FORBIDDEN" }`

### Scenario: Remove last module is rejected
- **GIVEN** a document with modules `[hero-1]`
- **WHEN** a `remove-module` patch targets `hero-1` (with default `prevent_if_only: true`)
- **THEN** the result is `{ ok: false, code: "PATCH_REMOVE_FORBIDDEN" }`

### Scenario: Move module succeeds
- **GIVEN** a document with modules `[hero-1, about-1, footer-1]`
- **WHEN** a `move-module` patch moves `footer-1` after `hero-1`
- **THEN** the result has modules `[hero-1, footer-1, about-1]`

### Scenario: Move non-hero to position 0 is rejected
- **GIVEN** a document with modules `[hero-1, about-1]`
- **WHEN** a `move-module` patch moves `about-1` to position 0 (after: null)
- **THEN** the result is `{ ok: false, code: "PATCH_MOVE_INVALID" }`

### Scenario: Replace module variant succeeds
- **GIVEN** a hero module with variant `split`
- **WHEN** a `replace-module` patch changes variant to `centered`
- **THEN** the module has variant `centered`
- **AND** the module id is unchanged
- **AND** the module type is still `hero`

### Scenario: Replace module type succeeds with keep_props
- **GIVEN** a `proof-strip` module with props `{ logos: ["a","b"] }`
- **WHEN** a `replace-module` patch changes type to `testimonial` with `keep_props: true`
- **THEN** the module type is `testimonial`
- **AND** compatible props are carried over
- **AND** the result passes document validation

### Scenario: Undo reverts document to previous state
- **GIVEN** a document at version 3
- **WHEN** a patch is applied (version becomes 4)
- **AND** undo is invoked
- **THEN** the document matches the state at version 3 exactly
- **AND** the version is now 5 (not 3)

### Scenario: Redo re-applies undone patch
- **GIVEN** a patch was applied then undone
- **WHEN** redo is invoked
- **THEN** the document matches the state after the original patch
- **AND** the patch is back on the undo stack

### Scenario: Applying new patch clears redo stack
- **GIVEN** a patch was applied, undone, and redo is available
- **WHEN** a new patch is applied
- **THEN** the redo stack is cleared
- **AND** the new patch is on the undo stack

### Scenario: Version conflict is detected
- **GIVEN** a patch was generated against document version 5
- **BUT** the document is now at version 7
- **WHEN** the patch is applied
- **THEN** the result is `{ ok: false, code: "PATCH_VERSION_CONFLICT" }`

### Scenario: Undo stack caps at 50 entries
- **GIVEN** 50 undo entries on the stack
- **WHEN** a new patch is applied
- **THEN** the stack has 50 entries (the oldest was discarded)
- **AND** the new entry is at the top

### Scenario: Result validation catches invalid output
- **GIVEN** a document with a valid palette `ocean`
- **WHEN** a patch sets `theme.palette` to `ocean` BUT also somehow corrupts the modules array
- **THEN** the result is `{ ok: false, code: "PATCH_RESULT_INVALID" }`
- **AND** the document is unchanged
