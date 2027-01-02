import { describe, it } from "node:test";
import assert from "node:assert/strict";
import {
  checkoutSchema,
  getCashOnDeliveryEligibility,
} from "./checkout";

const validDetails = {
  name: "Jane Doe",
  phone: "9876543210",
  address: "12 Main Road",
  landmark: "",
};

describe("checkout receipt email", () => {
  it("allows the email field to be left blank", () => {
    assert.equal(checkoutSchema.safeParse({ ...validDetails, email: "" }).success, true);
  });

  describe("Cash on Delivery eligibility", () => {
    it("allows an order exactly at the configured grand-total cap", () => {
      assert.deepEqual(getCashOnDeliveryEligibility(true, 1000, 1000), {
        eligible: true,
        reason: "available",
      });
    });

    it("rejects an order one rupee over the configured cap", () => {
      assert.deepEqual(getCashOnDeliveryEligibility(true, 1000, 1001), {
        eligible: false,
        reason: "exceeds_limit",
      });
    });

    it("rejects COD when it is disabled or the total is not positive", () => {
      assert.equal(getCashOnDeliveryEligibility(false, 1000, 100).reason, "disabled");
      assert.equal(getCashOnDeliveryEligibility(true, 1000, 0).reason, "invalid_total");
      assert.equal(getCashOnDeliveryEligibility(true, 1000, -1).reason, "invalid_total");
    });
  });

  it("validates an optional email before order submission", () => {
    assert.equal(
      checkoutSchema.safeParse({ ...validDetails, email: "jane@example.com" }).success,
      true
    );
    assert.equal(
      checkoutSchema.safeParse({ ...validDetails, email: "invalid-email" }).success,
      false
    );
  });
});
