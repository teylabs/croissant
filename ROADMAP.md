# Roadmap

## 0.1: the document engine

- [x] Nodes, the `Document` and `Renderer` contracts, the mPDF adapter.
- [x] `DocumentBuilder`.
- [x] Any script prints (CJK fallback), with a test that fails without it.
- [x] Nothing fetched, with a test that listens for a request.
- [x] A licence: MIT (mPDF itself stays GPL-2.0-only).
- [ ] Packagist, and the 0.1.0 tag once the first app adopts it green.

## 0.2: packages of documents

The appendix package: a report's PDF followed by attachments (other PDFs, images), one bookmark per part. It arrives as new types beside
0.1's, so nothing in 0.1 changes:

- `Package`, `Attachment`, `AttachmentKind`, `AttachmentSource` and `AttachmentRefused`, with a `PackageRenderer` contract and its mPDF adapter.
- `PdfNormaliser`, with a Ghostscript normaliser that is not bound by default and listed under composer's `suggest`.
- A stamp for superseded copies.

## Later

- Table column widths and a money cell.
- A heading face beside the body face.
