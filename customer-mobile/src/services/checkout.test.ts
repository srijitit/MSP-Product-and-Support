import { describe, it } from "node:test";
import assert from "node:assert/strict";
import { checkoutSchema } from "./checkout";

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
