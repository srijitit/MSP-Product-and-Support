# QR Code & Sharing
## Client setup and operating guide

Use this guide to create, download, manage, and print branded QR codes that
open the restaurant's live customer ordering page.

> **Before sharing this guide:** Replace the bracketed details in the Client
> handoff section with the restaurant's real admin URL, customer ordering URL,
> and support contact. Never send passwords in this document.

## Client handoff

- **Secure admin portal:** `https://[your-admin-domain]/admin/qr-codes`
- **Live customer ordering page:** `https://[your-customer-domain]/[ordering-path]`
- **Setup/support contact:** `[name, email, or phone]`

The admin portal requires an authorized admin account. If you do not have an
account, ask the restaurant's project or hosting contact to provide access.
Use your individual account and do not share passwords.

## Before creating a QR code

1. Confirm the customer ordering page is live and opens on a phone that is not
   signed in to the admin portal.
2. Copy the full public customer ordering URL, including its `https://` scheme.
   The QR must point to the ordering page customers should land on.
3. Do **not** use a localhost address, an `exp://` development address, the
   admin portal, or an API address ending in `/api`.
4. Decide where this code will be displayed and choose a clear asset name and
   source tag, for example `Counter stand` / `counter` or `Table 1` / `table1`.

The admin screen can use a default URL configured by the hosting administrator
as `CUSTOMER_APP_URL`. If the URL field is blank, enter the live customer URL
for this asset. To have it prefilled for future assets, ask the hosting
administrator to configure `CUSTOMER_APP_URL`; server environment settings
should only be changed by someone authorized to manage the application.

## Create and save a QR asset

1. Open the secure admin portal and sign in.
2. In the left navigation, choose **QR Code & Sharing**. If you are already in
   the admin area, you can also open `/admin/qr-codes` on that same admin
   domain.
3. Enter an **Asset name** that tells staff where the printed code belongs:
   - `Counter stand`
   - `Table 1`, `Table 2`, etc.
   - `Takeout bags`
4. Enter or confirm the **Customer ordering page URL**. Check the spelling and
   make sure it is the live public ordering page.
5. Optionally enter a **Source tag**. This is added as a `src` query parameter
   to help identify the code's placement:
   - `counter` becomes `?src=counter`
   - `table1` becomes `?src=table1`
   - `takeout` becomes `?src=takeout`

   Source tags may contain letters, numbers, underscores, and hyphens; start
   with a letter or number. Leave the field blank if no source tag is needed.
6. Optionally fill in **UTM source**, **UTM medium**, and **UTM campaign**.
   These become `utm_source`, `utm_medium`, and `utm_campaign` URL parameters.
   For example, a table tent could use `printed-card` as the source and
   `table-tent` as the medium. Use values agreed with whoever manages the
   restaurant's analytics. Adding parameters does not itself configure
   analytics reporting.
7. Check the **Live preview**. Confirm that the destination shown below it is
   correct and that the preview updates with the placement tags.
8. Select **Save QR asset**. The asset is saved in the admin manager so staff
   can load it again later. Saving checks the destination and generates the QR
   before submitting.
9. Select **Download SVG**, **Download PNG**, or **Download PDF**. Downloads
   are available when the preview shows that the QR is ready.

### URL example

With the customer URL `https://[your-customer-domain]/menu`, source `table1`,
UTM source `printed-card`, and UTM medium `table-tent`, the QR points to:

```text
https://[your-customer-domain]/menu?src=table1&utm_source=printed-card&utm_medium=table-tent
```

Existing query parameters on the customer URL are retained. The source and UTM
values are URL-encoded when the QR destination is created.

## Choose a download

### SVG

- Best for signs and print shops that accept vector artwork.
- The QR pattern stays vector-sharp when resized; the MSP logo is embedded in
  the center.
- Keep the complete white margin around the code.

### PNG

- 1500 × 1500 pixels with 300-DPI density metadata.
- Convenient for office printers, design tools, and digital sharing.
- At its original pixel size, it is nominally 5 × 5 inches. If resizing it,
  keep it square and do not crop the white margin or cover the center logo.

### PDF

The PDF contains two print layouts:

1. **Page 1 — A4 landscape table tent:** Two matching panels are arranged on an
   A4 landscape sheet. The second panel is rotated so it reads upright from
   the other side after folding.
2. **Page 2 — A5 portrait poster:** A single branded poster layout.

The English callout is **“Scan to Order Fresh Bengali Meals — No App Download
Needed”**, accompanied by Bengali text, MSP branding, and the QR code.

## Print and test

### Table tent (PDF page 1)

1. Print page 1 on A4 card stock in **landscape** orientation.
2. Print at **actual size / 100%**. Turn off “fit to page” or other scaling if
   it changes the layout.
3. Fold along the marked center line with the printed side facing outward.
   Confirm that the QR and callout are upright on both outward-facing panels.
4. Stand the folded card securely and scan it from the normal customer
   position.

### Poster (PDF page 2)

1. Print page 2 on A5 paper, or scale it proportionally for a larger poster.
2. Do not trim into the QR's white margin or place text, tape, or graphics over
   the QR or its center logo.
3. Mount the poster where customers can reach it and scan it without glare.

Before printing a large batch, test one copy:

- Scan it with more than one phone camera.
- Confirm it opens the live customer ordering page without requiring an app
  download.
- Check that the placement tag is present in the destination URL when a source
  or UTM tag was entered.
- Check the code in the intended lighting and viewing distance.

## Manage saved assets

- The **Saved QR assets** list shows assets saved by the restaurant admin team.
- Choose **Load** to restore an asset's URL and tags into the generator. Review
  the details and preview before downloading.
- Choose **Delete** only when the restaurant no longer needs that saved asset.
  Deleting it removes the saved entry; it does not recall QR files already
  downloaded or printed.
- If an ordering URL changes, update and save the asset, then replace every
  old printed copy. A printed QR code cannot be remotely changed.

## Scanning and print-quality guidance

The generator uses high error correction (level H), a dark QR pattern on a
white background, a four-module white quiet zone, and the MSP logo centered
over a white backing. These choices help scanning, but cannot compensate for a
cropped, blurry, damaged, reflective, or very small print.

- Never crop the quiet zone or alter the QR colors to low contrast.
- Do not stretch the image, add another logo over it, or cover any part of the
  code.
- Use a clear, flat print and replace copies that become worn or stained.
- Always scan a physical test print before distributing it.

## Troubleshooting

| What you see | What to do |
| --- | --- |
| The URL field is blank | Enter the public customer ordering URL. Ask the hosting contact to set `CUSTOMER_APP_URL` if it should be prefilled by default. |
| Downloads are disabled | Check that the URL starts with `https://` or `http://`, then wait for the live preview to report that the QR is ready. |
| The URL or placement tag is wrong | Correct the URL or source/UTM fields, check the destination shown under the preview, save the corrected asset, and replace printed copies. |
| A downloaded QR will not scan | Print at a clear size, restore the full white margin, remove anything covering the center logo, and test again on a flat, non-reflective surface. |
| The page will not open on a customer's phone | Check that the QR contains the public ordering URL, not an admin, API, localhost, or development URL. Ask the project contact to verify the customer site is live. |
| A saved asset is missing | Confirm you are in the correct restaurant admin account and reload the QR Code & Sharing page. Ask an admin if the entry was deleted. |

