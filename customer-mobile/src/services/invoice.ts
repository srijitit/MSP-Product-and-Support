import type { BrandSettings } from "./api";
import type { CreatedOrder } from "./orders";

export type InvoicePaperSize = "a4" | "thermal";

export type InvoiceGstBreakdown = {
  rate: number;
  taxableAmount: number;
  taxAmount: number;
  grossAmount: number;
};

const escapeHtml = (value: string): string =>
  value.replace(/[&<>"']/g, (character) => {
    const entities: Record<string, string> = {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;",
    };

    return entities[character];
  });

const formatMoney = (value: number): string =>
  Number.isFinite(value) ? value.toFixed(2) : "0.00";

export function calculateInclusiveGstBreakdown(
  order: Pick<CreatedOrder, "items">
): InvoiceGstBreakdown[] {
  const breakdown = new Map<number, InvoiceGstBreakdown>();

  for (const item of order.items ?? []) {
    const rate = item.gstRate ?? 0;
    const grossAmount = item.total ?? item.price * item.quantity;

    if (!item.gstApplicable || !Number.isFinite(rate) || rate <= 0) continue;

    const taxAmount = (grossAmount * rate) / (100 + rate);
    const current = breakdown.get(rate) ?? {
      rate,
      taxableAmount: 0,
      taxAmount: 0,
      grossAmount: 0,
    };

    current.taxableAmount += grossAmount - taxAmount;
    current.taxAmount += taxAmount;
    current.grossAmount += grossAmount;
    breakdown.set(rate, current);
  }

  return Array.from(breakdown.values())
    .sort((left, right) => left.rate - right.rate)
    .map((entry) => ({
      ...entry,
      taxableAmount: Number(entry.taxableAmount.toFixed(2)),
      taxAmount: Number(entry.taxAmount.toFixed(2)),
      grossAmount: Number(entry.grossAmount.toFixed(2)),
    }));
}

export function buildOrderReceiptHtml(
  order: CreatedOrder,
  brand: BrandSettings,
  paperSize: InvoicePaperSize
): string {
  const gstRows = calculateInclusiveGstBreakdown(order)
    .map(
      ({ rate, taxableAmount, taxAmount }) => `
        <tr><td>Taxable value @ ${formatMoney(rate)}%</td><td>₹${formatMoney(taxableAmount)}</td></tr>
        <tr><td>GST included @ ${formatMoney(rate)}%</td><td>₹${formatMoney(taxAmount)}</td></tr>`
    )
    .join("");
  const itemRows = (order.items ?? [])
    .map((item) => {
      const lineTotal = item.total ?? item.price * item.quantity;
      const itemName = escapeHtml(item.name);
      const itemDetails = item.customizationSummary
        ? `<small>${escapeHtml(item.customizationSummary)}</small>`
        : "";
      const instructions = item.specialInstructions
        ? `<small>Note: ${escapeHtml(item.specialInstructions)}</small>`
        : "";
      const taxRate =
        item.gstApplicable && item.gstRate && item.gstRate > 0
          ? `${formatMoney(item.gstRate)}%`
          : "—";

      return `<tr><td>${itemName}${itemDetails}${instructions}<small>GST ${taxRate}</small></td><td>${item.quantity}</td><td>₹${formatMoney(lineTotal)}</td></tr>`;
    })
    .join("");
  const deliveryFeeRow = (order.deliveryFee ?? 0) > 0
    ? `<tr><td>Delivery fee</td><td>₹${formatMoney(order.deliveryFee ?? 0)}</td></tr>`
    : "";
  const businessDetails = [
    brand.displayPhone ? `Phone: ${escapeHtml(brand.displayPhone)}` : "",
    brand.supportEmail
      ? `Email: <a href="mailto:${escapeHtml(brand.supportEmail)}">${escapeHtml(brand.supportEmail)}</a>`
      : "",
    brand.gstin ? `GSTIN: ${escapeHtml(brand.gstin)}` : "",
  ]
    .filter(Boolean)
    .map((detail) => `<div>${detail}</div>`)
    .join("");
  const footerNote = brand.invoiceFooterNote
    ? `<p class="note">${escapeHtml(brand.invoiceFooterNote)}</p>`
    : "";
  const pageRules =
    paperSize === "thermal"
      ? "@page{size:80mm auto;margin:3mm}body{width:74mm;margin:0 auto;font-size:11px}"
      : "@page{size:A4;margin:14mm}body{max-width:760px;margin:0 auto;font-size:14px}";

  return `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Order receipt #${order.id}</title>
<style>
${pageRules}
*{box-sizing:border-box}body{font-family:Arial,sans-serif;color:#172033;line-height:1.4}
header{text-align:center;border-bottom:2px solid #B7102E;padding-bottom:12px;margin-bottom:16px}
h1{margin:0;color:#B7102E;font-size:1.4em}header div{margin-top:4px}
.meta{margin-bottom:14px}table{width:100%;border-collapse:collapse}
th,td{padding:7px 4px;border-bottom:1px solid #e8edf3;text-align:right}
th:first-child,td:first-child{text-align:left}small{display:block;color:#667085;margin-top:2px}
.totals{margin-top:12px}.total{font-weight:700;font-size:1.15em}
.note{margin-top:20px;padding-top:10px;border-top:1px solid #e8edf3;color:#475467}
</style>
</head>
<body>
<header><h1>${escapeHtml(brand.name)}</h1>${businessDetails}</header>
<div class="meta"><strong>Order #${order.id}</strong><br>
${order.customerName ? `Customer: ${escapeHtml(order.customerName)}<br>` : ""}
${order.phone ? `Phone: ${escapeHtml(order.phone)}<br>` : ""}
${order.deliveryAddress ? `Delivery: ${escapeHtml(order.deliveryAddress)}<br>` : ""}
${order.createdAt ? `Date: ${escapeHtml(order.createdAt)}` : ""}
</div>
<table><thead><tr><th>Item</th><th>Qty</th><th>Amount</th></tr></thead><tbody>${itemRows}</tbody></table>
<table class="totals"><tbody>${deliveryFeeRow}${gstRows}<tr class="total"><td>Total (GST included)</td><td>₹${formatMoney(order.total)}</td></tr></tbody></table>
${footerNote}
</body>
</html>`;
}
