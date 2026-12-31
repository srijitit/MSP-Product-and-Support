import assert from "node:assert/strict";
import test from "node:test";
import {
  buildOrderWhatsAppMessage,
  buildWhatsAppShareUrl,
  buildWhatsAppSupportMessage,
  buildWhatsAppUrl,
  sanitizeWhatsAppNumber,
} from "./whatsapp";

test("validates international WhatsApp numbers and encodes Unicode messages", () => {
  assert.equal(sanitizeWhatsAppNumber("+919876543210"), "+919876543210");
  assert.equal(sanitizeWhatsAppNumber("9876543210"), null);
  assert.equal(
    buildWhatsAppUrl("+919876543210", "নমস্কার MSP"),
    `https://wa.me/919876543210?text=${encodeURIComponent("নমস্কার MSP")}`
  );
  assert.equal(buildWhatsAppUrl(null, "Hello"), null);
  assert.equal(
    buildWhatsAppShareUrl("Try our menu: খাবার"),
    `https://wa.me/?text=${encodeURIComponent("Try our menu: খাবার")}`
  );
});

test("support greeting templates interpolate the brand name", () => {
  assert.equal(
    buildWhatsAppSupportMessage("Hello {brand}, সাহায্য চাই", "MSP"),
    "Hello MSP, সাহায্য চাই"
  );
});

test("order message includes itemization, amount, and payment mode", () => {
  assert.equal(
    buildOrderWhatsAppMessage(
      {
        id: 42,
        total: 275,
        status: "pending",
        paymentMode: "cash_on_delivery",
        items: [{ name: "মাছ ভাত", quantity: 2, price: 100, total: 200 }],
      },
      "MSP",
      "Hi {brand}, order {order_id}"
    ),
    [
      "Hi MSP, order 42",
      "",
      "Order ID: 42",
      "Items:",
      "• 2 × মাছ ভাত — ₹200",
      "Total: ₹275",
      "Payment mode: Cash on delivery",
    ].join("\n")
  );
});
