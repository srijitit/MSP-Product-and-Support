import { describe, it } from "node:test";
import assert from "node:assert/strict";
import { calculateInclusiveGstBreakdown, buildOrderReceiptHtml } from "./invoice";
import type { BrandSettings } from "./api";
import type { CreatedOrder } from "./orders";

const brand: BrandSettings = {
  name: "MSP & Co",
  tagline: "",
  announcement: "",
  bannerUrl: "",
  supportPhone: null,
  displayPhone: "+91 98765 43210",
  supportEmail: "help@example.com",
  invoiceFooterNote: "Thank you <customer>",
  gstin: "19BKSPP7387N1ZQ",
  whatsappNumber: null,
  whatsappSupportGreeting: "",
  whatsappOrderGreeting: "",
  upiEnabled: false,
  codEnabled: true,
  codMaxOrderAmount: 1000,
};

const order: CreatedOrder = {
  id: 12,
  status: "pending",
  total: 118,
  items: [
    {
      name: "Meal <one>",
      quantity: 1,
      price: 118,
      total: 118,
      gstApplicable: true,
      gstRate: 18,
    },
  ],
};

describe("inclusive invoice GST", () => {
  it("groups taxable line amounts by rate and extracts GST from the included price", () => {
    assert.deepEqual(calculateInclusiveGstBreakdown(order), [
      {
        rate: 18,
        taxableAmount: 100,
        taxAmount: 18,
        grossAmount: 118,
      },
    ]);
  });

  it("escapes customer-controlled invoice text and supports thermal and A4 output", () => {
    const html = buildOrderReceiptHtml(order, brand, "thermal");

    assert.match(html, /size:80mm auto/);
    assert.match(html, /Meal &lt;one&gt;/);
    assert.match(html, /Thank you &lt;customer&gt;/);
    assert.match(html, /mailto:help@example\.com/);
    assert.match(html, /GSTIN: 19BKSPP7387N1ZQ/);
    assert.match(buildOrderReceiptHtml(order, brand, "a4"), /size:A4/);
  });
});
