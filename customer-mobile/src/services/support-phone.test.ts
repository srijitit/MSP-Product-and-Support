import assert from "node:assert/strict";
import test from "node:test";
import {
  buildSupportTelUri,
  sanitizeDisplayPhone,
  sanitizeIndianPhone,
} from "./support-phone";

test("only accepts Indian E.164 mobile numbers for tel links", () => {
  assert.equal(sanitizeIndianPhone("+919876543210"), "+919876543210");
  assert.equal(sanitizeIndianPhone("9876543210"), null);
  assert.equal(sanitizeIndianPhone("+911234567890"), null);
  assert.equal(buildSupportTelUri("+919876543210"), "tel:+919876543210");
  assert.equal(buildSupportTelUri("javascript:alert(1)"), null);
});

test("display number must represent the configured support phone", () => {
  assert.equal(
    sanitizeDisplayPhone("+91 98765 43210", "+919876543210"),
    "+91 98765 43210"
  );
  assert.equal(
    sanitizeDisplayPhone("+91 98765 43211", "+919876543210"),
    "+919876543210"
  );
});
