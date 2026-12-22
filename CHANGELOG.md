# Changelog

## 0.1.0 (unreleased)

### Fixed

- mPDF's `{PAGENO}`, `{nb}`, `{nbpg}` and `{DATE …}` typed in a node's text or a header or footer slot print as typed instead of as a page
  number or date. Only `{page}` and `{pages}` in a slot become page fields.
- CJK punctuation (、, full-width brackets, corner quotes) beside Latin text prints instead of empty boxes (mPDF's `useSubstitutions`). It
  costs about 5 to 10% more render time on long documents.

### Known

- Emoji print as empty boxes: mPDF has no colour-emoji font.

### Added

- The document model (`Document`, the nodes), the `Renderer` contract and the mPDF adapter (`MpdfRenderer`, `MpdfSerializer`), from the
  copy two apps ran in production.
- `DocumentBuilder`: a document without writing a class, one method per setting, later calls winning.
- `Column` takes a cell class and a vertical alignment.
- Text in a script the document's face lacks (Chinese, Japanese, Korean, Thai…) is set in mPDF's font for that script (mPDF's
  `autoScriptToLang` and `autoLangToFont`), so such names no longer print as empty boxes.
- `MpdfRenderer` takes its scratch folder; `PdfFiles` works outside Laravel.

- MIT licence for Croissant's own code; the README notes that mPDF is GPL-2.0-only.

### Security

- No stream wrapper is allowed: a URL or path in a document fetches nothing.
