# AGENTS.md

## Constraints

- The library supports PHP 8.2 to 8.5. Use no PHP syntax or function newer than 8.2.
- Classes under `src/PackagePrivate/` are internal; everything else in `src/` is public API. Put a new class under
  `src/PackagePrivate/` unless it is meant as public API, and keep public API working within a major version:
  deprecate rather than remove.
- Make classes under `src/PackagePrivate/` final.
- Add or change humanization messages in `i18n/en.json` and document them in `i18n/qqq.json`. Leave the other
  languages to translatewiki.net.
- When a change adds an EDTF feature or removes a limit, update the list under "EDTF support and limits" in
  `README.md`.
- `EdtfNormalizer` corrects slips in typing current EDTF. Add a correction only if the input has one plausible meaning,
  the result means the same, people are known to type that form, and the fix follows from the current EDTF
  specification, not from the 2012 draft, a language or a locale. Return all other input unchanged.
- Don't add release notes to `CHANGELOG.md`; they are written when a version is released.

## Verify a change

`make ci` must pass.

## Before/after table in the PR description

When a PR changes a humanization, its description has a table after the summary paragraph: one row per case the
change affects, and rows for similar strings it must leave alone, each with its humanization on the base branch and
on the PR branch. Use English, or the affected language when the change affects only that one.

```md
| EDTF | Before | After |
|---|---|---|
| `1985-1X` | October 1985 | October to December 1985 |
| `1985-10` | October 1985 | October 1985 |
```

Fill the cells with this function, run on both branches, never by hand. Regenerate the table when a later push
changes a humanization.

```php
function humanization( string $edtf, string $language = 'en' ): string {
	$result = EdtfFactory::newParser()->parse( $edtf );

	if ( !$result->isValid() ) {
		return 'invalid';
	}

	$humanization = EdtfFactory::newStructuredHumanizerForLanguage( $language )->humanize( $result->getEdtfValue() );

	return $humanization->isOneMessage()
		? $humanization->getSimpleHumanization()
		: $humanization->getContextMessage() . ' ' . implode( '; ', $humanization->getStructuredHumanization() );
}
```
