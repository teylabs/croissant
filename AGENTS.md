# Croissant

Guidance for contributors and coding agents.

- `composer test` runs the suite (Pest). Every change keeps it green; a fix comes with a test that fails without it.
- The base install needs only `mpdf/mpdf`. Anything heavier (Ghostscript, Laravel) stays optional: behind a contract, unbound by default and
  listed under composer's `suggest`.
- Never let a document fetch: keep `whitelistStreamWrappers` empty, and keep the test that listens for a request.
- Text is escaped in the serialiser. `Markup` is the only pass-through; never add another.
- mPDF's workarounds live in `MpdfSerializer` and `MpdfRenderer`, never in templates.
- A change to a public class keeps its existing constructor arguments and methods working until a minor release says otherwise. New
  settings go on `DocumentBuilder` as new methods and in `Document::options()` as optional keys.
- No app names, client or invoice data, or local paths in code, fixtures, tests or docs. Tests build synthetic documents.
- Commits and pull requests carry no attribution lines or trailers. Canadian spelling in prose.
