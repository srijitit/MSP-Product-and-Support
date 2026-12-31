import assert from "node:assert/strict";
import { describe, it } from "node:test";
import {
  customerLoginSchema,
  customerRegistrationSchema,
} from "./auth-validation";

describe("customer authentication validation", () => {
  it("allows existing passwords at login without enforcing signup complexity", () => {
    const result = customerLoginSchema.safeParse({
      email: "customer@example.com",
      password: "simple",
    });

    assert.equal(result.success, true);
  });

  it("requires a password for login", () => {
    const result = customerLoginSchema.safeParse({
      email: "customer@example.com",
      password: "",
    });

    assert.equal(result.success, false);
  });

  it("keeps the strong password requirement for new registrations", () => {
    const validRegistration = customerRegistrationSchema.safeParse({
      name: "Test Customer",
      email: "new@example.com",
      phone: "",
      address: "123 Main Street",
      password: "StrongPass1!",
    });
    const weakRegistration = customerRegistrationSchema.safeParse({
      name: "Test Customer",
      email: "new@example.com",
      phone: "",
      address: "123 Main Street",
      password: "simple",
    });

    assert.equal(validRegistration.success, true);
    assert.equal(weakRegistration.success, false);
  });
});
