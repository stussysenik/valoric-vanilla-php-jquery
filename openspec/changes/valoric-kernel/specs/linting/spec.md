## ADDED Requirements

### Requirement: PHP linting
The project SHALL use PHP_CodeSniffer with PSR-12 standard for all PHP files.

#### Scenario: Lint passes
- **WHEN** `composer lint` is run on clean code
- **THEN** no errors SHALL be reported

#### Scenario: Lint auto-fix
- **WHEN** `composer lint-fix` is run
- **THEN** fixable style issues SHALL be automatically corrected

### Requirement: JavaScript linting
The project SHALL use ESLint with airbnb-base for all JS files.

#### Scenario: ESLint passes
- **WHEN** `npm run lint` is run on clean JS
- **THEN** no errors SHALL be reported

#### Scenario: ESLint auto-fix
- **WHEN** `npm run lint-fix` is run
- **THEN** fixable issues SHALL be automatically corrected

### Requirement: Prettier formatting
The project SHALL use Prettier for CSS and JS formatting.

#### Scenario: Format check
- **WHEN** `npm run format-check` is run
- **THEN** it SHALL exit 0 if all files are formatted

### Requirement: Pre-commit hook
The project SHALL include a pre-commit shell script that runs all linters.

#### Scenario: Pre-commit passes
- **WHEN** all code is clean and pre-commit runs
- **THEN** commit SHALL proceed

#### Scenario: Pre-commit blocks
- **WHEN** linting fails and pre-commit runs
- **THEN** commit SHALL be blocked with error output
